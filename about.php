<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

page_head('About', 'City Auctions is an auction house for vehicles, equipment and general goods, built around clear listings and straight answers.');
page_banner('Who we are', 'About City Auctions', 'An auction house for people who want the facts first.');
?>
<section class="section">
  <div class="wrap split">
    <div>
      <p class="eyebrow">The idea</p>
      <h2>Auctions without the guesswork</h2>
      <p class="lead">City Auctions brings vehicles, working equipment and general goods to buyers who would rather read the facts than chase them.</p>
      <p>Every lot gets a number, a plain description and a status you can trust at a glance: coming up, open for offers, under offer or sold. If something is not on the page, ask and we will find out.</p>
      <p>We keep the buying process simple on purpose. You browse and save lots on this website. You send questions and offer requests through a form. Then a person from our office takes it from there, by phone or email.</p>
      <h2 style="margin-top:40px">What we promise</h2>
      <ul class="ticks">
        <li><b>An answer to every request.</b> No request goes into a void. You get a reference code and a reply.</li>
        <li><b>The full cost before you commit.</b> Price, premium, fees and VAT, in writing.</li>
        <li><b>No payments through this website.</b> Money is handled only against an invoice from our office.</li>
        <li><b>Honest listings.</b> We describe lots from the information we are given and correct anything that turns out to be wrong.</li>
        <li><b>Respect for your information.</b> We use your details to handle your request and for nothing else.</li>
      </ul>
    </div>
    <aside class="card">
      <h3>Company details</h3>
      <dl class="spec" style="grid-template-columns:1fr">
        <div><dt>Trading name</dt><dd>City Auctions</dd></div>
        <div><dt>Address</dt><dd><?= e(contact('contact_address') ?: 'To be confirmed') ?></dd></div>
        <div><dt>Phone</dt><dd><?= e(contact('contact_phone') ?: 'To be confirmed') ?></dd></div>
        <div><dt>Email</dt><dd><?= e(contact('contact_email') ?: 'To be confirmed') ?></dd></div>
      </dl>
      <p class="muted" style="margin:16px 0 0;font-size:.9rem">Registration number, auctioneer name and office hours will be added when supplied.</p>
    </aside>
  </div>
</section>
<section class="dark-band section-tight">
  <div class="wrap" style="display:flex;flex-wrap:wrap;gap:16px;justify-content:space-between;align-items:center">
    <h2 style="margin:0">Ready to look around?</h2>
    <div class="hero-cta" style="margin:0"><a class="btn btn-signal" href="<?= e(url('listings.php')) ?>">Browse the lots</a><a class="btn btn-ghost" href="<?= e(url('contact.php')) ?>">Talk to us</a></div>
  </div>
</section>
<?php page_foot();
