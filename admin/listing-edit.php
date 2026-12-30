<?php
declare(strict_types=1);
require __DIR__ . '/_shell.php';
require_admin();
require_once __DIR__ . '/../includes/alerts.php';

$id = (int) ($_GET['id'] ?? 0);
$l = $id ? q('SELECT * FROM listings WHERE id = ?', [$id])->fetch() : null;
if ($id && !$l) { flash('That listing no longer exists.', 'err'); redirect('admin/listings.php'); }

$f = $l ?: ['lot_no' => '', 'title' => '', 'category' => 'vehicles', 'state' => 'upcoming', 'published' => 0, 'is_placeholder' => 0, 'model_year' => '', 'mileage_km' => '',
    'fuel' => '', 'gearbox' => '', 'colour' => '', 'location' => '', 'guide_price' => '', 'reserve_note' => 'tba', 'sale_date' => '', 'summary' => '', 'description' => '', 'image' => null,
    'make' => '', 'body_type' => '', 'starts' => '', 'has_key' => '', 'has_spare' => '', 'viewing_note' => ''];
foreach (['starts', 'has_key', 'has_spare'] as $k) { $f[$k] = $f[$k] === null ? '' : (string) $f[$k]; }
$extra = $id ? q('SELECT * FROM listing_photos WHERE listing_id = ? ORDER BY sort, id', [$id])->fetchAll() : [];
const MAX_EXTRA_PHOTOS = 12;
$errors = [];

if (is_post()) {
    require_csrf();
    foreach (['lot_no', 'title', 'category', 'state', 'model_year', 'mileage_km', 'fuel', 'gearbox', 'colour', 'location', 'guide_price', 'reserve_note', 'sale_date', 'summary', 'description', 'make', 'body_type', 'starts', 'has_key', 'has_spare', 'viewing_note'] as $k) {
        $f[$k] = post($k);
    }
    if (!isset(BODY_TYPES[$f['body_type']])) { $f['body_type'] = ''; }
    foreach (['starts', 'has_key', 'has_spare'] as $k) { if (!in_array($f[$k], ['0', '1'], true)) { $f[$k] = ''; } }
    if (mb_strlen($f['make']) > 40) { $errors['make'] = 'Keep the make under 40 characters.'; }
    if (mb_strlen($f['viewing_note']) > 160) { $errors['viewing_note'] = 'Keep the viewing note under 160 characters.'; }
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
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!empty($_FILES['photo']['name']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = $_FILES['photo'];
        $info = $up['error'] === UPLOAD_ERR_OK ? @getimagesize($up['tmp_name']) : false;
        if (!$info || !isset($types[$info[2]])) { $errors['photo'] = 'Upload a JPG, PNG or WebP photo.'; }
        elseif ($up['size'] > 6 * 1024 * 1024) { $errors['photo'] = 'The photo must be smaller than 6 MB.'; }
        elseif (empty($_POST['photo_ok'])) { $errors['photo'] = 'Confirm that this photo was supplied by the client.'; }
        else { $newImage = bin2hex(random_bytes(10)) . '.' . $types[$info[2]]; }
    }

    // Extra photos for the gallery: the same checks, up to MAX_EXTRA_PHOTOS in total.
    $remove = array_map('intval', (array) ($_POST['remove_extra'] ?? []));
    $newExtra = [];
    $names = (array) ($_FILES['photos']['name'] ?? []);
    foreach ($names as $i => $name) {
        if ($name === '' || ($_FILES['photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { continue; }
        $tmp = (string) $_FILES['photos']['tmp_name'][$i];
        $info = $_FILES['photos']['error'][$i] === UPLOAD_ERR_OK ? @getimagesize($tmp) : false;
        if (!$info || !isset($types[$info[2]])) { $errors['photos'] = 'Every extra photo must be a JPG, PNG or WebP.'; break; }
        if ($_FILES['photos']['size'][$i] > 6 * 1024 * 1024) { $errors['photos'] = 'Each extra photo must be smaller than 6 MB.'; break; }
        $newExtra[] = [$tmp, bin2hex(random_bytes(10)) . '.' . $types[$info[2]]];
    }
    $kept = count(array_filter($extra, fn ($p) => !in_array((int) $p['id'], $remove, true)));
    if ($newExtra && !isset($errors['photos'])) {
        if (empty($_POST['photo_ok'])) { $errors['photos'] = 'Confirm that these photos were supplied by the client.'; }
        elseif ($kept + count($newExtra) > MAX_EXTRA_PHOTOS) { $errors['photos'] = 'A lot can have up to ' . MAX_EXTRA_PHOTOS . ' extra photos.'; }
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
            $s($f['colour']), $s($f['location']), $n($f['guide_price']), $f['reserve_note'], $s($f['sale_date']), $s($f['summary']), $s($f['description']), $newImage ?: $f['image'],
            $s($f['make']), $s($f['body_type']), $n($f['starts']), $n($f['has_key']), $n($f['has_spare']), $s($f['viewing_note'])];
        if ($id) {
            q('UPDATE listings SET lot_no=?, title=?, category=?, state=?, published=?, is_placeholder=?, model_year=?, mileage_km=?, fuel=?, gearbox=?, colour=?, location=?, guide_price=?, reserve_note=?, sale_date=?, summary=?, description=?, image=?, make=?, body_type=?, starts=?, has_key=?, has_spare=?, viewing_note=? WHERE id=?', [...$vals, $id]);
            audit('listing_edit', $f['lot_no']);
            flash($f['lot_no'] . ' was saved.');
        } else {
            $slug = slugify($f['lot_no'] . ' ' . $f['title']);
            if (q('SELECT 1 FROM listings WHERE slug = ?', [$slug])->fetchColumn()) { $slug .= '-' . bin2hex(random_bytes(2)); }
            q('INSERT INTO listings (lot_no, title, category, state, published, is_placeholder, model_year, mileage_km, fuel, gearbox, colour, location, guide_price, reserve_note, sale_date, summary, description, image, make, body_type, starts, has_key, has_spare, viewing_note, slug) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [...$vals, $slug]);
            $id = (int) db()->lastInsertId();
            audit('listing_create', $f['lot_no']);
            flash($f['lot_no'] . ' was created' . ($f['published'] ? ' and is live.' : ' as unpublished.'));
        }
        foreach ($extra as $p) {
            if (in_array((int) $p['id'], $remove, true)) {
                @unlink(__DIR__ . '/../uploads/' . $p['file']);
                q('DELETE FROM listing_photos WHERE id = ? AND listing_id = ?', [$p['id'], $id]);
            }
        }
        $sort = (int) q('SELECT COALESCE(MAX(sort), 0) FROM listing_photos WHERE listing_id = ?', [$id])->fetchColumn();
        foreach ($newExtra as [$tmp, $file]) {
            if (move_uploaded_file($tmp, __DIR__ . '/../uploads/' . $file)) {
                q('INSERT INTO listing_photos (listing_id, file, sort) VALUES (?,?,?)', [$id, $file, ++$sort]);
            }
        }
        if ($f['published'] && !$f['is_placeholder']) {
            $mailed = send_lot_alerts();
            if ($mailed) { audit('alerts_sent', $f['lot_no'] . ': ' . $mailed . ' email(s)'); }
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
    <?php $fld('make', 'Make', 'text', 'e.g. Toyota. Used by the Make filter and by lot alerts.', 'maxlength="40"'); ?>
    <div class="field"><label for="body_type">Body type</label><select id="body_type" name="body_type"><option value="">Not stated</option>
      <?php foreach (BODY_TYPES as $k => $label): ?><option value="<?= e($k) ?>"<?= $f['body_type'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <?php $fld('model_year', 'Year', 'text', '', 'inputmode="numeric"'); ?>
    <?php $fld('mileage_km', 'Mileage (km)', 'text', '', 'inputmode="numeric"'); ?>
    <?php $fld('fuel', 'Fuel', 'text', '', 'maxlength="30"'); ?>
    <?php $fld('gearbox', 'Gearbox', 'text', '', 'maxlength="30"'); ?>
    <?php $fld('colour', 'Colour', 'text', '', 'maxlength="40"'); ?>
    <?php foreach (['starts' => 'Starts', 'has_key' => 'Key', 'has_spare' => 'Spare wheel'] as $k => $label): ?>
      <div class="field"><label for="<?= $k ?>"><?= $label ?></label><select id="<?= $k ?>" name="<?= $k ?>">
        <?php foreach (['' => 'Not stated', '1' => 'Yes', '0' => 'No'] as $v => $t): ?><option value="<?= $v ?>"<?= (string) $f[$k] === (string) $v ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
    <?php endforeach; ?>
    <?php $fld('location', 'Location', 'text', '', 'maxlength="80"'); ?>
    <?php $fld('viewing_note', 'Viewing', 'text', 'e.g. Fridays 09:00 to 15:00 at the yard. Leave empty to show "By appointment".', 'maxlength="160"'); ?>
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
    <?php if (isset($errors['photo'])): ?><span class="err"><?= e($errors['photo']) ?></span><?php endif; ?>
  </div>

  <div class="field<?= isset($errors['photos']) ? ' has-err' : '' ?>">
    <label for="photos">Extra photos for the gallery (up to <?= MAX_EXTRA_PHOTOS ?>, same rules)</label>
    <?php if ($extra): ?><div class="thumbs thumbs-admin">
      <?php foreach ($extra as $p): ?><label class="check"><img src="<?= e(url('uploads/' . $p['file'])) ?>" alt="Extra photo" width="120" height="80"><input type="checkbox" name="remove_extra[]" value="<?= (int) $p['id'] ?>"><span>Remove</span></label><?php endforeach; ?>
    </div><?php endif; ?>
    <input type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
    <span class="help">Hold Ctrl to choose several photos at once.</span>
    <?php if (isset($errors['photos'])): ?><span class="err"><?= e($errors['photos']) ?></span><?php endif; ?>
  </div>
  <label class="check"><input type="checkbox" name="photo_ok" value="1"><span>Every photo I am uploading was supplied by the client for this lot.</span></label>

  <label class="check"><input type="checkbox" name="is_placeholder" value="1"<?= $f['is_placeholder'] ? ' checked' : '' ?>><span><b>Placeholder</b>: a sample, not real stock. Shows the "Placeholder – to be replaced by client stock" label and switches offers off.</span></label>
  <label class="check"><input type="checkbox" name="published" value="1"<?= $f['published'] ? ' checked' : '' ?>><span><b>Published</b>: visible on the public site.</span></label>

  <div class="inline-form"><button class="btn btn-primary" type="submit"><?= $id ? 'Save changes' : 'Create listing' ?></button>
    <a class="btn btn-ghost" href="<?= e(url('admin/listings.php')) ?>">Cancel</a></div>
</form>
<?php adm_foot();
