# City Auctions — research summary

Public pages only. Nothing was taken from other projects on this machine, and no text, photo or branding was copied from any site.

## What was looked at

Loaded: Aucor, Park Village Auctions, WeBuyCars (buy-a-car), Manheim UK (home), Standard Bank's vehicle-auction page, a Cars.co.za auction guide, and Consumer Protection Act regulation 21 (rules of auction) on acts.co.za.

Could not be read (blocked, cookie wall or script-only): Bidvest Burchmores, GoBid, SMA, BCA, Copart, Bring a Trailer. No stylesheets were returned for any site, so the notes on colour, type and phone behaviour below are inference, not measurement.

## Layout patterns seen

| Area | Pattern | Seen on |
|---|---|---|
| Listing card | Photo first, then year / make / model, mileage, branch, price or "starting bid", a status label and a stock number | WeBuyCars |
| Listing row | Reference number, headline, mandate type, sale format, status tag ("accepting offers"), dates, province, deposit amount, "view details" | Park Village |
| Home page | A calendar of auction events rather than lots; browsing by category and region | Aucor |
| Search | Filter panel on top with a live result count; full detail behind sign-in | Manheim |
| Flow | Register (ID + proof of address) → browse → bid or offer on a separate system | Aucor, Park Village, Manheim |
| Deposits | Refundable if you do not buy; credited to the purchase if you do. Amount stated per auction | Aucor, Standard Bank, Park Village |
| Fees | Deposit, buyer's premium, documentation fee and VAT exist everywhere but are rarely laid out in one table | Cars.co.za guide |
| Trust | Rules of auction, FICA list, terms, privacy, physical address, association badges; banks warn about fake auction sites | Aucor, Park Village, Standard Bank |
| Law | Rules of auction must name the auctioneer, give address and contact details, explain bidder registration and list the costs | CPA reg. 21 |

Not seen on the pages that loaded: countdown timers, reserve badges, a grid/list switch, or a plain-language page explaining pre-auction offers.

## Design decisions for City Auctions

1. **Brand tone: urban, direct, fast.** A city auction floor: signage, departure boards, route maps. Not corporate blue-and-white.
2. **Colour:** asphalt `#101216`, concrete `#efeee9`, one brand colour **cobalt `#2743ff`**, and signal yellow `#ffd60a` used only for status and the lot tag.
3. **Type:** Big Shoulders Display (condensed, like street signage) for headings, Instrument Sans for reading, IBM Plex Mono for lot numbers and figures.
4. **Signature element: "The Board".** The home page hero is a live departure board of lots (lot number, item, category, status) instead of a stock photo hero.
5. **Listing page:** filter rail on the left (category, status, keyword), result count on top, and a **grid / list switch** — a gap on the sites reviewed. Cards show lot number, status, reserve note, year, mileage, location and guide price.
6. **Detail page:** a "lot ticket" side panel with the facts and the two actions (ask a question, request a pre-auction offer), so the action is never below the fold on desktop and is a fixed bar on phones.
7. **One fee table, in plain language,** on its own page: registration deposit, buyer's premium, documentation fee, VAT. Every amount is "confirmed on your invoice" and every payment step ends at **Contact us / Request an invoice**. No bank details anywhere.
8. **Original copy** for pre-auction offers, cash deals and the refundable deposit, laid out as a route line with numbered stops.
9. **Trust without invented claims:** FICA list, auction rules, terms and privacy are real pages. No association badges, years in business, reviews or addresses until the client supplies them. A notice warns buyers never to pay into an account that was not on a City Auctions invoice.
10. **Phones:** one-column cards, slide-in menu, tables turn into cards under 720px, 44px tap targets.
11. **Stock:** only labelled placeholder lots ("Placeholder – to be replaced by client stock") until the client supplies stock.

## Domain check

- `cityauctions.co.za` was registered on 2026-12-28 and the registry status is **serverHold**, so it does not resolve yet. The registrar has to lift the hold (usually a registrant verification email).
- Web search found no South African auctioneer already trading as "City Auctions". CIPC and the SAIA member list were not checked.
