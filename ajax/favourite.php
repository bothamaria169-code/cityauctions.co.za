<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function out(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if (!is_post()) { out(['ok' => false, 'error' => 'POST only'], 405); }
if (!csrf_ok()) { out(['ok' => false, 'error' => 'Your session expired. Refresh the page and try again.'], 419); }
$u = current_user();
if (!$u) { out(['ok' => false, 'error' => 'Please sign in to save lots.'], 401); }

$id = (int) ($_POST['listing_id'] ?? 0);
if (!q('SELECT 1 FROM listings WHERE id = ? AND published = 1', [$id])->fetchColumn()) {
    out(['ok' => false, 'error' => 'This lot is no longer listed.'], 404);
}

$has = (bool) q('SELECT 1 FROM favourites WHERE user_id = ? AND listing_id = ?', [$u['id'], $id])->fetchColumn();
if ($has) {
    q('DELETE FROM favourites WHERE user_id = ? AND listing_id = ?', [$u['id'], $id]);
} else {
    q('INSERT INTO favourites (user_id, listing_id) VALUES (?, ?)', [$u['id'], $id]);
}
out(['ok' => true, 'saved' => !$has]);
