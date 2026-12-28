<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

page_head('Terms of use', 'The terms for using the City Auctions website.');
page_banner('Legal', 'Terms of use', 'Last updated ' . date('j F Y', filemtime(__FILE__)) . '.');
?>
<section class="section"><div class="wrap prose">
  <h2>1. What this website is</h2>
  <p>This website shows lots offered by City Auctions and lets you save lots, ask questions and send offer requests. It is an information and enquiry service. It does not run live bidding and it does not take payments.</p>
  <h2>2. Your profile</h2>
  <p>Give us correct details and keep your password to yourself. We may approve, decline or suspend a profile, for example where details cannot be confirmed.</p>
  <h2>3. Requests and offers</h2>
  <p>A question, offer request or cash deal request sent through this website is an invitation to talk. It is not a bid and does not create a contract. A sale exists only when City Auctions confirms it in writing and you accept the invoice and the rules of that auction.</p>
  <h2>4. Listings</h2>
  <p>Descriptions, photos and guide prices are given in good faith from information supplied to us and may change. Lots marked "Placeholder" are samples and are not for sale. Inspect a lot where viewing is offered.</p>
  <h2>5. Payments</h2>
  <p>No payment is collected through this website and no banking details are published on it. Payments are arranged with our office against an invoice. Contact us for payment arrangements. Do not pay anyone who contacts you without an invoice from our office.</p>
  <h2>6. Fees</h2>
  <p>A purchase may include a buyer's premium, a documentation fee and VAT, and some auctions require a refundable registration deposit. These are confirmed in writing before you commit.</p>
  <h2>7. Fair use</h2>
  <p>Do not misuse the website, send false requests, or copy its content for another service.</p>
  <h2>8. Law</h2>
  <p>These terms are governed by the laws of South Africa, including the Consumer Protection Act and the Electronic Communications and Transactions Act. Nothing here limits rights you have under those laws.</p>
  <h2>9. Contact</h2>
  <p>Questions about these terms: <a href="<?= e(url('contact.php')) ?>">contact us</a>.</p>
</div></section>
<?php page_foot();
