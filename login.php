<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? null);
if (current_user()) { redirect($next); }

$error = '';
$email = '';
if (is_post()) {
    require_csrf();
    $email = strtolower(post('email'));
    $pass  = (string) ($_POST['password'] ?? '');
    if (too_many_attempts('login', 6, 15)) {
        $error = 'Too many attempts. Please wait 15 minutes and try again.';
    } else {
        $row = q('SELECT * FROM users WHERE email = ?', [$email])->fetch();
        if ($row && $row['pass_hash'] && password_verify($pass, $row['pass_hash'])) {
            if ($row['status'] === 'suspended') {
                $error = 'This profile has been suspended. Contact us for help.';
            } else {
                sign_in((int) $row['id']);
                audit('login', 'email');
                redirect($row['role'] === 'admin' && $next === 'profile.php' ? 'admin/index.php' : $next);
            }
        } else {
            note_attempt('login');
            $error = $row && !$row['pass_hash'] ? 'This profile uses Google sign-in. Use the Google button, or reset your password to add one.' : 'The email or password is not right.';
        }
    }
}

page_head('Sign in', 'Sign in to your City Auctions profile.', ['noindex' => true]);
?>
<div class="auth">
  <div class="auth-side">
    <p class="eyebrow">Welcome back</p>
    <h2>Your lots are waiting.</h2>
    <p>Sign in to see your saved lots and the status of every question and offer request you have sent.</p>
  </div>
  <div class="auth-main">
    <div class="auth-box">
      <h1>Sign in</h1>
      <p class="muted">New here? <a href="<?= e(url('register.php')) ?>">Create a free profile</a></p>
      <?php if ($error !== ''): ?><div class="flash flash-err" role="alert"><?= e($error) ?></div><?php endif; ?>
      <a class="btn btn-google btn-block" href="<?= e(url('auth/google.php?start=1&next=' . rawurlencode($next))) ?>" style="margin-top:16px"><i class="fa-brands fa-google"></i> Sign in with Google</a>
      <div class="or">or with email</div>
      <form class="form" method="post" action="<?= e(url('login.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="field">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" autocomplete="current-password" required>
        </div>
        <button class="btn btn-primary btn-block" type="submit">Sign in</button>
        <p style="margin:0"><a href="<?= e(url('forgot-password.php')) ?>">Forgot your password?</a></p>
      </form>
    </div>
  </div>
</div>
<?php page_foot();
