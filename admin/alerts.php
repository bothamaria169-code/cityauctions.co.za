<?php
declare(strict_types=1);
require __DIR__ . '/_shell.php';
require_admin();
require_once __DIR__ . '/../includes/alerts.php';

if (is_post()) {
    require_csrf();
    $row = q('SELECT * FROM alerts WHERE id = ?', [(int) post('id')])->fetch();
    if ($row) {
        q('DELETE FROM alerts WHERE id = ?', [$row['id']]);
        audit('alert_remove', $row['email']);
        flash('The alert for ' . $row['email'] . ' was removed.');
    }
    redirect('admin/alerts.php');
}

$rows = q('SELECT a.*, (SELECT COUNT(*) FROM alert_sent s WHERE s.alert_id = a.id) lots FROM alerts a ORDER BY a.id DESC LIMIT 500')->fetchAll();
$on = count(array_filter($rows, fn ($r) => $r['confirmed_at']));

adm_head('Lot alerts');
?>
<div class="adm-head"><div><p class="eyebrow">Buyers waiting</p><h1>Lot alerts</h1></div></div>

<div class="notice" style="margin-bottom:20px"><i class="fa-solid fa-circle-info"></i><p><strong>What this is.</strong>Visitors who asked to be emailed when a matching lot is listed. Emails go out by themselves when you publish a real (non-placeholder) lot. <b><?= (int) $on ?></b> switched on, <b><?= count($rows) - $on ?></b> waiting for the visitor to confirm.</p></div>

<?php if (!$rows): ?>
  <div class="empty"><h2>No alerts yet</h2><p>When a visitor sets an alert on the public <a href="<?= e(url('alerts.php')) ?>">Lot alerts</a> page, it shows here.</p></div>
<?php else: ?>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Email</th><th>Looking for</th><th>Status</th><th>Set on</th><th>Last email</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td data-label="Email"><?= e($r['email']) ?></td>
      <td data-label="Looking for"><?= e(alert_summary($r)) ?></td>
      <td data-label="Status"><?= $r['confirmed_at'] ? 'On' : 'Not confirmed' ?></td>
      <td data-label="Set on"><?= e(nice_date($r['created_at'])) ?></td>
      <td data-label="Last email"><?= $r['last_sent_at'] ? e(nice_date($r['last_sent_at'])) : 'None yet' ?></td>
      <td><form method="post" class="inline-form" onsubmit="return confirm('Remove this alert?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <button class="btn btn-ghost btn-sm" type="submit">Remove</button></form></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php adm_foot();
