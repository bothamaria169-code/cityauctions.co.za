<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

page_head('Privacy notice', 'How City Auctions collects, uses and protects your personal information under POPIA.');
page_banner('Legal', 'Privacy notice', 'Last updated ' . date('j F Y', filemtime(__FILE__)) . '.');
?>
<section class="section"><div class="wrap prose">
  <h2>What we collect</h2>
  <ul>
    <li><b>Profile:</b> your name, email address, phone number (if you give it) and, if you use Google sign-in, your Google account ID.</li>
    <li><b>Requests:</b> the questions, offer requests and messages you send, and the lot they are about.</li>
    <li><b>Saved lots:</b> the lots you mark as favourites.</li>
    <li><b>Lot alerts:</b> if you set one, your email address and what you are looking for. We keep it until you switch the alert off, which you can do from any alert email.</li>
    <li><b>Security records:</b> sign-in attempts and the IP address they came from.</li>
  </ul>
  <p>We do not collect payment card details, banking details or ID documents through this website.</p>
  <h2>Why we use it</h2>
  <p>To run your profile, answer your requests, approve buyers and keep the website secure. We do not sell your information or use it for unrelated marketing.</p>
  <h2>Google sign-in</h2>
  <p>If you choose Google sign-in, Google tells us your name, email address and account ID. We do not receive your Google password and we do not read your Google data.</p>
  <h2>Who sees it</h2>
  <p>City Auctions staff who handle requests, and service providers who host the website and deliver email on our behalf.</p>
  <h2>How long we keep it</h2>
  <p>For as long as your profile is open, and afterwards only where the law requires records of a transaction.</p>
  <h2>Your rights under POPIA</h2>
  <p>You may see, correct or delete your information. In <a href="<?= e(url('profile.php#account')) ?>">My profile</a> you can download your data and delete your profile yourself. You may also complain to the Information Regulator of South Africa.</p>
  <h2>Cookies</h2>
  <p>We use one essential cookie to keep you signed in. Your light or dark theme choice is stored in your browser. There are no advertising cookies.</p>
  <h2>Contact</h2>
  <p>For privacy questions, <a href="<?= e(url('contact.php')) ?>">contact us</a>.</p>
</div></section>
<?php page_foot();
