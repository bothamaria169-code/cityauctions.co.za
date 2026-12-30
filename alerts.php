<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/alerts.php';

$u = current_user();
$done = '';
$errors = [];

/* Links from our emails: switch an alert on or off. */
$confirm = (string) ($_GET['confirm'] ?? '');
$stop    = (string) ($_GET['stop'] ?? '');
if ($confirm !== '' || $stop !== '') {
    $token = $confirm !== '' ? $confirm : $stop;
    $a = preg_match('/^[a-f0-9]{32}$/', $token) ? ($confirm !== '' ? confirm_alert($token) : q('SELECT * FROM alerts WHERE token = ?', [$token])->fetch()) : null;
    if (!$a) {
        $done = 'gone';
    } elseif ($confirm !== '') {
        $done = 'on';
    } else {
        if (!empty($_GET['all'])) {
            q('DELETE FROM alerts WHERE email = ?', [$a['email']]);
            $done = 'off_all';
        } else {
            q('DELETE FROM alerts WHERE id = ?', [$a['id']]);
            $done = 'off';
        }
    }
}

$pick = fn (string $k): string => mb_substr(trim((string) ($_GET[$k] ?? '')), 0, 40);
$old = ['email' => $u['email'] ?? '', 'category' => $pick('category'), 'make' => $pick('make'), 'body_type' => $pick('body_type'),
    'max_price' => preg_replace('/\D/', '', $pick('max_price')), 'year_from' => preg_replace('/\D/', '', $pick('year_from')), 'year_to' => preg_replace('/\D/', '', $pick('year_to'))];

if (is_post()) {
    require_csrf();
    foreach (array_keys($old) as $k) { $old[$k] = post($k); }
    if (too_many_attempts('alert', 5, 15)) {
        $errors['form'] = 'Too many requests from this connection. Please try again in 15 minutes.';
    } else {
        [$errors, $clean] = validate_alert($_POST);
        if (!$errors) {
            note_attempt('alert');
            create_alert($clean);
            $done = 'sent';
        }
    }
}

$makes = q("SELECT DISTINCT make FROM listings WHERE published = 1 AND make IS NOT NULL AND make <> '' ORDER BY make")->fetchAll(PDO::FETCH_COLUMN);
$messages = [
    'sent'    => ['Check your inbox', 'We sent you an email with a link. Press the link to switch your alert on. Nothing is sent until you do. If it does not arrive within a few minutes, look in your spam folder.'],
    'on'      => ['Your alert is on', 'We will email you when a matching lot is listed. Each email lists up to ' . ALERT_LOTS_PER_MAIL . ' lots and never repeats one. Every email has a link to switch the alert off.'],
    'off'     => ['Alert switched off', 'You will get no more emails for that alert.'],
    'off_all' => ['All alerts switched off', 'Every alert for your email address has been removed.'],
    'gone'    => ['This link no longer works', 'The alert has already been switched off, or the link was copied incompletely. You can set a new alert below.'],
];

page_head('Lot alerts', 'Tell City Auctions what you are looking for and get an email when a matching lot is listed. No account needed, and you can switch it off at any time.', ['noindex' => $done !== '']);
page_banner('Lot alerts', 'Be first to know', 'Tell us what you are looking for. We email you when a matching lot is listed. No account needed.');
?>
<section class="section">
  <div class="wrap split">
    <div class="card">
      <?php if ($done !== ''): ?>
        <div class="flash flash-<?= $done === 'gone' ? 'err' : 'ok' ?>" role="status" style="margin:0 0 20px"><strong><?= e($messages[$done][0]) ?>.</strong> <?= e($messages[$done][1]) ?></div>
      <?php endif; ?>
      <?php if (!empty($errors['form'])): ?><div class="flash flash-err" style="margin:0 0 16px" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

      <?php if ($done !== 'sent' && $done !== 'on'): ?>
      <form class="form" method="post" action="<?= e(url('alerts.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="field<?= isset($errors['email']) ? ' has-err' : '' ?>">
          <label for="email">Your email</label>
          <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email" required>
          <?php if (isset($errors['email'])): ?><span class="err"><?= e($errors['email']) ?></span><?php endif; ?>
        </div>
        <p class="help" style="margin:0">Everything below is optional. Leave it all empty to hear about every new lot.</p>
        <div class="form-2">
          <div class="field">
            <label for="category">Category</label>
            <select id="category" name="category">
              <option value="">Any category</option>
              <?php foreach (CATEGORIES as $slug => $c): ?><option value="<?= e($slug) ?>"<?= $old['category'] === $slug ? ' selected' : '' ?>><?= e($c[0]) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="body_type">Body type</label>
            <select id="body_type" name="body_type">
              <option value="">Any body type</option>
              <?php foreach (BODY_TYPES as $slug => $label): ?><option value="<?= e($slug) ?>"<?= $old['body_type'] === $slug ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field<?= isset($errors['make']) ? ' has-err' : '' ?>">
            <label for="make">Make</label>
            <input type="text" id="make" name="make" value="<?= e($old['make']) ?>" maxlength="40" placeholder="e.g. Toyota" list="makeList">
            <datalist id="makeList"><?php foreach ($makes as $m): ?><option value="<?= e($m) ?>"><?php endforeach; ?></datalist>
            <?php if (isset($errors['make'])): ?><span class="err"><?= e($errors['make']) ?></span><?php endif; ?>
          </div>
          <div class="field<?= isset($errors['max_price']) ? ' has-err' : '' ?>">
            <label for="max_price">Guide price up to (rand)</label>
            <input type="text" inputmode="numeric" id="max_price" name="max_price" value="<?= e($old['max_price']) ?>" placeholder="e.g. 150000" maxlength="11">
            <?php if (isset($errors['max_price'])): ?><span class="err"><?= e($errors['max_price']) ?></span><?php endif; ?>
          </div>
          <div class="field<?= isset($errors['year_from']) ? ' has-err' : '' ?>">
            <label for="year_from">Year from</label>
            <input type="text" inputmode="numeric" id="year_from" name="year_from" value="<?= e($old['year_from']) ?>" placeholder="2015" maxlength="4">
            <?php if (isset($errors['year_from'])): ?><span class="err"><?= e($errors['year_from']) ?></span><?php endif; ?>
          </div>
          <div class="field<?= isset($errors['year_to']) ? ' has-err' : '' ?>">
            <label for="year_to">Year to</label>
            <input type="text" inputmode="numeric" id="year_to" name="year_to" value="<?= e($old['year_to']) ?>" placeholder="<?= date('Y') ?>" maxlength="4">
            <?php if (isset($errors['year_to'])): ?><span class="err"><?= e($errors['year_to']) ?></span><?php endif; ?>
          </div>
        </div>
        <label class="check"><input type="checkbox" name="agree" value="1"<?= !empty($_POST['agree']) ? ' checked' : '' ?>>
          <span>City Auctions may email me about matching lots. I have read the <a href="<?= e(url('privacy.php')) ?>">privacy notice</a>.</span></label>
        <?php if (isset($errors['agree'])): ?><span class="err"><?= e($errors['agree']) ?></span><?php endif; ?>
        <button class="btn btn-primary" type="submit"><i class="fa-regular fa-bell"></i> Set my alert</button>
      </form>
      <?php else: ?>
        <a class="btn btn-dark" href="<?= e(url('listings.php')) ?>">Browse the lots</a>
        <a class="btn btn-ghost" href="<?= e(url('alerts.php')) ?>">Set another alert</a>
      <?php endif; ?>
    </div>

    <div>
      <h2>How alerts work</h2>
      <ol class="steps-plain">
        <li><b>You tell us what you want.</b> A category, a make, a price cap, a year range, or nothing at all.</li>
        <li><b>You confirm by email.</b> We send one link. Nothing else is sent until you press it.</li>
        <li><b>We email you when it comes in.</b> Only new lots, never the same lot twice, and never an empty email.</li>
        <li><b>You stop when you like.</b> Every alert email has a link that switches it off.</li>
      </ol>
      <div class="notice" style="margin-top:24px"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
        <p><strong>An alert is not a bid.</strong>It only tells you a lot is listed. No payment is taken on this website. Contact us for payment arrangements.</p></div>
    </div>
  </div>
</section>
<?php page_foot();
