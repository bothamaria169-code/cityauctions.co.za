<?php
declare(strict_types=1);
require __DIR__ . '/_shell.php';
require_once __DIR__ . '/../includes/mailer.php';
$me = require_admin();

if (is_post()) {
    require_csrf();
    $id = (int) post('id');
    $status = post('status');
    $row = q('SELECT * FROM users WHERE id = ?', [$id])->fetch();
    if ($row && isset(USER_STATUSES[$status]) && (int) $row['id'] !== (int) $me['id'] && $row['role'] !== 'admin') {
        q('UPDATE users SET status = ? WHERE id = ?', [$status, $id]);
        audit('user_' . $status, $row['email']);
        if ($status === 'approved' && $row['status'] !== 'approved') {
            send_mail($row['email'], 'Your City Auctions profile is approved', '<p>Hello ' . e($row['full_name']) . ',</p><p>Your profile has been approved. You can now request pre-auction offers on lots that are open for offers.</p><p>City Auctions never takes payment through its website. Contact us for payment arrangements.</p>');
        }
        flash($row['full_name'] . ' is now: ' . USER_STATUSES[$status] . '.');
    } else {
        flash('That user could not be changed.', 'err');
    }
    redirect('admin/users.php' . page_qs([]));
}

$show = (string) ($_GET['show'] ?? 'all');
$kw = trim((string) ($_GET['q'] ?? ''));
$where = ['1=1']; $args = [];
if (isset(USER_STATUSES[$show])) { $where[] = 'u.status = ?'; $args[] = $show; }
if ($kw !== '') { $where[] = '(u.full_name LIKE ? OR u.email LIKE ?)'; $args[] = "%$kw%"; $args[] = "%$kw%"; }
$rows = q('SELECT u.*, (SELECT COUNT(*) FROM enquiries e WHERE e.user_id = u.id) enq, (SELECT COUNT(*) FROM favourites f WHERE f.user_id = u.id) favs
           FROM users u WHERE ' . implode(' AND ', $where) . ' ORDER BY u.created_at DESC, u.id DESC LIMIT 300', $args)->fetchAll();
$tone = ['pending' => 'tone-hold', 'approved' => 'tone-go', 'suspended' => 'tone-stop'];

adm_head('Users');
?>
<div class="adm-head"><div><p class="eyebrow">Buyers</p><h1>Users</h1></div></div>

<div class="filter-row">
  <?php foreach (['all' => 'All'] + USER_STATUSES as $k => $label): ?>
    <a href="<?= e(url('admin/users.php?show=' . $k)) ?>"<?= $show === $k ? ' class="is-on"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
  <form method="get" class="inline-form" style="margin-left:auto"><input type="hidden" name="show" value="<?= e($show) ?>">
    <label class="skip" for="q">Search</label><input type="search" id="q" name="q" value="<?= e($kw) ?>" placeholder="Search name or email" style="width:220px">
    <button class="btn btn-dark btn-sm" type="submit">Search</button></form>
</div>

<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Sign-in</th><th>Joined</th><th>Activity</th><th>Status</th><th>Change</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td data-label="Name"><b><?= e($r['full_name']) ?></b><?= $r['role'] === 'admin' ? ' <span class="pill tone-brand">Admin</span>' : '' ?></td>
      <td data-label="Email"><?= e($r['email']) ?></td>
      <td data-label="Phone"><?= e($r['phone'] ?: '—') ?></td>
      <td data-label="Sign-in"><?= $r['google_id'] ? 'Google' : 'Email' ?><?= $r['google_id'] && $r['pass_hash'] ? ' + email' : '' ?></td>
      <td data-label="Joined"><?= e(nice_date($r['created_at'])) ?></td>
      <td data-label="Activity" class="num"><?= (int) $r['enq'] ?> req · <?= (int) $r['favs'] ?> saved</td>
      <td data-label="Status"><span class="pill <?= e($tone[$r['status']]) ?>"><?= e(USER_STATUSES[$r['status']]) ?></span></td>
      <td data-label="Change">
        <?php if ($r['role'] === 'admin'): ?>—<?php else: ?>
        <div class="inline-form">
          <?php foreach (['approved' => ['Approve', 'btn-primary'], 'pending' => ['Set pending', 'btn-ghost'], 'suspended' => ['Suspend', 'btn-danger']] as $st => [$label, $cls]): if ($st === $r['status']) { continue; } ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="status" value="<?= e($st) ?>">
              <button class="btn <?= e($cls) ?> btn-sm" type="submit" aria-label="<?= e($label . ' ' . $r['full_name']) ?>"><?= e($label) ?></button></form>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8">No users match.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php adm_foot();
