# City Auctions — test evidence

Run on 2026-12-28 against `http://localhost:8803` (PHP 8.2, MariaDB).

- **Automated flow test:** `tests/flow-test.php` → full log in [`evidence/flow-test-log.txt`](evidence/flow-test-log.txt). **66 passed, 0 failed.**
- **Screenshots:** `docs/evidence/*.png` (desktop 1360px, phone 390px).
- **In-browser checks:** phone menu, favourite button, admin sign-in, no sideways scroll at 375px on 11 pages, no console errors.

| Flow | Test points | Result | Evidence |
|---|---|---|---|
| User registration | Email: validation, CSRF, success, duplicate refused | Pass | log section 1, `08-register.png` |
| User registration | Google | Not tested (no OAuth client yet) | see "Google sign-in" below |
| Login | Email: wrong password, correct password, redirect when signed out, non-admin blocked from admin | Pass | log section 2 |
| Login | Google | Not tested (no OAuth client yet) | see "Google sign-in" below |
| Browse listings | Category, status, keyword, lot number, combined filters, empty state, pagination (9 + 5) | Pass | log section 3, `02`, `03`, `04` |
| Favourites | Add, remove, shown on profile, refused when signed out / bad token | Pass | log section 4, in-browser click test |
| Enquiry / offer | Validation, question accepted, offer blocked on placeholder and for unapproved profile, offer accepted after approval, guest invoice request, emails produced | Pass | log sections 5, 5b |
| Admin listing management | Create, edit, unpublish (public 404), staff preview, publish again | Pass | log section 6 |
| Admin users | View pending, approve, profile shows Approved | Pass | log "manage users" |
| Admin enquiry review | Inbox, filter by type and status, detail view, status update + note, customer sees status | Pass | log section 7 |
| Reporting | Listing, enquiry and user counts match the database | Pass | log "basic reporting" |
| Responsive | Phone cards, slide-in menu, table-to-card, fixed action bar on lot page | Pass | `09`–`12`, in-browser at 375px |
| Payment constraint | No bank details, card fields or pay buttons on any public page; payment pages say "contact us for payment arrangements" | Pass | log "Payment constraint" |

## Google sign-in

**Not tested end to end.** Google registration and Google login need an OAuth client, and none exists for City Auctions yet: the Google account in the Chrome profile only has projects for other brands, and creating a project, accepting Google's API policy and approving the sign-in screen need the owner's go-ahead.

What was checked without a client:

| Check | Result |
|---|---|
| Google button with no client configured | Returns to sign-in with "Google sign-in is not switched on yet. Please use your email and password." |
| Forged callback (`?code=x&state=y`, no matching session state) | Rejected, returns to sign-in, no account created |

To finish: follow section 4 of `SETUP-GUIDE.md`, then sign in once with Google in a private window and confirm the new user appears in Admin → Users as "Google".

## Not done in this pass

| Item | Why |
|---|---|
| Cloudflare DNS | Cloudflare is signed out in the Chrome profile. The domain is also on registry `serverHold` with the registrar's nameservers, so no DNS record would take effect yet. |
| Site email | No mailbox or mail host exists for the domain yet. Emails are written to `storage/mail.log` until SMTP details are saved in Admin → Settings. |
| Public deployment | The site runs locally at `http://localhost:8803`. Nothing is exposed to the internet. |
