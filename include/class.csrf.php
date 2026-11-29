<?php
/*********************************************************************
    class.csrf.php

    Cross-site request forgery protection, applied globally from main.inc.php
    so individual forms/scripts don't need changes:

      * every session gets a random token ($_SESSION['csrf_token'])
      * an output-buffer filter adds <input name=__csrf> to every POST form
        and a small script that sends X-CSRF-Token on same-origin XHR POSTs
      * every POST must carry a valid token (login pages: same-origin check,
        so a login form left open overnight still works)

    Exempt: CLI, api/ (API-key / pipe), file download scripts (not buffered).
**********************************************************************/

class Csrf {

    const FIELD  = '__csrf';
    const HEADER = 'HTTP_X_CSRF_TOKEN';

    static function token() {
        if (empty($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) != 64)
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }

    /* Same-origin check from Origin (or Referer) header */
    static function sameOrigin() {
        $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
        $src  = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
        if (!$host || !$src || $src === 'null') return false;
        $h = strtolower((string)parse_url($src, PHP_URL_HOST));
        $p = parse_url($src, PHP_URL_PORT);
        return ($p ? "$h:$p" : $h) === $host;
    }

    static function valid() {
        $sent = $_POST[self::FIELD] ?? ($_SERVER[self::HEADER] ?? '');
        return is_string($sent) && $sent !== ''
            && !empty($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $sent);
    }

    static function isLoginScript() {
        return in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), array('login.php'), true);
    }

    /* Called from main.inc.php after session_start() */
    static function enforce() {
        if (PHP_SAPI === 'cli') return;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;
        if (self::valid()) return;
        if (self::isLoginScript() && self::sameOrigin()) return;

        error_log(sprintf('CSRF reject: %s %s ip=%s origin=%s',
            $_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'] ?? '',
            $_SERVER['REMOTE_ADDR'] ?? '-',
            $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '-')));
        http_response_code(403);
        header('Content-Type: text/html; charset=UTF-8');
        $back = htmlspecialchars($_SERVER['REQUEST_URI'] ?? './', ENT_QUOTES);
        echo '<!doctype html><title>Session expired</title>'
            .'<div style="font:14px Verdana,Arial,sans-serif;max-width:520px;margin:60px auto;'
            .'padding:20px;border:1px solid #ccc;background:#fffbe6">'
            .'<b>Your session expired or the form was out of date.</b><br><br>'
            .'Nothing was saved. Please <a href="'.$back.'">reload the page</a> '
            .'(you may need to log in again) and submit it again.</div>';
        exit;
    }

    /* Output-buffer filter: add the token to POST forms and XHR */
    static function filter($html) {
        foreach (headers_list() as $h) {
            if (stripos($h, 'Content-Type:') === 0 && stripos($h, 'text/html') === false)
                return $html;           // images, downloads, JSON...
        }
        if ($html === '' || stripos($html, '<') === false) return $html;
        if (session_status() !== PHP_SESSION_ACTIVE && empty($_SESSION['csrf_token']))
            return $html;

        $tok = $_SESSION['csrf_token'] ?? '';
        if (!$tok) return $html;
        // Unquoted attributes: token is hex, and this stays valid even when the
        // <form> tag sits inside a quoted JavaScript string.
        $input = '<input type=hidden name='.self::FIELD.' value='.$tok.'>';
        $html = preg_replace(
            '/<form\b(?=[^>]*\bmethod\s*=\s*["\']?post\b)[^>]*>/i',
            '$0'.$input, $html);

        $js = '<script>(function(){var t="'.$tok.'",o=XMLHttpRequest.prototype.open;'
            .'XMLHttpRequest.prototype.open=function(m,u){var r=o.apply(this,arguments);'
            .'try{if(String(m).toUpperCase()==="POST"&&new URL(u,location.href).origin===location.origin)'
            .'this.setRequestHeader("X-CSRF-Token",t);}catch(e){}return r;};'
            // forms built by JavaScript: add the field when they are submitted
            .'function a(f){try{if(String(f.method).toUpperCase()==="POST"&&new URL(f.action||location.href,location.href).origin===location.origin'
            .'&&!f.querySelector("input[name='.self::FIELD.']")){var i=document.createElement("input");'
            .'i.type="hidden";i.name="'.self::FIELD.'";i.value=t;f.appendChild(i);}}catch(e){}}'
            .'var s=HTMLFormElement.prototype.submit;HTMLFormElement.prototype.submit=function(){a(this);return s.apply(this,arguments);};'
            .'document.addEventListener("submit",function(e){a(e.target);},true);'
            .'})();</script>';
        $n = 0;
        $html = preg_replace('/<head\b[^>]*>/i', '$0'.$js, $html, 1, $n);
        return $html;
    }

    static function start() {
        if (PHP_SAPI === 'cli') return;
        $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
        if (preg_match('/^attachment\d*\.php$/', $script)) return;  // streamed files
        self::token();
        ob_start(array('Csrf', 'filter'));
    }
}
?>
