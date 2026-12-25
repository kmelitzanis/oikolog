# Changelog

Everything that changed in Oikolog, newest first. Versions are the `vX.Y.Z` git tags and the tags of the
`kostasmel/oikolog-app` Docker image. The build takes a new version from the top entry of this file (see Releases in
the README).

## 2.0.0 (2026-12-25)

A new look for the whole app and the website, with fewer taps for the things you do every day. The update
drops one table, the one that held the addresses for device notifications; take a backup of the database first.

**New look**

- Amber and anthracite in place of navy, taken from the logo, in both the light and the dark theme
- Every page redrawn: large figures, round cards, icons in circles, and an amber header on phones
- Refreshed logo, app icons, offline page, error pages and sign-in pages
- Emoji are kept only for the aisles of the shopping lists

**Getting around**

- Menu in a bar at the top on computers, and a floating bar with a + in the middle on phones
- Search everything from one place: bills, purchases, income, wallets, lists, recipes and vehicles
- The + opens a sheet for a purchase, a payment, income or a fill-up without leaving the page
- Late bills are counted on the menu

**Bills and money**

- The home page starts with what has to be paid, what you spent and what is left for the month
- Bills are grouped as late, due by the end of the month, paid and later, with the calendar one tap away
- Mark a bill paid with one tap, with an undo in the message that follows
- Amounts accept a comma or a dot, and are written the same way everywhere
- Wallets and income share one page, and accounts are now called wallets
- Shorter forms for bills, purchases, income and wallets, with the rarely used fields folded away
- A payment history shows who paid and from which wallet

**Everything else**

- Vehicles open with what needs doing, the odometer and what the car costs
- Reports redrawn in the new colours, with the Excel export
- Recipe steps can be ticked while cooking, and the ingredients go to the list you choose
- Settings save as you change them
- The theme can follow the phone or computer
- One form for adding and editing categories, providers and users, with an icon picker for categories
- The app's own confirmation dialogs in place of the browser's
- Larger touch targets, better contrast and no sideways scrolling on small phones
- Clearer wording in Greek and English, and 138 unused texts removed

**Invoices from email**

- Yahoo, with an app password
- Exchange, for a company's own server
- Outlook, Hotmail and Microsoft 365 are always offered, and say what is missing when the server is not set up for them
- A refused sign-in is explained for the provider that refused it

**Removed**

- Notifications on the device, with their settings, keys (`VAPID_*`) and stored addresses

**Website and releases**

- Website redrawn in the new look, with new screenshots and a section for reports
- This changelog, covering every version so far
- A version written at the top of the changelog becomes the next release, with its notes on GitHub
- FullCalendar removed: the calendar is now the app's own

## 0.0.31 (2026-12-23)

- Barcode reminders on a shopping list can be dismissed
- Quick add button for shopping lists on phones
- Shopping list cards redesigned

## 0.0.30 (2026-12-23)

- Security holes closed, payment and report logic corrected, and vulnerable dependencies updated
- Shopping lists are quick to fill: type several things at once or tap what you usually buy
- Products are remembered by barcode, so the same word brings back the same product
- Shopping lists are shared with the family
- Product names start with a capital, and the list lines no longer carry pictures
- Website: "More projects" section with Audiskope

## 0.0.29 (2026-11-17)

- Reports page with charts, custom periods and an Excel export

## 0.0.28 (2026-11-17)

- Updating a debt can set the total amount as well as the balance

## 0.0.27 (2026-11-09)

- The vehicle insurance category merged into the general insurance category

## 0.0.26 (2026-11-09)

- Road tax and KTEO are separate kinds of vehicle cost
- Tolls and providers added to vehicle costs
- Recurring vehicle costs and bills are linked both ways
- Vehicle bills, tolls and the six-month frequency described on the website and in the README

## 0.0.25 (2026-11-06)

- The payment history of a bill shows the account each payment came from
- Website: English only again, and the page stays visible if the intro fails

## 0.0.24 (2026-11-04)

- Purchases, the fuel log and bimonthly bills described on the website and in the README

## 0.0.23 (2026-11-04)

- Total balance card aligned, with net in its own column
- Labels on the mobile tab bar
- The + acts directly: new purchase, pay a due bill, record income, log a fill-up

## 0.0.22 (2026-11-04)

- Bills every two months
- A bill's currency defaults to EUR
- The new provider form no longer fails, and the admin pages are covered by tests

## 0.0.21 (2026-11-01)

- Purchases, for everyday spending with no bill behind it
- Account movements limited to deposits and withdrawals
- The top of the dashboard became a summary of the month

## 0.0.20 (2026-10-27)

- Fuel log for vehicles, with consumption from full tank to full tank
- Recipes are served to SparkyFitness through a Mealie-compatible API, with nutrition per serving
- The meal planner was removed
- Products match by a normalised name, so Greek names match on SQLite too
- Recipe form labels tied to their fields
- Notes on upgrading an older compose file, and a warning against a `bootstrap/cache` volume

## 0.0.19 (2026-10-27)

- Docker runs on PHP 8.5, with 8.3 and up supported and both tested in CI
- The dashboard shows this month's actual income and expenses in place of monthly averages

## 0.0.18 (2026-10-27)

- A loan or card balance can be updated by hand while keeping what was already paid
- Bill payments moved to a shared service, so the API pays like the web
- Undoing a payment restores the right due date and balance
- Monthly equivalents corrected for multi-period and one-off schedules
- Income dates realigned after a schedule is edited
- Fewer database queries on the bill list and the bill page
- Unused code removed
- READMEs revised

## 0.0.17 (2026-10-23)

- Website made English only

## 0.0.16 (2026-10-23)

- Website: Greek copy polished, install commands wrap on mobile, and the phone screens swap with a tap

## 0.0.15 (2026-10-20)

- Website: external links open in a new tab, and the install steps are highlighted

## 0.0.14 (2026-10-20)

- Project website with screenshots, published on GitHub Pages
- A fresh install on SQLite can seed the default providers
- Tests no longer depend on the local `.env` for the remember-me lifetime

## 0.0.13 (2026-10-19)

- OBD-II diagnostics for vehicles, scanned over Web Bluetooth
- Light green for partial payments, and the final instalment is marked

## 0.0.12 (2026-10-19)

- No more negative days on the dashboard for part-paid overdue bills

## 0.0.11 (2026-10-16)

- Dates written as DD/MM/YYYY everywhere, with a localised date picker

## 0.0.10 (2026-10-15)

- Every vehicle entry can be edited and deleted
- Vehicle page redesigned

## 0.0.9 (2026-10-08)

- Gmail and Microsoft connect buttons in place of the IMAP fields

## 0.0.8 (2026-10-07)

- The running Vite dev server is preferred over a stale build when loading assets

## 0.0.7 (2026-10-07)

- Rate limits, two-factor on the API, protection against reused codes and a proper sign-out
- Shared bills, income, accounts and vehicles stay private for users without a family
- Ownership of submitted ids, payment amounts and links checked, and uploaded images re-encoded
- Private payments, other households' purchases and barcode errors no longer leak
- Internal push endpoints refused
- Calendar status and date drift corrected
- The ledger is kept when a bill is deleted
- Receipts stored privately
- Admin tools repaired
- Security headers, upload limits, safe defaults and a private database port in Docker
- Greek initials, localised calendar and labels, safe-area insets, accessible navigation and a styled translations page
- Greek validation and pagination messages
- README updated for Laravel 12, private receipts and the admin password reset

## 0.0.6 (2026-10-01)

- Recurring income is confirmed once per cycle and shows how late it arrived

## 0.0.5 (2026-10-01)

- Monthly bills go back to unpaid when the month turns
- Bills can be paid early

## 0.0.4 (2026-09-25)

- Improvements to accounts

## 0.0.3 (2026-09-23)

- Upgrade to Laravel 12, with vulnerable PHP packages patched
- Frontend dependencies updated to patched versions
- Build tools isolated and runtime security updates refreshed in Docker

## 0.0.2 (2026-09-23)

- README and README.DOCKER updated

## 0.0.1 (2026-09-23)

The first numbered version. Docker builds take their version from git tags from here on, and the project moved to
pnpm. Everything built before it, by month:

**September 2026**

- Vehicles with service reminders, running costs and maintenance history
- Barcode scan with the camera, and a fix for zooming on phones
- Outstanding debt on bills, drawn down with each payment
- The bill list opens on this month
- A payment account for each user
- Shopping list progress bars dropped
- Nutrition step limits, push encoding and the settings page fixed, bills grouped by status, and IMAP sign-in failures explained
- Fixes to editing an income and to file permissions
- Bootstrap cache volume removed from Docker Compose
- Local debug scripts ignored, and README updated

**August 2026**

- Accounts with a ledger for income, payments and transfers, placed on the income page
- Bill status, payments and forms reworked, and payments can be backdated
- Remaining income balance after bill payments
- Recipes imported from a URL, with photos and sections
- Recipe photos stored as files, with orphans cleaned up
- One vocabulary for units
- Meal planner week grid redesigned
- Products and shopping lists reworked, with the progress bar fixed
- Income page and form rebuilt
- Push notifications
- Provider invoices read from email over IMAP, with the amount queued for review
- The amount of a varying bill can be recorded before paying it
- Badge for overdue bills on the menu
- "Remember me" really keeps you signed in
- Completed bills no longer show as overdue on the dashboard
- Pay button on the bill page fixed
- Fixes to income, the calendar and profile settings

**July 2026**

- Design system and the "oikolog v2" redesign
- Installable as an app (PWA)
- Meal plan, and improved recipes and shopping lists
- Recurring bills no longer show as overdue every month, and drifted schedules are repaired
- Dark mode and personal access token fixes
- README updated

**June 2026**

- Recipes with ingredients
- FilePond removed and dark mode styles updated

**May 2026**

- Two-factor authentication
- Payment window, partial payments and the remaining balance of a bill
- Payments linked to income
- Products, with an API and pages
- Provider logos, and avatar upload with drag and drop
- `make:user` command, with public registration removed
- Bill and dashboard design improved, with better accessibility on the user and income forms
- Shopping list saving fixed, with tests
- Calendar design, avatar and logo addresses, and trusted proxies fixed
- Docker health checks, MySQL configuration and database readiness check
- License, README and a support button

**April 2026**

- Providers, linked to categories
- Admin pages for users and categories
- Media library for files
- Dark mode improvements
- Trusted proxies middleware
- Docker: simpler image and compose file, persistent storage, environment for NAS, health checks and PHP-FPM settings

**March 2026**

- First version: bills, families, translations and the Docker setup
- Renamed from BillsTrack to Oikolog
- Income
- Docker images for several architectures, built by GitHub Actions
