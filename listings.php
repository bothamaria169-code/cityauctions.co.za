<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$category = (string) ($_GET['category'] ?? '');
$state    = (string) ($_GET['status'] ?? '');
$keyword  = trim((string) ($_GET['q'] ?? ''));
$sort     = (string) ($_GET['sort'] ?? 'new');
$page     = max(1, (int) ($_GET['page'] ?? 1));

if (!isset(CATEGORIES[$category])) { $category = ''; }
if (!isset(STATES[$state])) { $state = ''; }
$keyword = mb_substr($keyword, 0, 60);

$where = ['published = 1'];
$args  = [];
if ($category !== '') { $where[] = 'category = ?'; $args[] = $category; }
if ($state !== '')    { $where[] = 'state = ?';    $args[] = $state; }
if ($keyword !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword) . '%';
    $where[] = '(title LIKE ? OR lot_no LIKE ? OR summary LIKE ? OR description LIKE ? OR location LIKE ?)';
    array_push($args, $like, $like, $like, $like, $like);
}
$orders = [
    'new'  => 'created_at DESC, id DESC',
    'lot'  => 'lot_no ASC',
    'year' => 'model_year IS NULL, model_year DESC, id DESC',
    'km'   => 'mileage_km IS NULL, mileage_km ASC, id DESC',
];
$order = $orders[$sort] ?? $orders['new'];
$w = implode(' AND ', $where);

$total = (int) q("SELECT COUNT(*) FROM listings WHERE $w", $args)->fetchColumn();
$pages = max(1, (int) ceil($total / PER_PAGE));
$page  = min($page, $pages);
$rows  = q("SELECT * FROM listings WHERE $w ORDER BY $order LIMIT " . PER_PAGE . ' OFFSET ' . (($page - 1) * PER_PAGE), $args)->fetchAll();
$favs  = my_favourite_ids();

$title = $category !== '' ? CATEGORIES[$category][0] . ' lots' : 'All lots';
page_head($title, 'Browse City Auctions lots. Filter by category and status or search by keyword, then save the ones you want to watch.');
page_banner('The floor', $title, 'Filter, search and save. Open a lot to ask a question or request a pre-auction offer.');
?>
<section class="section-tight">
  <div class="wrap browse">
    <details class="filters" id="filters" open>
      <summary><span><i class="fa-solid fa-sliders"></i> Filter lots</span></summary>
      <form class="form" method="get" action="<?= e(url('listings.php')) ?>">
        <div class="field">
          <label for="q">Keyword</label>
          <input type="search" id="q" name="q" value="<?= e($keyword) ?>" placeholder="e.g. bakkie, CA-1003" maxlength="60">
        </div>
        <div class="field">
          <label for="category">Category</label>
          <select id="category" name="category">
            <option value="">All categories</option>
            <?php foreach (CATEGORIES as $slug => $c): ?>
              <option value="<?= e($slug) ?>"<?= $category === $slug ? ' selected' : '' ?>><?= e($c[0]) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="status">Status</label>
          <select id="status" name="status">
            <option value="">Any status</option>
            <?php foreach (STATES as $slug => $s): ?>
              <option value="<?= e($slug) ?>"<?= $state === $slug ? ' selected' : '' ?>><?= e($s[0]) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="sort">Sort by</label>
          <select id="sort" name="sort">
            <option value="new"<?= $sort === 'new' ? ' selected' : '' ?>>Newest first</option>
            <option value="lot"<?= $sort === 'lot' ? ' selected' : '' ?>>Lot number</option>
            <option value="year"<?= $sort === 'year' ? ' selected' : '' ?>>Year, newest</option>
            <option value="km"<?= $sort === 'km' ? ' selected' : '' ?>>Mileage, lowest</option>
          </select>
        </div>
        <button class="btn btn-primary btn-block" type="submit"><i class="fa-solid fa-filter"></i> Apply filters</button>
        <?php if ($category !== '' || $state !== '' || $keyword !== ''): ?>
          <a class="btn btn-ghost btn-block" href="<?= e(url('listings.php')) ?>">Clear all</a>
        <?php endif; ?>
      </form>
    </details>
    <script>if(window.innerWidth<980){document.getElementById("filters").removeAttribute("open");}</script>

    <div>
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
          <p>Try a different keyword or clear the filters. You can also tell us what you are looking for and we will let you know when it comes in.</p>
          <a class="btn btn-dark" href="<?= e(url('listings.php')) ?>">Clear filters</a>
          <a class="btn btn-ghost" href="<?= e(url('contact.php')) ?>">Tell us what you need</a>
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
