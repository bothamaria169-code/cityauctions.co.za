<?php
declare(strict_types=1);
require __DIR__ . '/_shell.php';
require_admin();

if (is_post()) {
    require_csrf();
    $id = (int) post('id');
    $status = post('status');
    $row = q('SELECT * FROM enquiries WHERE id = ?', [$id])->fetch();
    if ($row && isset(ENQUIRY_STATUSES[$status])) {
        q('UPDATE enquiries SET status = ?, admin_note = ? WHERE id = ?', [$status, mb_substr(post('admin_note'), 0, 2000) ?: null, $id]);
        audit('enquiry_' . $status, $row['ref_code']);
        flash($row['ref_code'] . ' is now: ' . ENQUIRY_STATUSES[$status] . '.');
        redirect('admin/enquiries.php?id=' . $id);
    }
    flash('That enquiry could not be updated.', 'err');
    redirect('admin/enquiries.php');
}

$tones = ['new' => 'tone-brand', 'in_review' => 'tone-hold', 'answered' => 'tone-go', 'closed' => 'tone-wait'];
$id = (int) ($_GET['id'] ?? 0);

if ($id) {
    $r = q('SELECT e.*, l.lot_no, l.title, l.slug, u.status AS user_status FROM enquiries e LEFT JOIN listings l ON l.id = e.listing_id LEFT JOIN users u ON u.id = e.user_id WHERE e.id = ?', [$id])->fetch();
    if (!$r) { flash('That enquiry no longer exists.', 'err'); redirect('admin/enquiries.php'); }
    adm_head('Enquiry ' . $r['ref_code']);
    ?>
    <div class="adm-head"><div><p class="eyebrow"><a href="<?= e(url('admin/enquiries.php')) ?>">Enquiries</a> /</p><h1><?= e($r['ref_code']) ?></h1></div>
      <span class="pill <?= e($tones[$r['status']]) ?>" id="enqStatus"><?= e(ENQUIRY_STATUSES[$r['status']]) ?></span></div>
    <div class="adm-grid adm-grid-2">
      <div class="card">
        <h3><?= e(ENQUIRY_KINDS[$r['kind']] ?? $r['kind']) ?></h3>
        <dl class="spec" style="margin-bottom:16px">
          <div><dt>From</dt><dd><?= e($r['full_name']) ?></dd></div>
          <div><dt>Profile</dt><dd><?= $r['user_id'] ? e(USER_STATUSES[$r['user_status']] ?? 'Registered') : 'Not registered' ?></dd></div>
          <div><dt>Email</dt><dd><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></dd></div>
          <div><dt>Phone</dt><dd><?= e($r['phone'] ?: '—') ?></dd></div>
          <div><dt>Lot</dt><dd><?php if ($r['slug']): ?><a href="<?= e(url('lot.php?s=' . rawurlencode($r['slug']))) ?>" target="_blank" rel="noopener"><?= e($r['lot_no'] . ' ' . $r['title']) ?></a><?php else: ?>—<?php endif; ?></dd></div>
          <div><dt>Offer amount</dt><dd><?= $r['offer_amount'] !== null ? e(rand_amount((int) $r['offer_amount'])) : '—' ?></dd></div>
          <div><dt>Received</dt><dd><?= e(nice_date($r['created_at'], 'j M Y H:i')) ?></dd></div>
          <div><dt>Last change</dt><dd><?= e(nice_date($r['updated_at'], 'j M Y H:i')) ?></dd></div>
        </dl>
        <p class="label">Message</p>
        <p><?= nl2br(e($r['message'])) ?></p>
      </div>
      <div class="card">
        <h3>Review</h3>
        <form class="form" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <div class="field"><label for="status">Status</label><select id="status" name="status">
            <?php foreach (ENQUIRY_STATUSES as $k => $label): ?><option value="<?= e($k) ?>"<?= $r['status'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="admin_note">Internal note</label><textarea id="admin_note" name="admin_note" maxlength="2000" placeholder="Who called, what was agreed. The customer does not see this."><?= e((string) $r['admin_note']) ?></textarea></div>
          <button class="btn btn-primary" type="submit">Save review</button>
        </form>
        <p class="muted" style="margin:16px 0 0;font-size:.88rem">Reply to the customer by phone or email. If a payment is needed, send an invoice from the office. Never send bank details any other way.</p>
      </div>
    </div>
    <?php
    adm_foot();
    exit;
}

$show = (string) ($_GET['show'] ?? 'all');
$kind = (string) ($_GET['kind'] ?? '');
$where = ['1=1']; $args = [];
if (isset(ENQUIRY_STATUSES[$show])) { $where[] = 'e.status = ?'; $args[] = $show; }
if (isset(ENQUIRY_KINDS[$kind])) { $where[] = 'e.kind = ?'; $args[] = $kind; }
$rows = q('SELECT e.*, l.lot_no FROM enquiries e LEFT JOIN listings l ON l.id = e.listing_id WHERE ' . implode(' AND ', $where) . ' ORDER BY e.created_at DESC, e.id DESC LIMIT 300', $args)->fetchAll();

adm_head('Enquiries');
?>
<div class="adm-head"><div><p class="eyebrow">Inbox</p><h1>Enquiries &amp; offers</h1></div></div>
<div class="filter-row">
  <?php foreach (['all' => 'All'] + ENQUIRY_STATUSES as $k => $label): ?>
    <a href="<?= e(url('admin/enquiries.php' . page_qs(['show' => $k, 'id' => null]))) ?>"<?= $show === $k ? ' class="is-on"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
  <form method="get" class="inline-form" style="margin-left:auto"><input type="hidden" name="show" value="<?= e($show) ?>">
    <label class="skip" for="kind">Type</label><select id="kind" name="kind" onchange="this.form.submit()"><option value="">All types</option>
      <?php foreach (ENQUIRY_KINDS as $k => $label): ?><option value="<?= e($k) ?>"<?= $kind === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></form>
</div>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Ref</th><th>Type</th><th>From</th><th>Lot</th><th>Offer</th><th>Received</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td data-label="Ref" class="num"><?= e($r['ref_code']) ?></td>
      <td data-label="Type"><?= e(ENQUIRY_KINDS[$r['kind']] ?? $r['kind']) ?></td>
      <td data-label="From"><b><?= e($r['full_name']) ?></b><br><span class="muted"><?= e($r['email']) ?></span></td>
      <td data-label="Lot" class="num"><?= e($r['lot_no'] ?: '—') ?></td>
      <td data-label="Offer" class="num"><?= $r['offer_amount'] !== null ? e(rand_amount((int) $r['offer_amount'])) : '—' ?></td>
      <td data-label="Received"><?= e(nice_date($r['created_at'], 'j M H:i')) ?></td>
      <td data-label="Status"><span class="pill <?= e($tones[$r['status']]) ?>"><?= e(ENQUIRY_STATUSES[$r['status']]) ?></span></td>
      <td data-label="Open"><a class="btn btn-dark btn-sm" href="<?= e(url('admin/enquiries.php?id=' . $r['id'])) ?>">Review</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8">No enquiries match.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php adm_foot();
