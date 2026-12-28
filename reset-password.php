<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$token = (string) ($_GET['t'] ?? $_POST['t'] ?? '');
$row = preg_match('/^[a-f0-9]{64}$/', $token)
    ? q('SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()', [hash('sha256', $token)])->fetch()
    : false;
$error = '';

if ($row && is_post()) {
    require_csrf();
    $pass = (string) ($_POST['password'] ?? '');
    if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/[0-9]/', $pass)) {
        $error = 'Use at least 8 characters, with letters and a number.';
    } else {
        q('UPDATE users SET pass_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_BCRYPT), $row['user_id']]);
        q('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$row['user_id']]);
        flash('Your password has been changed. Sign in with the new one.');
        redirect('login.php');
    }
}

page_head('Choose a new password', 'Choose a new City Auctions password.', ['noindex' => true]);
page_banner('Profile', 'Choose a new password');
?>
<section class="section"><div class="wrap"><div class="card" style="max-width:480px">
  <?php if (!$row): ?>
    <p><b>This link has expired or was already used.</b></p>
    <a class="btn btn-dark" href="<?= e(url('forgot-password.php')) ?>">Send a new link</a>
  <?php else: ?>
    <?php if ($error !== ''): ?><div class="flash flash-err" style="margin:0 0 16px" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form class="form" method="post" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="t" value="<?= e($token) ?>">
      <div class="field"><label for="password">New password</label><input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
        <span class="help">At least 8 characters, with letters and a number.</span></div>
      <button class="btn btn-primary" type="submit">Save password</button>
    </form>
  <?php endif; ?>
</div></div></section>
<?php page_foot();
