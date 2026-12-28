<?php
declare(strict_types=1);
require __DIR__ . '/_shell.php';
require_once __DIR__ . '/../includes/mailer.php';
$me = require_admin();

/* key => [label, type, help]. "secret" fields are never shown back; leave empty to keep the saved value. */
$groups = [
    'Contact details shown on the site' => [
        'contact_phone'    => ['Phone', 'text', 'Shown in the footer and on Contact.'],
        'contact_whatsapp' => ['WhatsApp', 'text', ''],
        'contact_email'    => ['Public email', 'email', ''],
        'contact_address'  => ['Physical address', 'text', ''],
    ],
    'Email' => [
        'mail_to'   => ['Office inbox (gets new enquiries)', 'email', ''],
        'mail_from' => ['From address', 'email', 'Must be a mailbox on this domain.'],
        'smtp_host' => ['SMTP host', 'text', 'Leave empty to write emails to storage/mail.log instead of sending.'],
        'smtp_port' => ['SMTP port', 'text', '465 (SSL) or 587 (TLS).'],
        'smtp_user' => ['SMTP username', 'text', ''],
        'smtp_pass' => ['SMTP password', 'secret', ''],
    ],
    'Google sign-in' => [
        'google_client_id'     => ['Client ID', 'text', 'Authorised redirect URI: ' . abs_url('auth/google.php')],
        'google_client_secret' => ['Client secret', 'secret', ''],
    ],
];

if (is_post()) {
    require_csrf();
    if (post('action') === 'test_mail') {
        $ok = send_mail($me['email'], 'City Auctions test email', '<p>This is a test email from Admin → Settings. If you can read it, email is working.</p>');
        flash($ok ? 'Test email sent to ' . $me['email'] . ((string) get_setting('smtp_host', '') === '' ? ' (no SMTP host set, so it was written to storage/mail.log).' : '.') : 'The test email failed. Check the SMTP details.', $ok ? 'ok' : 'err');
        redirect('admin/settings.php');
    }
    foreach ($groups as $fields) {
        foreach ($fields as $key => [$label, $type]) {
            $v = post($key);
            if ($type === 'secret' && $v === '') { continue; }
            if ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) { flash($label . ' is not a valid email address.', 'err'); redirect('admin/settings.php'); }
            set_setting($key, mb_substr($v, 0, 500));
        }
    }
    audit('settings_save');
    flash('Settings saved.');
    redirect('admin/settings.php');
}

adm_head('Settings');
?>
<div class="adm-head"><div><p class="eyebrow">Set-up</p><h1>Settings</h1></div></div>
<div class="notice" style="margin-bottom:20px"><i class="fa-solid fa-building-columns"></i><p><strong>There is no bank details field, on purpose.</strong>This site does not publish banking details or collect payments. Payments are arranged by the office against an invoice.</p></div>
<form class="form" method="post">
  <?= csrf_field() ?>
  <?php foreach ($groups as $title => $fields): ?>
    <div class="card"><h3><?= e($title) ?></h3><div class="form-2">
      <?php foreach ($fields as $key => [$label, $type, $help]): $val = $type === 'secret' ? '' : (string) get_setting($key, ''); ?>
        <div class="field"><label for="<?= e($key) ?>"><?= e($label) ?></label>
          <input type="<?= $type === 'secret' ? 'password' : e($type) ?>" id="<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($val) ?>" autocomplete="off"<?= $type === 'secret' ? ' placeholder="' . ((string) get_setting($key, '') !== '' ? 'Saved. Leave empty to keep.' : 'Not set') . '"' : '' ?>>
          <?php if ($help !== ''): ?><span class="help"><?= e($help) ?></span><?php endif; ?></div>
      <?php endforeach; ?>
    </div></div>
  <?php endforeach; ?>
  <div class="inline-form"><button class="btn btn-primary" type="submit">Save settings</button></div>
</form>
<form method="post" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="action" value="test_mail">
  <button class="btn btn-ghost" type="submit"><i class="fa-solid fa-paper-plane"></i> Send test email to me</button></form>
<?php adm_foot();
