<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

/* Admin layout: sidebar + main. Every admin page calls adm_head() first, which also enforces staff access. */

function adm_head(string $title): array
{
    $admin = require_admin();
    header('Cache-Control: no-store');
    $self = basename((string) $_SERVER['SCRIPT_NAME']);
    $newCount = (int) q("SELECT COUNT(*) FROM enquiries WHERE status = 'new'")->fetchColumn();
    $pending  = (int) q("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
    $links = [
        'index.php'     => ['fa-gauge', 'Dashboard', 0],
        'listings.php'  => ['fa-tags', 'Listings', 0],
        'enquiries.php' => ['fa-inbox', 'Enquiries', $newCount],
        'users.php'     => ['fa-users', 'Users', $pending],
        'alerts.php'    => ['fa-bell', 'Lot alerts', 0],
        'settings.php'  => ['fa-gear', 'Settings', 0],
    ];
    $active = $self === 'listing-edit.php' ? 'listings.php' : $self;
    ?>
<!doctype html>
<html lang="en-ZA">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> | City Auctions admin</title>
<link rel="icon" href="<?= e(url('assets/img/mark.svg')) ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@600;800;900&family=IBM+Plex+Mono:wght@400;500;600&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=7">
<script>(function(){try{var t=localStorage.getItem('ca-theme');if(t)document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
</head>
<body data-base="<?= e(base_path()) ?>" data-csrf="<?= e(csrf_token()) ?>" data-user="1">
<div class="adm">
  <aside class="adm-side">
    <a class="brand brand-light" href="<?= e(url('admin/index.php')) ?>"><span class="brand-mark">CA</span><span class="brand-word">City<b>Admin</b></span></a>
    <?php foreach ($links as $file => [$icon, $label, $badge]): ?>
      <a class="adm-link" href="<?= e(url('admin/' . $file)) ?>"<?= $active === $file ? ' aria-current="page"' : '' ?>>
        <i class="fa-solid <?= e($icon) ?>"></i><span><?= e($label) ?><?= $badge ? ' (' . $badge . ')' : '' ?></span></a>
    <?php endforeach; ?>
    <a class="adm-link" href="<?= e(url('')) ?>"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>View site</span></a>
    <a class="adm-link" href="<?= e(url('logout.php')) ?>"><i class="fa-solid fa-right-from-bracket"></i><span>Sign out</span></a>
  </aside>
  <main class="adm-main" id="main">
    <?php if ($f = flash()): ?><div class="flash flash-<?= e($f['type']) ?>" role="status" style="margin:0 0 20px"><?= e($f['msg']) ?></div><?php endif; ?>
<?php
    return $admin;
}

function adm_foot(): void
{
    ?>
  </main>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>?v=4" defer></script>
</body>
</html>
<?php
}
