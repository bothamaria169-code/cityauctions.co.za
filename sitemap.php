<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach (['', 'listings.php', 'how-it-works.php', 'fees.php', 'rules.php', 'about.php', 'contact.php', 'terms.php', 'privacy.php', 'alerts.php'] as $p) {
    echo '  <url><loc>' . e(abs_url($p)) . '</loc></url>' . "\n";
}
foreach (q('SELECT slug, updated_at FROM listings WHERE published = 1 AND is_placeholder = 0') as $r) {
    echo '  <url><loc>' . e(abs_url('lot.php?s=' . rawurlencode($r['slug']))) . '</loc><lastmod>' . date('Y-m-d', strtotime($r['updated_at'])) . '</lastmod></url>' . "\n";
}
echo '</urlset>';
