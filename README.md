# City Auctions

Auction listings website for cityauctions.co.za: people browse lots, save favourites and send questions or pre-auction offer requests. Staff manage lots, users and enquiries in an admin panel. **The site takes no payments and publishes no bank details.**

**Stack:** PHP 8.1+ · MySQL/MariaDB (PDO) · plain PHP pages, one CSS file, one vanilla JS file · PHPMailer · no build step.

| Area | Where |
|---|---|
| Home page (lot board) | `index.php` |
| Browse lots (make, body, year, price and status filters, search, pages, grid/list) | `listings.php` |
| Lot page: facts, photo gallery, share, similar lots, question / viewing / offer form | `lot.php` |
| Lot alerts (email me when a matching lot is listed) | `alerts.php`, `includes/alerts.php`, `admin/alerts.php` |
| How it works, pre-auction offers, cash deals | `how-it-works.php` |
| Fees and refundable deposit | `fees.php` |
| Auction rules and FICA | `rules.php` |
| About, contact / request invoice | `about.php`, `contact.php` |
| Register, sign in, password reset | `register.php`, `login.php`, `forgot-password.php`, `reset-password.php` |
| Google sign-in | `auth/google.php` |
| My profile (saved lots, requests, my data) | `profile.php` |
| Admin: dashboard, listings, enquiries, users, settings | `admin/` |
| Database tables (created by themselves) | `database/migrate.php` |
| Design system | `assets/css/style.css` |
| Research summary | `docs/RESEARCH.md` |
| Test evidence | `docs/TEST-EVIDENCE.md`, `docs/evidence/` |
| Set-up guide | `docs/SETUP-GUIDE.md` |

## Run it locally (5 min)

1. Start **MySQL** in the XAMPP Control Panel.
2. Create an empty database called `city_auctions`.
3. Copy `config/secrets.example.php` to `config/secrets.php` and fill in the database details and an admin password.
4. Start the site: `php -S localhost:8803 -t .` from this folder (or start **Apache** and open `http://localhost/cityauctions.co.za`).
5. Open the site. The tables and 14 placeholder lots are created on the first page load.
6. **Test:** sign in at `/login.php` with the admin email and password from `secrets.php`. You should land on the dashboard.

## Rules this site follows

- **No payment collection.** No card forms, no deposit buttons, no bank details. Every payment step ends at **Contact us / Request an invoice**. Admin → Settings has no bank details field on purpose.
- **Client stock only.** Lots, details and photos come only from the client or a signed feed. Sample lots are flagged **Placeholder** and show "Placeholder – to be replaced by client stock". Offers are switched off on placeholder lots.
- **No invented claims.** Address, phone, registration number and auctioneer details show "To be confirmed" until the client supplies them (Admin → Settings).

## Test

With the site running: `php tests/flow-test.php http://localhost:8803`. It creates a test user, lot and enquiries, checks every flow and removes them again.

## Deploy

See `docs/SETUP-GUIDE.md`.

## Troubleshooting

| You see | Do this |
|---|---|
| "config/secrets.php is missing" | Copy `secrets.example.php` to `secrets.php` and fill it in. |
| "cannot reach its database" | Check the database name, user and password in `secrets.php`. |
| "could not set up its database tables" | Use a new, empty database and give the user ALL PRIVILEGES. |
| Google button says "not switched on yet" | Add the Client ID and secret in Admin → Settings → Google sign-in. |
| Emails do not arrive | With no SMTP host set they are written to `storage/mail.log`. Add SMTP details in Admin → Settings → Email. |
