<?php
declare(strict_types=1);

/* Shared public header and footer. */

function page_head(string $title, string $description = '', array $opt = []): void
{
    $u = current_user();
    $self = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $nav = [
        'listings.php'     => 'Lots',
        'how-it-works.php' => 'How it works',
        'fees.php'         => 'Fees & deposit',
        'about.php'        => 'About',
        'contact.php'      => 'Contact',
    ];
    $full = $title === SITE_NAME ? SITE_NAME . ' — ' . SITE_TAGLINE : $title . ' | ' . SITE_NAME;
    $canon = abs_url($self === 'index.php' ? '' : $self . (isset($opt['canonical_qs']) ? '?' . $opt['canonical_qs'] : ''));
    ?>
<!doctype html>
<html lang="en-ZA">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($full) ?></title>
<meta name="description" content="<?= e($description) ?>">
<link rel="canonical" href="<?= e($canon) ?>">
<?php if (!empty($opt['noindex'])): ?><meta name="robots" content="noindex"><?php endif; ?>
<meta property="og:title" content="<?= e($full) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= e($canon) ?>">
<meta name="theme-color" content="#101216">
<link rel="icon" href="<?= e(url('assets/img/mark.svg')) ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@600;800;900&family=IBM+Plex+Mono:wght@400;500;600&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=7">
<script>(function(){try{var t=localStorage.getItem('ca-theme');if(t)document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
</head>
<body data-base="<?= e(base_path()) ?>" data-csrf="<?= e(csrf_token()) ?>" data-user="<?= $u ? '1' : '0' ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="top">
  <div class="wrap top-in">
    <a class="brand" href="<?= e(url('')) ?>" aria-label="City Auctions home">
      <span class="brand-mark" aria-hidden="true">CA</span>
      <span class="brand-word">City<b>Auctions</b></span>
    </a>
    <nav class="nav" id="nav" aria-label="Main">
      <?php foreach ($nav as $file => $label): ?>
        <a href="<?= e(url($file)) ?>"<?= $self === $file ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <span class="nav-sep"></span>
      <?php if ($u): ?>
        <?php if ($u['role'] === 'admin'): ?><a href="<?= e(url('admin/index.php')) ?>">Admin</a><?php endif; ?>
        <a href="<?= e(url('profile.php')) ?>"<?= $self === 'profile.php' ? ' aria-current="page"' : '' ?>><i class="fa-regular fa-user"></i> My profile</a>
        <a href="<?= e(url('logout.php')) ?>">Sign out</a>
      <?php else: ?>
        <a href="<?= e(url('login.php')) ?>"<?= $self === 'login.php' ? ' aria-current="page"' : '' ?>>Sign in</a>
        <a class="btn btn-primary btn-sm" href="<?= e(url('register.php')) ?>">Register</a>
      <?php endif; ?>
    </nav>
    <button class="icon-btn" id="themeBtn" type="button" aria-label="Switch light or dark theme"><i class="fa-solid fa-circle-half-stroke"></i></button>
    <button class="icon-btn nav-toggle" id="navBtn" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="nav"><i class="fa-solid fa-bars"></i></button>
  </div>
</header>
<?php if ($f = flash()): ?>
  <div class="wrap"><div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div></div>
<?php endif; ?>
<main id="main">
<?php
}

function page_foot(): void
{
    $phone = contact('contact_phone');
    $mail  = contact('contact_email');
    $addr  = contact('contact_address');
    ?>
</main>
<footer class="foot">
  <div class="wrap foot-grid">
    <div>
      <a class="brand brand-light" href="<?= e(url('')) ?>"><span class="brand-mark" aria-hidden="true">CA</span><span class="brand-word">City<b>Auctions</b></span></a>
      <p class="foot-note">Lots from the city, listed in plain language. Offers and questions are handled by people, by enquiry. We never take payment through this website.</p>
    </div>
    <div>
      <h2 class="foot-h">Browse</h2>
      <a href="<?= e(url('listings.php')) ?>">All lots</a>
      <?php foreach (array_slice(CATEGORIES, 0, 4, true) as $slug => $c): ?>
        <a href="<?= e(url('listings.php?category=' . $slug)) ?>"><?= e($c[0]) ?></a>
      <?php endforeach; ?>
    </div>
    <div>
      <h2 class="foot-h">Buying</h2>
      <a href="<?= e(url('how-it-works.php')) ?>">How it works</a>
      <a href="<?= e(url('alerts.php')) ?>">Lot alerts</a>
      <a href="<?= e(url('how-it-works.php#offers')) ?>">Pre-auction offers</a>
      <a href="<?= e(url('how-it-works.php#cash')) ?>">Cash deals</a>
      <a href="<?= e(url('fees.php')) ?>">Fees &amp; deposit</a>
      <a href="<?= e(url('rules.php')) ?>">Auction rules &amp; FICA</a>
    </div>
    <div>
      <h2 class="foot-h">Contact</h2>
      <span><?= $phone !== '' ? e($phone) : 'Phone: to be confirmed' ?></span>
      <span><?= $mail !== '' ? e($mail) : 'Email: to be confirmed' ?></span>
      <span><?= $addr !== '' ? e($addr) : 'Address: to be confirmed' ?></span>
      <a href="<?= e(url('contact.php')) ?>">Send us a message</a>
    </div>
  </div>
  <div class="wrap foot-base">
    <span>&copy; <?= date('Y') ?> City Auctions. Payments are arranged with our office only. Contact us for payment arrangements.</span>
    <span><a href="<?= e(url('terms.php')) ?>">Terms</a> · <a href="<?= e(url('privacy.php')) ?>">Privacy</a> · <a href="<?= e(url('rules.php')) ?>">Rules</a></span>
  </div>
</footer>
<script src="<?= e(url('assets/js/app.js')) ?>?v=4" defer></script>
</body>
</html>
<?php
}

/** Small banner at the top of inner pages. */
function page_banner(string $eyebrow, string $h1, string $lead = ''): void
{
    ?>
<section class="banner">
  <div class="wrap">
    <p class="eyebrow"><?= e($eyebrow) ?></p>
    <h1><?= e($h1) ?></h1>
    <?php if ($lead !== ''): ?><p class="lead"><?= e($lead) ?></p><?php endif; ?>
  </div>
</section>
<?php
}

/** One lot card, used on the home page, listings and profile. */
function lot_card(array $l, bool $fav = false): void
{
    $state = STATES[$l['state']] ?? STATES['upcoming'];
    $cat   = CATEGORIES[$l['category']] ?? CATEGORIES['general'];
    $href  = url('lot.php?s=' . rawurlencode($l['slug']));
    ?>
<article class="lot">
  <a class="lot-pic" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
    <img src="<?= e(listing_image($l)) ?>" alt="" width="640" height="420" loading="lazy">
    <?php if ($l['is_placeholder']): ?><span class="ph-flag">Placeholder</span><?php endif; ?>
  </a>
  <div class="lot-body">
    <div class="lot-top">
      <span class="lot-no"><?= e($l['lot_no']) ?></span>
      <span class="pill <?= e($state[1]) ?>"><?= e($state[0]) ?></span>
    </div>
    <h3><a href="<?= e($href) ?>"><?= e($l['title']) ?></a></h3>
    <p class="lot-cat"><i class="fa-solid <?= e($cat[1]) ?>"></i> <?= e($cat[0]) ?></p>
    <ul class="lot-facts">
      <?php if ($l['model_year']): ?><li><span>Year</span><?= e($l['model_year']) ?></li><?php endif; ?>
      <?php if ($l['mileage_km'] !== null): ?><li><span>Mileage</span><?= e(number_format((int) $l['mileage_km'], 0, '.', ' ')) ?> km</li><?php endif; ?>
      <li><span>Guide</span><?= e(rand_amount($l['guide_price'] === null ? null : (int) $l['guide_price'])) ?></li>
      <li><span>Where</span><?= e($l['location'] ?: 'To be confirmed') ?></li>
    </ul>
    <?php if ($l['is_placeholder']): ?><p class="ph-line">Placeholder – to be replaced by client stock</p><?php endif; ?>
    <div class="lot-foot">
      <a class="btn btn-dark btn-sm" href="<?= e($href) ?>">View lot</a>
      <button class="fav<?= $fav ? ' is-on' : '' ?>" type="button" data-fav="<?= (int) $l['id'] ?>" aria-pressed="<?= $fav ? 'true' : 'false' ?>" aria-label="<?= $fav ? 'Remove from' : 'Save to' ?> favourites: <?= e($l['title']) ?>">
        <i class="fa-<?= $fav ? 'solid' : 'regular' ?> fa-bookmark"></i><span><?= $fav ? 'Saved' : 'Save' ?></span>
      </button>
    </div>
  </div>
</article>
<?php
}

/** IDs of the lots the signed-in user has saved. */
function my_favourite_ids(): array
{
    $u = current_user();
    if (!$u) {
        return [];
    }
    return array_map('intval', q('SELECT listing_id FROM favourites WHERE user_id = ?', [$u['id']])->fetchAll(PDO::FETCH_COLUMN));
}
