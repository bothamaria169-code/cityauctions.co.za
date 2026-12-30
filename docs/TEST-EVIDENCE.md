# City Auctions — test evidence

Run on 2026-12-28 against `http://localhost:8803` (PHP 8.2, MariaDB).

- **Automated flow test:** `tests/flow-test.php` → full log in [`evidence/flow-test-log.txt`](evidence/flow-test-log.txt). **118 passed, 0 failed** (re-run on 2026-12-30 after the buyer features below were added; 66 on the first run).
- **Screenshots:** `docs/evidence/*.png` (desktop 1360px, phone 390px).
- **In-browser checks:** phone menu, favourite button, admin sign-in, no sideways scroll at 375px on 11 pages, no console errors.

| Flow | Test points | Result | Evidence |
|---|---|---|---|
| User registration | Email: validation, CSRF, success, duplicate refused | Pass | log section 1, `08-register.png` |
| User registration | Google | Pass | see "Google sign-in" below |
| Login | Email: wrong password, correct password, redirect when signed out, non-admin blocked from admin | Pass | log section 2 |
| Login | Google | Pass | see "Google sign-in" below |
| Browse listings | Category, status, keyword, lot number, combined filters, empty state, pagination (9 + 5) | Pass | log section 3, `02`, `03`, `04` |
| Favourites | Add, remove, shown on profile, refused when signed out / bad token | Pass | log section 4, in-browser click test |
| Enquiry / offer | Validation, question accepted, offer blocked on placeholder and for unapproved profile, offer accepted after approval, guest invoice request, emails produced | Pass | log sections 5, 5b |
| Admin listing management | Create, edit, unpublish (public 404), staff preview, publish again | Pass | log section 6 |
| Admin users | View pending, approve, profile shows Approved | Pass | log "manage users" |
| Admin enquiry review | Inbox, filter by type and status, detail view, status update + note, customer sees status | Pass | log section 7 |
| Reporting | Listing, enquiry and user counts match the database | Pass | log "basic reporting" |
| Responsive | Phone cards, slide-in menu, table-to-card, fixed action bar on lot page | Pass | `09`–`12`, in-browser at 375px |
| Payment constraint | No bank details, card fields or pay buttons on any public page; payment pages say "contact us for payment arrangements" | Pass | log "Payment constraint" |

## Buyer features added on 2026-12-30

Ideas came from the public pages of three other South African auction websites (features only; no wording, photos or branding were copied). Bidding, deposits, buy-now payments and finance tools were left out on purpose: this site takes no payment.

| Flow | Test points | Result | Evidence |
|---|---|---|---|
| Filters | Make, body type, year range, guide-price cap, counts beside options, status tabs with counts, 7 sort choices, junk input ignored | Pass | log section 8 (13 checks) |
| Lot page | Make, body type, starts / key / spare wheel, viewing note, share links, similar lots, extra-photo upload (client-supplied tick, image check, removal), gallery thumbnails | Pass | log section 9 (12 checks) |
| Viewing requests | Day and part of day, phone required, today and 60+ days refused, blocked on placeholder and sold lots, shown in admin inbox and on the profile | Pass | log section 10 (10 checks) |
| Lot alerts | Form validation, robot trap, confirm by email, nothing sent before confirming, placeholder and over-budget lots ignored, matching lot emailed once only, admin list, switch-off link | Pass | log section 11 (17 checks) |

In-browser on 2026-12-30: lots page, lot page and alerts page checked at 1280px and 375px, no console errors, no sideways scroll at 375px. Not checked in a browser: the photo gallery with real photos (no client photos exist yet; the upload and thumbnails are covered by the automated test only), and a real alert email through SMTP2GO (locally, emails are written to `storage/mail.log`).

## Google sign-in

Run on 2026-12-28 in Chrome against `http://localhost:8803`, using a new Google Cloud project **City Auctions** (`city-auctions-519118`) with a web OAuth client. The app is in Google's **Testing** mode, so only the listed test user can sign in until it is published.

| Check | Result |
|---|---|
| **Register with Google** from `/register.php` | Pass. Google account chooser → consent (name and email only) → new profile created, landed on My profile with "Welcome to City Auctions. Your profile is awaiting approval." |
| User row | Pass. One row: status `pending`, Google ID stored, no password stored, consent time recorded. |
| **Sign in with Google** from `/login.php` after signing out | Pass. Same profile, "Signed in with Google.", no duplicate user. |
| Audit log | Pass. `register / google` then `login / google`. |
| Google button with no client configured | Returns to sign-in with "Google sign-in is not switched on yet." |
| Forged callback (`?code=x&state=y`, no matching session state) | Rejected, no account created. |

Screenshots of both steps are kept out of git (they show a personal account name) in `_private/`. The test user was removed afterwards.

Before launch: in Google Cloud → **Google Auth Platform** → **Audience** press **Publish app**, otherwise only test users can sign in.

Done on 2026-12-29: home page, privacy and terms links and the authorised domain `cityauctions.co.za` were added on the **Branding** page, and the app was published. Publishing status now reads **In production**. Tested on the live address the same day: **Register with Google** created a new profile shown as "Awaiting approval"; after signing out, **Sign in with Google** returned "Signed in with Google." on the same profile. The live database showed one new user (pending, Google ID set) and audit entries `register/google` then `login/google`, recorded with the visitor's own address rather than Cloudflare's. The test profile was removed afterwards.

## Not done in this pass

| Item | Why |
|---|---|
| Cloudflare DNS | Partly done on 2026-12-29: the domain is added to Cloudflare (Free plan). A records for the root and `www` point at `158.220.112.51` (proxied). Still open: the registrar must lift `serverHold` and switch to Cloudflare's nameservers; no mail records. |
| Live server | Installed on the VPS on 2026-12-29 and tested on the server itself (the domain does not resolve yet): 12 public pages answer 200, a lot page opens, 15 private paths (secrets, `.git`, docs, vendor, tests, uploads code) answer 404, `www` forwards to the root, security headers present, 14 placeholder lots seeded, admin sign-in reaches the dashboard, a direct visit that skips Cloudflare is dropped. |
| Public address | Tested on 2026-12-29 once the domain went live at `https://cityauctions.co.za`: nameservers are Cloudflare's and the site is served through Cloudflare with a valid certificate; 15 public pages answer 200; 9 private paths answer 404; `http` and `www` forward to `https://cityauctions.co.za`; security headers and a secure session cookie are present; the Google sign-in link hands off to Google with the live return address; home page and lots page checked in a browser with no console errors. Not tested on the live address: completing a Google sign-in, and sending email (no mail host yet). |
| Site email | Set up on 2026-12-29 and 2026-12-30. Incoming: Cloudflare Email Routing forwards `hello@` and `admin@` to the owner's Gmail (destination verified, both rules Active). Outgoing: SMTP2GO with a verified sender domain. On 2026-12-30 the live site sent a test email to `admin@cityauctions.co.za` and SMTP2GO accepted it (four earlier attempts with a wrong password were refused and are in `storage/mail.log`). The owner confirmed the same day that the message arrived in the Gmail inbox, which also proves the `admin@` forwarding. No DMARC record yet. |
| Public deployment | The site runs locally at `http://localhost:8803`. Nothing is exposed to the internet. |
