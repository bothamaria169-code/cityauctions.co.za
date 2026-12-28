<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/enquiries.php';

$u = current_user();
$allowed = ['contact', 'registration', 'cash_deal', 'invoice'];
$kind = in_array((string) ($_GET['kind'] ?? ''), $allowed, true) ? (string) $_GET['kind'] : 'contact';
$errors = [];
$old = ['full_name' => $u['full_name'] ?? '', 'email' => $u['email'] ?? '', 'phone' => $u['phone'] ?? '', 'message' => ''];

if (is_post()) {
    require_csrf();
    $kind = in_array(post('kind'), $allowed, true) ? post('kind') : 'contact';
    if (too_many_attempts('enquiry', 8, 15)) {
        $errors['form'] = 'Too many requests from this connection. Please try again in 15 minutes.';
    } else {
        $in = $_POST;
        $in['kind'] = $kind;
        [$errors, $clean] = validate_enquiry($in, $u, null);
        if (!$errors) {
            note_attempt('enquiry');
            $ref = save_enquiry($clean, $u, null);
            flash('Thank you. Your request ' . $ref . ' is with our team. We will reply by phone or email.');
            redirect('contact.php');
        }
    }
    $old = ['full_name' => post('full_name'), 'email' => post('email'), 'phone' => post('phone'), 'message' => post('message')];
}

$intro = [
    'contact'      => ['Contact us', 'Ask anything. A person reads every message.'],
    'registration' => ['Ask about registering', 'Tell us which auction or lot you are interested in and we will explain the registration deposit for it.'],
    'cash_deal'    => ['Request a cash deal', 'Tell us the lot number and the figure you have in mind. We will confirm the next step in writing.'],
    'invoice'      => ['Request an invoice', 'Give us the lot number or your reference code. We will send an invoice and explain how payment is arranged.'],
][$kind];

page_head($intro[0], 'Contact City Auctions with a question, a cash deal request or an invoice request. No payments are taken on this website.');
page_banner('Get in touch', $intro[0], $intro[1]);
?>
<section class="section">
  <div class="wrap split">
    <div class="card">
      <?php if (!empty($errors['form'])): ?><div class="flash flash-err" style="margin:0 0 16px" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
      <form class="form" method="post" action="<?= e(url('contact.php?kind=' . $kind)) ?>" novalidate>
        <?= csrf_field() ?>
        <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="field">
          <label for="kind">What is this about?</label>
          <select id="kind" name="kind">
            <?php foreach ($allowed as $k): ?><option value="<?= e($k) ?>"<?= $kind === $k ? ' selected' : '' ?>><?= e(ENQUIRY_KINDS[$k]) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-2">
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
        </div>
        <div class="field<?= isset($errors['phone']) ? ' has-err' : '' ?>">
          <label for="phone">Phone or WhatsApp</label>
          <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" autocomplete="tel" placeholder="082 000 0000">
          <?php if (isset($errors['phone'])): ?><span class="err"><?= e($errors['phone']) ?></span><?php endif; ?>
        </div>
        <div class="field<?= isset($errors['message']) ? ' has-err' : '' ?>">
          <label for="message">Your message</label>
          <textarea id="message" name="message" maxlength="2000" required placeholder="Include the lot number if you have one."><?= e($old['message']) ?></textarea>
          <?php if (isset($errors['message'])): ?><span class="err"><?= e($errors['message']) ?></span><?php endif; ?>
        </div>
        <label class="check"><input type="checkbox" name="agree" value="1"<?= !empty($_POST['agree']) ? ' checked' : '' ?>>
          <span>City Auctions may contact me about this request. I have read the <a href="<?= e(url('privacy.php')) ?>">privacy notice</a>.</span></label>
        <?php if (isset($errors['agree'])): ?><span class="err"><?= e($errors['agree']) ?></span><?php endif; ?>
        <button class="btn btn-primary" type="submit">Send message</button>
      </form>
    </div>
    <aside>
      <div class="card" style="margin-bottom:16px">
        <h3>Our details</h3>
        <dl class="spec" style="grid-template-columns:1fr">
          <div><dt>Phone</dt><dd><?= e(contact('contact_phone') ?: 'To be confirmed') ?></dd></div>
          <div><dt>WhatsApp</dt><dd><?= e(contact('contact_whatsapp') ?: 'To be confirmed') ?></dd></div>
          <div><dt>Email</dt><dd><?= e(contact('contact_email') ?: 'To be confirmed') ?></dd></div>
          <div><dt>Address</dt><dd><?= e(contact('contact_address') ?: 'To be confirmed') ?></dd></div>
        </dl>
      </div>
      <div class="notice"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
        <p><strong>Payments</strong>We never take payment through this website and never publish bank details here. Contact us for payment arrangements and we will send an invoice.</p></div>
    </aside>
  </div>
</section>
<?php page_foot();
