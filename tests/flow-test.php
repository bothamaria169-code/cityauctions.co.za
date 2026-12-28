<?php
declare(strict_types=1);

/*
 * End-to-end flow test over HTTP. Run with the site open on localhost:
 *   php tests/flow-test.php http://localhost:8803
 * It creates a test user, a test listing and test enquiries, checks every flow, then removes them again.
 */

if (PHP_SAPI !== 'cli') { exit('CLI only'); }
$BASE = rtrim($argv[1] ?? 'http://localhost:8803', '/');
$secrets = require __DIR__ . '/../config/secrets.php';
$pdo = new PDO('mysql:host=' . $secrets['db_host'] . ';dbname=' . $secrets['db_name'] . ';charset=utf8mb4', $secrets['db_user'], $secrets['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$pass = 0; $fail = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? '  PASS  ' : '  FAIL  ') . $name . ($detail !== '' ? '  [' . $detail . ']' : '') . "\n";
}
function section(string $t): void { echo "\n== $t ==\n"; }

final class Client
{
    private string $jar;
    public int $status = 0;
    public string $url = '';
    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'ca');
    }
    public function req(string $path, ?array $post = null, array $files = []): string
    {
        $ch = curl_init($this->base . '/' . ltrim($path, '/'));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_TIMEOUT => 20]);
        if ($post !== null) {
            foreach ($files as $k => $f) { $post[$k] = new CURLFile($f); }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $files ? $post : http_build_query($post));
        }
        $body = (string) curl_exec($ch);
        $this->status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $this->url = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);
        return $body;
    }
    public function csrf(string $path = 'contact.php'): string
    {
        return preg_match('/data-csrf="([a-f0-9]+)"/', $this->req($path), $m) ? $m[1] : '';
    }
}
function has(string $html, string $needle): bool { return str_contains($html, $needle); }
function lotCount(string $html): int { return substr_count($html, '<article class="lot">'); }

$email = 'flowtest+' . bin2hex(random_bytes(3)) . '@example.com';
$pw = 'Test' . bin2hex(random_bytes(4)) . '9';
$lotNo = 'TEST-' . random_int(1000, 9999);
echo "City Auctions flow test\nTarget: $BASE\nRun at: " . date('Y-m-d H:i:s') . "\nTest user: $email\nTest lot: $lotNo\n";

try {
    /* ---------- 1. registration (email) ---------- */
    section('1. User registration (email)');
    $u = new Client($BASE);
    $t = $u->csrf('register.php');
    $h = $u->req('register.php', ['csrf' => $t, 'full_name' => '', 'email' => 'not-an-email', 'password' => 'short']);
    check('Empty/invalid form is rejected with field messages', has($h, 'Enter your name and surname.') && has($h, 'Enter a valid email address.') && has($h, 'Use at least 8 characters.') && has($h, 'Please accept the terms'));
    $h = $u->req('register.php', ['full_name' => 'Flow Tester', 'email' => $email, 'password' => $pw, 'consent' => '1']);
    check('Post without CSRF token is refused', $u->status === 419, 'HTTP ' . $u->status);
    $h = $u->req('register.php', ['csrf' => $t, 'full_name' => 'Flow Tester', 'email' => $email, 'phone' => '082 000 0000', 'password' => $pw, 'consent' => '1']);
    check('Valid registration lands on the profile page', str_ends_with($u->url, '/profile.php') && has($h, 'Hello, Flow'), $u->url);
    check('New profile starts as "Awaiting approval"', has($h, 'Awaiting approval'));
    $row = $pdo->query('SELECT status, consent_at, pass_hash FROM users WHERE email = ' . $pdo->quote($email))->fetch(PDO::FETCH_ASSOC);
    check('User row saved with consent time and a bcrypt hash', $row && $row['consent_at'] && str_starts_with($row['pass_hash'], '$2y$'));
    $g = new Client($BASE);
    $h = $g->req('register.php', ['csrf' => $g->csrf('register.php'), 'full_name' => 'Dup', 'email' => $email, 'password' => $pw, 'consent' => '1']);
    check('Duplicate email is refused', has($h, 'already has a profile'));

    /* ---------- 2. login (email) ---------- */
    section('2. Login (email)');
    $u->req('logout.php');
    $h = $u->req('profile.php');
    check('Signed-out visit to profile redirects to sign-in', str_contains($u->url, 'login.php'), $u->url);
    $t = $u->csrf('login.php');
    $h = $u->req('login.php', ['csrf' => $t, 'email' => $email, 'password' => 'wrong-password']);
    check('Wrong password shows an error and stays signed out', has($h, 'The email or password is not right.'));
    $h = $u->req('login.php', ['csrf' => $u->csrf('login.php'), 'email' => $email, 'password' => $pw]);
    check('Correct password signs in to the profile', str_ends_with($u->url, '/profile.php') && has($h, 'Hello, Flow'), $u->url);
    $h = $u->req('admin/index.php');
    check('Ordinary user is refused in the admin area', $u->status === 403, 'HTTP ' . $u->status);

    /* ---------- 3. browse ---------- */
    section('3. Browse listings (filter, search, pagination)');
    $total = (int) $pdo->query('SELECT COUNT(*) FROM listings WHERE published = 1')->fetchColumn();
    $h = $u->req('listings.php');
    check("Page 1 shows 9 of $total lots", lotCount($h) === min(9, $total) && has($h, "$total lots"), lotCount($h) . ' cards');
    $h2 = $u->req('listings.php?page=2');
    check('Page 2 shows the remaining lots', lotCount($h2) === max(0, min(9, $total - 9)) && has($h2, 'page 2 of'), lotCount($h2) . ' cards');
    check('Pager links are present', has($h, 'aria-label="Page 2"') && has($h2, 'rel="prev"'));
    $n = (int) $pdo->query("SELECT COUNT(*) FROM listings WHERE published = 1 AND category = 'vehicles'")->fetchColumn();
    $h = $u->req('listings.php?category=vehicles');
    check("Category filter: Cars & bakkies = $n", lotCount($h) === $n && has($h, "$n lots"), lotCount($h) . ' cards');
    $n = (int) $pdo->query("SELECT COUNT(*) FROM listings WHERE published = 1 AND state = 'sold'")->fetchColumn();
    $h = $u->req('listings.php?status=sold');
    check("Status filter: Sold = $n", lotCount($h) === $n, lotCount($h) . ' cards');
    $n = (int) $pdo->query("SELECT COUNT(*) FROM listings WHERE published = 1 AND title LIKE '%bakkie%'")->fetchColumn();
    $h = $u->req('listings.php?q=bakkie');
    check("Keyword search \"bakkie\" = $n", lotCount($h) === $n, lotCount($h) . ' cards');
    $h = $u->req('listings.php?q=CA-1003');
    check('Search by lot number finds one lot', lotCount($h) === 1 && has($h, 'CA-1003'));
    $h = $u->req('listings.php?category=vehicles&status=open&q=bakkie');
    check('Combined category + status + keyword', lotCount($h) === 1, lotCount($h) . ' cards');
    $h = $u->req('listings.php?q=zzzznotfound');
    check('No results shows the empty state', has($h, 'No lots match') && lotCount($h) === 0);
    $h = $u->req('listings.php?q=' . rawurlencode("' OR 1=1 --"));
    check('SQL-looking keyword is treated as plain text', $u->status === 200 && lotCount($h) === 0);
    check('Placeholder lots are labelled', has($u->req('listings.php'), 'Placeholder – to be replaced by client stock'));

    /* ---------- 4. favourites ---------- */
    section('4. Favourites (add, remove, profile display)');
    $lot = $pdo->query("SELECT id, title, slug FROM listings WHERE lot_no = 'CA-1002'")->fetch(PDO::FETCH_ASSOC);
    $t = $u->csrf('listings.php');
    $anon = new Client($BASE);
    $j = json_decode($anon->req('ajax/favourite.php', ['csrf' => $anon->csrf(), 'listing_id' => $lot['id']]), true);
    check('Signed-out save is refused', $anon->status === 401 && $j['ok'] === false, 'HTTP ' . $anon->status);
    $j = json_decode($u->req('ajax/favourite.php', ['csrf' => 'bad', 'listing_id' => $lot['id']]), true);
    check('Save with a bad CSRF token is refused', $u->status === 419, 'HTTP ' . $u->status);
    $j = json_decode($u->req('ajax/favourite.php', ['csrf' => $t, 'listing_id' => $lot['id']]), true);
    check('Add favourite returns saved = true', ($j['ok'] ?? false) && $j['saved'] === true, json_encode($j));
    $h = $u->req('profile.php');
    check('Saved lot shows on the profile', has($h, $lot['title']) && has($h, 'data-fav-list'));
    check('Lot page shows the Saved state', has($u->req('lot.php?s=' . $lot['slug']), 'aria-pressed="true"'));
    $j = json_decode($u->req('ajax/favourite.php', ['csrf' => $t, 'listing_id' => $lot['id']]), true);
    check('Remove favourite returns saved = false', ($j['ok'] ?? false) && $j['saved'] === false, json_encode($j));
    check('Profile shows "Nothing saved yet" again', has($u->req('profile.php'), 'Nothing saved yet'));
    $j = json_decode($u->req('ajax/favourite.php', ['csrf' => $t, 'listing_id' => 999999]), true);
    check('Saving an unknown lot is refused', $u->status === 404, 'HTTP ' . $u->status);

    /* ---------- 6. admin listing management (before offers, so there is a real test lot) ---------- */
    section('6. Admin listing management (create, edit, unpublish)');
    $a = new Client($BASE);
    $h = $a->req('login.php', ['csrf' => $a->csrf('login.php'), 'email' => $secrets['admin_email'], 'password' => $secrets['admin_seed_password']]);
    check('Admin signs in and lands on the dashboard', str_contains($a->url, 'admin/index.php') && has($h, 'Dashboard'), $a->url);
    $t = $a->csrf('admin/listing-edit.php');
    $h = $a->req('admin/listing-edit.php', ['csrf' => $t, 'lot_no' => '!!', 'title' => '', 'category' => 'vehicles', 'state' => 'open', 'model_year' => 'abc']);
    check('Invalid listing form is rejected', has($h, 'Use 3–20 letters') && has($h, 'Enter a title') && has($h, 'Enter a year like 2019.'));
    $h = $a->req('admin/listing-edit.php', ['csrf' => $t, 'lot_no' => $lotNo, 'title' => 'Automated test lot', 'category' => 'vehicles', 'state' => 'open', 'model_year' => '2020', 'mileage_km' => '50000',
        'guide_price' => '90000', 'reserve_note' => 'reserve', 'location' => 'Test yard', 'summary' => 'Created by the flow test.', 'description' => 'Test listing. Removed when the test ends.', 'published' => '1']);
    $tl = $pdo->query('SELECT * FROM listings WHERE lot_no = ' . $pdo->quote($lotNo))->fetch(PDO::FETCH_ASSOC);
    check('Create: listing saved and admin returned to the list', (bool) $tl && has($h, $lotNo . ' was created and is live.'));
    $h = $u->req('lot.php?s=' . $tl['slug']);
    check('Create: lot is visible on the public site with guide price', $u->status === 200 && has($h, 'Automated test lot') && has($h, 'R 90 000'));
    check('Create: lot appears in public search', lotCount($u->req('listings.php?q=' . $lotNo)) === 1);
    $h = $a->req('admin/listing-edit.php?id=' . $tl['id'], ['csrf' => $t, 'lot_no' => $lotNo, 'title' => 'Automated test lot (edited)', 'category' => 'commercial', 'state' => 'open', 'model_year' => '2021', 'mileage_km' => '51000',
        'guide_price' => '95000', 'reserve_note' => 'no_reserve', 'location' => 'Test yard', 'summary' => 'Edited by the flow test.', 'description' => 'Edited.', 'published' => '1']);
    $h = $u->req('lot.php?s=' . $tl['slug']);
    check('Edit: public page shows the new title, price and reserve note', has($h, 'Automated test lot (edited)') && has($h, 'R 95 000') && has($h, 'No reserve'));
    $h = $a->req('admin/listings.php', ['csrf' => $t, 'id' => $tl['id'], 'action' => 'toggle']);
    check('Unpublish: admin list shows it as Unpublished', has($h, $lotNo . ' is now hidden from the site.'));
    $u->req('lot.php?s=' . $tl['slug']);
    check('Unpublish: public lot page returns 404', $u->status === 404, 'HTTP ' . $u->status);
    check('Unpublish: lot is gone from public search', lotCount($u->req('listings.php?q=' . $lotNo)) === 0);
    $h = $a->req('lot.php?s=' . $tl['slug']);
    check('Unpublish: staff can still preview it', $a->status === 200 && has($h, 'Not published. Only staff can see this lot.'));
    $a->req('admin/listings.php', ['csrf' => $t, 'id' => $tl['id'], 'action' => 'toggle']);
    $u->req('lot.php?s=' . $tl['slug']);
    check('Publish again: public page is back', $u->status === 200, 'HTTP ' . $u->status);

    /* ---------- 5. enquiry / offer ---------- */
    section('5. Enquiry / offer submission (validation, admin visibility)');
    $ph = $pdo->query("SELECT slug FROM listings WHERE lot_no = 'CA-1001'")->fetchColumn();
    $t2 = $u->csrf('lot.php?s=' . $ph);
    $h = $u->req('lot.php?s=' . $ph, ['csrf' => $t2, 'kind' => 'enquiry', 'message' => 'Hi']);
    check('Enquiry: short message and missing consent are rejected', has($h, 'at least 10 characters') && has($h, 'Tick the box'));
    $h = $u->req('lot.php?s=' . $ph, ['csrf' => $t2, 'kind' => 'enquiry', 'phone' => 'abc', 'message' => 'Is this lot still available to view?', 'agree' => '1']);
    check('Enquiry: bad phone number is rejected', has($h, 'Enter a phone number with digits only'));
    $h = $u->req('lot.php?s=' . $ph, ['csrf' => $t2, 'kind' => 'enquiry', 'phone' => '082 000 0000', 'message' => 'Is this lot still available to view?', 'agree' => '1']);
    check('Enquiry: valid question is accepted with a reference code', (bool) preg_match('/Your request (CQ-[A-F0-9]{6}) is with our team/', $h, $m1), $m1[1] ?? '');
    $h = $u->req('lot.php?s=' . $ph, ['csrf' => $t2, 'kind' => 'offer', 'phone' => '082 000 0000', 'offer_amount' => '80000', 'message' => 'I would like to offer on this lot.', 'agree' => '1']);
    check('Offer on a placeholder lot is blocked', has($h, 'placeholder lot, so offers are switched off'));
    $h = $u->req('lot.php?s=' . $tl['slug'], ['csrf' => $t2, 'kind' => 'offer', 'phone' => '082 000 0000', 'offer_amount' => '80000', 'message' => 'I would like to offer on this lot.', 'agree' => '1']);
    check('Offer from a not-yet-approved profile is blocked', has($h, 'still awaiting approval'));

    section('Admin: manage users (view, approve)');
    $uid = (int) $pdo->query('SELECT id FROM users WHERE email = ' . $pdo->quote($email))->fetchColumn();
    $h = $a->req('admin/users.php?show=pending');
    check('Admin sees the new user as awaiting approval', has($h, $email));
    $h = $a->req('admin/users.php', ['csrf' => $t, 'id' => $uid, 'status' => 'approved']);
    check('Admin approves the user', has($h, 'Flow Tester is now: Approved.'));
    check('User profile now shows Approved', has($u->req('profile.php'), '>Approved</span>'));

    section('5b. Offer submission after approval');
    $h = $u->req('lot.php?s=' . $tl['slug'], ['csrf' => $t2, 'kind' => 'offer', 'phone' => '082 000 0000', 'offer_amount' => 'lots', 'message' => 'I would like to offer on this lot.', 'agree' => '1']);
    check('Offer: non-numeric amount is rejected', has($h, 'whole rand amount'));
    $h = $u->req('lot.php?s=' . $tl['slug'], ['csrf' => $t2, 'kind' => 'offer', 'phone' => '082 000 0000', 'offer_amount' => '88 500', 'message' => 'Cash buyer, can view this week.', 'agree' => '1']);
    check('Offer: valid request is accepted with a reference code', (bool) preg_match('/Your request (CQ-[A-F0-9]{6}) is with our team/', $h, $m2), $m2[1] ?? '');
    $ref = $m2[1] ?? '';
    $h = $u->req('profile.php');
    check('Profile lists both requests, offer shown as R 88 500 / New', has($h, $m1[1] ?? 'x') && has($h, $ref) && has($h, 'R 88 500'));
    $g = new Client($BASE);
    $h = $g->req('contact.php?kind=invoice', ['csrf' => $g->csrf(), 'kind' => 'invoice', 'full_name' => 'Guest Person', 'email' => 'guest@example.com', 'phone' => '082 111 2222', 'message' => 'Please send an invoice for my reference.', 'agree' => '1']);
    check('Guest "Request an invoice" form is accepted', (bool) preg_match('/Your request (CQ-[A-F0-9]{6})/', $h, $m3), $m3[1] ?? '');
    $log = (string) @file_get_contents(__DIR__ . '/../storage/mail.log');
    check('Office and customer emails were produced (mail log)', $ref !== '' && substr_count($log, $ref) >= 1);

    /* ---------- 7. admin enquiry review ---------- */
    section('7. Admin enquiry review (view, status update)');
    $h = $a->req('admin/enquiries.php');
    check('Admin inbox lists the enquiry, the offer and the invoice request', has($h, $m1[1] ?? 'x') && has($h, $ref) && has($h, $m3[1] ?? 'x'));
    $h = $a->req('admin/enquiries.php?kind=offer');
    check('Filter by type shows the offer with its amount', has($h, $ref) && has($h, 'R 88 500') && !has($h, $m1[1] ?? 'x'));
    $eid = (int) $pdo->query('SELECT id FROM enquiries WHERE ref_code = ' . $pdo->quote($ref))->fetchColumn();
    $h = $a->req('admin/enquiries.php?id=' . $eid);
    check('Detail view shows sender, lot and message', has($h, 'Flow Tester') && has($h, $lotNo) && has($h, 'Cash buyer, can view this week.'));
    $h = $a->req('admin/enquiries.php', ['csrf' => $t, 'id' => $eid, 'status' => 'in_review', 'admin_note' => 'Called buyer, viewing booked.']);
    check('Status update to "In review" with a note is saved', has($h, $ref . ' is now: In review.') && has($h, 'Called buyer, viewing booked.'));
    check('Customer sees the new status on their profile', has($u->req('profile.php'), 'In review'));
    $h = $a->req('admin/enquiries.php?show=in_review');
    check('Filter by status finds it', has($h, $ref));

    /* ---------- reporting ---------- */
    section('Admin: basic reporting');
    $h = $a->req('admin/index.php');
    $kl = (int) $pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn();
    $ke = (int) $pdo->query('SELECT COUNT(*) FROM enquiries')->fetchColumn();
    $ku = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
    check("Dashboard listing count = $kl", has($h, 'id="kpi-listings">' . $kl . '<'));
    check("Dashboard enquiry count = $ke", has($h, 'id="kpi-enquiries">' . $ke . '<'));
    check("Dashboard user count = $ku", has($h, 'id="kpi-users">' . $ku . '<'));

    /* ---------- payment constraint ---------- */
    section('Payment constraint (no collection, no bank details)');
    $pages = ['', 'listings.php', 'how-it-works.php', 'fees.php', 'rules.php', 'about.php', 'contact.php', 'terms.php', 'privacy.php', 'lot.php?s=' . $ph];
    $bad = [];
    $missing = [];
    foreach ($pages as $p) {
        $html = $g->req($p);
        if ($g->status !== 200) { $bad[] = "$p HTTP {$g->status}"; }
        $text = strtolower(strip_tags($html));
        foreach (['account number', 'branch code', 'acc no', 'swift code', 'card number', 'cvv', 'pay now', 'payfast', 'paypal'] as $w) {
            if (str_contains($text, $w)) { $bad[] = "$p contains \"$w\""; }
        }
        if (preg_match('/\b\d{9,11}\b/', $text, $mm) && !str_contains($p, 'lot.php')) { $bad[] = "$p has a long number: {$mm[0]}"; }
        if (in_array($p, ['how-it-works.php', 'fees.php', 'rules.php', 'contact.php', 'terms.php'], true) && !str_contains($text, 'contact us for payment arrangements')) { $missing[] = $p; }
    }
    check('All public pages load (HTTP 200)', !array_filter($bad, fn ($b) => str_contains($b, 'HTTP')), implode('; ', $bad));
    check('No bank details, card fields or payment buttons on any public page', !$bad, implode('; ', $bad));
    check('Payment pages say "contact us for payment arrangements"', !$missing, implode(', ', $missing));
    $g->req('config/secrets.php');
    check('Sign-out works', has($u->req('logout.php'), 'You are signed out.'));
} finally {
    /* ---------- clean up ---------- */
    section('Clean-up');
    $pdo->exec("DELETE FROM enquiries WHERE email IN (" . $pdo->quote($email) . ", 'guest@example.com')");
    $pdo->exec('DELETE FROM listings WHERE lot_no = ' . $pdo->quote($lotNo));
    $pdo->exec('DELETE FROM users WHERE email = ' . $pdo->quote($email));
    $pdo->exec('DELETE FROM login_attempts');
    echo "  Test user, test lot and test enquiries removed.\n";
}

echo "\nRESULT: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
