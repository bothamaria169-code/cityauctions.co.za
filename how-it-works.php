<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

page_head('How it works', 'How to register, browse, ask a question, request a pre-auction offer or arrange a cash deal with City Auctions. No online payments.');
page_banner('The route', 'How buying works', 'Four stops from first look to collection. No live bidding and no payments on this website.');
?>
<section class="section">
  <div class="wrap split">
    <div>
      <p class="eyebrow">Start here</p>
      <h2>The short version</h2>
      <ol class="route">
        <li><h3>Register your profile</h3><p>Sign up with your email or your Google account. It is free. We look at your details and mark your profile as approved, usually after a quick call or email. You can browse, save lots and ask questions straight away.</p></li>
        <li><h3>Find a lot</h3><p>Use the filters for category and status, or type a keyword or lot number. Tap <b>Save</b> to keep a lot in your profile.</p></li>
        <li><h3>Ask or offer</h3><p>Every lot page has two choices: <b>Ask a question</b> or <b>Pre-auction offer</b>. Both are forms that go to our office. Neither one takes money.</p></li>
        <li><h3>We reply and arrange the rest</h3><p>A member of our team answers you. If a sale goes ahead we send an invoice and agree payment and collection with you directly. Contact us for payment arrangements.</p></li>
      </ol>
    </div>
    <aside class="card">
      <h3>What this site does not do</h3>
      <ul class="ticks">
        <li>No live or timed online bidding.</li>
        <li>No card payments, EFT forms or deposit buttons.</li>
        <li>No bank details on any page or automatic email.</li>
      </ul>
      <p class="muted" style="margin:0">If someone asks you to pay for a City Auctions lot without an invoice from our office, contact us before you do anything.</p>
    </aside>
  </div>
</section>

<section class="section dark-band" id="offers">
  <div class="wrap">
    <p class="eyebrow">Pre-auction offers</p>
    <h2>See something before sale day? Tell us your number.</h2>
    <div class="split split-even">
      <div>
        <p><b>What it is.</b> A pre-auction offer is a written request to buy a lot before it goes to auction. You name the amount you are willing to pay. The seller can accept it, decline it or come back with a different figure. It is a request, not a bid, and it is not binding when you send it.</p>
        <p><b>Who can send one.</b> Anyone with an approved profile, on a lot marked <b>Open for offers</b>.</p>
        <p><b>What it costs to send.</b> Nothing. You do not pay anything to put an offer forward.</p>
      </div>
      <div class="card" style="color:var(--text)">
        <h3>How to submit</h3>
        <ol style="padding-left:20px;margin:0 0 16px">
          <li>Open the lot and choose <b>Pre-auction offer</b>.</li>
          <li>Type your amount in rand and a short message (finance or cash, when you can view, anything we should know).</li>
          <li>Tick the contact box and press <b>Send request</b>. You get a reference code by email.</li>
        </ol>
        <h3>What happens next</h3>
        <ol style="padding-left:20px;margin:0">
          <li>Our office checks your profile and puts the offer to the seller.</li>
          <li>We reply with one of three answers: accepted, declined or a counter-figure.</li>
          <li>If accepted, we send an invoice showing the price, buyer's premium, fees and VAT. Nothing is final until you accept that invoice and our terms.</li>
          <li>You can follow the status of every request under <b>My profile</b>.</li>
        </ol>
      </div>
    </div>
    <div class="hero-cta"><a class="btn btn-signal" href="<?= e(url('listings.php?status=open')) ?>">See lots open for offers</a></div>
  </div>
</section>

<section class="section" id="cash">
  <div class="wrap">
    <p class="eyebrow">Cash deals</p>
    <h2>Buying outright, without finance</h2>
    <p class="lead">A cash deal means you buy a lot at an agreed price and settle the full invoice yourself, with no finance house involved. This is the order it runs in.</p>
    <div class="route-row" style="margin-top:32px">
      <div class="stop"><div class="n">01</div><h3>Agree the price</h3><p>Send a cash deal request or an offer. We confirm the agreed figure with you in writing.</p></div>
      <div class="stop"><div class="n">02</div><h3>Receive the invoice</h3><p>Our office emails a tax invoice in your name with the full amount: price, buyer's premium, documentation fee and VAT.</p></div>
      <div class="stop"><div class="n">03</div><h3>Arrange payment</h3><p>We explain how and by when to pay, by phone or email, from the contact details on this site. Contact us for payment arrangements.</p></div>
      <div class="stop"><div class="n">04</div><h3>Collect</h3><p>Once payment reflects, we issue a release note and book your collection. Bring your ID. Vehicle papers follow the process we explain on your invoice.</p></div>
    </div>
    <div class="notice" style="margin-top:32px"><i class="fa-solid fa-hand" aria-hidden="true"></i>
      <p><strong>We describe the process here. We do not collect money here.</strong>Banking details are never published on this website and never sent in an automatic email. They appear only on an invoice from our office. If details reach you any other way, phone us before paying.</p></div>
    <div class="hero-cta">
      <a class="btn btn-primary" href="<?= e(url('contact.php?kind=cash_deal')) ?>">Request a cash deal</a>
      <a class="btn btn-ghost" href="<?= e(url('contact.php?kind=invoice')) ?>">Request an invoice</a>
    </div>
  </div>
</section>

<section class="section-tight">
  <div class="wrap split split-even">
    <div class="card">
      <h3>Registration and the refundable deposit</h3>
      <p>Creating a profile is free. Some auctions ask registered buyers for a refundable deposit before they may take part. The amount is set per auction and we tell you before you commit.</p>
      <a class="btn btn-dark" href="<?= e(url('fees.php')) ?>">Fees &amp; deposit explained</a>
    </div>
    <div class="card">
      <h3>Rules and FICA</h3>
      <p>We need to know who we are dealing with. Have your ID and a recent proof of address ready, and read the auction rules before you make an offer.</p>
      <a class="btn btn-dark" href="<?= e(url('rules.php')) ?>">Auction rules &amp; FICA</a>
    </div>
  </div>
</section>
<?php page_foot();
