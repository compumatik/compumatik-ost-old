<?php
/*********************************************************************
    client_codes.php  (admin only, TEST SITE ONLY)

    While MAIL_SANDBOX is on, client login-code emails are written to the
    sandbox log instead of being sent. This page shows the latest codes so
    the client login can be tested. Does nothing when mail is really sent.
**********************************************************************/
require('staff.inc.php');
if(!$thisuser || !$thisuser->isadmin()) { header('HTTP/1.1 403 Forbidden'); exit('Access denied'); }
if(!defined('MAIL_SANDBOX') || !MAIL_SANDBOX || !defined('MAIL_SANDBOX_LOG')) { header('HTTP/1.1 404 Not Found'); exit('Only on the test site (mail sandbox).'); }

$rows = array();
$fh = @fopen(MAIL_SANDBOX_LOG, 'r');
if ($fh) {
    $size = filesize(MAIL_SANDBOX_LOG);
    fseek($fh, max(0, $size - 512 * 1024));             // last 512 KB is plenty
    $txt = stream_get_contents($fh); fclose($fh);
    foreach (preg_split('/^==== /m', $txt) as $chunk) {
        if (!preg_match('/^(\S+)\nTO: (.*)\nSUBJECT: (\d{6}) is your Compumatik support login code/', $chunk, $m)) continue;
        $rows[] = array('when'=>strtotime($m[1]), 'to'=>$m[2], 'code'=>$m[3]);
    }
}
$rows = array_slice(array_reverse($rows), 0, 25);
header('Cache-Control: no-store');
?><!doctype html><html lang="en"><head><meta charset="utf-8"><title>TEST - client login codes</title>
<meta http-equiv="refresh" content="10">
<style>body{font:15px Inter,Arial,sans-serif;margin:24px;color:#1E293B}table{border-collapse:collapse}td,th{border-bottom:1px solid #E2E8F0;padding:8px 14px;text-align:left}th{font-size:12px;text-transform:uppercase;color:#5B6676}.c{font:700 20px monospace;letter-spacing:4px;color:#015A92}.old{opacity:.45}.note{background:#FEF3C7;padding:10px 14px;border-radius:8px;max-width:640px}</style></head><body>
<h1>Client login codes (test site)</h1>
<p class="note">Mail is sandboxed on this server, so codes are not emailed &mdash; they show here (newest first, refreshes every 10 s). Codes older than 10 minutes no longer work.</p>
<table><thead><tr><th>Sent</th><th>To</th><th>Code</th></tr></thead><tbody>
<?php if (!$rows) { ?><tr><td colspan="3">No login codes yet.</td></tr><?php }
foreach ($rows as $r) { $old = time() - $r['when'] > 600; ?>
<tr class="<?=$old?'old':''?>"><td><?=date('D j M H:i:s', $r['when'])?></td><td><?=Format::htmlchars($r['to'])?></td><td class="c"><?=$r['code']?></td></tr>
<?php } ?></tbody></table>
</body></html>
