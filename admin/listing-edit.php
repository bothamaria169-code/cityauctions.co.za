<?php
declare(strict_types=1);
require __DIR__ . '/_shell.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$l = $id ? q('SELECT * FROM listings WHERE id = ?', [$id])->fetch() : null;
if ($id && !$l) { flash('That listing no longer exists.', 'err'); redirect('admin/listings.php'); }

$f = $l ?: ['lot_no' => '', 'title' => '', 'category' => 'vehicles', 'state' => 'upcoming', 'published' => 0, 'is_placeholder' => 0, 'model_year' => '', 'mileage_km' => '',
    'fuel' => '', 'gearbox' => '', 'colour' => '', 'location' => '', 'guide_price' => '', 'reserve_note' => 'tba', 'sale_date' => '', 'summary' => '', 'description' => '', 'image' => null];
$errors = [];

if (is_post()) {
    require_csrf();
    foreach (['lot_no', 'title', 'category', 'state', 'model_year', 'mileage_km', 'fuel', 'gearbox', 'colour', 'location', 'guide_price', 'reserve_note', 'sale_date', 'summary', 'description'] as $k) {
        $f[$k] = post($k);
    }
    $f['published'] = empty($_POST['published']) ? 0 : 1;
    $f['is_placeholder'] = empty($_POST['is_placeholder']) ? 0 : 1;
    $f['lot_no'] = strtoupper($f['lot_no']);

    if (!preg_match('/^[A-Z0-9\-]{3,20}$/', $f['lot_no'])) { $errors['lot_no'] = 'Use 3–20 letters, numbers or dashes, e.g. CA-1015.'; }
    elseif (q('SELECT 1 FROM listings WHERE lot_no = ? AND id <> ?', [$f['lot_no'], $id])->fetchColumn()) { $errors['lot_no'] = 'Another listing already uses this lot number.'; }
    if (mb_strlen($f['title']) < 3 || mb_strlen($f['title']) > 160) { $errors['title'] = 'Enter a title of 3 to 160 characters.'; }
    if (!isset(CATEGORIES[$f['category']])) { $errors['category'] = 'Choose a category.'; }
    if (!isset(STATES[$f['state']])) { $errors['state'] = 'Choose a status.'; }
    if (!in_array($f['reserve_note'], ['tba', 'reserve', 'no_reserve'], true)) { $f['reserve_note'] = 'tba'; }
    foreach (['model_year' => [1950, (int) date('Y') + 1, 'Enter a year like 2019.'], 'mileage_km' => [0, 3000000, 'Enter kilometres as a whole number.'], 'guide_price' => [0, 500000000, 'Enter rand as a whole number, no spaces.']] as $k => [$min, $max, $msg]) {
        if ($f[$k] !== '' && (!ctype_digit($f[$k]) || (int) $f[$k] < $min || (int) $f[$k] > $max)) { $errors[$k] = $msg; }
    }
    if ($f['sale_date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['sale_date'])) { $errors['sale_date'] = 'Choose a valid date.'; }
    if (mb_strlen($f['summary']) > 255) { $errors['summary'] = 'Keep the summary under 255 characters.'; }

    // Photo: client-supplied images only. Checked as a real image and renamed.
    $newImage = null;
    if (!empty($_FILES['photo']['name']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = $_FILES['photo'];
        $info = $up['error'] === UPLOAD_ERR_OK ? @getimagesize($up['tmp_name']) : false;
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if (!$info || !isset($types[$info[2]])) { $errors['photo'] = 'Upload a JPG, PNG or WebP photo.'; }
        elseif ($up['size'] > 6 * 1024 * 1024) { $errors['photo'] = 'The photo must be smaller than 6 MB.'; }
        elseif (empty($_POST['photo_ok'])) { $errors['photo'] = 'Confirm that this photo was supplied by the client.'; }
        else { $newImage = bin2hex(random_bytes(10)) . '.' . $types[$info[2]]; }
    }

    if (!$errors) {
        if ($newImage) {
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../uploads/' . $newImage)) { $newImage = null; }
            elseif ($f['image'] && is_file(__DIR__ . '/../uploads/' . $f['image'])) { @unlink(__DIR__ . '/../uploads/' . $f['image']); }
        }
        if (!empty($_POST['remove_photo']) && !$newImage && $f['image']) { @unlink(__DIR__ . '/../uploads/' . $f['image']); $f['image'] = null; }
        $n = fn (string $v) => $v === '' ? null : (int) $v;
        $s = fn (string $v) => $v === '' ? null : $v;
        $vals = [$f['lot_no'], $f['title'], $f['category'], $f['state'], $f['published'], $f['is_placeholder'], $n($f['model_year']), $n($f['mileage_km']), $s($f['fuel']), $s($f['gearbox']),
            $s($f['colour']), $s($f['location']), $n($f['guide_price']), $f['reserve_note'], $s($f['sale_date']), $s($f['summary']), $s($f['description']), $newImage ?: $f['image']];
        if ($id) {
            q('UPDATE listings SET lot_no=?, title=?, category=?, state=?, published=?, is_placeholder=?, model_year=?, mileage_km=?, fuel=?, gearbox=?, colour=?, location=?, guide_price=?, reserve_note=?, sale_date=?, summary=?, description=?, image=? WHERE id=?', [...$vals, $id]);
            audit('listing_edit', $f['lot_no']);
            flash($f['lot_no'] . ' was saved.');
        } else {
            $slug = slugify($f['lot_no'] . ' ' . $f['title']);
            if (q('SELECT 1 FROM listings WHERE slug = ?', [$slug])->fetchColumn()) { $slug .= '-' . bin2hex(random_bytes(2)); }
            q('INSERT INTO listings (lot_no, title, category, state, published, is_placeholder, model_year, mileage_km, fuel, gearbox, colour, location, guide_price, reserve_note, sale_date, summary, description, image, slug) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [...$vals, $slug]);
            audit('listing_create', $f['lot_no']);
            flash($f['lot_no'] . ' was created' . ($f['published'] ? ' and is live.' : ' as unpublished.'));
        }
        redirect('admin/listings.php');
    }
}

adm_head($id ? 'Edit listing' : 'New listing');
$fld = function (string $name, string $label, string $type = 'text', string $help = '', string $extra = '') use (&$f, &$errors): void {
    echo '<div class="field' . (isset($errors[$name]) ? ' has-err' : '') . '"><label for="' . $name . '">' . e($label) . '</label>'
       . '<input type="' . $type . '" id="' . $name . '" name="' . $name . '" value="' . e((string) ($f[$name] ?? '')) . '" ' . $extra . '>'
       . ($help !== '' ? '<span class="help">' . e($help) . '</span>' : '')
       . (isset($errors[$name]) ? '<span class="err">' . e($errors[$name]) . '</span>' : '') . '</div>';
};
?>
<div class="adm-head"><div><p class="eyebrow"><a href="<?= e(url('admin/listings.php')) ?>">Listings</a> /</p><h1><?= $id ? 'Edit ' . e($f['lot_no']) : 'New listing' ?></h1></div>
  <?php if ($l): ?><a class="btn btn-ghost" href="<?= e(url('lot.php?s=' . rawurlencode($l['slug']))) ?>" target="_blank" rel="noopener">View on site</a><?php endif; ?></div>

<div class="notice" style="margin-bottom:20px"><i class="fa-solid fa-circle-info"></i><p><strong>Client stock only.</strong>Load only listings, details and photos supplied by the client or a signed feed. Never copy from another seller's website or social page. If the item is a sample, tick <b>Placeholder</b>.</p></div>

<?php if ($errors): ?><div class="flash flash-err" role="alert" style="margin:0 0 20px">Please fix the highlighted fields.</div><?php endif; ?>

<form class="form card" method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <div class="form-2">
    <?php $fld('lot_no', 'Lot number', 'text', 'e.g. CA-1015', 'required maxlength="20"'); ?>
    <?php $fld('title', 'Title', 'text', '', 'required maxlength="160"'); ?>
    <div class="field"><label for="category">Category</label><select id="category" name="category">
      <?php foreach (CATEGORIES as $k => $c): ?><option value="<?= e($k) ?>"<?= $f['category'] === $k ? ' selected' : '' ?>><?= e($c[0]) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="state">Status</label><select id="state" name="state">
      <?php foreach (STATES as $k => $s): ?><option value="<?= e($k) ?>"<?= $f['state'] === $k ? ' selected' : '' ?>><?= e($s[0]) ?></option><?php endforeach; ?></select></div>
    <?php $fld('model_year', 'Year', 'text', '', 'inputmode="numeric"'); ?>
    <?php $fld('mileage_km', 'Mileage (km)', 'text', '', 'inputmode="numeric"'); ?>
    <?php $fld('fuel', 'Fuel', 'text', '', 'maxlength="30"'); ?>
    <?php $fld('gearbox', 'Gearbox', 'text', '', 'maxlength="30"'); ?>
    <?php $fld('colour', 'Colour', 'text', '', 'maxlength="40"'); ?>
    <?php $fld('location', 'Location', 'text', '', 'maxlength="80"'); ?>
    <?php $fld('guide_price', 'Guide price (rand)', 'text', 'Leave empty to show "To be confirmed".', 'inputmode="numeric"'); ?>
    <div class="field"><label for="reserve_note">Reserve</label><select id="reserve_note" name="reserve_note">
      <?php foreach (['tba' => 'To be confirmed', 'reserve' => 'Reserve applies', 'no_reserve' => 'No reserve'] as $k => $label): ?><option value="<?= e($k) ?>"<?= $f['reserve_note'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <?php $fld('sale_date', 'Sale date', 'date'); ?>
  </div>
  <?php $fld('summary', 'One-line summary', 'text', 'Shown under the title.', 'maxlength="255"'); ?>
  <div class="field"><label for="description">Description</label><textarea id="description" name="description" rows="6"><?= e((string) $f['description']) ?></textarea></div>

  <div class="field<?= isset($errors['photo']) ? ' has-err' : '' ?>">
    <label for="photo">Photo (JPG, PNG or WebP, under 6 MB)</label>
    <?php if ($f['image']): ?><img src="<?= e(url('uploads/' . $f['image'])) ?>" alt="Current photo" style="max-width:220px;border:2px solid var(--text)" width="220" height="144">
      <label class="check"><input type="checkbox" name="remove_photo" value="1"><span>Remove this photo</span></label><?php endif; ?>
    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
    <label class="check"><input type="checkbox" name="photo_ok" value="1"><span>This photo was supplied by the client for this lot.</span></label>
    <?php if (isset($errors['photo'])): ?><span class="err"><?= e($errors['photo']) ?></span><?php endif; ?>
  </div>

  <label class="check"><input type="checkbox" name="is_placeholder" value="1"<?= $f['is_placeholder'] ? ' checked' : '' ?>><span><b>Placeholder</b>: a sample, not real stock. Shows the "Placeholder – to be replaced by client stock" label and switches offers off.</span></label>
  <label class="check"><input type="checkbox" name="published" value="1"<?= $f['published'] ? ' checked' : '' ?>><span><b>Published</b>: visible on the public site.</span></label>

  <div class="inline-form"><button class="btn btn-primary" type="submit"><?= $id ? 'Save changes' : 'Create listing' ?></button>
    <a class="btn btn-ghost" href="<?= e(url('admin/listings.php')) ?>">Cancel</a></div>
</form>
<?php adm_foot();
