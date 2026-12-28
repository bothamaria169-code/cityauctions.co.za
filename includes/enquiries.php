<?php
declare(strict_types=1);

/* Validating and saving enquiries, offers and contact messages. No payment is ever taken here. */

require_once __DIR__ . '/mailer.php';

/**
 * @return array{0: array<string,string>, 1: array<string,mixed>} [errors, clean values]
 */
function validate_enquiry(array $in, ?array $user, ?array $listing): array
{
    $err = [];
    $kind = (string) ($in['kind'] ?? 'enquiry');
    if (!isset(ENQUIRY_KINDS[$kind])) {
        $kind = 'enquiry';
    }
    $name  = trim((string) ($in['full_name'] ?? ($user['full_name'] ?? '')));
    $email = strtolower(trim((string) ($in['email'] ?? ($user['email'] ?? ''))));
    $phone = trim((string) ($in['phone'] ?? ''));
    $msg   = trim((string) ($in['message'] ?? ''));
    $amountRaw = preg_replace('/[\s,R]/i', '', (string) ($in['offer_amount'] ?? ''));
    $amount = null;

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $err['full_name'] = 'Enter your name and surname.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $err['email'] = 'Enter a valid email address.';
    }
    if ($phone !== '' && !preg_match('/^\+?[0-9 ()\-]{9,20}$/', $phone)) {
        $err['phone'] = 'Enter a phone number with digits only, e.g. 082 000 0000.';
    }
    if (in_array($kind, ['offer', 'cash_deal'], true) && $phone === '') {
        $err['phone'] = 'We need a phone number to call you back about an offer.';
    }
    if (mb_strlen($msg) < 10) {
        $err['message'] = 'Tell us a little more (at least 10 characters).';
    } elseif (mb_strlen($msg) > 2000) {
        $err['message'] = 'Please keep your message under 2 000 characters.';
    }
    if ($kind === 'offer') {
        if ($amountRaw === '' || !ctype_digit($amountRaw) || (int) $amountRaw < 100 || (int) $amountRaw > 500000000) {
            $err['offer_amount'] = 'Enter your offer as a whole rand amount, e.g. 85000.';
        } else {
            $amount = (int) $amountRaw;
        }
        if (!$user) {
            $err['form'] = 'Sign in to request a pre-auction offer.';
        } elseif ($user['status'] !== 'approved') {
            $err['form'] = 'Your profile is still awaiting approval. You can send a question now, and request an offer once you are approved.';
        }
        if (!$listing) {
            $err['form'] = 'Choose a lot before requesting an offer.';
        } elseif ($listing['state'] !== 'open') {
            $err['form'] = 'This lot is not open for offers right now. You can still send a question.';
        } elseif ($listing['is_placeholder']) {
            $err['form'] = 'This is a placeholder lot, so offers are switched off. You can still send a question to test the form.';
        }
    }
    if (empty($in['agree'])) {
        $err['agree'] = 'Tick the box so we may contact you about this request.';
    }
    if (trim((string) ($in['website'] ?? '')) !== '') {
        $err['form'] = 'Your message could not be sent.';
    }

    return [$err, ['kind' => $kind, 'full_name' => $name, 'email' => $email, 'phone' => $phone, 'message' => $msg, 'offer_amount' => $amount]];
}

/** Saves the request and emails the office. Returns the reference code. */
function save_enquiry(array $v, ?array $user, ?array $listing): string
{
    $ref = 'CQ-' . strtoupper(bin2hex(random_bytes(3)));
    q('INSERT INTO enquiries (ref_code, user_id, listing_id, kind, full_name, email, phone, offer_amount, message) VALUES (?,?,?,?,?,?,?,?,?)', [
        $ref, $user['id'] ?? null, $listing['id'] ?? null, $v['kind'], $v['full_name'], $v['email'],
        $v['phone'] !== '' ? $v['phone'] : null, $v['offer_amount'], $v['message'],
    ]);

    $lot = $listing ? $listing['lot_no'] . ' ' . $listing['title'] : 'No lot';
    $rows = '<p><b>Reference:</b> ' . e($ref) . '<br><b>Type:</b> ' . e(ENQUIRY_KINDS[$v['kind']]) . '<br><b>Lot:</b> ' . e($lot)
          . '<br><b>From:</b> ' . e($v['full_name']) . ' · ' . e($v['email']) . ' · ' . e($v['phone'] ?: 'no phone')
          . ($v['offer_amount'] !== null ? '<br><b>Offer amount:</b> ' . e(rand_amount($v['offer_amount'])) : '') . '</p>'
          . '<p>' . nl2br(e($v['message'])) . '</p>';

    $office = (string) get_setting('mail_to', '');
    if ($office !== '') {
        send_mail($office, 'New ' . strtolower(ENQUIRY_KINDS[$v['kind']]) . ' ' . $ref, $rows . '<p>Open Admin → Enquiries to reply.</p>', $v['email']);
    }
    send_mail($v['email'], 'We have your request ' . $ref,
        '<p>Hello ' . e($v['full_name']) . ',</p><p>Thank you. We received your request and a member of our team will reply to you.</p>' . $rows
        . '<p><b>Please note:</b> City Auctions never takes payment through its website and never sends bank details in an automatic email. '
        . 'If a payment is needed, our office will send you an invoice. Contact us for payment arrangements.</p>');

    return $ref;
}
