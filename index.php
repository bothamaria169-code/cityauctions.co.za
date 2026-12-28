<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$board  = q("SELECT * FROM listings WHERE published = 1 ORDER BY FIELD(state,'open','upcoming','under_offer','sold'), updated_at DESC LIMIT 6")->fetchAll();
$latest = q("SELECT * FROM listings WHERE published = 1 AND state IN ('open','upcoming') ORDER BY created_at DESC, id DESC LIMIT 6")->fetchAll();
$counts = q('SELECT category, COUNT(*) n FROM listings WHERE published = 1 GROUP BY category')->fetchAll(PDO::FETCH_KEY_PAIR);
$total  = array_sum(array_map('intval', $counts));
$favs   = my_favourite_ids();
$hasPlaceholders = (bool) q('SELECT 1 FROM listings WHERE published = 1 AND is_placeholder = 1 LIMIT 1')->fetchColumn();

page_head(SITE_NAME, 'City Auctions lists vehicles, equipment and general goods in plain language. Browse the lots, ask a question or request a pre-auction offer. No online payments.');
?>
<section class="hero">
  <div class="wrap hero-in">
    <div>
      <p class="eyebrow">City Auctions · the lot board</p>
      <h1>The city sells. <em>You get first look.</em></h1>
      <p class="lead">Cars, bakkies, trucks, machines and office clear-outs, each one listed with the facts you need. Pick a lot, ask us anything, or put a pre-auction offer on the table. A person answers every request.</p>
      <div class="hero-cta">
        <a class="btn btn-signal" href="<?= e(url('listings.php')) ?>">Browse the lots <i class="fa-solid fa-arrow-right"></i></a>
        <a class="btn btn-ghost" href="<?= e(url('how-it-works.php')) ?>">How buying works</a>
      </div>
    </div>
    <div class="board" aria-label="Lot board">
      <div class="board-head"><span><i class="blink"></i>Lot board</span><span><?= (int) $total ?> on the floor</span></div>
      <?php foreach ($board as $l): $s = STATES[$l['state']]; ?>
        <a class="board-row" href="<?= e(url('lot.php?s=' . rawurlencode($l['slug']))) ?>">
          <b><?= e($l['lot_no']) ?></b>
          <span class="b-title"><?= e($l['title']) ?><small><?= e(CATEGORIES[$l['category']][0] ?? 'General') ?><?= $l['is_placeholder'] ? ' · placeholder' : '' ?></small></span>
          <span class="b-state <?= e($s[1]) ?>"><?= e($s[0]) ?></span>
        </a>
      <?php endforeach; ?>
      <?php if (!$board): ?><div class="board-foot">No lots are listed yet. Check back soon.</div><?php endif; ?>
      <div class="board-foot"><?= $hasPlaceholders ? 'Placeholder lots shown. To be replaced by client stock.' : 'Updated as lots are added.' ?></div>
    </div>
  </div>
</section>

<div class="ticker" aria-hidden="true">
  <div class="ticker-track">
    <?php for ($i = 0; $i < 2; $i++): ?>
      <span>Ask before you offer</span><span>No online payments, ever</span><span>Refundable registration deposit</span><span>Every request answered by a person</span><span>Fees shown before you commit</span>
    <?php endfor; ?>
  </div>
</div>

<section class="section">
  <div class="wrap">
    <div class="sec-head">
      <div><p class="eyebrow">Pick a lane</p><h2>What are you looking for?</h2></div>
      <a class="btn btn-ghost" href="<?= e(url('listings.php')) ?>">See every lot</a>
    </div>
    <div class="tiles">
      <?php foreach (CATEGORIES as $slug => $c): ?>
        <a class="tile" href="<?= e(url('listings.php?category=' . $slug)) ?>">
          <i class="fa-solid <?= e($c[1]) ?>" aria-hidden="true"></i>
          <span><strong><?= e($c[0]) ?></strong><small><?= (int) ($counts[$slug] ?? 0) ?> lots</small></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section-tight">
  <div class="wrap">
    <div class="sec-head">
      <div><p class="eyebrow">Fresh on the floor</p><h2>Latest lots</h2></div>
    </div>
    <?php if ($hasPlaceholders): ?>
      <div class="notice" style="margin-bottom:24px"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
        <p><strong>These are placeholder lots.</strong>They show how listings will look and are to be replaced by client stock. They are not real items and are not for sale.</p></div>
    <?php endif; ?>
    <div class="lots">
      <?php foreach ($latest as $l) { lot_card($l, in_array((int) $l['id'], $favs, true)); } ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="sec-head"><div><p class="eyebrow">Four stops</p><h2>From first look to keys in hand</h2></div></div>
    <div class="route-row">
      <div class="stop"><div class="n">01</div><h3>Register</h3><p>Create a free profile with your email or Google account. We check your details and approve you to make offers.</p></div>
      <div class="stop"><div class="n">02</div><h3>Browse</h3><p>Filter by category and status, search by keyword and save the lots you want to watch.</p></div>
      <div class="stop"><div class="n">03</div><h3>Ask or offer</h3><p>Send a question, or request a pre-auction offer with the amount you have in mind. Nothing is binding until we confirm in writing.</p></div>
      <div class="stop"><div class="n">04</div><h3>We call you</h3><p>Our office answers, sends an invoice if your offer is accepted and explains payment and collection. Contact us for payment arrangements.</p></div>
    </div>
  </div>
</section>

<section class="dark-band section">
  <div class="wrap split">
    <div>
      <p class="eyebrow">Straight talk about money</p>
      <h2>This website never asks you to pay.</h2>
      <p>You will not find bank details, card forms or deposit buttons here. If a deposit, a cash deal or an accepted offer needs payment, our office sends you an invoice and talks you through it. If anyone asks you to pay into an account that was not on a City Auctions invoice, stop and contact us first.</p>
      <div class="hero-cta">
        <a class="btn btn-signal" href="<?= e(url('fees.php')) ?>">See fees &amp; deposit</a>
        <a class="btn btn-ghost" href="<?= e(url('contact.php?kind=invoice')) ?>">Request an invoice</a>
      </div>
    </div>
    <div class="card">
      <h3>Before you buy</h3>
      <ul class="ticks">
        <li>Read the lot page and ask for anything that is missing.</li>
        <li>View the item in person where viewing is offered.</li>
        <li>Have your ID and proof of address ready (FICA).</li>
        <li>Ask for the full cost: price, premium, fees and VAT.</li>
      </ul>
      <a href="<?= e(url('rules.php')) ?>">Auction rules and FICA list</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap split split-even">
    <div>
      <p class="eyebrow">Questions</p>
      <h2>Asked often</h2>
      <p class="lead">Short answers. The long ones are on the how-it-works page.</p>
      <a class="btn btn-dark" href="<?= e(url('contact.php')) ?>">Ask your own</a>
    </div>
    <div>
      <details class="faq"><summary>Can I bid live on this website?</summary><div>No. This site lists lots and takes questions and offer requests. Our office handles every offer by phone or email.</div></details>
      <details class="faq"><summary>Is a pre-auction offer binding?</summary><div>Not when you send it. It becomes a deal only when we confirm acceptance in writing and you accept our invoice and terms.</div></details>
      <details class="faq"><summary>Do I pay a registration fee here?</summary><div>No. Creating a profile is free. If an auction needs a refundable registration deposit, our office tells you the amount and how to arrange it. Contact us for payment arrangements.</div></details>
      <details class="faq"><summary>Why do some lots say "Placeholder"?</summary><div>They are samples that show the layout until real stock is loaded. They are not real items and cannot be bought.</div></details>
    </div>
  </div>
</section>
<?php page_foot();
