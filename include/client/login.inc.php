<?php
if(!defined('OSTCLIENTINC')) die('Kwaheri');
/* Client login — step 1: email, step 2: 6-digit code (controller: login.php) */
$__email = $step == 'code' ? $otp['email'] : ($loginEmail ?? ($_GET['e'] ?? ''));
?>
<section class="cp-auth">
    <div class="cp-card cp-auth-card">
        <?php if($step == 'email') { ?>
            <h1>Log in to see your tickets</h1>
            <p class="cp-muted">Enter the email address you use with Compumatik. We&rsquo;ll email you a 6-digit code &mdash; no password needed.</p>
            <?php if(!empty($errors['err'])) { ?><p class="cp-alert cp-alert-err" role="alert"><?=$errors['err']?></p><?php } ?>
            <form action="login.php" method="post" class="cp-form" novalidate>
                <input type="hidden" name="a" value="send">
                <label for="cp-email">Email address</label>
                <input type="email" id="cp-email" name="lemail" value="<?=Format::htmlchars($__email)?>" autocomplete="email" inputmode="email" required autofocus placeholder="you@company.com">
                <button type="submit" class="cp-btn cp-btn-primary cp-btn-block">Email me a code</button>
            </form>
        <?php } else { ?>
            <h1>Check your email</h1>
            <p class="cp-muted">If <b><?=Format::htmlchars($__email)?></b> is registered with us, we just sent it a 6-digit code. It expires in 10 minutes.</p>
            <?php if(!empty($errors['err'])) { ?><p class="cp-alert cp-alert-err" role="alert"><?=$errors['err']?></p>
            <?php } elseif(!empty($msg)) { ?><p class="cp-alert cp-alert-ok" role="status"><?=Format::htmlchars($msg)?></p><?php } ?>
            <form action="login.php" method="post" class="cp-form" id="cp-code-form">
                <input type="hidden" name="a" value="verify">
                <label for="cp-code">6-digit code</label>
                <input type="text" id="cp-code" name="code" class="cp-code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required autofocus placeholder="123456">
                <button type="submit" class="cp-btn cp-btn-primary cp-btn-block">Log in</button>
            </form>
            <div class="cp-auth-links">
                <form action="login.php" method="post" class="cp-inline"><input type="hidden" name="a" value="resend"><button type="submit" class="cp-link">Send a new code</button></form>
                <a href="login.php?change=1">Use a different email</a>
            </div>
            <p class="cp-small cp-muted">Nothing arrived? Check your spam folder, or write to <a href="mailto:support@compumatik.com">support@compumatik.com</a>.</p>
            <script>
            (function(){   // paste "123 456" or type: submit by itself at 6 digits
                var i = document.getElementById('cp-code'), f = document.getElementById('cp-code-form'), sent = false;
                function go(){ if (sent) return false; sent = true; f.querySelector('button').disabled = true; f.querySelector('button').textContent = 'Logging in\u2026'; return true; }
                f.addEventListener('submit', function(e){ if (!go()) e.preventDefault(); });   // only once (Enter + auto-submit)
                i.addEventListener('input', function(){
                    var d = i.value.replace(/\D/g, '').slice(0, 6);
                    if (i.value !== d) i.value = d;
                    if (d.length === 6 && go()) f.submit();
                });
            })();
            </script>
        <?php } ?>
    </div>
    <p class="cp-small cp-muted cp-center">New request? Just email <a href="mailto:support@compumatik.com">support@compumatik.com</a> &mdash; a ticket is opened for you.</p>
</section>
