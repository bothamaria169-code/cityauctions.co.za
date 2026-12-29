<?php
/* Copy this file to secrets.php and fill it in. secrets.php is never committed. */
return [
    'db_host' => 'localhost',
    'db_name' => 'CHANGE_ME',
    'db_user' => 'CHANGE_ME',
    'db_pass' => 'CHANGE_ME',

    'site_url' => 'https://cityauctions.co.za',
    // true only when the web server accepts visitors through Cloudflare alone.
    'behind_cloudflare' => false,

    // First admin account, created on the first page load.
    'admin_email'         => 'admin@cityauctions.co.za',
    'admin_seed_password' => 'CHANGE_ME',
    // Set to a new password to reset the admin, load any page once, then remove it again.
    'admin_reset_password' => '',

    // Google sign-in (Google Cloud Console -> APIs & Services -> Credentials).
    'google_client_id'     => 'CHANGE_ME',
    'google_client_secret' => 'CHANGE_ME',

    // Outgoing email. Leave smtp_host empty to write emails to storage/mail.log instead.
    'smtp_host' => '',
    'smtp_port' => 465,
    'smtp_user' => '',
    'smtp_pass' => '',
    'mail_from' => 'hello@cityauctions.co.za',
    'mail_to'   => 'hello@cityauctions.co.za',
];
