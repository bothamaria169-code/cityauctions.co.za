<?php
declare(strict_types=1);

/* City Auctions — loaded by every page: config, database, session, security, helpers. */

require_once __DIR__ . '/../config/config.php';

date_default_timezone_set('Africa/Johannesburg');
mb_internal_encoding('UTF-8');

/* ---------- secrets + base URL ---------- */

function secret(string $key, mixed $default = null): mixed
{
    static $s = null;
    if ($s === null) {
        $file = __DIR__ . '/../config/secrets.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('Set-up is not finished: config/secrets.php is missing. Copy config/secrets.example.php, fill it in and upload it.');
        }
        $s = require $file;
    }
    return $s[$key] ?? $default;
}

/** Folder the site lives in, relative to the web root ('' at the top of a domain). */
function base_path(): string
{
    static $b = null;
    if ($b === null) {
        $doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
        $b = ($doc !== '' && str_starts_with(strtolower($root), strtolower($doc))) ? rtrim(substr($root, strlen($doc)), '/') : '';
    }
    return $b;
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function abs_url(string $path = ''): string
{
    return rtrim((string) secret('site_url', ''), '/') . '/' . ltrim($path, '/');
}

/* ---------- database ---------- */

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . secret('db_host') . ';dbname=' . secret('db_name') . ';charset=utf8mb4',
                (string) secret('db_user'),
                (string) secret('db_pass'),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $ex) {
            error_log('DB connect failed: ' . $ex->getMessage());
            http_response_code(500);
            exit('City Auctions cannot reach its database. Check the database name, user and password in config/secrets.php.');
        }
    }
    return $pdo;
}

function q(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}

/* ---------- session + headers ---------- */

if (PHP_SAPI !== 'cli') {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('cityauc');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

require_once __DIR__ . '/../database/migrate.php';
run_migrations();

/* ---------- output + forms ---------- */

function e(mixed $v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_ok(): bool
{
    $sent = (string) ($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return $sent !== '' && hash_equals(csrf_token(), $sent);
}

function require_csrf(): void
{
    if (!csrf_ok()) {
        http_response_code(419);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $path): never
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

/** Only allow redirects back into this site. */
function safe_next(?string $next, string $fallback = 'profile.php'): string
{
    $next = (string) $next;
    return preg_match('#^[a-z0-9_\-/]+\.php(\?[\w=&%\-\.]*)?$#i', $next) ? $next : $fallback;
}

/* ---------- settings ---------- */

function get_setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (q('SELECT k, v FROM settings') as $r) {
            $cache[$r['k']] = $r['v'];
        }
    }
    $v = $cache[$key] ?? '';
    if ($v !== '') {
        return $v;
    }
    $s = secret($key);
    return ($s !== null && $s !== '' && $s !== 'CHANGE_ME') ? (string) $s : $default;
}

function set_setting(string $key, string $value): void
{
    q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$key, $value]);
}

/* ---------- auth ---------- */

function current_user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = q('SELECT * FROM users WHERE id = ?', [(int) $_SESSION['uid']])->fetch() ?: null;
            if ($u && $u['status'] === 'suspended') {
                unset($_SESSION['uid']);
                $u = null;
            }
        }
    }
    return $u;
}

function sign_in(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $userId;
    q('UPDATE users SET last_login = NOW() WHERE id = ?', [$userId]);
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        $here = ltrim(substr((string) ($_SERVER['REQUEST_URI'] ?? ''), strlen(base_path())), '/');
        flash('Please sign in to continue.', 'info');
        redirect('login.php?next=' . rawurlencode($here));
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('This page is for City Auctions staff only.');
    }
    return $u;
}

function client_ip(): string
{
    // Only when the web server accepts traffic from Cloudflare alone (see docs/SETUP-GUIDE.md).
    $cf = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
    if (secret('behind_cloudflare', false) && filter_var($cf, FILTER_VALIDATE_IP)) {
        return substr($cf, 0, 45);
    }
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/** True when this IP/key has made $max or more attempts in the last $minutes. */
function too_many_attempts(string $bucket, int $max = 6, int $minutes = 15): bool
{
    $n = (int) q(
        'SELECT COUNT(*) FROM login_attempts WHERE bucket = ? AND ip = ? AND created_at > DATE_SUB(NOW(), INTERVAL ' . $minutes . ' MINUTE)',
        [$bucket, client_ip()]
    )->fetchColumn();
    return $n >= $max;
}

function note_attempt(string $bucket): void
{
    q('INSERT INTO login_attempts (bucket, ip) VALUES (?, ?)', [$bucket, client_ip()]);
}

function audit(string $action, string $detail = ''): void
{
    q('INSERT INTO audit_log (user_id, action, detail, ip) VALUES (?, ?, ?, ?)', [current_user()['id'] ?? null, $action, mb_substr($detail, 0, 500), client_ip()]);
}

/* ---------- small helpers ---------- */

function rand_amount(?int $rands): string
{
    return $rands === null ? 'To be confirmed' : 'R ' . number_format($rands, 0, '.', ' ');
}

function nice_date(?string $dt, string $fmt = 'j M Y'): string
{
    return $dt ? date($fmt, strtotime($dt)) : '—';
}

function slugify(string $text): string
{
    $s = strtolower(trim(preg_replace('~[^a-z0-9]+~i', '-', $text) ?? '', '-'));
    return $s !== '' ? $s : 'lot';
}

function listing_image(array $l): string
{
    if (!empty($l['image']) && is_file(__DIR__ . '/../uploads/' . $l['image'])) {
        return url('uploads/' . $l['image']);
    }
    $cat = isset(CATEGORIES[$l['category']]) ? $l['category'] : 'general';
    return url('assets/img/ph-' . $cat . '.svg');
}

function contact(string $key): string
{
    $defaults = [
        'contact_phone'    => '',
        'contact_whatsapp' => '',
        'contact_email'    => '',
        'contact_address'  => '',
    ];
    return (string) get_setting($key, $defaults[$key] ?? '');
}

function page_qs(array $overrides): string
{
    $q = array_merge($_GET, $overrides);
    $q = array_filter($q, fn ($v) => $v !== '' && $v !== null);
    return $q ? '?' . http_build_query($q) : '';
}
