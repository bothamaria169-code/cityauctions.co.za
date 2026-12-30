<?php
declare(strict_types=1);

/* Lot alerts: a visitor leaves an email and what they are looking for; we email them when a matching lot is listed. */

require_once __DIR__ . '/mailer.php';

const ALERTS_PER_EMAIL   = 5;   // most alerts one address may hold
const ALERT_LOTS_PER_MAIL = 6;  // most lots listed in one email

/**
 * SQL conditions (on alias l) for the lots an alert is about.
 * Placeholder lots never match: an alert is only ever about real stock.
 * @return array{0: string, 1: array<int, mixed>}
 */
function alert_where(array $a): array
{
    $w = ["l.published = 1", "l.is_placeholder = 0", "l.state IN ('upcoming','open')"];
    $args = [];
    if (!empty($a['category']))  { $w[] = 'l.category = ?';  $args[] = $a['category']; }
    if (!empty($a['make']))      { $w[] = 'LOWER(l.make) = ?'; $args[] = mb_strtolower((string) $a['make']); }
    if (!empty($a['body_type'])) { $w[] = 'l.body_type = ?'; $args[] = $a['body_type']; }
    if (!empty($a['max_price'])) { $w[] = 'l.guide_price IS NOT NULL AND l.guide_price <= ?'; $args[] = (int) $a['max_price']; }
    if (!empty($a['year_from'])) { $w[] = 'l.model_year >= ?'; $args[] = (int) $a['year_from']; }
    if (!empty($a['year_to']))   { $w[] = 'l.model_year <= ?'; $args[] = (int) $a['year_to']; }
    return [implode(' AND ', $w), $args];
}

/** Plain-language summary of an alert, e.g. "Cars & bakkies · Toyota · up to R 150 000". */
function alert_summary(array $a): string
{
    $bits = [];
    if (!empty($a['category']) && isset(CATEGORIES[$a['category']])) { $bits[] = CATEGORIES[$a['category']][0]; }
    if (!empty($a['make'])) { $bits[] = (string) $a['make']; }
    if (!empty($a['body_type']) && isset(BODY_TYPES[$a['body_type']])) { $bits[] = BODY_TYPES[$a['body_type']]; }
    if (!empty($a['max_price'])) { $bits[] = 'guide price up to ' . rand_amount((int) $a['max_price']); }
    if (!empty($a['year_from']) && !empty($a['year_to'])) { $bits[] = $a['year_from'] . ' to ' . $a['year_to']; }
    elseif (!empty($a['year_from'])) { $bits[] = $a['year_from'] . ' or newer'; }
    elseif (!empty($a['year_to'])) { $bits[] = $a['year_to'] . ' or older'; }
    return $bits ? implode(' · ', $bits) : 'Every new lot';
}

/**
 * Checks the alert form.
 * @return array{0: array<string,string>, 1: array<string,mixed>} [errors, clean values]
 */
function validate_alert(array $in): array
{
    $err = [];
    $email = strtolower(trim((string) ($in['email'] ?? '')));
    $category = (string) ($in['category'] ?? '');
    $body = (string) ($in['body_type'] ?? '');
    $make = mb_substr(trim((string) ($in['make'] ?? '')), 0, 40);
    $num = fn (string $k): string => (string) preg_replace('/[\s,R]/i', '', (string) ($in[$k] ?? ''));
    $price = $num('max_price'); $from = $num('year_from'); $to = $num('year_to');
    $maxYear = (int) date('Y') + 1;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) { $err['email'] = 'Enter a valid email address.'; }
    if (!isset(CATEGORIES[$category])) { $category = ''; }
    if (!isset(BODY_TYPES[$body])) { $body = ''; }
    if ($make !== '' && !preg_match('/^[\p{L}0-9 .\-]{2,40}$/u', $make)) { $err['make'] = 'Use letters and numbers only, e.g. Toyota.'; }
    if ($price !== '' && (!ctype_digit($price) || (int) $price < 1000 || (int) $price > 500000000)) { $err['max_price'] = 'Enter rand as a whole number, e.g. 150000.'; }
    foreach (['year_from' => $from, 'year_to' => $to] as $k => $y) {
        if ($y !== '' && (!ctype_digit($y) || (int) $y < 1950 || (int) $y > $maxYear)) { $err[$k] = 'Enter a year like 2019.'; }
    }
    if (!isset($err['year_from'], $err['year_to']) && $from !== '' && $to !== '' && (int) $from > (int) $to) { $err['year_to'] = 'The last year must not be before the first year.'; }
    if (empty($in['agree'])) { $err['agree'] = 'Tick the box so we may email you about matching lots.'; }
    if (trim((string) ($in['website'] ?? '')) !== '') { $err['form'] = 'Your alert could not be saved.'; }

    return [$err, [
        'email' => $email, 'category' => $category ?: null, 'make' => $make ?: null, 'body_type' => $body ?: null,
        'max_price' => $price === '' ? null : (int) $price, 'year_from' => $from === '' ? null : (int) $from, 'year_to' => $to === '' ? null : (int) $to,
    ]];
}

/** Saves an unconfirmed alert and emails the "switch it on" link. Says nothing about whether the address is known. */
function create_alert(array $v): void
{
    $count = (int) q('SELECT COUNT(*) FROM alerts WHERE email = ?', [$v['email']])->fetchColumn();
    if ($count >= ALERTS_PER_EMAIL) {
        return;
    }
    $token = bin2hex(random_bytes(16));
    q('INSERT INTO alerts (email, token, category, make, body_type, max_price, year_from, year_to) VALUES (?,?,?,?,?,?,?,?)',
        [$v['email'], $token, $v['category'], $v['make'], $v['body_type'], $v['max_price'], $v['year_from'], $v['year_to']]);
    send_mail($v['email'], 'Switch on your City Auctions lot alert',
        '<p>Hello,</p><p>Someone asked City Auctions to email this address when a matching lot is listed:</p>'
        . '<p><b>' . e(alert_summary($v)) . '</b></p>'
        . '<p><a href="' . e(abs_url('alerts.php?confirm=' . $token)) . '">Switch this alert on</a></p>'
        . '<p>If this was not you, ignore this email and nothing more will be sent.</p>');
}

/** Switches an alert on. Lots already listed are marked as seen, so only new ones are emailed. */
function confirm_alert(string $token): ?array
{
    $a = q('SELECT * FROM alerts WHERE token = ?', [$token])->fetch();
    if (!$a) {
        return null;
    }
    if (!$a['confirmed_at']) {
        q('UPDATE alerts SET confirmed_at = NOW() WHERE id = ?', [$a['id']]);
        [$w, $args] = alert_where($a);
        q("INSERT IGNORE INTO alert_sent (alert_id, listing_id) SELECT ?, l.id FROM listings l WHERE $w", [$a['id'], ...$args]);
    }
    return $a;
}

/**
 * Emails every switched-on alert that has new matching lots. Called after a listing is saved or published.
 * Never repeats a lot and never sends an empty email. Returns the number of emails sent.
 */
function send_lot_alerts(int $maxEmails = 40): int
{
    $sent = 0;
    $alerts = q('SELECT * FROM alerts WHERE confirmed_at IS NOT NULL ORDER BY COALESCE(last_sent_at, created_at) ASC LIMIT 500')->fetchAll();
    foreach ($alerts as $a) {
        if ($sent >= $maxEmails) {
            break;
        }
        [$w, $args] = alert_where($a);
        $lots = q("SELECT l.* FROM listings l WHERE $w AND NOT EXISTS (SELECT 1 FROM alert_sent s WHERE s.alert_id = ? AND s.listing_id = l.id) ORDER BY l.id DESC LIMIT " . ALERT_LOTS_PER_MAIL,
            [...$args, $a['id']])->fetchAll();
        if (!$lots) {
            continue;
        }
        $list = '';
        foreach ($lots as $l) {
            $facts = array_filter([$l['model_year'] ?: null, $l['mileage_km'] !== null ? number_format((int) $l['mileage_km'], 0, '.', ' ') . ' km' : null,
                'Guide: ' . rand_amount($l['guide_price'] === null ? null : (int) $l['guide_price']), $l['location'] ?: null]);
            $list .= '<p><a href="' . e(abs_url('lot.php?s=' . rawurlencode($l['slug']))) . '"><b>' . e($l['lot_no'] . ' ' . $l['title']) . '</b></a><br>' . e(implode(' · ', $facts)) . '</p>';
        }
        $n = count($lots);
        send_mail($a['email'], ($n === 1 ? 'A new lot matches' : $n . ' new lots match') . ' your City Auctions alert',
            '<p>Hello,</p><p>New on City Auctions for your alert <b>' . e(alert_summary($a)) . '</b>:</p>' . $list
            . '<p><b>Please note:</b> City Auctions never takes payment through its website and never sends bank details in an automatic email. Contact us for payment arrangements.</p>'
            . '<p style="font-size:13px">No longer looking? <a href="' . e(abs_url('alerts.php?stop=' . $a['token'])) . '">Switch this alert off</a> or '
            . '<a href="' . e(abs_url('alerts.php?stop=' . $a['token'] . '&all=1')) . '">switch off all alerts for this address</a>.</p>');
        foreach ($lots as $l) {
            q('INSERT IGNORE INTO alert_sent (alert_id, listing_id) VALUES (?,?)', [$a['id'], $l['id']]);
        }
        q('UPDATE alerts SET last_sent_at = NOW() WHERE id = ?', [$a['id']]);
        $sent++;
    }
    return $sent;
}
