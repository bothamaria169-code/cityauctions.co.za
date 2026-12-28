<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/mailer.php';

if (current_user()) { redirect('profile.php'); }

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => ''];
if (is_post()) {
    require_csrf();
    $old = ['full_name' => post('full_name'), 'email' => strtolower(post('email')), 'phone' => post('phone')];
    $pass = (string) ($_POST['password'] ?? '');

    if (too_many_attempts('register', 5, 30)) {
        $errors['form'] = 'Too many sign-ups from this connection. Please try again later.';
    }
    if (mb_strlen($old['full_name']) < 2 || mb_strlen($old['full_name']) > 120) { $errors['full_name'] = 'Enter your name and surname.'; }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 190) { $errors['email'] = 'Enter a valid email address.'; }
    if ($old['phone'] !== '' && !preg_match('/^\+?[0-9 ()\-]{9,20}$/', $old['phone'])) { $errors['phone'] = 'Enter a phone number with digits only.'; }
    if (strlen($pass) < 8) { $errors['password'] = 'Use at least 8 characters.'; }
    elseif (!preg_match('/[A-Za-z]/', $pass) || !preg_match('/[0-9]/', $pass)) { $errors['password'] = 'Use letters and at least one number.'; }
    if (empty($_POST['consent'])) { $errors['consent'] = 'Please accept the terms and privacy notice to register.'; }
    if (trim((string) ($_POST['website'] ?? '')) !== '') { $errors['form'] = 'Registration could not be completed.'; }

    if (!$errors && q('SELECT 1 FROM users WHERE email = ?', [$old['email']])->fetchColumn()) {
        $errors['email'] = 'This email already has a profile. Sign in instead.';
    }
    if (!$errors) {
        note_attempt('register');
        q("INSERT INTO users (full_name, email, phone, pass_hash, consent_at) VALUES (?,?,?,?,NOW())",
            [$old['full_name'], $old['email'], $old['phone'] !== '' ? $old['phone'] : null, password_hash($pass, PASSWORD_BCRYPT)]);
        $id = (int) db()->lastInsertId();
        sign_in($id);
        audit('register', 'email');
        send_mail($old['email'], 'Welcome to City Auctions', '<p>Hello ' . e($old['full_name']) . ',</p><p>Your profile has been created. You can browse lots, save favourites and ask questions now. '
            . 'We will let you know once your profile is approved to request pre-auction offers.</p><p>City Auctions never takes payment through its website. Contact us for payment arrangements.</p>');
        flash('Welcome to City Auctions. Your profile is awaiting approval. You can browse, save lots and ask questions now.');
        redirect('profile.php');
    }
}

page_head('Register', 'Create a free City Auctions profile to save lots, ask questions and request pre-auction offers.', ['noindex' => true]);
?>
<div class="auth">
  <div class="auth-side">
    <p class="eyebrow">Free profile</p>
    <h2>Get on the list.</h2>
    <p>One profile for everything you do with City Auctions.</p>
    <ul class="ticks">
      <li>Save lots and find them again in seconds.</li>
      <li>Ask questions and see our reply status.</li>
      <li>Request pre-auction offers once approved.</li>
      <li>No payment and no card needed to register.</li>
    </ul>
  </div>
  <div class="auth-main">
    <div class="auth-box">
      <h1>Register</h1>
      <p class="muted">Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a></p>
      <?php if (!empty($errors['form'])): ?><div class="flash flash-err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
      <a class="btn btn-google btn-block" href="<?= e(url('auth/google.php?start=1')) ?>" style="margin-top:16px"><i class="fa-brands fa-google"></i> Register with Google</a>
      <p class="help muted" style="font-size:.8rem;margin:8px 0 0">By continuing with Google you accept our <a href="<?= e(url('terms.php')) ?>">terms</a> and <a href="<?= e(url('privacy.php')) ?>">privacy notice</a>.</p>
      <div class="or">or with email</div>
      <form class="form" method="post" action="<?= e(url('register.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="field<?= isset($errors['full_name']) ? ' has-err' : '' ?>">
          <label for="full_name">Name and surname</label>
          <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" autocomplete="name" required>
          <?php if (isset($errors['full_name'])): ?><span class="err"><?= e($errors['full_name']) ?></span><?php endif; ?>
        </div>
        <div class="field<?= isset($errors['email']) ? ' has-err' : '' ?>">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email" required>
          <?php if (isset($errors['email'])): ?><span class="err"><?= e($errors['email']) ?></span><?php endif; ?>
        </div>
        <div class="field<?= isset($errors['phone']) ? ' has-err' : '' ?>">
          <label for="phone">Phone or WhatsApp <span class="muted">(optional)</span></label>
          <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" autocomplete="tel">
          <?php if (isset($errors['phone'])): ?><span class="err"><?= e($errors['phone']) ?></span><?php endif; ?>
        </div>
        <div class="field<?= isset($errors['password']) ? ' has-err' : '' ?>">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required aria-describedby="pw_help">
          <span class="help" id="pw_help">At least 8 characters, with letters and a number.</span>
          <?php if (isset($errors['password'])): ?><span class="err"><?= e($errors['password']) ?></span><?php endif; ?>
        </div>
        <label class="check"><input type="checkbox" name="consent" value="1"<?= !empty($_POST['consent']) ? ' checked' : '' ?>>
          <span>I accept the <a href="<?= e(url('terms.php')) ?>">terms</a> and the <a href="<?= e(url('privacy.php')) ?>">privacy notice</a>, and City Auctions may contact me about my requests.</span></label>
        <?php if (isset($errors['consent'])): ?><span class="err"><?= e($errors['consent']) ?></span><?php endif; ?>
        <button class="btn btn-primary btn-block" type="submit">Create my profile</button>
      </form>
    </div>
  </div>
</div>
<?php page_foot();
