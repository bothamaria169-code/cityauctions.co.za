<?php
declare(strict_types=1);
require __DIR__ . '/_shell.php';

adm_head('Dashboard');

$one = fn (string $sql) => (int) q($sql)->fetchColumn();
$k = [
    'listings'  => $one('SELECT COUNT(*) FROM listings'),
    'published' => $one('SELECT COUNT(*) FROM listings WHERE published = 1'),
    'placeholder' => $one('SELECT COUNT(*) FROM listings WHERE is_placeholder = 1'),
    'enquiries' => $one('SELECT COUNT(*) FROM enquiries'),
    'new'       => $one("SELECT COUNT(*) FROM enquiries WHERE status = 'new'"),
    'offers'    => $one("SELECT COUNT(*) FROM enquiries WHERE kind = 'offer'"),
    'users'     => $one("SELECT COUNT(*) FROM users WHERE role = 'user'"),
    'pending'   => $one("SELECT COUNT(*) FROM users WHERE role = 'user' AND status = 'pending'"),
    'favs'      => $one('SELECT COUNT(*) FROM favourites'),
];
$byCat   = q('SELECT category, COUNT(*) n FROM listings GROUP BY category ORDER BY n DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
$byState = q('SELECT state, COUNT(*) n FROM listings GROUP BY state')->fetchAll(PDO::FETCH_KEY_PAIR);
$byKind  = q('SELECT kind, COUNT(*) n FROM enquiries GROUP BY kind ORDER BY n DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
$byStat  = q('SELECT status, COUNT(*) n FROM enquiries GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$recent  = q('SELECT e.*, l.lot_no FROM enquiries e LEFT JOIN listings l ON l.id = e.listing_id ORDER BY e.created_at DESC LIMIT 6')->fetchAll();
$topSaved = q('SELECT l.lot_no, l.title, COUNT(*) n FROM favourites f JOIN listings l ON l.id = f.listing_id GROUP BY l.id ORDER BY n DESC LIMIT 5')->fetchAll();

function bars(array $data, array $labels): void
{
    $max = max(1, ...array_map('intval', array_values($data ?: [0])));
    echo '<ul class="bar-list">';
    foreach ($data as $key => $n) {
        $label = is_array($labels[$key] ?? null) ? $labels[$key][0] : ($labels[$key] ?? $key);
        echo '<li><span>' . e($label) . '</span><span class="bar"><i style="width:' . (int) round($n / $max * 100) . '%"></i></span><b>' . (int) $n . '</b></li>';
    }
    if (!$data) { echo '<li><span class="muted">Nothing yet</span></li>'; }
    echo '</ul>';
}
?>
<div class="adm-head"><div><p class="eyebrow">Reporting</p><h1>Dashboard</h1></div>
  <a class="btn btn-primary" href="<?= e(url('admin/listing-edit.php')) ?>"><i class="fa-solid fa-plus"></i> New listing</a></div>

<div class="kpis" style="margin-bottom:24px">
  <div class="kpi"><span>Listings</span><b id="kpi-listings"><?= $k['listings'] ?></b><small><?= $k['published'] ?> published · <?= $k['placeholder'] ?> placeholder</small></div>
  <div class="kpi"><span>Enquiries</span><b id="kpi-enquiries"><?= $k['enquiries'] ?></b><small><?= $k['new'] ?> new · <?= $k['offers'] ?> offer requests</small></div>
  <div class="kpi"><span>Users</span><b id="kpi-users"><?= $k['users'] ?></b><small><?= $k['pending'] ?> awaiting approval</small></div>
  <div class="kpi"><span>Saved lots</span><b><?= $k['favs'] ?></b><small>Favourites across all users</small></div>
</div>

<?php if ($k['placeholder'] > 0): ?>
<div class="notice" style="margin-bottom:24px"><i class="fa-solid fa-triangle-exclamation"></i><p><strong><?= $k['placeholder'] ?> placeholder listings are in the catalogue.</strong>Replace them with client-supplied stock before launch. Only load stock, photos and details the client has supplied.</p></div>
<?php endif; ?>

<div class="adm-grid adm-grid-2">
  <div class="card"><h3>Listings by category</h3><?php bars($byCat, CATEGORIES); ?></div>
  <div class="card"><h3>Listings by status</h3><?php bars($byState, STATES); ?></div>
  <div class="card"><h3>Enquiries by type</h3><?php bars($byKind, ENQUIRY_KINDS); ?></div>
  <div class="card"><h3>Enquiries by status</h3><?php bars($byStat, ENQUIRY_STATUSES); ?></div>
</div>

<div class="adm-grid adm-grid-2" style="margin-top:20px">
  <div class="card">
    <h3>Latest enquiries</h3>
    <?php if (!$recent): ?><p class="muted">No enquiries yet.</p><?php else: ?>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Ref</th><th>From</th><th>Type</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($recent as $r): ?>
      <tr><td data-label="Ref" class="num"><a href="<?= e(url('admin/enquiries.php?id=' . $r['id'])) ?>"><?= e($r['ref_code']) ?></a></td>
        <td data-label="From"><?= e($r['full_name']) ?></td><td data-label="Type"><?= e(ENQUIRY_KINDS[$r['kind']] ?? $r['kind']) ?></td>
        <td data-label="Status"><?= e(ENQUIRY_STATUSES[$r['status']]) ?></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
  <div class="card">
    <h3>Most saved lots</h3>
    <?php if (!$topSaved): ?><p class="muted">No lots have been saved yet.</p><?php else: ?>
    <ul class="bar-list"><?php $m = max(1, (int) $topSaved[0]['n']); foreach ($topSaved as $t): ?>
      <li><span><?= e($t['lot_no']) ?></span><span class="bar"><i style="width:<?= (int) round($t['n'] / $m * 100) ?>%"></i></span><b><?= (int) $t['n'] ?></b></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </div>
</div>
<?php
/* Live version: written every minute by the update job on the live server (see docs/SETUP-GUIDE.md, section 10). */
$dep = null;
$depFile = __DIR__ . "/../storage/deploy-status.json";
if (is_file($depFile)) { $dep = json_decode((string) file_get_contents($depFile), true); }
if (is_array($dep) && !empty($dep["commit"])): ?>
<div class="card" id="live-version" style="margin-top:20px">
  <h3>Live version</h3>
  <p style="margin:0 0 6px"><span class="num"><?= e(substr((string) $dep["commit"], 0, 7)) ?></span> · <?= e((string) ($dep["subject"] ?? "")) ?></p>
  <p class="muted" style="margin:0">Saved to GitHub <?= e((string) ($dep["committed"] ?? "")) ?> · last checked <?= e((string) ($dep["checked"] ?? "")) ?> (South African time).
    A push to GitHub goes live here within about a minute.</p>
  <?php if (!empty($dep["error"])): ?>
  <div class="notice" style="margin-top:14px"><i class="fa-solid fa-triangle-exclamation"></i><p><strong>The last update did not go through.</strong><?= e((string) $dep["error"]) ?></p></div>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php adm_foot();
