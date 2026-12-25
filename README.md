<p align="center">
  <img src="public/icons/icon-192.png" width="96" height="96" alt="Oikolog">
</p>

<h1 align="center">Oikolog</h1>

<p align="center">
  Household bills, income, shopping and recipes for the whole family, in one place.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-%5E8.3-777BB4?logo=php&logoColor=white" alt="PHP ^8.3">
  <img src="https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white" alt="Laravel 12">
  <img src="https://img.shields.io/badge/Tailwind-4-06B6D4?logo=tailwindcss&logoColor=white" alt="Tailwind 4">
  <img src="https://img.shields.io/badge/license-GPL--3.0-blue" alt="GPL-3.0">
</p>

<p align="center">
  <a href="https://buymeacoffee.com/kostasmel">
    <img src="https://img.buymeacoffee.com/button-api/?text=Buy%20me%20a%20coffee&emoji=%E2%98%95&slug=kostasmel&button_colour=FFDD00&font_colour=17181b&font_family=Cookie&outline_colour=17181b&coffee_colour=ffffff" height="42" alt="Buy me a coffee">
  </a>
</p>

<p align="center">
  <a href="https://kmelitzanis.github.io/oikolog/"><img src="site/screenshots/dashboard.webp" width="860" alt="The home page: bills to pay, spending this month, income and what is left"></a>
</p>

---

Oikolog keeps track of what a household actually spends and owes. Recurring bills know when they are next due,
payments (including partial ones) are recorded against them, and everything can be shared with the rest of the
family. Around that sits the day-to-day: shopping lists, and recipes whose ingredients go straight into a list.

## Features

**Money**

- Recurring and one-off bills, weekly through yearly (every two and every six months included), with automatic next-due-date calculation
- Full and **partial** payments, with per-payment history and one-click undo
- Bills with a variable amount ("cost varies"): enter the real figure at payment time
- **Debt tracking** for loans and credit cards: a bill carries the total still owed, each payment draws it
  down, the last instalment is capped at whatever is left, and the bill retires itself once cleared
- Wallets you define yourself (bank accounts, cash, spending wallets), with transfers between them and balances derived from a ledger rather than
  stored, so they cannot drift out of step with the history
- Income sources with expected dates, and a month-to-date "received" view
- **Purchases** for everyday spending with no bill behind it (groceries, clothes, presents), by category and month,
  each withdrawn from the account it was paid from
- Home page: what has to be paid now, what you spent this month, income still to come and what is left
- Bills grouped as late, due by the end of the month, paid and later, each paid with one tap and undone with another
- Calendar with the total of each day, coloured by state
- Reports for any period, by month and by category, with an Excel export
- Search across bills, purchases, income, wallets, lists, recipes and vehicles from any page
- Receipts and attachments on any bill (photos or PDFs), stored privately and shown only to people who can see the bill
- Optional mailbox scanning (Gmail, Yahoo, Outlook / Microsoft 365 or your own Exchange server, connected in
  Settings) that reads provider invoices over IMAP and proposes an
  amount for you to accept. It is read-only and never writes a figure to a bill on its own

**Household**

- Family groups with an invite code, owner/member roles and ownership transfer
- Shared bills visible to every member, with a recent-activity feed
- Shopping lists you fill by typing (`2 milk, 1.5 kg potatoes`) or tapping what you usually buy, grouped by aisle,
  with prices and an estimated total. Shared with the family by default, and kept in step while several people shop
- Scan a barcode onto an item whenever it suits: writing the same word later brings back that exact product
- **Barcode scanning with the phone camera**, plus lookup against Open Food Facts for names and nutrition
- Recipes with ingredients, steps, timings and nutrition per serving, importable from a URL
- Recipe nutrition worked out from the ingredients that match a catalogue product by weight
- **SparkyFitness integration**: your recipes show up in SparkyFitness for food logging
- Vehicles with service reminders (by date or mileage), running costs and maintenance history
- **Vehicle costs** by kind (service, insurance, road tax, KTEO inspection, tolls), each with its provider: the Greek
  motorway operators and AADE come preloaded. Insurance, road tax and KTEO can be recorded as recurring, which makes
  them bills that remind you when they are next due, and any bill tagged with a car's plate counts towards its costs
- **Fuel log** per vehicle: fill-ups with litres and price, consumption in L/100km from full tank to full tank,
  and fuel cost per km

**Platform**

- Installable PWA with offline fallback
- Greek and English throughout, with database-backed translation overrides you can edit in the UI
- Two-factor authentication (TOTP) with QR enrolment
- Role-based admin area for categories, providers, products and users
- Light and dark themes, or whichever the device is using

## Tech stack

| Layer    | Choice                                                    |
|----------|-----------------------------------------------------------|
| Backend  | Laravel 12, PHP 8.3+ (8.5 in Docker)                      |
| Frontend | Blade, Alpine.js, Tailwind CSS 4, Vite                    |
| Database | MySQL 8 (Docker default) or SQLite (local dev)            |
| Auth     | Laravel Sanctum, `pragmarx/google2fa` for TOTP            |
| Roles    | `spatie/laravel-permission`                               |
| Media    | `spatie/laravel-medialibrary`, `intervention/image`       |
| Mail     | `webklex/php-imap` for invoice scanning                   |
| Barcodes | Native `BarcodeDetector`, ZXing fallback, Open Food Facts |
| Charts   | ApexCharts                                                |
| Testing  | Pest / PHPUnit                                            |

## Getting started

Requires PHP 8.3+ (8.5 recommended), Composer, and Node 22.12+ with pnpm (`corepack enable` provides the version pinned in
`package.json`).

```bash
git clone https://github.com/kmelitzanis/oikolog.git
cd oikolog
composer install
pnpm install
cp .env.example .env
php artisan key:generate
```

For local development SQLite is the quickest path. Set this in `.env`:

```
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

Then create the schema, seed the translations, and link storage so uploads are reachable:

```bash
touch database/database.sqlite
php artisan migrate
php artisan db:seed --class="Database\Seeders\TranslationSeeder"
php artisan storage:link
```

Create an account and start the app:

```bash
php artisan make:user --admin
pnpm run build
php artisan serve
```

### ⚠️ The dev server port matters

`SANCTUM_STATEFUL_DOMAINS` in `.env` lists the hosts allowed to authenticate with the session cookie. If you serve
the app on a port that is not in that list, every `/api/*` request returns **401** and the API-backed pages
(shopping lists, recipes) silently render empty, with no error in the UI.

Either serve on the configured port, or add the one you use:

```
SANCTUM_STATEFUL_DOMAINS=localhost:8000,127.0.0.1:8000
```

### ⚠️ The camera needs HTTPS

Browsers only hand out a camera to a secure context. Barcode scanning therefore works on `localhost` and over
HTTPS, but **not** over plain HTTP on a LAN address: the button appears and the permission prompt never comes. If
you run Oikolog on a NAS at `http://192.168.x.x:8000`, put it behind a reverse proxy with a certificate before
expecting the scanner to work. Typing a barcode by hand works everywhere.

## Docker

```bash
docker compose up -d
```

Brings up `app`, `webserver` and `db` (MySQL 8). Migrations run on boot by default; set `FORCE_MIGRATE=0` to
skip them. See [README.DOCKER.md](README.DOCKER.md) for NAS deployment.

## Releases

Every push to `master` builds the Docker image in GitHub Actions and publishes `kostasmel/oikolog-app:<version>`
alongside `latest`. The version comes from the top entry of [CHANGELOG.md](CHANGELOG.md) when it has no tag yet, and
its notes become a GitHub release. Without a new entry the workflow takes the highest `vX.Y.Z` tag and bumps the patch.

An existing version can be rebuilt from the Actions tab (**Run workflow**, enter the version). That rebuild creates
no new tag and does not move `latest`. The running version is shown at the bottom of Settings
(`config('app.version')`, `dev` outside Docker).

## Development

```bash
pnpm run dev           # Vite dev server with HMR
pnpm run build         # production assets
php artisan test       # Pest + PHPUnit
```

Pages take their CSS from the Vite dev server while `pnpm run dev` runs, and from `public/build` otherwise. Tailwind
only emits the classes it finds at build time, so after pulling changes without the dev server running, rebuild
(`pnpm install && pnpm run build`); a stale build renders new markup half-styled.

Useful commands:

| Command                            | Purpose                                                                         |
|------------------------------------|---------------------------------------------------------------------------------|
| `php artisan make:user`            | Create a user (`--admin` for an owner account)                                  |
| `php artisan admin:reset-password` | Reset the admin password (prints a generated one unless `--password` is given)  |
| `php artisan bills:realign`        | Snap drifted `next_due_date`s back onto their schedule (`--dry-run` to preview). Run it once after upgrading if bills due on the 29th–31st had slipped to the start of the next month |
| `php artisan bills:scan-mail`      | Read configured mailboxes and queue amount suggestions                          |
| `php artisan products:prune`       | Drop catalogue entries nothing references (`--dry-run` to preview)              |
| `php artisan recipes:prune-images` | Delete recipe images abandoned by unfinished uploads                            |

### Scheduled work

Invoice scanning and the two pruning jobs are registered in `routes/console.php` and only run if Laravel's
scheduler is running. The Docker Compose file runs it as its own `scheduler` service. Anywhere else, add this cron
entry; without it the app works fine, but mailboxes go unscanned and orphaned files accumulate:

```
* * * * * cd /path/to/oikolog && php artisan schedule:run >> /dev/null 2>&1
```

### Invoice mail with Outlook

Outlook.com / Hotmail and Microsoft 365 refuse every password over IMAP, so those mailboxes connect with
**Outlook, Hotmail, Microsoft 365** in Settings (OAuth). It works once the app is registered in Azure:

1. [portal.azure.com](https://portal.azure.com) → **App registrations** → **New registration**. Supported account
   types: *Accounts in any organizational directory and personal Microsoft accounts*. Redirect URI: platform **Web**,
   `https://<your-domain>/mailbox/microsoft/callback`.
2. **Certificates & secrets** → **New client secret**; copy the *Value*.
3. **API permissions** → **Add a permission** → **APIs my organization uses** → *Office 365 Exchange Online* →
   **Delegated** → `IMAP.AccessAsUser.All`. Keep the default `User.Read`; `offline_access`, `openid` and `email` are
   requested at sign-in.
4. Put the values in `.env`:

```
MICROSOFT_CLIENT_ID=<Application (client) ID>
MICROSOFT_CLIENT_SECRET=<secret value>
```

The other providers do not need this:

- **Gmail** and **Yahoo** take an app password, created in the security settings of the account.
- **Exchange** is for a company's own server: its address, your user name and your password. IMAP has to be turned on
  there, on port 993 with TLS and a valid certificate, and the server has to be reachable from the internet. Mail on
  Microsoft 365 goes through Outlook above.

### SparkyFitness

[SparkyFitness](https://github.com/CodeWithCJ/SparkyFitness) can read recipes from Mealie, and Oikolog answers
the same API, so it connects as a Mealie data provider. Recipes are not copied ahead of time: SparkyFitness
searches Oikolog when you look for a food, and imports the recipe you pick with its nutrition per serving.

1. In Oikolog, open **Settings → SparkyFitness** and create an API key. It is shown once; copy it. The key can
   read your own recipes and nothing else, and creating a new one revokes the old.
2. In SparkyFitness's settings, under **Add New Data Provider**, pick **Mealie** as the provider type,
   put Oikolog's address in **Base URL** (the one shown in Oikolog's settings) and the key in **API key**.
3. If Oikolog runs on your local network, an admin has to turn on **Allow Private / LAN Recipe Providers** in
   SparkyFitness first, or it refuses to reach a private address.

What reaches SparkyFitness is each recipe's name, photo, servings and the **Nutrition per serving** block on the
recipe form. That block fills itself in on import when the recipe page publishes nutrition, can be typed in by hand,
or worked out with **Calculate from ingredients**: ingredients in grams, kilos, ml or litres whose name matches a
product in the catalogue with nutrition (scan its barcode once) are counted, and the form says how many were.

Endpoints, for anything else that speaks Mealie:

| Endpoint                                         | Auth          |
|--------------------------------------------------|---------------|
| `GET /api/recipes?queryFilter=name LIKE "%…%"`   | Bearer key    |
| `GET /api/recipes/{slug}`                        | Bearer key    |
| `GET /api/media/recipes/{id}/images/original.webp` | none, as in Mealie |

### Translations

Translations live in `resources/lang/{en,el}/messages.php`, and database entries override the files at runtime.
Admins can edit them at `/translations`, which is useful for fixing wording without a deploy. The admin account is the one
whose email matches `ADMIN_EMAIL` in `.env`.

### Visual design

The UI runs on **amber `#f59e0b` and anthracite `#17181b`** over a warm light ground (`#f4f4f3`), or near black in the
dark theme. Red, amber and green are kept for the state of a bill. Anything on an amber surface takes anthracite ink,
because amber is far too light to carry white text. The tokens are in `resources/css/app.css`.

The logo is the "beam stack": there is no separate icon mark, the wordmark *is* the logo, and the `l` of *log* is
redrawn as four ledger beams of unequal length. It lives in `resources/views/components/logo.blade.php`, sized in
`em` so the mark tracks the wordmark at any size. App icons are generated from `public/icons/icon.svg`.

The app shell disables pinch and double-tap zoom so it behaves like an installed app rather than a web page. That
is a deliberate accessibility trade-off; if you would rather keep zoom, drop `user-scalable=no` from the viewport
meta in `resources/views/layouts/` and remove `resources/js/no-zoom.js` from `resources/js/app.js`.

## Project layout

```
app/Http/Controllers/Web/    Blade-rendered pages
app/Http/Controllers/Api/    JSON endpoints used by the Alpine components
app/Models/                  Eloquent models (Bill, Income, ShoppingList, Recipe, …)
app/Services/                Ledger, invoice scanning, recipe import, product lookup
app/Policies/                Authorisation rules
app/Console/Commands/        Maintenance and scheduled tasks
resources/views/             Blade templates and components
resources/js/pages/          Per-page Alpine components
```

## License

Released under the **GNU GPL v3.0**. See [LICENSE](LICENSE).
