<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

page_head('Auction rules & FICA', 'What City Auctions needs from buyers: FICA documents, how lots are sold and what to check before you make an offer.');
page_banner('The rules', 'Auction rules & FICA', 'Read this before you make an offer. The signed rules for each auction are sent to registered buyers.');
?>
<section class="section">
  <div class="wrap split">
    <div class="prose">
      <h2>FICA: who you are</h2>
      <p>South African law requires us to identify the people we do business with. Before an offer can be accepted we ask for:</p>
      <ul>
        <li>A clear copy of your South African ID, or your passport if you are not a citizen.</li>
        <li>Proof of your home address that is not older than three months.</li>
        <li>For a company: registration documents, a letter authorising you to act, and the ID of the person signing.</li>
      </ul>
      <p>We ask for these by email once you make an offer. Do not upload them anywhere on this website.</p>

      <h2>How lots are sold</h2>
      <ul>
        <li>Lots are sold as they stand. View the item where viewing is offered and ask questions before you offer.</li>
        <li>A guide price is an indication only. It is not the selling price.</li>
        <li>Where a reserve applies, the seller may decline any offer below it.</li>
        <li>A request sent through this website is not a bid and not a contract. A sale exists only when we confirm it in writing and you accept the invoice and terms.</li>
        <li>Descriptions are given in good faith from the information supplied to us. Tell us if something does not match what you see.</li>
      </ul>

      <h2>Rules of each auction</h2>
      <p>Each auction has its own written rules under the Consumer Protection Act. They name the auctioneer, give the date, place and time, explain bidder registration and list every cost. Registered buyers receive them before the sale, and you may ask for a copy at any time.</p>

      <h2>Payment and collection</h2>
      <p>Payment is arranged with our office against an invoice. No payment is taken through this website. Collection is booked once payment reflects. Contact us for payment arrangements.</p>
    </div>
    <aside class="card">
      <h3>Not sure about something?</h3>
      <p>Ask before you offer. It costs nothing and a person will answer.</p>
      <a class="btn btn-primary btn-block" href="<?= e(url('contact.php')) ?>">Contact us</a>
      <p class="muted" style="margin:16px 0 0;font-size:.9rem">Auctioneer details and the signed rules are to be added here once supplied by the client.</p>
    </aside>
  </div>
</section>
<?php page_foot();
