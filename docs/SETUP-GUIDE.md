# City Auctions — set-up guide

Badges: 🟦 **ACCOUNT** (Google, Cloudflare, registrar) · 🟩 **ADMIN** (the site's admin panel) · 🟧 **SERVER** (the machine that hosts the site).

## Every URL you'll paste

| Where | Field | Paste exactly |
|---|---|---|
| Google Cloud → Credentials | Authorised JavaScript origins | `https://cityauctions.co.za` |
| Google Cloud → Credentials | Authorised redirect URIs | `https://cityauctions.co.za/auth/google.php` |
| Google Cloud (local testing) | Authorised redirect URIs | `http://localhost:8803/auth/google.php` |
| `config/secrets.php` | `site_url` | `https://cityauctions.co.za` |

## 1. Database and secrets (5 min)

1. 🟧 **SERVER** Create a **new, empty** database and a user with **ALL PRIVILEGES**.
2. 🟧 **SERVER** Copy `config/secrets.example.php` to `config/secrets.php`. Fill in the database details, `site_url` and a strong `admin_seed_password`.
3. **Test:** open the home page. You should see the lot board with 14 placeholder lots.

> `secrets.php` is never in git. Keep a copy somewhere safe.

## 2. First sign-in (2 min)

1. 🟩 **ADMIN** Open `/login.php` and sign in with `admin_email` and `admin_seed_password`.
2. **Test:** you land on **Dashboard** and see the listing, enquiry and user counts.

## 3. Contact details (3 min)

1. 🟩 **ADMIN** → **Settings** → **Contact details shown on the site**.
2. Fill in phone, WhatsApp, public email and physical address → **Save settings**.
3. **Test:** open **Contact** on the site. "To be confirmed" is replaced by your details.

## 4. Google sign-in (10 min)

1. 🟦 **ACCOUNT** Google Cloud Console → pick the project → **APIs & Services** → **OAuth consent screen**. App name `City Auctions`, add the support email, add the domain `cityauctions.co.za`.
2. **Credentials** → **Create credentials** → **OAuth client ID** → **Web application**.
3. Paste the origin and redirect URIs from the table above → **Create**.
4. 🟩 **ADMIN** → **Settings** → **Google sign-in** → paste **Client ID** and **Client secret** → **Save settings**.
5. **Test:** in a private window open `/login.php` → **Sign in with Google**. You should land on **My profile**.

> Done for local testing on 2026-12-28: project **City Auctions**, client **City Auctions website**, with both redirect URIs. The keys are in `config/secrets.php` on this PC. The app is in **Testing** mode: press **Audience** → **Publish app** before launch, and copy the two Google keys into the live `secrets.php` or Admin → Settings.
>
> Update 2026-12-29: the app is published (**In production**), so anyone with a Google account can sign in on the live site.

## 5. Email (10 min)

1. 🟧 **SERVER** Create the mailbox the site sends from (for example `hello@cityauctions.co.za`).
2. 🟩 **ADMIN** → **Settings** → **Email**: office inbox, from address, SMTP host, port, username and password → **Save settings**.
3. **Test:** press **Send test email to me**. The email should arrive within a minute.

> With no SMTP host, emails are written to `storage/mail.log` and nothing is sent.

## 6. Domain and DNS (15 min + waiting)

1. 🟦 **ACCOUNT** At the registrar, complete any registrant verification so the domain is no longer on hold.
2. 🟦 **ACCOUNT** Cloudflare → **Add a domain** → `cityauctions.co.za` → Free plan. *(Done on 2026-12-29. The zone is on the Free plan, waiting for the nameserver change, with no DNS records yet.)*
3. 🟦 **ACCOUNT** At the registrar (Woza Domains), replace the three current nameservers with these two: `benedict.ns.cloudflare.com` and `maeve.ns.cloudflare.com`.
4. 🟦 **ACCOUNT** Cloudflare → **DNS** → add the record that points at the server, plus the mail records (MX, SPF, DKIM) from your mail host.

   Added on 2026-12-29 (both **Proxied**):

   | Type | Name | Content |
   |---|---|---|
   | A | `cityauctions.co.za` | `158.220.112.51` |
   | A | `www` | `158.220.112.51` |

   > The server at that address runs Caddy and redirects to HTTPS. It needs a site entry for `cityauctions.co.za` and `www.cityauctions.co.za` that serves this project with PHP, and the site files, database and `secrets.php` put on it. Mail records are still to be added once a mail host exists.
5. **Test:** open `https://cityauctions.co.za` in a private window. Padlock shown, home page loads.

## 7. Replace the placeholder lots

1. 🟩 **ADMIN** → **Listings** → **Placeholder**. Delete or unpublish each sample.
2. **New listing** → fill in the client's details → upload the client's photo → tick **This photo was supplied by the client** → tick **Published** → **Create listing**.
3. **Test:** the lot shows on **Lots** without the yellow Placeholder flag.

> Only load stock, details and photos the client supplied or that come from a signed feed.

## 8. Before launch: confirm with the client

- [ ] Physical address, phone / WhatsApp, email addresses to create
- [ ] Registration number and auctioneer details for the rules page
- [ ] Stock source (own stock / bank or insurer mandate / signed partner feed)
- [ ] Fee schedule (deposit, buyer's premium, documentation fee)
- [ ] Verified company bank account. **Until this is received the site stays as it is: no payment collection and no bank details.**

## 9. The live server (Cloud VPS, installed 2026-12-29)

The site is installed on the VPS, next to the photo server that was already there. Nothing of the photo server was changed.

| What | Where on the server |
|---|---|
| Site files | `/srv/cityauctions` (a copy of this GitHub repo) |
| Web server entry | `/etc/caddy/Caddyfile`, the block that starts `cityauctions.co.za` (backup of the old file: `Caddyfile.bak-20261229`) |
| Database | MariaDB database `city_auctions`, with its own user `cityauctions` |
| Secrets | `/srv/cityauctions/config/secrets.php` (readable by the web server only) |
| First admin sign-in | `/root/cityauctions-admin.txt` (readable by root only) |

**How it is protected**

- Visitors reach the site through Cloudflare only. A direct visit to the server is dropped.
- The folders `config`, `includes`, `database`, `storage`, `vendor`, `docs`, `tests` and `.git` answer "404 Not Found", the same as `.htaccess` does on Apache.
- `www.cityauctions.co.za` forwards to `cityauctions.co.za`.

**To do once the domain is active in Cloudflare**

1. 🟦 **ACCOUNT** Cloudflare → `cityauctions.co.za` → **SSL/TLS** → **Overview** → **Configure** → choose **Full** → **Save**. *(Done on 2026-12-29.)* (The server uses its own self-made certificate. "Flexible" would cause a redirect loop and "Full (strict)" would refuse it.)
2. 🟩 **ADMIN** Read the first admin password. In a terminal on your PC:

   ```
   ssh cityvps cat /root/cityauctions-admin.txt
   ```

3. 🟩 **ADMIN** Open `https://cityauctions.co.za/login.php`, sign in, change the password on your profile, then delete the file: `ssh cityvps rm /root/cityauctions-admin.txt`.
4. ✅ **Test:** `https://cityauctions.co.za` shows the home page with a padlock, and `https://www.cityauctions.co.za/fees.php` lands on the same page without `www`.

**To put a new version live** (after a push to GitHub):

```
ssh cityvps "cd /srv/cityauctions && git pull"
```

## 10. Working from another PC

The live server checks GitHub **every minute** and updates itself. So GitHub is your control panel: anything you push to the `main` branch is live about a minute later. You never need to log in to the server to publish.

**Quick fix from any PC or phone (nothing to install)**

1. 🟦 **ACCOUNT** Open `https://github.com/bothamaria169-code/cityauctions.co.za` and sign in to GitHub.
2. 🟦 **ACCOUNT** Open the file → click the **pencil** (Edit this file) → make the change → **Commit changes...** → **Commit changes**.
3. ✅ **Test:** wait a minute, then open the page on `https://cityauctions.co.za`.

**Full set-up on another PC**

1. 🟦 **ACCOUNT** Install Git from `https://git-scm.com/download/win` (keep the default answers).
2. 🟦 **ACCOUNT** Open a terminal in the folder where you want the project and run:

   ```
   git clone https://github.com/bothamaria169-code/cityauctions.co.za.git
   ```

3. 🟦 **ACCOUNT** Make your changes, then:

   ```
   git add -A
   git commit -m "What you changed"
   git push
   ```

   The first push opens a GitHub sign-in window. Sign in with the account that owns the repo.
4. ✅ **Test:** sign in to the site admin → **Dashboard** → the **Live version** card shows your commit and when the server last checked.

> **Good to know**
> - To *run* the site on that PC as well, it needs XAMPP and its own `config/secrets.php` (copy `config/secrets.example.php` and fill it in). To only edit and push, it needs neither.
> - Secrets and uploaded photos are not in GitHub and are never touched by an update.
> - If the Live version card shows "The last update did not go through", the server copy and GitHub disagree (usually after a forced push). The site keeps running on the old version until that is sorted out.
> - Logging in to the server itself (SSH) is only for server work. It uses a key that lives on the main PC; a new PC needs its own key added.

## 11. Email

**Incoming mail (done on 2026-12-29).** Cloudflare Email Routing receives mail for the domain and forwards it. There is no separate mailbox to log in to.

| Address | Lands in |
|---|---|
| `hello@cityauctions.co.za` | the owner's Gmail inbox |
| `admin@cityauctions.co.za` | the owner's Gmail inbox |

Cloudflare added the records it needs by itself: three `MX` records, one DKIM `TXT` record and the SPF `TXT` record. To add another address: Cloudflare → **Email Service** → **Email Routing** → `cityauctions.co.za` → **Routing rules** → **Create routing rule**.

✅ **Test:** from any other email account, send a message to `hello@cityauctions.co.za`. It should arrive in the Gmail inbox within a minute.

**Outgoing mail (SMTP2GO, set up on 2026-12-29).** The website sends through SMTP2GO.

- `cityauctions.co.za` is a verified sender domain in SMTP2GO. Its three records are in Cloudflare, all **DNS only** (grey cloud):

  | Type | Name | Target |
  |---|---|---|
  | CNAME | `em1411609` | `return.smtp2go.net` |
  | CNAME | `s1411609._domainkey` | `dkim.smtp2go.net` |
  | CNAME | `link` | `track.smtp2go.net` |

- SMTP2GO has an SMTP user called `cityauctions.co.za` for the website.
- The live site holds the host (`mail-eu.smtp2go.com`), port (`465`), username, From address and password. Sending has worked since 2026-12-30.

**The SMTP password**

SMTP2GO has two passwords. The one for signing in to the SMTP2GO website is **not** the one the site uses. The site uses the password of the **SMTP user**.

To change it (for example if it leaks):

1. 🟦 **ACCOUNT** SMTP2GO → **Sending** → **SMTP Users** → click `cityauctions.co.za` → type a new password in **Password** → **Save Changes**.
2. 🟧 **SERVER** On a PC with the `cityvps` key, run `ssh -t cityvps cityauctions-smtp-password`, type or paste the same password, press **Enter**. Nothing shows while you type.
3. ✅ **Test:** it prints "Password saved. Test email sent to admin@cityauctions.co.za" and the message arrives in the Gmail inbox (admin@ forwards there).

The same can be done in 🟩 **ADMIN** → **Settings** → **SMTP password** → **Save**, then **Send test email to me**.

Failed sends are noted in `storage/mail.log` on the server.

## 12. Filters, photos, viewings and lot alerts (added 2026-12-30)

**Loading a lot so buyers can find it**

1. 🟩 **ADMIN** → **Listings** → **New listing** (or open a lot).
2. 🟩 **ADMIN** Fill in **Make** (e.g. Toyota) and **Body type**. These feed the **Make** and **Body type** filters and the lot alerts.
3. 🟩 **ADMIN** Set **Starts**, **Key** and **Spare wheel** to **Yes** or **No**. Leave **Not stated** and the fact is not shown.
4. 🟩 **ADMIN** **Viewing**: type when and where the lot can be seen. Empty shows "By appointment".
5. 🟩 **ADMIN** **Extra photos for the gallery**: choose up to 12 photos (hold **Ctrl** to pick several), tick **Every photo I am uploading was supplied by the client for this lot**, then **Save changes**.
6. ✅ **Test:** open the lot with **View on site**. The facts show, and the photos appear as small pictures under the main one.

**Viewing requests**

- Each lot has a **Viewing** tab. The visitor picks a day and a part of the day. It is a request, not a booking: the office phones to confirm the time.
- 🟩 **ADMIN** → **Enquiries** → set **Type** to **Viewing request** to see them.
- Viewings are switched off on placeholder lots and sold lots.

**Lot alerts**

- Visitors set an alert at `https://cityauctions.co.za/alerts.php` (also linked under the filters and in the footer). They confirm by pressing a link in an email.
- When you publish a real lot that matches, the site emails them by itself. A lot is never emailed twice, placeholder lots never trigger an email, and every email has a switch-off link.
- 🟩 **ADMIN** → **Lot alerts** shows who is waiting and for what. **Remove** deletes an alert.
- ✅ **Test:** set an alert with your own email, press the link in the email, publish a matching non-placeholder lot, and the alert email arrives.
