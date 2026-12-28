<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/mailer.php';

$sent = false;
if (is_post()) {
    require_csrf();
    $email = strtolower(post('email'));
    if (!too_many_attempts('reset', 4, 30)) {
        note_attempt('reset');
        $row = q('SELECT id, full_name FROM users WHERE email = ? AND status <> ?', [$email, 'suspended'])->fetch();
        if ($row) {
            $token = bin2hex(random_bytes(32));
            q('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))', [$row['id'], hash('sha256', $token)]);
            $link = abs_url('reset-password.php?t=' . $token);
            send_mail($email, 'Reset your City Auctions password', '<p>Hello ' . e($row['full_name']) . ',</p><p>Use this link within one hour to choose a new password:</p><p><a href="' . e($link) . '">' . e($link) . '</a></p><p>If you did not ask for this, ignore this email.</p>');
        }
    }
    $sent = true; // same answer whether or not the email exists
}

page_head('Forgot password', 'Reset your City Auctions password.', ['noindex' => true]);
page_banner('Profile', 'Forgot your password?', 'Enter your email and we will send a link to choose a new one.');
?>
<section class="section"><div class="wrap"><div class="card" style="max-width:480px">
  <?php if ($sent): ?>
    <p><b>Check your inbox.</b> If that email has a profile, a reset link is on its way. It works for one hour.</p>
    <a class="btn btn-dark" href="<?= e(url('login.php')) ?>">Back to sign in</a>
  <?php else: ?>
    <form class="form" method="post" novalidate>
      <?= csrf_field() ?>
      <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" autocomplete="email" required></div>
      <button class="btn btn-primary" type="submit">Send reset link</button>
    </form>
  <?php endif; ?>
</div></div></section>
<?php page_foot();
