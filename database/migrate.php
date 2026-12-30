<?php
declare(strict_types=1);

/* Creates and updates the tables by itself on the first page load after a deploy. */

const SCHEMA_VERSION = 2;

function run_migrations(): void
{
    try {
        $v = (int) db()->query("SELECT v FROM settings WHERE k = 'schema_version'")->fetchColumn();
    } catch (PDOException) {
        $v = 0;
    }

    try {
        if ($v < 1) {
            migrate_v1();
            db()->exec("INSERT INTO settings (k, v) VALUES ('schema_version', '1') ON DUPLICATE KEY UPDATE v = '1'");
        }
        if ($v < 2) {
            migrate_v2();
            db()->exec("INSERT INTO settings (k, v) VALUES ('schema_version', '2') ON DUPLICATE KEY UPDATE v = '2'");
        }
        seed_admin();
    } catch (Throwable $ex) {
        error_log('Migration failed: ' . $ex->getMessage());
        http_response_code(500);
        exit('City Auctions could not set up its database tables. Use a NEW, empty database and check the user has ALL PRIVILEGES. (Details are in the server error log.)');
    }
}

function migrate_v1(): void
{
    $pdo = db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        k VARCHAR(80) NOT NULL PRIMARY KEY,
        v TEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL UNIQUE,
        phone VARCHAR(30) NULL,
        pass_hash VARCHAR(255) NULL,
        google_id VARCHAR(64) NULL UNIQUE,
        role ENUM('user','admin') NOT NULL DEFAULT 'user',
        status ENUM('pending','approved','suspended') NOT NULL DEFAULT 'pending',
        consent_at DATETIME NULL,
        last_login DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_users_status (status),
        INDEX idx_users_role (role)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS listings (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        lot_no VARCHAR(20) NOT NULL UNIQUE,
        slug VARCHAR(160) NOT NULL UNIQUE,
        title VARCHAR(160) NOT NULL,
        category VARCHAR(30) NOT NULL,
        state ENUM('upcoming','open','under_offer','sold') NOT NULL DEFAULT 'upcoming',
        published TINYINT(1) NOT NULL DEFAULT 0,
        is_placeholder TINYINT(1) NOT NULL DEFAULT 0,
        model_year SMALLINT UNSIGNED NULL,
        mileage_km INT UNSIGNED NULL,
        fuel VARCHAR(30) NULL,
        gearbox VARCHAR(30) NULL,
        colour VARCHAR(40) NULL,
        location VARCHAR(80) NULL,
        guide_price INT UNSIGNED NULL,
        reserve_note ENUM('tba','reserve','no_reserve') NOT NULL DEFAULT 'tba',
        sale_date DATE NULL,
        summary VARCHAR(255) NULL,
        description TEXT NULL,
        image VARCHAR(120) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_l_pub (published, state),
        INDEX idx_l_cat (category),
        FULLTEXT idx_l_text (title, summary, description)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS favourites (
        user_id INT UNSIGNED NOT NULL,
        listing_id INT UNSIGNED NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, listing_id),
        CONSTRAINT fk_fav_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_fav_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS enquiries (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        ref_code VARCHAR(16) NOT NULL UNIQUE,
        user_id INT UNSIGNED NULL,
        listing_id INT UNSIGNED NULL,
        kind VARCHAR(20) NOT NULL DEFAULT 'enquiry',
        full_name VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL,
        phone VARCHAR(30) NULL,
        offer_amount INT UNSIGNED NULL,
        message TEXT NOT NULL,
        status ENUM('new','in_review','answered','closed') NOT NULL DEFAULT 'new',
        admin_note TEXT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_e_status (status),
        INDEX idx_e_kind (kind),
        INDEX idx_e_user (user_id),
        CONSTRAINT fk_e_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
        CONSTRAINT fk_e_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        bucket VARCHAR(30) NOT NULL,
        ip VARCHAR(45) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_la (bucket, ip, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        token_hash CHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        INDEX idx_pr (token_hash),
        CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS audit_log (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NULL,
        action VARCHAR(60) NOT NULL,
        detail VARCHAR(500) NULL,
        ip VARCHAR(45) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_al (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if ((int) $pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn() === 0) {
        seed_placeholder_listings();
    }
}

/** Filters, lot facts, extra photos and lot alerts. */
function migrate_v2(): void
{
    $pdo = db();
    $pdo->exec("ALTER TABLE listings
        ADD COLUMN IF NOT EXISTS make VARCHAR(40) NULL AFTER category,
        ADD COLUMN IF NOT EXISTS body_type VARCHAR(20) NULL AFTER make,
        ADD COLUMN IF NOT EXISTS starts TINYINT(1) NULL AFTER colour,
        ADD COLUMN IF NOT EXISTS has_key TINYINT(1) NULL AFTER starts,
        ADD COLUMN IF NOT EXISTS has_spare TINYINT(1) NULL AFTER has_key,
        ADD COLUMN IF NOT EXISTS viewing_note VARCHAR(160) NULL AFTER location,
        ADD INDEX IF NOT EXISTS idx_l_make (make),
        ADD INDEX IF NOT EXISTS idx_l_body (body_type)");

    $pdo->exec("CREATE TABLE IF NOT EXISTS listing_photos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        listing_id INT UNSIGNED NOT NULL,
        file VARCHAR(120) NOT NULL,
        sort SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_lp (listing_id, sort),
        CONSTRAINT fk_lp_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS alerts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(190) NOT NULL,
        token CHAR(32) NOT NULL UNIQUE,
        category VARCHAR(30) NULL,
        make VARCHAR(40) NULL,
        body_type VARCHAR(20) NULL,
        max_price INT UNSIGNED NULL,
        year_from SMALLINT UNSIGNED NULL,
        year_to SMALLINT UNSIGNED NULL,
        confirmed_at DATETIME NULL,
        last_sent_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_a_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS alert_sent (
        alert_id INT UNSIGNED NOT NULL,
        listing_id INT UNSIGNED NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (alert_id, listing_id),
        CONSTRAINT fk_as_alert FOREIGN KEY (alert_id) REFERENCES alerts(id) ON DELETE CASCADE,
        CONSTRAINT fk_as_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Give the placeholder samples a body type so the new filter has something to show.
    foreach (['hatchback' => 'hatchback', 'bakkie' => 'bakkie', 'sedan' => 'sedan', 'SUV' => 'suv', 'van' => 'van', 'truck' => 'truck', 'motorcycle' => 'bike', 'scooter' => 'bike'] as $word => $body) {
        q('UPDATE listings SET body_type = ? WHERE is_placeholder = 1 AND body_type IS NULL AND title LIKE ?', [$body, '%' . $word . '%']);
    }
}

/** Placeholder stock only. Every row is flagged is_placeholder and labelled on the site. */
function seed_placeholder_listings(): void
{
    $note = 'Placeholder – to be replaced by client stock. This lot is a sample used to show how a listing will look. '
          . 'It does not describe a real item and nothing on this page is for sale.';
    $rows = [
        // title, category, state, year, km, fuel, gearbox, colour
        ['Sample hatchback', 'vehicles', 'open', 2019, 68000, 'Petrol', 'Manual', 'White'],
        ['Sample double-cab bakkie', 'vehicles', 'open', 2020, 91000, 'Diesel', 'Manual', 'Silver'],
        ['Sample family sedan', 'vehicles', 'upcoming', 2018, 112000, 'Petrol', 'Automatic', 'Grey'],
        ['Sample compact SUV', 'vehicles', 'under_offer', 2021, 47000, 'Petrol', 'Automatic', 'Blue'],
        ['Sample single-cab bakkie', 'vehicles', 'sold', 2017, 154000, 'Diesel', 'Manual', 'White'],
        ['Sample panel van', 'commercial', 'open', 2019, 133000, 'Diesel', 'Manual', 'White'],
        ['Sample 8-ton dropside truck', 'commercial', 'upcoming', 2016, 286000, 'Diesel', 'Manual', 'White'],
        ['Sample commuter motorcycle', 'motorcycles', 'open', 2022, 9000, 'Petrol', 'Manual', 'Red'],
        ['Sample delivery scooter', 'motorcycles', 'upcoming', 2021, 21000, 'Petrol', 'Automatic', 'Black'],
        ['Sample forklift', 'machinery', 'open', 2015, null, 'LPG', null, 'Yellow'],
        ['Sample towable generator', 'machinery', 'upcoming', 2018, null, 'Diesel', null, 'Green'],
        ['Sample office desk set', 'office', 'open', null, null, null, null, null],
        ['Sample laptop batch (10 units)', 'office', 'under_offer', null, null, null, null, null],
        ['Sample lounge suite', 'general', 'open', null, null, null, null, null],
    ];
    $st = db()->prepare('INSERT INTO listings
        (lot_no, slug, title, category, state, published, is_placeholder, model_year, mileage_km, fuel, gearbox, colour, location, guide_price, reserve_note, sale_date, summary, description)
        VALUES (?,?,?,?,?,1,1,?,?,?,?,?,?,NULL,\'tba\',NULL,?,?)');
    foreach ($rows as $i => $r) {
        $lot = 'CA-' . (1001 + $i);
        $st->execute([
            $lot, slugify($lot . ' ' . $r[0]), $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6], $r[7],
            'Location to be confirmed', 'Placeholder – to be replaced by client stock.', $note,
        ]);
    }
}

function seed_admin(): void
{
    $email = strtolower((string) secret('admin_email', ''));
    if ($email === '') {
        return;
    }
    $row = q('SELECT id FROM users WHERE email = ?', [$email])->fetch();
    $reset = (string) secret('admin_reset_password', '');
    if (!$row) {
        $seed = (string) secret('admin_seed_password', '');
        if ($seed === '' || $seed === 'CHANGE_ME') {
            return;
        }
        q("INSERT INTO users (full_name, email, pass_hash, role, status, consent_at) VALUES ('Site Admin', ?, ?, 'admin', 'approved', NOW())",
            [$email, password_hash($seed, PASSWORD_BCRYPT)]);
    } elseif ($reset !== '' && $reset !== 'CHANGE_ME') {
        q("UPDATE users SET pass_hash = ?, role = 'admin', status = 'approved' WHERE id = ?", [password_hash($reset, PASSWORD_BCRYPT), $row['id']]);
    }
}
