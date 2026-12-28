<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$u = require_login();
$errors = [];

if (is_post()) {
    require_csrf();
    $action = post('action');
    if ($action === 'details') {
        $name = post('full_name');
        $phone = post('phone');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) { $errors['full_name'] = 'Enter your name and surname.'; }
        if ($phone !== '' && !preg_match('/^\+?[0-9 ()\-]{9,20}$/', $phone)) { $errors['phone'] = 'Enter a phone number with digits only.'; }
        if (!$errors) {
            q('UPDATE users SET full_name = ?, phone = ? WHERE id = ?', [$name, $phone !== '' ? $phone : null, $u['id']]);
            flash('Your details are saved.');
            redirect('profile.php');
        }
    } elseif ($action === 'export') {
        $data = [
            'profile' => array_intersect_key($u, array_flip(['full_name', 'email', 'phone', 'status', 'created_at', 'consent_at'])),
            'requests' => q('SELECT ref_code, kind, offer_amount, message, status, created_at FROM enquiries WHERE user_id = ?', [$u['id']])->fetchAll(),
            'saved_lots' => q('SELECT l.lot_no, l.title, f.created_at FROM favourites f JOIN listings l ON l.id = f.listing_id WHERE f.user_id = ?', [$u['id']])->fetchAll(),
        ];
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="city-auctions-my-data.json"');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    } elseif ($action === 'delete' && $u['role'] !== 'admin') {
        if (post('confirm') === 'DELETE') {
            q('DELETE FROM users WHERE id = ?', [$u['id']]);
            $_SESSION = [];
            flash('Your profile and saved lots have been deleted.', 'info');
            redirect('index.php');
        }
        flash('Type DELETE in capital letters to remove your profile.', 'err');
        redirect('profile.php#account');
    }
}

$favs = q('SELECT l.* FROM favourites f JOIN listings l ON l.id = f.listing_id WHERE f.user_id = ? AND l.published = 1 ORDER BY f.created_at DESC', [$u['id']])->fetchAll();
$reqs = q('SELECT e.*, l.lot_no, l.title, l.slug FROM enquiries e LEFT JOIN listings l ON l.id = e.listing_id WHERE e.user_id = ? ORDER BY e.created_at DESC', [$u['id']])->fetchAll();
$tones = ['new' => 'tone-brand', 'in_review' => 'tone-hold', 'answered' => 'tone-go', 'closed' => 'tone-wait'];
$statusTone = ['pending' => 'tone-hold', 'approved' => 'tone-go', 'suspended' => 'tone-stop'][$u['status']];

page_head('My profile', 'Your saved lots and requests.', ['noindex' => true]);
page_banner('My profile', 'Hello, ' . explode(' ', $u['full_name'])[0], 'Your saved lots and every request you have sent.');
?>
<section class="section-tight">
  <div class="wrap">
    <div class="kpis">
      <div class="kpi"><span>Profile status</span><b style="font-size:1.7rem;margin-top:8px"><span class="pill <?= e($statusTone) ?>" id="profileStatus"><?= e(USER_STATUSES[$u['status']]) ?></span></b>
        <small><?= $u['status'] === 'approved' ? 'You can request pre-auction offers.' : 'You can browse, save and ask questions. Offers open once approved.' ?></small></div>
      <div class="kpi"><span>Saved lots</span><b><?= count($favs) ?></b></div>
      <div class="kpi"><span>Requests sent</span><b><?= count($reqs) ?></b></div>
      <div class="kpi"><span>Member since</span><b style="font-size:1.9rem;margin-top:8px"><?= e(nice_date($u['created_at'])) ?></b></div>
    </div>
  </div>
</section>

<section class="section-tight" id="favourites">
  <div class="wrap">
    <div class="sec-head"><div><p class="eyebrow">Watching</p><h2>My saved lots</h2></div><a class="btn btn-ghost" href="<?= e(url('listings.php')) ?>">Find more lots</a></div>
    <?php if (!$favs): ?>
      <div class="empty"><h3>Nothing saved yet</h3><p>Tap <b>Save</b> on any lot and it will appear here.</p><a class="btn btn-dark" href="<?= e(url('listings.php')) ?>">Browse the lots</a></div>
    <?php else: ?>
      <div class="lots" data-fav-list><?php foreach ($favs as $l) { lot_card($l, true); } ?></div>
    <?php endif; ?>
  </div>
</section>

<section class="section-tight" id="requests">
  <div class="wrap">
    <div class="sec-head"><div><p class="eyebrow">Sent to our office</p><h2>My requests</h2></div></div>
    <?php if (!$reqs): ?>
      <div class="empty"><h3>No requests yet</h3><p>Questions and offer requests you send will be listed here with their status.</p></div>
    <?php else: ?>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Reference</th><th>Type</th><th>Lot</th><th>Offer</th><th>Sent</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($reqs as $r): ?>
          <tr>
            <td data-label="Reference" class="num"><?= e($r['ref_code']) ?></td>
            <td data-label="Type"><?= e(ENQUIRY_KINDS[$r['kind']] ?? $r['kind']) ?></td>
            <td data-label="Lot"><?php if ($r['slug']): ?><a href="<?= e(url('lot.php?s=' . rawurlencode($r['slug']))) ?>"><?= e($r['lot_no'] . ' ' . $r['title']) ?></a><?php else: ?>—<?php endif; ?></td>
            <td data-label="Offer" class="num"><?= $r['offer_amount'] !== null ? e(rand_amount((int) $r['offer_amount'])) : '—' ?></td>
            <td data-label="Sent"><?= e(nice_date($r['created_at'], 'j M Y H:i')) ?></td>
            <td data-label="Status"><span class="pill <?= e($tones[$r['status']]) ?>"><?= e(ENQUIRY_STATUSES[$r['status']]) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>
</section>

<section class="section" id="account">
  <div class="wrap split split-even">
    <div class="card">
      <h3>My details</h3>
      <form class="form" method="post" action="<?= e(url('profile.php')) ?>#account" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="details">
        <div class="field<?= isset($errors['full_name']) ? ' has-err' : '' ?>"><label for="full_name">Name and surname</label>
          <input type="text" id="full_name" name="full_name" value="<?= e(is_post() ? post('full_name') : $u['full_name']) ?>" autocomplete="name" required>
          <?php if (isset($errors['full_name'])): ?><span class="err"><?= e($errors['full_name']) ?></span><?php endif; ?></div>
        <div class="field"><label for="pemail">Email</label><input type="email" id="pemail" value="<?= e($u['email']) ?>" disabled></div>
        <div class="field<?= isset($errors['phone']) ? ' has-err' : '' ?>"><label for="phone">Phone or WhatsApp</label>
          <input type="tel" id="phone" name="phone" value="<?= e(is_post() ? post('phone') : (string) $u['phone']) ?>" autocomplete="tel">
          <?php if (isset($errors['phone'])): ?><span class="err"><?= e($errors['phone']) ?></span><?php endif; ?></div>
        <button class="btn btn-primary" type="submit">Save details</button>
      </form>
    </div>
    <div class="card">
      <h3>My information</h3>
      <p>You can download everything we hold about your profile, or delete your profile and saved lots.</p>
      <form method="post" style="margin-bottom:24px"><?= csrf_field() ?><input type="hidden" name="action" value="export">
        <button class="btn btn-ghost" type="submit"><i class="fa-solid fa-download"></i> Download my data</button></form>
      <?php if ($u['role'] !== 'admin'): ?>
      <form class="form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete">
        <div class="field"><label for="confirm">Type DELETE to remove your profile</label><input type="text" id="confirm" name="confirm" autocomplete="off"></div>
        <button class="btn btn-danger" type="submit">Delete my profile</button></form>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php page_foot();
