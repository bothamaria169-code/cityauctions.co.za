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
$old = ['kind' => (string) ($_GET['tab'] ?? 'enquiry') === 'offer' ? 'offer' : 'enquiry', 'phone' => $u['phone'] ?? '', 'message' => '', 'offer_amount' => ''];
if (is_post()) {
    require_csrf();
    if (too_many_attempts('enquiry', 8, 15)) {
        $errors['form'] = 'Too many requests from this connection. Please try again in 15 minutes.';
    } else {
        [$errors, $clean] = validate_enquiry($_POST, $u, $l);
        if (!in_array($clean['kind'], ['enquiry', 'offer'], true)) {
            $clean['kind'] = 'enquiry';
        }
        if (!$errors) {
            note_attempt('enquiry');
            $ref = save_enquiry($clean, $u, $l);
            flash('Thank you. Your request ' . $ref . ' is with our team. We will reply by phone or email.');
            redirect('lot.php?s=' . rawurlencode($l['slug']));
        }
    }
    $old = array_merge($old, ['kind' => post('kind', 'enquiry'), 'phone' => post('phone'), 'message' => post('message'), 'offer_amount' => post('offer_amount'), 'full_name' => post('full_name'), 'email' => post('email')]);
}

$state = STATES[$l['state']];
$cat   = CATEGORIES[$l['category']] ?? CATEGORIES['general'];
$isFav = in_array((int) $l['id'], my_favourite_ids(), true);
$canOffer = $l['state'] === 'open' && !$l['is_placeholder'];
$reserve = ['tba' => 'To be confirmed', 'reserve' => 'Reserve applies', 'no_reserve' => 'No reserve'][$l['reserve_note']];
$tab = $old['kind'] === 'offer' ? 'offer' : 'enquiry';

page_head($l['lot_no'] . ' ' . $l['title'], (string) ($l['summary'] ?: 'Lot details, facts and how to ask a question or request a pre-auction offer.'), ['canonical_qs' => 's=' . rawurlencode($l['slug']), 'noindex' => (bool) $l['is_placeholder']]);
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
        <img src="<?= e(listing_image($l)) ?>" alt="<?= $l['is_placeholder'] ? 'Placeholder image, not a real item' : e($l['title']) ?>" width="960" height="630">
        <?php if ($l['is_placeholder']): ?><span class="ph-flag">Placeholder</span><?php endif; ?>
      </div>

      <h2 style="margin-top:32px">The facts</h2>
      <dl class="spec">
        <div><dt>Lot number</dt><dd class="mono"><?= e($l['lot_no']) ?></dd></div>
        <div><dt>Category</dt><dd><?= e($cat[0]) ?></dd></div>
        <?php if ($l['model_year']): ?><div><dt>Year</dt><dd><?= e($l['model_year']) ?></dd></div><?php endif; ?>
        <?php if ($l['mileage_km'] !== null): ?><div><dt>Mileage</dt><dd><?= e(number_format((int) $l['mileage_km'], 0, '.', ' ')) ?> km</dd></div><?php endif; ?>
        <?php if ($l['fuel']): ?><div><dt>Fuel</dt><dd><?= e($l['fuel']) ?></dd></div><?php endif; ?>
        <?php if ($l['gearbox']): ?><div><dt>Gearbox</dt><dd><?= e($l['gearbox']) ?></dd></div><?php endif; ?>
        <?php if ($l['colour']): ?><div><dt>Colour</dt><dd><?= e($l['colour']) ?></dd></div><?php endif; ?>
        <div><dt>Location</dt><dd><?= e($l['location'] ?: 'To be confirmed') ?></dd></div>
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
          <button type="button" role="tab" data-tab="enquiry" aria-selected="<?= $tab === 'enquiry' ? 'true' : 'false' ?>">Ask a question</button>
          <button type="button" role="tab" data-tab="offer" aria-selected="<?= $tab === 'offer' ? 'true' : 'false' ?>">Pre-auction offer</button>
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
            <textarea id="message" name="message" maxlength="2000" required placeholder="What would you like to know?"><?= e($old['message']) ?></textarea>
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

<div class="mobile-bar">
  <a class="btn btn-dark btn-sm" href="#ask" data-open-tab="enquiry">Ask a question</a>
  <a class="btn btn-primary btn-sm" href="#ask" data-open-tab="offer">Make an offer</a>
</div>
<script>document.body.classList.add('has-bar');</script>
<?php page_foot();
