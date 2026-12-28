<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

page_head('Fees & deposit', 'The City Auctions refundable registration deposit, buyer\'s premium, documentation fee and VAT explained in plain language. Contact us for payment arrangements.');
page_banner('The costs', 'Fees & refundable deposit', 'Know the full cost before you commit. Every amount is confirmed on your invoice.');
?>
<section class="section">
  <div class="wrap split">
    <div>
      <p class="eyebrow">Registration deposit</p>
      <h2>A deposit that comes back to you</h2>
      <p>Making a profile on this website is free. A <b>registration deposit</b> is something different: for certain auctions, a buyer puts down a set amount before taking part. It shows the seller that the people making offers are serious.</p>
      <ul class="ticks">
        <li><b>If you buy,</b> the deposit comes off what you owe on your invoice.</li>
        <li><b>If you do not buy,</b> the deposit is refunded to you in full.</li>
        <li><b>The amount</b> depends on the auction and the type of lot. We confirm it before you commit to anything.</li>
        <li><b>When it applies</b> and how long a refund takes are written on the invoice and in the auction rules for that sale.</li>
      </ul>
      <div class="notice"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        <p><strong>You cannot pay a deposit on this website.</strong>There is no payment button and no bank details here. To register for an auction that needs a deposit, send us a request and our office will invoice you. Contact us for payment arrangements.</p></div>
      <div class="hero-cta">
        <a class="btn btn-primary" href="<?= e(url('contact.php?kind=registration')) ?>">Ask about registering</a>
        <a class="btn btn-ghost" href="<?= e(url('contact.php?kind=invoice')) ?>">Request an invoice</a>
      </div>
    </div>
    <aside class="card">
      <h3>Ask us for the full figure</h3>
      <p>Before you make an offer, ask for a written breakdown for that lot. We would rather you know the total early than be surprised later.</p>
      <p class="muted" style="margin:0">Amounts are set per auction and are not published here until the client confirms the fee schedule.</p>
    </aside>
  </div>
</section>

<section class="section-tight">
  <div class="wrap">
    <p class="eyebrow">What a purchase can include</p>
    <h2>The cost of a lot, line by line</h2>
    <div class="tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Line</th><th>What it is</th><th>Amount</th><th>How it is paid</th></tr></thead>
        <tbody>
          <tr><td data-label="Line"><b>Purchase price</b></td><td data-label="What it is">The accepted offer or the final auction price for the lot.</td><td data-label="Amount" class="num">Per lot</td><td data-label="How it is paid">On invoice. Contact us for payment arrangements.</td></tr>
          <tr><td data-label="Line"><b>Registration deposit</b></td><td data-label="What it is">Refundable. Credited to your invoice if you buy, returned if you do not.</td><td data-label="Amount" class="num">Confirmed per auction</td><td data-label="How it is paid">On invoice. Contact us for payment arrangements.</td></tr>
          <tr><td data-label="Line"><b>Buyer's premium</b></td><td data-label="What it is">A percentage of the purchase price charged to the buyer for running the sale.</td><td data-label="Amount" class="num">Confirmed per auction</td><td data-label="How it is paid">Shown on the same invoice.</td></tr>
          <tr><td data-label="Line"><b>Documentation fee</b></td><td data-label="What it is">Covers the paperwork for the sale, such as vehicle documents and release.</td><td data-label="Amount" class="num">Confirmed per lot</td><td data-label="How it is paid">Shown on the same invoice.</td></tr>
          <tr><td data-label="Line"><b>VAT</b></td><td data-label="What it is">Value-added tax at the current rate, where it applies to the price and fees.</td><td data-label="Amount" class="num">Current rate</td><td data-label="How it is paid">Shown on the same invoice.</td></tr>
        </tbody>
      </table>
    </div>
    <p class="muted" style="margin-top:16px">This table explains what each line means. It is not a quote. Your invoice is the only document that states what you owe.</p>
  </div>
</section>

<section class="section">
  <div class="wrap split split-even">
    <div>
      <p class="eyebrow">Paying safely</p>
      <h2>Three checks before any payment</h2>
      <ul class="ticks">
        <li>You have an invoice from our office with your name, the lot number and a reference.</li>
        <li>You have spoken to us on the contact details shown on this website.</li>
        <li>The banking details came on that invoice and nowhere else.</li>
      </ul>
    </div>
    <div>
      <details class="faq"><summary>When do I get my deposit back?</summary><div>If you do not buy, the deposit is refunded in full. The time it takes is stated in the rules for that auction and on your invoice.</div></details>
      <details class="faq"><summary>Can I pay with a card on the site?</summary><div>No. This website does not take payments of any kind. Contact us for payment arrangements.</div></details>
      <details class="faq"><summary>Why are amounts not listed?</summary><div>They differ by auction and lot. We confirm them in writing before you commit, so you always see the total first.</div></details>
    </div>
  </div>
</section>
<?php page_foot();
