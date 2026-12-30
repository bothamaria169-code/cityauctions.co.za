<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/enquiries.php';

$slug = (string) ($_GET['s'] ?? '');
$u = current_user();
$l = q('SELECT * FROM listings WHERE slug = ?', [$slug])->fetch();
if (!$l || (!$l['published'] && ($u['role'] ?? '') !== 'admin')) {
    http_response_code(404);
    page_head('Lot not found', 'This lot is no longer listed.', ['noindex' => true]);
    page_banner('404', 'Lot not found', 'This lot has been removed or the link is wrong.');
    echo '<section class="section"><div class="wrap"><a class="btn btn-dark" href="' . e(url('listings.php')) . '">Back to all lots</a></div></section>';
    page_foot();
    exit;
}

$errors = [];
$tabs = ['enquiry', 'offer', 'viewing'];
$want = (string) ($_GET['tab'] ?? 'enquiry');
$old = ['kind' => in_array($want, $tabs, true) ? $want : 'enquiry', 'phone' => $u['phone'] ?? '', 'message' => '', 'offer_amount' => '', 'view_date' => '', 'view_slot' => ''];
if (is_post()) {
    require_csrf();
    if (too_many_attempts('enquiry', 8, 15)) {
        $errors['form'] = 'Too many requests from this connection. Please try again in 15 minutes.';
    } else {
        [$errors, $clean] = validate_enquiry($_POST, $u, $l);
        if (!in_array($clean['kind'], $tabs, true)) {
            $clean['kind'] = 'enquiry';
        }
        if (!$errors) {
            note_attempt('enquiry');
            $ref = save_enquiry($clean, $u, $l);
            flash('Thank you. Your request ' . $ref . ' is with our team. We will reply by phone or email.');
            redirect('lot.php?s=' . rawurlencode($l['slug']));
        }
    }
    $old = array_merge($old, ['kind' => post('kind', 'enquiry'), 'phone' => post('phone'), 'message' => post('message'), 'offer_amount' => post('offer_amount'), 'view_date' => post('view_date'), 'view_slot' => post('view_slot'), 'full_name' => post('full_name'), 'email' => post('email')]);
}

$state = STATES[$l['state']];
$cat   = CATEGORIES[$l['category']] ?? CATEGORIES['general'];
$isFav = in_array((int) $l['id'], my_favourite_ids(), true);
$canOffer = $l['state'] === 'open' && !$l['is_placeholder'];
$reserve = ['tba' => 'To be confirmed', 'reserve' => 'Reserve applies', 'no_reserve' => 'No reserve'][$l['reserve_note']];
$tab = in_array($old['kind'], $tabs, true) ? $old['kind'] : 'enquiry';
$canView = $l['state'] !== 'sold' && !$l['is_placeholder'];
$yesNo = fn ($v): string => (int) $v === 1 ? 'Yes' : 'No';

// Photos: the main photo first, then any extra client-supplied photos.
$photos = [];
if (!$l['is_placeholder']) {
    foreach (q('SELECT file FROM listing_photos WHERE listing_id = ? ORDER BY sort, id', [$l['id']])->fetchAll(PDO::FETCH_COLUMN) as $file) {
        if (is_file(__DIR__ . '/uploads/' . $file)) { $photos[] = url('uploads/' . $file); }
    }
}
array_unshift($photos, listing_image($l));
$alt = $l['is_placeholder'] ? 'Placeholder image, not a real item' : $l['title'];

$similar = q('SELECT * FROM listings WHERE published = 1 AND category = ? AND id <> ? ORDER BY (state = \'sold\'), (make <=> ?) DESC, created_at DESC LIMIT 3', [$l['category'], $l['id'], $l['make']])->fetchAll();
$favIds = my_favourite_ids();
$shareUrl  = abs_url('lot.php?s=' . rawurlencode($l['slug']));
$shareText = $l['lot_no'] . ' ' . $l['title'] . ' on City Auctions';

page_head($l['lot_no'] . ' ' . $l['title'], (string) ($l['summary'] ?: 'Lot details, photos, facts and how to ask a question, book a viewing or request a pre-auction offer.'), ['canonical_qs' => 's=' . rawurlencode($l['slug']), 'noindex' => (bool) $l['is_placeholder']]);
?>
<section class="banner">
  <div class="wrap">
    <p class="crumbs"><a href="<?= e(url('listings.php')) ?>">Lots</a> / <a href="<?= e(url('listings.php?category=' . $l['category'])) ?>"><?= e($cat[0]) ?></a> / <?= e($l['lot_no']) ?></p>
    <h1><?= e($l['title']) ?></h1>
    <p class="lead"><?= e($l['summary'] ?: '') ?></p>
  </div>
</section>

<section class="section-tight">
  <div class="wrap lot-page">
    <div>
      <?php if (!$l['published']): ?><div class="flash flash-info" style="margin:0 0 16px">Not published. Only staff can see this lot.</div><?php endif; ?>
      <?php if ($l['is_placeholder']): ?>
        <div class="notice" style="margin-bottom:16px"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
          <p><strong>Placeholder – to be replaced by client stock.</strong>This page is a sample. It does not describe a real item and nothing here is for sale.</p></div>
      <?php endif; ?>
      <div class="lot-hero">
        <img id="heroPhoto" src="<?= e($photos[0]) ?>" alt="<?= e($alt) ?>" width="960" height="630">
        <?php if ($l['is_placeholder']): ?><span class="ph-flag">Placeholder</span><?php endif; ?>
        <?php if (count($photos) > 1): ?><span class="photo-count" id="photoCount" aria-live="polite">1 / <?= count($photos) ?></span><?php endif; ?>
      </div>
      <?php if (count($photos) > 1): ?>
        <div class="thumbs" role="group" aria-label="Photos of this lot">
          <?php foreach ($photos as $i => $src): ?>
            <button type="button" data-photo="<?= e($src) ?>" data-n="<?= $i + 1 ?>" aria-label="Show photo <?= $i + 1 ?> of <?= count($photos) ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"><img src="<?= e($src) ?>" alt="" width="120" height="80" loading="lazy"></button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="share" aria-label="Share this lot">
        <span class="share-label">Share</span>
        <a href="https://wa.me/?text=<?= e(rawurlencode($shareText . ' ' . $shareUrl)) ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp</a>
        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($shareUrl)) ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i> Facebook</a>
        <a href="mailto:?subject=<?= e(rawurlencode($shareText)) ?>&amp;body=<?= e(rawurlencode($shareUrl)) ?>"><i class="fa-regular fa-envelope" aria-hidden="true"></i> Email</a>
        <button type="button" data-copy="<?= e($shareUrl) ?>"><i class="fa-regular fa-copy" aria-hidden="true"></i> <span>Copy link</span></button>
      </div>

      <h2 style="margin-top:32px">The facts</h2>
      <dl class="spec">
        <div><dt>Lot number</dt><dd class="mono"><?= e($l['lot_no']) ?></dd></div>
        <div><dt>Category</dt><dd><?= e($cat[0]) ?></dd></div>
        <?php if ($l['make']): ?><div><dt>Make</dt><dd><?= e($l['make']) ?></dd></div><?php endif; ?>
        <?php if ($l['body_type'] && isset(BODY_TYPES[$l['body_type']])): ?><div><dt>Body type</dt><dd><?= e(BODY_TYPES[$l['body_type']]) ?></dd></div><?php endif; ?>
        <?php if ($l['model_year']): ?><div><dt>Year</dt><dd><?= e($l['model_year']) ?></dd></div><?php endif; ?>
        <?php if ($l['mileage_km'] !== null): ?><div><dt>Mileage</dt><dd><?= e(number_format((int) $l['mileage_km'], 0, '.', ' ')) ?> km</dd></div><?php endif; ?>
        <?php if ($l['fuel']): ?><div><dt>Fuel</dt><dd><?= e($l['fuel']) ?></dd></div><?php endif; ?>
        <?php if ($l['gearbox']): ?><div><dt>Gearbox</dt><dd><?= e($l['gearbox']) ?></dd></div><?php endif; ?>
        <?php if ($l['colour']): ?><div><dt>Colour</dt><dd><?= e($l['colour']) ?></dd></div><?php endif; ?>
        <?php if ($l['starts'] !== null): ?><div><dt>Starts</dt><dd><?= $yesNo($l['starts']) ?></dd></div><?php endif; ?>
        <?php if ($l['has_key'] !== null): ?><div><dt>Key</dt><dd><?= $yesNo($l['has_key']) ?></dd></div><?php endif; ?>
        <?php if ($l['has_spare'] !== null): ?><div><dt>Spare wheel</dt><dd><?= $yesNo($l['has_spare']) ?></dd></div><?php endif; ?>
        <div><dt>Location</dt><dd><?= e($l['location'] ?: 'To be confirmed') ?></dd></div>
        <div><dt>Viewing</dt><dd><?= e($l['viewing_note'] ?: 'By appointment') ?></dd></div>
        <div><dt>Reserve</dt><dd><?= e($reserve) ?></dd></div>
        <div><dt>Sale date</dt><dd><?= $l['sale_date'] ? e(nice_date($l['sale_date'])) : 'To be confirmed' ?></dd></div>
      </dl>

      <h2 style="margin-top:32px">Description</h2>
      <p><?= nl2br(e($l['description'] ?: 'A full description will be added soon. Send us a question and we will tell you what we know.')) ?></p>

      <div class="notice" style="margin-top:24px"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
        <p><strong>No payment is taken on this website.</strong>If your offer is accepted, our office sends you an invoice and explains the next step. Contact us for payment arrangements. See <a href="<?= e(url('fees.php')) ?>">fees &amp; deposit</a>.</p></div>
    </div>

    <aside class="ticket" id="ask" aria-label="Lot ticket">
      <div class="ticket-head"><span>LOT <?= e($l['lot_no']) ?></span><span class="pill"><?= e($state[0]) ?></span></div>
      <div class="ticket-body">
        <div>
          <span class="eyebrow" style="margin:0 0 6px;display:block">Guide price</span>
          <div class="ticket-price"><?= e(rand_amount($l['guide_price'] === null ? null : (int) $l['guide_price'])) ?></div>
          <small class="muted">A guide only. Buyer's premium, fees and VAT may apply. Ask for the full cost.</small>
        </div>
        <button class="fav<?= $isFav ? ' is-on' : '' ?>" type="button" data-fav="<?= (int) $l['id'] ?>" aria-pressed="<?= $isFav ? 'true' : 'false' ?>" aria-label="Save this lot to favourites">
          <i class="fa-<?= $isFav ? 'solid' : 'regular' ?> fa-bookmark"></i><span><?= $isFav ? 'Saved' : 'Save' ?></span>
        </button>
        <hr class="ticket-tear">

        <div class="tabs" role="tablist" aria-label="Request type">
          <button type="button" role="tab" data-tab="enquiry" aria-selected="<?= $tab === 'enquiry' ? 'true' : 'false' ?>">Question</button>
          <button type="button" role="tab" data-tab="viewing" aria-selected="<?= $tab === 'viewing' ? 'true' : 'false' ?>">Viewing</button>
          <button type="button" role="tab" data-tab="offer" aria-selected="<?= $tab === 'offer' ? 'true' : 'false' ?>">Offer</button>
        </div>

        <?php if (!empty($errors['form'])): ?><div class="flash flash-err" style="margin:0" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

        <form class="form" method="post" action="<?= e(url('lot.php?s=' . rawurlencode($l['slug']))) ?>#ask" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="kind" id="kind" value="<?= e($tab) ?>">
          <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

          <div data-panel="offer"<?= $tab === 'offer' ? '' : ' hidden' ?>>
            <?php if (!$u): ?>
              <p class="ph-line">Sign in to request a pre-auction offer. <a href="<?= e(url('login.php?next=' . rawurlencode('lot.php?s=' . $l['slug'] . '&tab=offer'))) ?>">Sign in</a> or <a href="<?= e(url('register.php')) ?>">register</a>.</p>
            <?php elseif ($u['status'] !== 'approved'): ?>
              <p class="ph-line">Your profile is awaiting approval. You can send a question now and request an offer once approved.</p>
            <?php elseif (!$canOffer): ?>
              <p class="ph-line"><?= $l['is_placeholder'] ? 'Offers are switched off on placeholder lots.' : 'This lot is not open for offers right now.' ?> You can still send a question.</p>
            <?php endif; ?>
            <div class="field<?= isset($errors['offer_amount']) ? ' has-err' : '' ?>" style="margin-top:12px">
              <label for="offer_amount">Your offer (rand)</label>
              <input type="text" inputmode="numeric" id="offer_amount" name="offer_amount" value="<?= e($old['offer_amount']) ?>" placeholder="e.g. 85000" aria-describedby="offer_help">
              <span class="help" id="offer_help">A request, not a bid. Nothing is binding until we confirm in writing. You pay nothing now.</span>
              <?php if (isset($errors['offer_amount'])): ?><span class="err"><?= e($errors['offer_amount']) ?></span><?php endif; ?>
            </div>
          </div>

          <div data-panel="viewing"<?= $tab === 'viewing' ? '' : ' hidden' ?>>
            <?php if (!$canView): ?>
              <p class="ph-line"><?= $l['is_placeholder'] ? 'Viewings are switched off on placeholder lots.' : 'This lot is sold, so viewings are closed.' ?> You can still send a question.</p>
            <?php else: ?>
              <p class="help" style="margin:0 0 12px">Choose a day and part of the day. This is a request: our office confirms the exact time with you by phone.</p>
            <?php endif; ?>
            <div class="field-pair">
              <div class="field<?= isset($errors['view_date']) ? ' has-err' : '' ?>">
                <label for="view_date">Preferred day</label>
                <input type="date" id="view_date" name="view_date" value="<?= e($old['view_date']) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" max="<?= date('Y-m-d', strtotime('+60 days')) ?>">
                <?php if (isset($errors['view_date'])): ?><span class="err"><?= e($errors['view_date']) ?></span><?php endif; ?>
              </div>
              <div class="field<?= isset($errors['view_slot']) ? ' has-err' : '' ?>">
                <label for="view_slot">Part of the day</label>
                <select id="view_slot" name="view_slot">
                  <option value="">Choose</option>
                  <?php foreach (VIEW_SLOTS as $k => $label): ?><option value="<?= e($k) ?>"<?= $old['view_slot'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                </select>
                <?php if (isset($errors['view_slot'])): ?><span class="err"><?= e($errors['view_slot']) ?></span><?php endif; ?>
              </div>
            </div>
          </div>

          <?php if (!$u): ?>
            <div class="field<?= isset($errors['full_name']) ? ' has-err' : '' ?>">
              <label for="full_name">Name and surname</label>
              <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name'] ?? '') ?>" autocomplete="name" required>
              <?php if (isset($errors['full_name'])): ?><span class="err"><?= e($errors['full_name']) ?></span><?php endif; ?>
            </div>
            <div class="field<?= isset($errors['email']) ? ' has-err' : '' ?>">
              <label for="email">Email</label>
              <input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" required>
              <?php if (isset($errors['email'])): ?><span class="err"><?= e($errors['email']) ?></span><?php endif; ?>
            </div>
          <?php else: ?>
            <p class="muted" style="margin:0;font-size:.9rem">Sending as <b><?= e($u['full_name']) ?></b> (<?= e($u['email']) ?>)</p>
          <?php endif; ?>
          <div class="field<?= isset($errors['phone']) ? ' has-err' : '' ?>">
            <label for="phone">Phone or WhatsApp</label>
            <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" autocomplete="tel" placeholder="082 000 0000">
            <?php if (isset($errors['phone'])): ?><span class="err"><?= e($errors['phone']) ?></span><?php endif; ?>
          </div>
          <div class="field<?= isset($errors['message']) ? ' has-err' : '' ?>">
            <label for="message">Your message</label>
            <textarea id="message" name="message" maxlength="2000" placeholder="What would you like to know? For a viewing, tell us who is coming."><?= e($old['message']) ?></textarea>
            <?php if (isset($errors['message'])): ?><span class="err"><?= e($errors['message']) ?></span><?php endif; ?>
          </div>
          <label class="check"><input type="checkbox" name="agree" value="1"<?= !empty($_POST['agree']) ? ' checked' : '' ?>>
            <span>City Auctions may contact me about this request. I have read the <a href="<?= e(url('privacy.php')) ?>">privacy notice</a>.</span></label>
          <?php if (isset($errors['agree'])): ?><span class="err"><?= e($errors['agree']) ?></span><?php endif; ?>
          <button class="btn btn-primary btn-block" type="submit">Send request</button>
        </form>
      </div>
    </aside>
  </div>
</section>

<?php if ($similar): ?>
<section class="section-tight similar" aria-labelledby="similarHead">
  <div class="wrap">
    <h2 id="similarHead">More in <?= e($cat[0]) ?></h2>
    <div class="lots lots-3">
      <?php foreach ($similar as $s) { lot_card($s, in_array((int) $s['id'], $favIds, true)); } ?>
    </div>
    <p style="margin-top:20px"><a class="btn btn-ghost" href="<?= e(url('listings.php?category=' . $l['category'])) ?>">See all <?= e($cat[0]) ?></a></p>
  </div>
</section>
<?php endif; ?>

<div class="mobile-bar">
  <a class="btn btn-dark btn-sm" href="#ask" data-open-tab="enquiry">Ask</a>
  <a class="btn btn-ghost btn-sm" href="#ask" data-open-tab="viewing">Book a viewing</a>
  <a class="btn btn-primary btn-sm" href="#ask" data-open-tab="offer">Offer</a>
</div>
<script>document.body.classList.add('has-bar');</script>
<?php page_foot();
