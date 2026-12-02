<?php
/* Saves Admin Panel > Settings > Modern features (POST from modern/settings.inc.php). Admin only (admin.php). */
if(!defined('OSTADMININC') || !$thisuser || !$thisuser->isAdmin()) die('Access Denied');

$num = function($v, $min, $max) { $v = str_replace(',', '.', trim((string)$v)); if ($v === '' || !is_numeric($v)) return '0'; return (string)max($min, min($max, round((float)$v, 2))); };
$bool = function($k) { return !empty($_POST[$k]) ? '1' : '0'; };

// Reply / solve targets
CM::saveSetting('sla_enabled', $bool('sla_enabled'));
for ($p = 1; $p <= 4; $p++) {
    CM::saveSetting('sla_first_'.$p,   $num($_POST['sla_first_'.$p] ?? '', 0, 1000));
    CM::saveSetting('sla_resolve_'.$p, $num($_POST['sla_resolve_'.$p] ?? '', 0, 5000));
}
CM::saveSetting('sla_skip_status', implode(',', array_filter(array_map('intval', (array)($_POST['sla_skip_status'] ?? array())))));

// Auto-close
CM::saveSetting('autoclose_enabled', $bool('autoclose_enabled'));
CM::saveSetting('autoclose_status', (string)max(1, (int)($_POST['autoclose_status'] ?? 34)));
CM::saveSetting('autoclose_days', (string)max(1, min(60, (int)($_POST['autoclose_days'] ?? 5))));
$who = (int)($_POST['autoclose_staff'] ?? 0);
CM::saveSetting('autoclose_staff', $who > 0 ? (string)$who : '');
CM::saveSetting('autoclose_email', $bool('autoclose_email'));
CM::saveSetting('autoclose_message', trim((string)($_POST['autoclose_message'] ?? '')));
if (!empty($_POST['autoclose_enabled']) && $who <= 0)
    $errors['err'] = 'Auto-close: choose which staff member closes the tickets (it shows as the author of the closing message).';

// Signature
CM::saveSetting('signature_enabled', $bool('signature_enabled'));
CM::saveSetting('signature_scope', ($_POST['signature_scope'] ?? '') === 'all' ? 'all' : 'customers');
CM::saveSetting('signature_html', trim((string)($_POST['signature_html'] ?? '')));

// Claude AI
CM::saveSetting('ai_enabled', $bool('ai_enabled'));
$model = trim((string)($_POST['ai_model'] ?? ''));
CM::saveSetting('ai_model', preg_match('/^[a-z0-9.\-]{3,64}$/', $model) ? $model : 'claude-opus-5-5');
if (!empty($_POST['ai_key_remove'])) CM::saveSetting('ai_api_key', '');
elseif (($k = trim((string)($_POST['ai_api_key'] ?? ''))) !== '') CM::saveSetting('ai_api_key', $k);

if (empty($errors['err'])) {
    header('Location: admin.php?t=modern&msg='.urlencode('Settings saved'));
    exit;
}
