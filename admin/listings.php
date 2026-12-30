<?php
declare(strict_types=1);
require __DIR__ . '/_shell.php';
require_admin();
require_once __DIR__ . '/../includes/alerts.php';

if (is_post()) {
    require_csrf();
    $id = (int) post('id');
    $row = q('SELECT * FROM listings WHERE id = ?', [$id])->fetch();
    if ($row) {
        $action = post('action');
        if ($action === 'toggle') {
            q('UPDATE listings SET published = ? WHERE id = ?', [$row['published'] ? 0 : 1, $id]);
            audit($row['published'] ? 'listing_unpublish' : 'listing_publish', $row['lot_no']);
            flash($row['lot_no'] . ($row['published'] ? ' is now hidden from the site.' : ' is now live on the site.'));
            if (!$row['published'] && !$row['is_placeholder']) {
                $mailed = send_lot_alerts();
                if ($mailed) { audit('alerts_sent', $row['lot_no'] . ': ' . $mailed . ' email(s)'); }
            }
        } elseif ($action === 'delete') {
            if ($row['image'] && is_file(__DIR__ . '/../uploads/' . $row['image'])) { @unlink(__DIR__ . '/../uploads/' . $row['image']); }
            foreach (q('SELECT file FROM listing_photos WHERE listing_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN) as $file) { @unlink(__DIR__ . '/../uploads/' . $file); }
            q('DELETE FROM listings WHERE id = ?', [$id]);
            audit('listing_delete', $row['lot_no']);
            flash($row['lot_no'] . ' was deleted.');
        }
    }
    redirect('admin/listings.php' . page_qs([]));
}

$show = (string) ($_GET['show'] ?? 'all');
$kw = trim((string) ($_GET['q'] ?? ''));
$where = ['1=1']; $args = [];
if ($show === 'live') { $where[] = 'published = 1'; }
if ($show === 'hidden') { $where[] = 'published = 0'; }
if ($show === 'placeholder') { $where[] = 'is_placeholder = 1'; }
if ($kw !== '') { $where[] = '(title LIKE ? OR lot_no LIKE ?)'; $args[] = "%$kw%"; $args[] = "%$kw%"; }
$rows = q('SELECT l.*, (SELECT COUNT(*) FROM enquiries e WHERE e.listing_id = l.id) enq FROM listings l WHERE ' . implode(' AND ', $where) . ' ORDER BY l.id DESC', $args)->fetchAll();

adm_head('Listings');
?>
<div class="adm-head"><div><p class="eyebrow">Catalogue</p><h1>Listings</h1></div>
  <a class="btn btn-primary" href="<?= e(url('admin/listing-edit.php')) ?>"><i class="fa-solid fa-plus"></i> New listing</a></div>

<div class="filter-row">
  <?php foreach (['all' => 'All', 'live' => 'Published', 'hidden' => 'Unpublished', 'placeholder' => 'Placeholder'] as $k => $label): ?>
    <a href="<?= e(url('admin/listings.php?show=' . $k)) ?>"<?= $show === $k ? ' class="is-on"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
  <form method="get" class="inline-form" style="margin-left:auto"><input type="hidden" name="show" value="<?= e($show) ?>">
    <label class="skip" for="q">Search</label><input type="search" id="q" name="q" value="<?= e($kw) ?>" placeholder="Search title or lot" style="width:220px">
    <button class="btn btn-dark btn-sm" type="submit">Search</button></form>
</div>

<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Lot</th><th>Title</th><th>Category</th><th>Status</th><th>On site</th><th>Enquiries</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td data-label="Lot" class="num"><?= e($r['lot_no']) ?></td>
      <td data-label="Title"><a href="<?= e(url('admin/listing-edit.php?id=' . $r['id'])) ?>"><?= e($r['title']) ?></a><?= $r['is_placeholder'] ? ' <span class="pill tone-hold">Placeholder</span>' : '' ?></td>
      <td data-label="Category"><?= e(CATEGORIES[$r['category']][0] ?? $r['category']) ?></td>
      <td data-label="Status"><?= e(STATES[$r['state']][0]) ?></td>
      <td data-label="On site"><span class="pill <?= $r['published'] ? 'tone-go' : 'tone-wait' ?>"><?= $r['published'] ? 'Published' : 'Unpublished' ?></span></td>
      <td data-label="Enquiries" class="num"><?= (int) $r['enq'] ?></td>
      <td data-label="Actions">
        <div class="inline-form">
          <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/listing-edit.php?id=' . $r['id'])) ?>">Edit</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="toggle">
            <button class="btn btn-dark btn-sm" type="submit"><?= $r['published'] ? 'Unpublish' : 'Publish' ?></button></form>
          <form method="post" onsubmit="return confirm('Delete <?= e($r['lot_no']) ?> for good?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="delete">
            <button class="btn btn-danger btn-sm" type="submit" aria-label="Delete <?= e($r['lot_no']) ?>"><i class="fa-solid fa-trash"></i></button></form>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7">No listings match.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php adm_foot();
