<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$category = (string) ($_GET['category'] ?? '');
$state    = (string) ($_GET['status'] ?? '');
$keyword  = trim((string) ($_GET['q'] ?? ''));
$make     = mb_substr(trim((string) ($_GET['make'] ?? '')), 0, 40);
$body     = (string) ($_GET['body'] ?? '');
$sort     = (string) ($_GET['sort'] ?? 'new');
$page     = max(1, (int) ($_GET['page'] ?? 1));
$digits   = fn (string $k): string => (string) preg_replace('/\D/', '', (string) ($_GET[$k] ?? ''));
$yearFrom = (int) substr($digits('year_from'), 0, 4);
$yearTo   = (int) substr($digits('year_to'), 0, 4);
$priceMax = (int) substr($digits('price_max'), 0, 9);

if (!isset(CATEGORIES[$category])) { $category = ''; }
if (!isset(STATES[$state])) { $state = ''; }
if (!isset(BODY_TYPES[$body])) { $body = ''; }
$keyword = mb_substr($keyword, 0, 60);

// Options with a count next to each, counted over everything that is published.
$count = fn (string $col): array => q("SELECT $col, COUNT(*) FROM listings WHERE published = 1 AND $col IS NOT NULL AND $col <> '' GROUP BY $col ORDER BY $col")->fetchAll(PDO::FETCH_KEY_PAIR);
$catCounts  = $count('category');
$makeCounts = $count('make');
$bodyCounts = $count('body_type');
if ($make !== '') {
    $known = array_filter(array_keys($makeCounts), fn ($m) => strcasecmp((string) $m, $make) === 0);
    $make = $known ? (string) reset($known) : '';
}

// Everything except the status, so the status tabs can show how many lots each one holds.
$where = ['published = 1'];
$args  = [];
if ($category !== '') { $where[] = 'category = ?';  $args[] = $category; }
if ($make !== '')     { $where[] = 'make = ?';      $args[] = $make; }
if ($body !== '')     { $where[] = 'body_type = ?'; $args[] = $body; }
if ($yearFrom > 0)    { $where[] = 'model_year >= ?'; $args[] = $yearFrom; }
if ($yearTo > 0)      { $where[] = 'model_year <= ?'; $args[] = $yearTo; }
if ($priceMax > 0)    { $where[] = 'guide_price IS NOT NULL AND guide_price <= ?'; $args[] = $priceMax; }
if ($keyword !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword) . '%';
    $where[] = '(title LIKE ? OR lot_no LIKE ? OR make LIKE ? OR summary LIKE ? OR description LIKE ? OR location LIKE ?)';
    array_push($args, $like, $like, $like, $like, $like, $like);
}
$stateCounts = q('SELECT state, COUNT(*) FROM listings WHERE ' . implode(' AND ', $where) . ' GROUP BY state', $args)->fetchAll(PDO::FETCH_KEY_PAIR);
if ($state !== '') { $where[] = 'state = ?'; $args[] = $state; }

$orders = [
    'new'      => ['Newest first', 'created_at DESC, id DESC'],
    'lot'      => ['Lot number', 'lot_no ASC'],
    'sale'     => ['Sale date, soonest', 'sale_date IS NULL, sale_date ASC, id DESC'],
    'price_lo' => ['Guide price, lowest', 'guide_price IS NULL, guide_price ASC, id DESC'],
    'price_hi' => ['Guide price, highest', 'guide_price IS NULL, guide_price DESC, id DESC'],
    'year'     => ['Year, newest', 'model_year IS NULL, model_year DESC, id DESC'],
    'km'       => ['Mileage, lowest', 'mileage_km IS NULL, mileage_km ASC, id DESC'],
];
if (!isset($orders[$sort])) { $sort = 'new'; }
$order = $orders[$sort][1];
$w = implode(' AND ', $where);

$total = (int) q("SELECT COUNT(*) FROM listings WHERE $w", $args)->fetchColumn();
$pages = max(1, (int) ceil($total / PER_PAGE));
$page  = min($page, $pages);
$rows  = q("SELECT * FROM listings WHERE $w ORDER BY $order LIMIT " . PER_PAGE . ' OFFSET ' . (($page - 1) * PER_PAGE), $args)->fetchAll();
$favs  = my_favourite_ids();
$filtered = $category !== '' || $state !== '' || $keyword !== '' || $make !== '' || $body !== '' || $yearFrom || $yearTo || $priceMax;
$alertQs = http_build_query(array_filter(['category' => $category, 'make' => $make, 'body_type' => $body, 'max_price' => $priceMax ?: '', 'year_from' => $yearFrom ?: '', 'year_to' => $yearTo ?: '']));
$n = fn (array $counts, string $k): string => ' (' . (int) ($counts[$k] ?? 0) . ')';

$title = $category !== '' ? CATEGORIES[$category][0] . ' lots' : 'All lots';
page_head($title, 'Browse City Auctions lots. Filter by category, make, body type, year, guide price and status, or search by keyword, then save the ones you want to watch.');
page_banner('The floor', $title, 'Filter, search and save. Open a lot to ask a question, book a viewing or request a pre-auction offer.');
?>
<section class="section-tight">
  <div class="wrap browse">
    <details class="filters" id="filters" open>
      <summary><span><i class="fa-solid fa-sliders"></i> Filter lots</span></summary>
      <form class="form" method="get" action="<?= e(url('listings.php')) ?>">
        <?php if ($state !== ''): ?><input type="hidden" name="status" value="<?= e($state) ?>"><?php endif; ?>
        <div class="field">
          <label for="q">Keyword</label>
          <input type="search" id="q" name="q" value="<?= e($keyword) ?>" placeholder="e.g. bakkie, CA-1003" maxlength="60">
        </div>
        <div class="field">
          <label for="category">Category</label>
          <select id="category" name="category">
            <option value="">All categories</option>
            <?php foreach (CATEGORIES as $slug => $c): ?>
              <option value="<?= e($slug) ?>"<?= $category === $slug ? ' selected' : '' ?>><?= e($c[0] . $n($catCounts, $slug)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if ($makeCounts): ?>
        <div class="field">
          <label for="make">Make</label>
          <select id="make" name="make">
            <option value="">Any make</option>
            <?php foreach ($makeCounts as $m => $c): ?>
              <option value="<?= e($m) ?>"<?= $make === (string) $m ? ' selected' : '' ?>><?= e($m . ' (' . (int) $c . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        <?php if ($bodyCounts): ?>
        <div class="field">
          <label for="body">Body type</label>
          <select id="body" name="body">
            <option value="">Any body type</option>
            <?php foreach (BODY_TYPES as $slug => $label): if (empty($bodyCounts[$slug])) { continue; } ?>
              <option value="<?= e($slug) ?>"<?= $body === $slug ? ' selected' : '' ?>><?= e($label . $n($bodyCounts, $slug)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        <div class="field-pair">
          <div class="field">
            <label for="year_from">Year from</label>
            <input type="text" inputmode="numeric" id="year_from" name="year_from" value="<?= $yearFrom ?: '' ?>" placeholder="2015" maxlength="4">
          </div>
          <div class="field">
            <label for="year_to">Year to</label>
            <input type="text" inputmode="numeric" id="year_to" name="year_to" value="<?= $yearTo ?: '' ?>" placeholder="<?= date('Y') ?>" maxlength="4">
          </div>
        </div>
        <div class="field">
          <label for="price_max">Guide price up to (rand)</label>
          <input type="text" inputmode="numeric" id="price_max" name="price_max" value="<?= $priceMax ?: '' ?>" placeholder="e.g. 150000" maxlength="11" aria-describedby="price_help">
          <span class="help" id="price_help">Lots with no guide price yet are left out when you set this.</span>
        </div>
        <div class="field">
          <label for="sort">Sort by</label>
          <select id="sort" name="sort">
            <?php foreach ($orders as $k => $o): ?><option value="<?= e($k) ?>"<?= $sort === $k ? ' selected' : '' ?>><?= e($o[0]) ?></option><?php endforeach; ?>
          </select>
        </div>
        <button class="btn btn-primary btn-block" type="submit"><i class="fa-solid fa-filter"></i> Apply filters</button>
        <?php if ($filtered): ?>
          <a class="btn btn-ghost btn-block" href="<?= e(url('listings.php')) ?>">Clear all</a>
        <?php endif; ?>
      </form>
      <p class="alert-nudge"><i class="fa-regular fa-bell" aria-hidden="true"></i> <a href="<?= e(url('alerts.php' . ($alertQs !== '' ? '?' . $alertQs : ''))) ?>">Email me when a lot like this is listed</a></p>
    </details>
    <script>if(window.innerWidth<980){document.getElementById("filters").removeAttribute("open");}</script>

    <div>
      <nav class="state-tabs" aria-label="Filter by status">
        <a href="<?= e(url('listings.php' . page_qs(['status' => '', 'page' => '']))) ?>"<?= $state === '' ? ' class="is-on" aria-current="true"' : '' ?>>All <b><?= (int) array_sum($stateCounts) ?></b></a>
        <?php foreach (STATES as $slug => $s): ?>
          <a href="<?= e(url('listings.php' . page_qs(['status' => $slug, 'page' => '']))) ?>"<?= $state === $slug ? ' class="is-on" aria-current="true"' : '' ?>><?= e($s[0]) ?> <b><?= (int) ($stateCounts[$slug] ?? 0) ?></b></a>
        <?php endforeach; ?>
      </nav>
      <div class="toolbar">
        <p class="count" id="resultCount" style="margin:0"><?= (int) $total ?> <?= $total === 1 ? 'lot' : 'lots' ?> · page <?= (int) $page ?> of <?= (int) $pages ?></p>
        <div class="view-switch" role="group" aria-label="Choose view">
          <button type="button" data-view="grid" aria-pressed="true" aria-label="Grid view"><i class="fa-solid fa-table-cells-large"></i></button>
          <button type="button" data-view="list" aria-pressed="false" aria-label="List view"><i class="fa-solid fa-list"></i></button>
        </div>
      </div>

      <?php if (!$rows): ?>
        <div class="empty">
          <h2>No lots match</h2>
          <p>Try a different keyword or clear the filters. You can also set an alert and we will email you when a lot like this is listed.</p>
          <a class="btn btn-dark" href="<?= e(url('listings.php')) ?>">Clear filters</a>
          <a class="btn btn-ghost" href="<?= e(url('alerts.php' . ($alertQs !== '' ? '?' . $alertQs : ''))) ?>">Set a lot alert</a>
        </div>
      <?php else: ?>
        <div class="lots" id="lots">
          <?php foreach ($rows as $l) { lot_card($l, in_array((int) $l['id'], $favs, true)); } ?>
        </div>
      <?php endif; ?>

      <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="Pages">
          <?php if ($page > 1): ?><a href="<?= e(url('listings.php' . page_qs(['page' => $page - 1]))) ?>" rel="prev" aria-label="Previous page">&larr;</a><?php endif; ?>
          <?php for ($p = 1; $p <= $pages; $p++): ?>
            <?php if ($p === $page): ?><span class="is-current" aria-current="page"><?= $p ?></span>
            <?php else: ?><a href="<?= e(url('listings.php' . page_qs(['page' => $p]))) ?>" aria-label="Page <?= $p ?>"><?= $p ?></a><?php endif; ?>
          <?php endfor; ?>
          <?php if ($page < $pages): ?><a href="<?= e(url('listings.php' . page_qs(['page' => $page + 1]))) ?>" rel="next" aria-label="Next page">&rarr;</a><?php endif; ?>
        </nav>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php page_foot();
