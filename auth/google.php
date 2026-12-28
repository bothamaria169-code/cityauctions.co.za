<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

/* Google sign-in and sign-up (OAuth 2.0 authorisation-code flow). */

$clientId = (string) get_setting('google_client_id', '');
$secret   = (string) get_setting('google_client_secret', '');
$redirect = abs_url('auth/google.php');

if ($clientId === '' || $secret === '') {
    flash('Google sign-in is not switched on yet. Please use your email and password.', 'info');
    redirect('login.php');
}

if (isset($_GET['start'])) {
    $_SESSION['g_state'] = bin2hex(random_bytes(16));
    $_SESSION['g_next']  = safe_next($_GET['next'] ?? null);
    redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $clientId,
        'redirect_uri' => $redirect,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $_SESSION['g_state'],
        'prompt' => 'select_account',
    ]));
}

function google_fail(string $why): never
{
    error_log('Google sign-in: ' . $why);
    flash('Google sign-in did not complete. Please try again or use your email and password.', 'err');
    redirect('login.php');
}

function http_json(string $url, ?array $post = null, array $headers = []): ?array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => $headers]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($body === false) {
        error_log('Google HTTP error: ' . $err);
        return null;
    }
    $j = json_decode((string) $body, true);
    return is_array($j) ? $j : null;
}

$state = (string) ($_GET['state'] ?? '');
if (isset($_GET['error']) || empty($_GET['code']) || $state === '' || !hash_equals((string) ($_SESSION['g_state'] ?? ''), $state)) {
    google_fail('bad state or cancelled');
}
unset($_SESSION['g_state']);

$tok = http_json('https://oauth2.googleapis.com/token', [
    'code' => (string) $_GET['code'], 'client_id' => $clientId, 'client_secret' => $secret,
    'redirect_uri' => $redirect, 'grant_type' => 'authorization_code',
]);
if (empty($tok['access_token'])) {
    google_fail('no token: ' . json_encode($tok['error'] ?? null));
}
$info = http_json('https://openidconnect.googleapis.com/v1/userinfo', null, ['Authorization: Bearer ' . $tok['access_token']]);
if (empty($info['sub']) || empty($info['email']) || empty($info['email_verified'])) {
    google_fail('no verified email');
}

$gid   = (string) $info['sub'];
$email = strtolower((string) $info['email']);
$name  = mb_substr(trim((string) ($info['name'] ?? '')) ?: strstr($email, '@', true), 0, 120);

$user = q('SELECT * FROM users WHERE google_id = ? OR email = ? ORDER BY (google_id = ?) DESC LIMIT 1', [$gid, $email, $gid])->fetch();
$isNew = false;
if (!$user) {
    q("INSERT INTO users (full_name, email, google_id, consent_at) VALUES (?,?,?,NOW())", [$name, $email, $gid]);
    $user = q('SELECT * FROM users WHERE id = ?', [(int) db()->lastInsertId()])->fetch();
    $isNew = true;
} elseif (!$user['google_id']) {
    q('UPDATE users SET google_id = ? WHERE id = ?', [$gid, $user['id']]);
}
if ($user['status'] === 'suspended') {
    flash('This profile has been suspended. Contact us for help.', 'err');
    redirect('login.php');
}

sign_in((int) $user['id']);
audit($isNew ? 'register' : 'login', 'google');
$next = safe_next($_SESSION['g_next'] ?? null);
unset($_SESSION['g_next']);
flash($isNew ? 'Welcome to City Auctions. Your profile is awaiting approval. You can browse, save lots and ask questions now.' : 'Signed in with Google.');
redirect($user['role'] === 'admin' && $next === 'profile.php' ? 'admin/index.php' : $next);
