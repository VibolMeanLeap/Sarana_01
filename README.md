# SK Coffee Aura — Sarana 01

**Coffee shop management system · Laravel 13 · Online storefront · POS · Inventory · Purchasing · Offers · Delivery · Finance · Reports · Backup & Restore**

SK Coffee Aura (also referred to in the project as **Sarana 01**, **Sarana**, or **SK Coffee**) is a Laravel-based coffee shop management application. It brings the customer-facing online shop, in-store Point of Sale (POS), order fulfilment, product and stock management, purchasing, staff administration, customer support, finance reporting, and operational backup tools into one application.

> **Project purpose:** Academic / graduation project and demonstration application. Use a local or staging environment and sandbox payment credentials while developing and testing. Before using the system with real customer data or payments, complete the deployment, security, backup, payment-provider, and recovery checks described below.

---

## Contents

- [Overview](#overview)
- [Main features](#main-features)
- [Technology stack](#technology-stack)
- [Requirements](#requirements)
- [Project structure](#project-structure)
- [Installation](#installation)
- [Database setup and upgrades](#database-setup-and-upgrades)
- [Environment configuration](#environment-configuration)
- [Roles and account protection](#roles-and-account-protection)
- [POS order and payment behavior](#pos-order-and-payment-behavior)
- [Offers across Website and POS](#offers-across-website-and-pos)
- [Products, price history, purchasing, and inventory](#products-price-history-purchasing-and-inventory)
- [Orders, queue numbers, receipts, and audits](#orders-queue-numbers-receipts-and-audits)
- [Reports and exports](#reports-and-exports)
- [Backup and restore](#backup-and-restore)
- [English and Khmer language support](#english-and-khmer-language-support)
- [Optional integrations](#optional-integrations)
- [Development commands](#development-commands)
- [Recommended verification checklist](#recommended-verification-checklist)
- [GitHub and security checklist](#github-and-security-checklist)
- [Troubleshooting](#troubleshooting)
- [Known limitations](#known-limitations)
- [Contributing](#contributing)
- [License](#license)

---

## Overview

Sarana has three primary workspaces:

1. **Customer storefront** — customers browse products and active offers, manage a cart, register or sign in, choose pickup or delivery, pay using configured methods, track orders, download eligible receipts, submit reviews, and contact the store.
2. **POS and cashier workspace** — authorized staff create Dine-in, Takeaway, and Delivery orders, select products, apply permitted line discounts, accept supported payment methods, and process orders through the store workflow.
3. **Administration** — administrators manage products, categories, suppliers, purchases, stock, offers, staff, customers, orders, delivery, reviews, enquiries, store settings, finance, reports, exports, and backups.

The application is built with Laravel controllers, middleware, Eloquent models, Blade views, JavaScript, and a MariaDB-compatible business database. The database has evolved through both Laravel migrations and numbered SQL upgrade scripts. Follow the SQL-first guidance in [Database setup and upgrades](#database-setup-and-upgrades); do not assume that running every historical migration from a fresh state recreates the full business schema.

## Main features

### Customer storefront

- Public home, shop, product detail, category, shipping, contact, and store-information pages.
- Product catalogue with active offers and discounted prices.
- Session-based shopping cart with quantity changes and item removal.
- Customer registration, sign-in, sign-out, account details, and order history.
- Telegram-based registration verification, phone-contact ownership checks, and one-time verification codes where configured.
- Optional Google sign-in and account linking.
- Pickup and home-delivery checkout.
- Configurable delivery fee for new delivery orders.
- Optional ABA PayWay KHQR payment flow with server-side payment verification.
- Order tracking with payment state, fulfilment progress, and order activity.
- Customer-owned PDF receipts for eligible orders. Receipt access is restricted to the signed-in owner of the order.
- Review submission and administrator moderation.
- Customer contact/enquiry form and a customer inbox for follow-up messages and store replies.

### Point of Sale (POS)

- Product catalogue, categories, cart, checkout, cashier workflow, and order recording.
- Dine-in, Takeaway, and Delivery order types.
- Cash, KHQR/PayWay, and Cash on Delivery (COD) flows where configured; other payment options depend on the current project configuration.
- Compact product offer presentation matching the visual approach used by the online shop.
- Automatic Website + POS offers for promotions configured to apply to both channels.
- Product-line manual discounts with server-side role limits and reason/audit handling where required.
- Catalogue selling-price overrides subject to authorization and audit requirements.
- Stock-tracked products are checked and deducted under the inventory rules; Non-stock products do not reduce tracked inventory quantities.
- Quick product creation from POS is restricted to authorized administrators.
- Automatic receipt/order-slip popup after eligible successful POS checkout flows:
  - Cash Dine-in, Takeaway, and Delivery orders show a paid receipt.
  - Delivery + COD shows an unpaid order slip marked as due on delivery, including the amount to collect and delivery information.
  - KHQR orders show a paid receipt only after server-side ABA verification succeeds. Pending, failed, expired, or unverified payments must not be shown as paid.
- Receipt content is assembled from saved order records and includes the queue number when available, customer/cashier, payment details, line items, discounts, offer information, totals, and relevant delivery details.

> **COD is a payment method, not an order type.** For a home-delivery COD transaction, select **Order type: Delivery** and **Payment method: Cash on Delivery**. The order remains unpaid until the delivery handoff and cash collection are confirmed through the applicable workflow.

### Product and category management

- Create, edit, and manage products and categories.
- Classify products as Stock-tracked or Non-stock.
- Quick-add Category and Supplier from the Product Create/Edit forms without leaving the current product form. Newly created records are selected automatically.
- Product price history records the initial tracked price and later changes to Selling Price and Unit Cost, including previous value, new value, timestamp, and the administrator associated with the change.
- The first history record for an existing product is a tracking baseline, not a reconstructed historical price change. Earlier price changes cannot be recovered if they were not recorded by the former application.

### Purchasing and suppliers

- Record and manage supplier purchases.
- Supplier quick-add is available beside the Supplier field in Purchase Create/Edit forms.
- Supplier name is required; phone, email, and address are optional.
- Purchase receipts are optional. Existing receipts can be retained, replaced, or removed through the edit workflow where supported.
- Purchase receipt files are stored on Laravel's private local disk under `storage/app/private/purchase-receipts/` and are included in Backup & Restore V2 archives.
- Purchase, stock, and expense updates follow the existing purchase transaction logic.

### Offers and promotions

- Create, edit, schedule, and manage product offers.
- Each offer can target **Website only** or **Website + POS**.
- Existing offers default to Website-only behavior when the channel-scope upgrade is installed.
- Website product, cart, and checkout pricing uses active Website-eligible offers.
- POS catalogue pricing displays eligible Website + POS promotions. POS checkout re-resolves the offer from the database and does not trust a browser-submitted discounted price or offer identifier.
- POS offer price snapshots are saved with order-item attribution so later performance reporting can identify the promotion used.
- Automatic offers are separate from manual POS discounts. The system prevents an automatic offer from being stacked with a manual item discount on the same line; authorized price overrides follow the existing reason and audit controls.
- Offer Performance supports date filtering, channel filtering (**All**, **Website**, **POS**), and offer selection.
- Offer Performance exports the filtered dataset as Excel-compatible UTF-8 CSV and a print-ready report that can be saved as PDF through the browser.

### Orders, delivery, and queue management

- Central Admin Orders view for Website and POS orders.
- Order list and detail views display the saved queue number where one exists.
- Queue number display reads the existing `orders.waiting_num` value; the UI does not generate or renumber historical orders.
- Delivery orders can be managed through the delivery workflow, including delivery stages, address, customer contact, fees, payment method, and COD collection.
- COD collection requires the applicable confirmation and amount check at handoff.
- Order correction workflows are restricted to eligible transaction states and preserve correction history, actor, timestamp, reason, and supported stock/cash adjustments.

### Staff and Master Account

- Staff management for Administrator and Cashier accounts.
- A single protected **Master Account** slot for the current Sarana store installation.
- The intended owner claims the slot while signed in with an active Administrator account and confirms the current password.
- The Master Account is marked with a badge in Staff Management.
- Other staff cannot deactivate, delete, demote, edit, or change the Master Account password through normal account-management flows.
- The owner can update their own profile and change their own password after providing the current password and confirmation.
- The Master designation is protected server-side and by a unique database key; hiding interface controls alone is not the security mechanism.
- The current project is a single-store installation. The Master Account key represents that installation; a future multi-store deployment sharing one database would require a real store identifier and one owner slot per store.
- The normal interface intentionally does not provide Master Account transfer/demotion. Keep a verified recovery procedure and database backup.

### Administration, finance, and customer support

- Dashboard overview, recent activity, order summaries, and stock/low-stock information.
- Product, category, supplier, customer, staff, purchase, inventory, offer, and order management.
- Customer enquiries inbox with administrator replies and internal notes.
- Review moderation and approval.
- Store profile, contact details, delivery fee, and settings.
- Income/expense records and reporting.
- Shared date filters on supported reports, including presets and custom date ranges.
- In-app admin badges/updates based on the current polling workflow.

### Audit and accountability

- Product price history for Selling Price and Unit Cost changes.
- POS price-override and item-discount events, including staff identity and reason where recorded.
- Order correction audit with before/after receipt snapshots and correction reasons.
- Offer-attribution snapshots on eligible order items.
- Order queue number retained in the order record and displayed in Orders and receipts when available.

## Technology stack

| Area | Technology |
|---|---|
| Backend | PHP `^8.3`, Laravel Framework `^13.8` (Laravel 13.x) |
| Database | MariaDB 10.4+ recommended for the supplied SQL scripts; MySQL compatibility should be validated against the SQL used by the project |
| Views / UI | Laravel Blade, HTML, CSS, JavaScript, Bootstrap-based components, Bootstrap Icons, SweetAlert2 where included |
| Frontend build | Node.js, npm, Vite 8, Tailwind CSS tooling |
| Authentication integrations | Laravel Socialite, Google API client (optional) |
| PDF | `barryvdh/laravel-dompdf` for customer receipt PDFs; browser print-to-PDF for report pages where implemented |
| Backup | PHP `ZipArchive`, `mysqldump` and `mysql` / MariaDB-compatible command-line clients |
| External services | ABA PayWay KHQR (optional), Telegram Bot API (optional) |

## Requirements

Install or enable:

- PHP 8.3 or newer with the Laravel-required extensions, including PDO MySQL, OpenSSL, Mbstring, cURL, DOM, Fileinfo, JSON, XML, and Tokenizer.
- PHP ZIP extension (`ZipArchive`) for Backup & Restore.
- Composer 2.
- MariaDB 10.4+ recommended for the supplied SQL upgrade scripts.
- `mysqldump` and `mysql` command-line tools, or compatible MariaDB binaries, available to the PHP process.
- Node.js and npm for frontend asset installation/builds.
- Git.
- A local or hosted PHP web environment such as XAMPP, Apache, Nginx, or Laravel's development server.

Check the PHP runtime and Composer platform requirements:

```bash
php -v
composer --version
composer check-platform-reqs
php -m
php --ri zip
```

On Windows/XAMPP, Apache and CLI PHP may load different `php.ini` files. Verify the PHP executable used by XAMPP as well as the one used in PowerShell/CMD. For example:

```cmd
D:\Xamm\php\php.exe -r "var_dump(extension_loaded('zip'));"
```

The expected result for the ZIP extension check is `bool(true)`.

## Project structure

Important directories and files:

```text
Sarana_01/
├── app/
│   ├── Console/Commands/       # Artisan commands, including emergency DB recovery
│   ├── Http/Controllers/       # Web, POS, admin, payment, and customer controllers
│   ├── Http/Middleware/        # Authentication, role, locale, and security middleware
│   ├── Models/                 # Eloquent models
│   ├── Services/               # Backup, payment, OTP, notification, and business services
│   └── Support/                 # Shared support utilities
├── bootstrap/                  # Laravel bootstrap and service providers
├── config/                     # Application, database, POS, backup, and integration config
├── database/
│   ├── migrations/             # Laravel migration files
│   ├── seeders/                # Seed data
│   └── *.sql                   # Numbered schema upgrade and audit scripts
├── lang/                       # Laravel translations
├── public/
│   └── assets/                 # CSS, JavaScript, image, and Khmer UI dictionary assets
├── resources/views/             # Blade templates for storefront, admin, cashier, and POS
├── routes/                     # Web and console routes/scheduler definitions
├── storage/                     # Private files, logs, cache, sessions, and generated files
├── composer.json
├── package.json
└── artisan
```

## Installation

### 1. Clone the repository

Replace the placeholder URL with the URL of your GitHub repository:

```bash
git clone <your-repository-url>
cd Sarana_01
```

### 2. Install PHP dependencies

```bash
composer install
```

The project declares `barryvdh/laravel-dompdf` for downloadable customer receipts, as well as Laravel Socialite and the Google API client for optional sign-in integrations. Use the committed `composer.lock` to install the intended dependency versions.

### 3. Create the local environment file

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

macOS, Linux, or Git Bash:

```bash
cp .env.example .env
```

Edit `.env` for the local database and any integrations you intend to enable. Never commit `.env` or copy another machine's real secrets into the repository.

### 4. Configure the database

Create an empty MariaDB database using `utf8mb4`, then follow [Database setup and upgrades](#database-setup-and-upgrades). Do not point a fresh install at a live database.

**Important repository note:** The root `.gitignore` excludes `database/sarona_demo.sql`. A public Git clone may therefore not contain the local demo dump. The numbered SQL upgrade scripts are not, by themselves, a complete base schema. Obtain an authorized, sanitized base schema/demo dump from the project maintainer or prepare a new database through the project's approved setup process. Do not publish a live database dump containing real customer or staff data.

### 5. Generate the application key and clear cached configuration

```bash
php artisan key:generate
php artisan optimize:clear
```

### 6. Install and build frontend assets

```bash
npm install
npm run build
```

For frontend development, use a separate terminal:

```bash
npm run dev
```

### 7. Start the application

```bash
php artisan serve
```

Open the local URL printed by Artisan, normally `http://127.0.0.1:8000`.

## Database setup and upgrades

### Important: SQL-first schema management

The business schema evolved through a mixture of Laravel migrations and numbered SQL scripts. Some historical schema changes were applied directly through SQL and may not have a matching Laravel migration source file. Because of this:

- Do not assume `php artisan migrate` from a completely empty database creates the full Sarana business schema.
- Do not run `php artisan migrate:fresh`, `php artisan migrate:refresh`, `db:wipe`, or drop/recreate commands against a working database.
- Back up the database before applying any migration or SQL upgrade.
- Apply only the SQL scripts/migrations that are required and have not already been applied.
- Check `php artisan migrate:status` and the database schema before applying a change.

### Numbered SQL upgrade scripts

The repository contains the following SQL files. Apply an upgrade only when it is required and has not already been applied to the target database.

| File | Purpose |
|---|---|
| `database/role_access_upgrade.sql` | Role/access compatibility for older imported databases |
| `database/01_upgrade_schema.sql` | Core order, payment, sale-time cost, and related business-schema updates |
| `database/02_audit_stock_balance.sql` | Read-only stock-balance audit query; does not modify data |
| `database/03_stock_nonstock_finance_upgrade.sql` | Stock / Non-stock normalization, stock deduction, and finance schema/logic updates |
| `database/04_telegram_order_fulfillment.sql` | Order status history and Telegram order fulfilment support |
| `database/05_google_sign_in.sql` | Optional Google account-linking schema |
| `database/06_customer_reviews_moderation.sql` | Review moderation/approval support |
| `database/07_pos_delivery_workflow.sql` | POS delivery and order-channel support, including COD method support |
| `database/08_storefront_customer_service.sql` | Store contact/enquiry support |
| `database/09_cod_cash_collection.sql` | COD amount, collector, collection time, and note fields |
| `database/10_store_inbox_replies.sql` | Customer/store conversation replies and inbox support |
| `database/11_admin_delivery_fee_settings.sql` | Store-configurable delivery fee |
| `database/12_customer_telegram_otp.sql` | Temporary registration and Telegram OTP support |
| `database/13_customer_telegram_phone_verification.sql` | Telegram contact/phone ownership verification fields |
| `database/14_customer_account_phone_release.sql` | Phone/Telegram identity release for archived customer accounts while preserving history |
| `database/15_customer_password_reset_otp.sql` | Customer password-recovery OTP support |
| `database/16_pos_item_specific_discounts.sql` | POS item-specific discount schema/support |

`database/02_audit_stock_balance.sql` is an audit query, not an upgrade. Run it separately when you need to compare product quantities with stock movement records. It does not repair or change stock.

### Additive Laravel migrations introduced by later upgrades

The following migrations are part of the later feature upgrades. Run each one only if the file exists in your checkout and it is still pending in the target database. For an existing installation, verify with `php artisan migrate:status` before applying anything.

```bash
# Product selling-price / unit-cost history
php artisan migrate --path=database/migrations/2026_12_14_100000_create_product_price_histories_table.php

# Offer application scope: Website only / Website + POS
php artisan migrate --path=database/migrations/2026_12_14_000001_add_application_scope_to_offers_table.php

# One protected Master Account slot for the store installation
php artisan migrate --path=database/migrations/2026_12_14_130500_add_master_store_key_to_users_table.php
```

Other earlier project migrations (for example POS item-specific discounts, website offer tracking, delivery fee, and order correction history) may also be required, depending on the schema snapshot and the upgrade state. Do not run duplicate SQL and migration implementations of the same change. When a migration is recorded as `Ran`, do not manually execute it a second time.

### Fresh local/demo database

1. Create a new, empty MariaDB database.
2. Import an authorized and sanitized Sarana base schema/demo SQL snapshot if one is supplied by the project maintainer. The file `database/sarona_demo.sql` is ignored by the root `.gitignore` and may not be present in the public repository.
3. Review the numbered SQL upgrade scripts and apply only the ones that are missing from the imported schema, in the documented upgrade sequence.
4. Apply the applicable pending additive Laravel migrations individually using the paths above.
5. Run:

   ```bash
   php artisan optimize:clear
   php artisan migrate:status
   ```

6. Verify administrator login, products, categories, suppliers, orders, purchases, stock, offers, settings, and reports before using the environment.

### Existing database with live/demo records

1. Export a full database backup and keep a separate copy outside the project directory.
2. Confirm `.env` points to the intended database.
3. Inspect `php artisan migrate:status` and the actual schema.
4. Apply only missing SQL upgrades or pending migrations that match the current schema.
5. Do not import `sarona_demo.sql` over a working database.
6. Do not delete historical rows from the `migrations` table to silence a warning.
7. If a migration is recorded as applied but its source file is missing, recover the genuine source file from Git history or another trusted project copy where possible. Do not create an empty or guessed migration file.

### Data and history notes

- Product price history begins when its migration is installed. Existing products receive a starting baseline; pre-install price changes cannot be reconstructed.
- POS offer attribution is recorded for transactions after Website + POS offers are installed. Historical POS sales are not retroactively attributed to offers.
- Legacy orders may contain older discount formats. Preserve historical transaction values rather than rewriting them to match the current POS entry workflow.
- Historical cost of goods sold (COGS) may be approximate where sale-time unit cost was not recorded originally.

## Environment configuration

`.env.example` contains the core application/database variables and callback placeholders. Add optional variables to the local `.env` only for features you enable. Never put real credentials in this README or commit them to GitHub.

### Core application and database

```dotenv
APP_NAME="SK Coffee"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sarona01
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=public
```

Use the database name and credentials configured on your own machine. Generate `APP_KEY` with `php artisan key:generate`.

### ABA PayWay KHQR (optional)

```dotenv
PAYWAY_BASE_URL=https://checkout-sandbox.payway.com.kh
PAYWAY_MERCHANT_ID=
PAYWAY_API_KEY=
PAYWAY_CALLBACK_URL=https://YOUR-PUBLIC-HTTPS-DOMAIN/store/payments/payway/callback
PAYWAY_CURRENCY=USD
PAYWAY_PAYMENT_OPTION=abapay_khqr
PAYWAY_LIFETIME=15
PAYWAY_QR_IMAGE_TEMPLATE=template3_color
```

Use sandbox credentials with the sandbox base URL. `PAYWAY_CALLBACK_URL` must be publicly reachable over HTTPS; a local `127.0.0.1` address is not reachable by ABA. A local development tunnel can be used for testing, but its URL may change. After changing `.env`, run `php artisan optimize:clear`.

A QR scan or browser redirect is not proof of payment. The application must verify the transaction server-to-server before treating a KHQR order as paid.

### Google sign-in (optional)

```dotenv
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=https://YOUR-DOMAIN/auth/google/callback
```

Configure the exact same redirect URI in the Google OAuth client settings. Keep the client secret private. Google sign-in must not grant a more privileged role than the account's assigned role.

### Telegram integration (optional)

```dotenv
TELEGRAM_BOT_TOKEN=
TELEGRAM_BOT_USERNAME=
TELEGRAM_GROUP_CHAT_ID=
TELEGRAM_WEBHOOK_SECRET=
TELEGRAM_ADMIN_IDS=
TELEGRAM_PHONE_COUNTRY_CODE=855
```

`TELEGRAM_ADMIN_IDS` is a comma-separated list of trusted numeric Telegram user IDs used by Telegram fulfilment actions. The bot username supports customer registration deep links. The default Cambodian phone country code is `855`. Keep the bot token, group chat ID, webhook secret, and administrator IDs private. The Telegram webhook must be publicly reachable over HTTPS and configured for the update types used by the project, including messages and callback queries.

### Delivery fee fallback

```dotenv
WEB_DELIVERY_FEE=2.00
```

The administrator-saved Store Settings delivery fee takes precedence when configured. This environment value is a fallback when the database value has not been set. Changing the setting affects new delivery orders; it does not recalculate previously saved orders.

### POS price and discount limits

The project reads administrator and cashier discount ceilings from `config/pos.php`:

```dotenv
# Example policy only; adjust to the store's permissions policy.
POS_ADMIN_MAX_DISCOUNT_PERCENT=30
POS_CASHIER_MAX_DISCOUNT_PERCENT=0
```

The cashier discount default is `0` (disabled) in the supplied POS configuration. Server-side validation enforces configured limits even if a browser control is modified. Authorized price overrides/discounts may require a reason and are recorded in the POS audit history.

### Backup and restore settings

The backup defaults are defined in `config/backup.php`. Optional `.env` overrides include:

```dotenv
# Optional explicit executable paths (Windows/XAMPP example)
BACKUP_MYSQLDUMP_PATH=D:/Xamm/mysql/bin/mysqldump.exe
BACKUP_MYSQL_PATH=D:/Xamm/mysql/bin/mysql.exe

# Private archive directory relative to storage/app/private
BACKUP_DIRECTORY=backups

# Daily backup and retention
BACKUP_DAILY_AT=02:00
BACKUP_TIMEZONE=Asia/Phnom_Penh
BACKUP_RETENTION_DAYS=30

# Restore upload and extraction limits
BACKUP_UPLOAD_MAX_KB=1024000
BACKUP_MAX_FILES=20000
BACKUP_MAX_UNCOMPRESSED_BYTES=21474836480
```

Use paths from the actual MySQL/MariaDB installation. Explicit client paths are recommended when multiple installations exist. Run `php artisan optimize:clear` after changing configuration.

## Roles and account protection

| Account | Typical access |
|---|---|
| Administrator | Admin dashboard, orders, delivery, settings, staff, products, offers, purchases, inventory, finance, customers, reviews, exports, and backups |
| Cashier | POS and cashier order processing, limited by the configured server-side permissions |
| Customer | Public storefront, own account, checkout, own order tracking/history, reviews, and own inbox |
| Guest | Public storefront browsing and public contact pages; account and checkout actions require sign-in where configured |

Role-protected routes use Laravel authentication and the project's role/administrator middleware. Grant Administrator access only to trusted staff.

### Master Account lifecycle

- The intended store owner must sign in with an active Administrator account and claim the Master Account slot using the account's current password.
- The migration does not automatically designate an existing administrator as owner.
- Once claimed, normal staff-management actions cannot deactivate, delete, or demote the Master Account, and another staff account cannot change its password.
- The owner can change their own password after entering the current password and confirming the new password.
- The normal interface does not include transfer/demotion. If the owner account is lost or ownership must be transferred, use a controlled maintenance procedure with a verified database backup.

## POS order and payment behavior

### Cash orders

- Dine-in + Cash, Takeaway + Cash, and Delivery + Cash open a paid receipt after successful checkout.
- Delivery receipts include delivery information and any applicable delivery fee.

### Cash on Delivery

- Delivery + COD opens an unpaid order slip marked as due on delivery.
- The slip displays customer/delivery information and the amount expected at handoff.
- The order is not treated as paid until the applicable cash-collection workflow records the handoff and amount.

### KHQR / PayWay

- POS KHQR checkout displays the provider QR/payment flow.
- The receipt popup opens only after server-side ABA verification succeeds.
- Pending, failed, expired, cancelled, or unverified transactions must not be displayed as paid.

### Discounts and promotional pricing

- Automatic offers and manual POS discounts are distinct pricing mechanisms.
- The POS checkout revalidates eligible offers on the server; it must not trust a discounted amount sent by the browser.
- Automatic offer savings are already represented in the discounted unit price and must not be subtracted a second time in the summary.
- The same order line cannot stack an automatic offer with an additional manual item discount under the current offer workflow.
- Administrator price overrides follow the existing permission/reason/audit rules.

## Offers across Website and POS

Offer application scope is selected when an offer is created or edited:

| Scope | Website | POS |
|---|---:|---:|
| Website only | Yes | No |
| Website + POS | Yes | Yes |

Existing offers are migrated to Website-only scope to preserve their earlier behavior. Offers must also be within their configured active date range.

Offer Performance provides:

- Date preset/custom range filtering.
- Sales channel filter: All, Website, or POS.
- Offer selection filter.
- Channel-level order/unit/sales/discount summaries where recorded.
- Excel-compatible UTF-8 CSV export, which opens in Microsoft Excel but is not a native `.xlsx` workbook.
- Print-ready PDF export; use the browser's Print → Save as PDF action.

Offer-attribution records are prospective. POS transactions created before the offer integration cannot reliably be attributed to a specific offer after the fact.

## Products, price history, purchasing, and inventory

### Product price history

The price history page displays current Selling Price and Unit Cost, plus recorded previous/new values, date/time, and the administrator associated with changes. The history begins when the price-history migration is installed. For products that already existed, the first entry is a **Tracking started** baseline; it is not an earlier transaction reconstructed from unavailable history.

### Quick-add forms

- Product Create/Edit: quick-add Category and Supplier without leaving the form.
- Purchase Create/Edit: quick-add Supplier without leaving the form.
- Supplier name is required; phone, email, and address are optional.
- New records are selected automatically in the form after successful creation.

Optional fields must remain optional in both browser and server validation. The shared browser validator uses `data-optional` for optional inputs; an optional label alone does not make an HTML field optional.

### Purchase receipts

Purchase receipt upload is optional. The database receipt path is nullable and the Purchase Create/Edit interface allows saving without a new attachment. Existing receipt files are stored privately under `storage/app/private/purchase-receipts/`.

### Inventory rules

- Stock-tracked products are managed against product stock quantities and movement records.
- Non-stock products are not deducted from tracked stock.
- Use the inventory/stock-movement workflows rather than directly editing quantities in the database.
- `database/02_audit_stock_balance.sql` is read-only and can help compare stock balances against movement records; it does not repair discrepancies.
- Inventory cost, purchase cash outflow, and cost of goods sold (COGS) are different accounting concepts. Do not subtract inventory purchases twice when reviewing profit.

## Orders, queue numbers, receipts, and audits

- Admin Orders displays the saved queue number from `orders.waiting_num` on the order card/detail when it exists.
- An order with a null queue number remains unchanged; the display patch does not invent or renumber old orders.
- POS receipts display the queue number when available.
- Customer receipt download is separate from admin report PDF output and should only be available to the order owner where the customer-facing route is used.
- Order Correction Audit displays correction entries captured by the correction workflow. Legacy changes that were never logged cannot be reconstructed.
- POS Price & Discount Audit displays price override and non-zero item-discount events captured by the audit handler. It is an application audit trail, not independent proof of physical cash collection/refund.
- Product Price History shows tracked product price updates after installation; it cannot recreate older changes that were never recorded.

## Reports and exports

Available reporting areas include business reports, Product Sales Analytics, Offer Performance, Order Correction Audit, and POS Price & Discount Audit, subject to the installed project view/controller versions.

- Report pages provide date and other supported filters.
- Offer Performance has channel filtering for All / Website / POS and exports the full matching dataset, not only the visible page.
- Excel export follows the existing UTF-8 CSV convention. It is Excel-compatible CSV, not a native `.xlsx` workbook.
- PDF exports for report pages use print-optimized pages and the browser's Print → Save as PDF workflow where implemented.
- Customer order receipts use the configured PDF renderer for downloadable receipt documents.
- Report totals should correspond to the complete filtered result set rather than only the currently visible pagination page.
- Sales and expense reports should be interpreted according to their definitions: purchase cash outflow and sold-stock COGS are not interchangeable.

## Backup and restore

Backup & Restore is available to authorized administrators. It stores ZIP archives privately under:

```text
storage/app/private/backups/
```

The configured directory can be changed with `BACKUP_DIRECTORY` (relative to `storage/app/private`).

### Backup contents

Backup V2 includes:

| Item | Path / archive entry |
|---|---|
| Configured MySQL/MariaDB database | `database.sql` |
| Product/shop images | `public/images/` |
| Public uploads | `public/uploads/` |
| Public Laravel storage | `storage/app/public/` |
| Private purchase receipts | `storage/app/private/purchase-receipts/` |
| Metadata and integrity data | `manifest.json` |

The database dump includes database objects requested by the configured `mysqldump`/MariaDB command, including triggers/routines/events where supported and permitted. It is a logical backup of the configured database, not a complete backup of the database server.

### V2 metadata and integrity checks

New V2 archives record framework/PHP/database details, applied migration state, migration source inventory and checksums, managed upload paths, and SHA-256 checksums for the database and archived files. Backup creation verifies that the migration state represented by the SQL dump matches the metadata captured for the archive.

If an already-applied migration record has no matching PHP source file in `database/migrations`, backup creation can still produce an archive with a **Ready with warning** state. The missing migration name is recorded. Do not create an empty or guessed file to hide the warning; recover the genuine source from Git history or a trusted project copy where possible.

### Restore safeguards

- The archive manifest, paths, file sizes, and checksums are validated before the live database is changed.
- The restore checks the framework/database compatibility and migration state before import.
- A `pre_restore` safety archive is created before a normal restore operation.
- V2 restore handles migration files introduced after the snapshot conservatively; it does not blindly run the global `php artisan migrate` command against Sarana's mixed SQL/migration history.
- Managed files are staged and verified before replacing the corresponding live directories.
- A failed database import can leave a partially restored database because MariaDB/MySQL DDL operations are not generally one atomic transaction. Do not continue using the application until the database has been recovered.
- V2 normalizes empty `DEFINER` clauses in temporary SQL dumps after original archive checksum verification, avoiding the MariaDB `ERROR 1959 (OP000): Invalid role specification `` ` failure observed with some dumps. The original ZIP archive is not rewritten.
- Older V1 archives have less migration metadata and do not contain private purchase receipts. When restoring an older archive, use the matching application version where possible and understand its reduced recovery coverage.

### Emergency database-only recovery

The project includes the guarded command:

```powershell
php artisan sarana:recover-pre-restore <pre_restore_archive.zip> --confirm-overwrite
```

Use this only when a normal restore has failed and the database may be partially imported. The command accepts a valid Sarana `pre_restore` archive, checks the configured database/driver and archive integrity, and requests interactive confirmation before overwriting the database. It restores the database only; it does not restore managed upload folders. Use the exact pre-restore archive named by the failed restore operation. Do not rename a manual archive to make it appear to be a pre-restore archive.

### What backups do not contain

Backup archives do not contain the Laravel source tree, `.env`, credentials, `vendor/`, `node_modules/`, web-server configuration, PHP configuration, external service configuration, logs, sessions, or all server files. Keep separate secure copies of:

- the exact application source/release associated with the backup;
- `.env` and deployment configuration stored securely outside GitHub;
- independent database exports where appropriate;
- files outside the managed backup directories;
- payment/Google/Telegram integration configuration and credentials.

Never commit backup ZIPs, SQL dumps, or customer/private files to GitHub.

### Scheduled backups

The Laravel scheduler registers a daily backup and retention cleanup. The default backup time is `02:00` in `Asia/Phnom_Penh`; default retention is 30 days and cleanup is scheduled at `03:15`. The operating system must run Laravel's scheduler every minute.

Windows Task Scheduler example:

- **Program/script:** full PHP path, e.g. `D:\Xamm\php\php.exe`.
- **Arguments:** `artisan schedule:run`.
- **Start in:** the folder containing `artisan`.
- **Trigger:** repeat every one minute.

Linux cron example:

```cron
* * * * * cd /path/to/Sarana_01 && php artisan schedule:run >> /dev/null 2>&1
```

Check registered events with:

```bash
php artisan schedule:list
```

### Backup and restore test policy

1. Create a manual V2 backup.
2. Download the archive and inspect its manifest, database dump, and expected file entries.
3. Restore only into a disposable test database/application copy first.
4. Verify login, products, price history, images, purchases and receipt attachments, offers, orders, staff, Master Account, stock, settings, reports, and customer records.
5. Keep the pre-restore archive and an independent database export until the restore test is complete.
6. Do not test a destructive restore on the only working database.

## English and Khmer language support

The application provides English (`en`) and Khmer (`km`) interface options.

- `lang/km.json` contains Laravel JSON translations.
- `public/assets/lang/km-ui.json` contains approved exact UI strings used by the browser-side translator.
- `public/assets/js/cc-khmer-ui.js` translates matching UI text and supported attributes.
- `resources/views/partials/locale-bootstrap.blade.php` initializes the Khmer UI dictionary for the page.
- The locale middleware applies the selected language for each request.

The browser translator is an exact-string UI translator, not a general-purpose machine translator. It intentionally avoids translating arbitrary customer messages, product descriptions, and other user-generated values. When adding UI text, update the appropriate translation dictionaries and verify the page in both languages.

## Optional integrations

### ABA PayWay

Use the provider's sandbox credentials and a public HTTPS callback while developing. Never treat a browser redirect or QR scan as payment proof. Verify payments on the server and keep all merchant secrets out of source control.

### Google OAuth

Configure the OAuth client ID, secret, and exact callback URL. Test customer and staff login paths separately and preserve existing account roles.

### Telegram Bot

Configure the bot token, group/supergroup chat ID, webhook secret, trusted administrator IDs, and a public HTTPS webhook URL. If a Telegram group is upgraded to a supergroup, its chat ID may change. Revoke and rotate any token accidentally committed or exposed.

## Development commands

```bash
# Install PHP dependencies
composer install

# Build frontend assets
npm install
npm run build

# Run the application locally
php artisan serve

# Run Laravel's automated test suite
php artisan test

# Composer test script (clears config cache, then runs artisan test)
composer test

# Inspect routes and migration status
php artisan route:list
php artisan migrate:status

# Check scheduled tasks
php artisan schedule:list

# Clear Laravel caches after configuration / Blade changes
php artisan optimize:clear

# Clear compiled Blade views only
php artisan view:clear
```

Do not run `migrate:fresh`, `migrate:refresh`, or `db:wipe` on the live/working database.

## Recommended verification checklist

Before a demonstration or deployment, test at least:

- [ ] Administrator, Cashier, Customer, and Guest access boundaries.
- [ ] Master Account can be claimed by the intended owner only and cannot be deactivated, deleted, or demoted by another account.
- [ ] Master Account owner can change their own password using the current password.
- [ ] Product quick-add Category and Supplier work from both Create and Edit forms.
- [ ] Product price history records Selling Price and Unit Cost changes with the correct actor and timestamp.
- [ ] Existing product price history shows a starting baseline rather than fabricated earlier changes.
- [ ] Purchase can be saved without a receipt.
- [ ] Purchase Supplier quick-add works with only the supplier name; phone, email, and address can remain blank.
- [ ] A purchase receipt image/PDF, when attached, can be viewed and is included in a new V2 backup.
- [ ] Website-only offers do not apply to POS.
- [ ] Website + POS offers appear in both channels while active.
- [ ] POS checkout revalidates offer prices server-side and does not double-deduct automatic offer savings.
- [ ] Automatic offer and manual item discount cannot be stacked on the same line under the current rule.
- [ ] Offer Performance All / Website / POS filters and offer/date filters return matching totals.
- [ ] Offer Performance CSV and print/PDF exports preserve the active filters and include all matching records.
- [ ] Orders displays the saved queue number where `orders.waiting_num` is present.
- [ ] Dine-in, Takeaway, and Delivery cash sales open paid receipts after successful checkout.
- [ ] Delivery + COD opens an unpaid order slip and displays the expected collection amount.
- [ ] KHQR only becomes paid after server-side ABA verification.
- [ ] POS price overrides and manual discounts enforce server-side role limits and audit reasons.
- [ ] Stock-tracked product sales reduce the expected stock; Non-stock products do not.
- [ ] Delivery stage updates and COD handoff/collection work correctly.
- [ ] English/Khmer switching works across storefront, Admin, and POS.
- [ ] A fresh V2 backup contains database, images/uploads, and private purchase receipt files.
- [ ] A V2 backup restores successfully in a disposable test database/application copy.
- [ ] A failed restore's `pre_restore` recovery path is understood and documented for the operator.
- [ ] Daily backup and retention tasks run through the OS scheduler.

Static syntax checks are not a substitute for browser, database, payment-provider, and end-to-end restore testing. Test using a disposable database and sandbox payment credentials.

## GitHub and security checklist

Before pushing changes to a public or shared repository, review every staged file.

### Never commit

- `.env`, `.env.*` with secrets, database passwords, OAuth secrets, PayWay merchant keys, Telegram bot tokens, webhook secrets, ngrok tokens, or private administrator IDs.
- Generated backup ZIPs, SQL dumps of live data, customer exports, real customer phone/email/address data, payment payloads, callback responses, and bank references.
- `vendor/`, `node_modules/`, Laravel logs, runtime sessions, cache files, or local machine configuration.
- Private uploads under `storage/app/private/`, including purchase receipts and backup archives.
- Unlicensed images, fonts, icons, or third-party assets.

The root `.gitignore` excludes `.env`, dependencies, runtime storage, and local SQL exports. It also excludes `database/sarona_demo.sql`; keep that rule unless the project team deliberately prepares a sanitized, redistributable demo snapshot. Keep numbered SQL upgrade scripts tracked because they are part of the database setup documentation.

Before staging:

```bash
git status --short
git ls-files .env
git diff --check
```

Stage and review changes:

```bash
git add .
git status --short
git diff --cached --check
git diff --cached --stat
```

Commit and push (replace `main` if your repository uses another branch):

```bash
git commit -m "Update Sarana POS, offers, purchases and backup system"
git push origin main
```

If GitHub rejects the push, fetch and reconcile the remote changes. Do not use `git push --force` to resolve an ordinary non-fast-forward rejection. If a secret has ever been committed, rotate it; deleting it in a later commit does not remove it from Git history.

## Troubleshooting

### Route not found

If a Blade view references a route that Laravel cannot find:

```bash
php artisan route:clear
php artisan optimize:clear
php artisan route:list
```

Confirm the relevant route declaration is still present in `routes/web.php`. When applying a file-replacement patch, preserve previously installed routes and avoid replacing `routes/web.php` with an older copy.

### SQL table or column not found

- Confirm `.env` points to the intended database.
- Check the base schema and applicable numbered SQL upgrades.
- Check `php artisan migrate:status` for additive migrations.
- Apply only the missing upgrade intended for that database state.
- Do not import the demo dump over a working database.

### Composer class/autoload error

```bash
composer install
composer dump-autoload
php artisan optimize:clear
```

### `.env` changes are not taking effect

```bash
php artisan optimize:clear
```

Check variable spelling/quoting and restart the local server/Apache when appropriate.

### Backup reports that PHP ZIP is disabled

Enable `extension=zip` in the `php.ini` used by Apache and CLI PHP, verify `php_zip.dll` exists in the configured extension directory, restart Apache, and check:

```bash
php --ri zip
```

### Backup cannot find `mysqldump` or `mysql`

Set `BACKUP_MYSQLDUMP_PATH` and `BACKUP_MYSQL_PATH` to the actual executable paths in `.env`. Confirm the PHP process can execute them and that the database account has the required permissions. Then run `php artisan optimize:clear`.

### MariaDB reports `ERROR 1959 (OP000): Invalid role specification `` `

Some older SQL dumps may contain an empty trigger `DEFINER` clause. The Backup & Restore compatibility update normalizes empty `DEFINER` declarations in a temporary SQL file after verifying the original archive checksum. Keep the original archive unchanged and install the current `BackupManager.php` and emergency recovery command version before retrying. If a restore has partially changed the database, stop using the application and recover from the exact generated `pre_restore` archive.

### An applied migration has no source file

The current database may contain a migration record whose PHP file is absent from `database/migrations`. V2 can record this as a warning for an already-applied migration when creating a complete database snapshot. Recover the genuine source from Git history or a trusted copy if possible. Do not create an empty migration file and do not delete the `migrations` table record simply to remove the warning.

### Restore fails

- Stop using the application if the SQL import may have partially completed.
- Keep the selected backup and generated `pre_restore` archive unchanged.
- Check the exact MariaDB error and `storage/logs/laravel.log`.
- Verify disk space, PHP upload/time limits, database permissions, and MySQL/MariaDB client paths.
- Do not repeatedly retry a destructive restore against the working database.
- If the failure is the known SQL import error and the emergency recovery command is installed, use only the exact `pre_restore` archive generated by that failed operation, verify the configured `DB_DATABASE`, and confirm the overwrite interactively.

### Blade changes do not appear

```bash
php artisan view:clear
php artisan optimize:clear
```

Then hard-refresh the browser (`Ctrl + F5`).

### Khmer UI text is missing or flashes in English

Check `lang/km.json`, `public/assets/lang/km-ui.json`, `public/assets/js/cc-khmer-ui.js`, and `resources/views/partials/locale-bootstrap.blade.php`. Add exact UI strings to the appropriate dictionaries, preserve valid JSON, clear Laravel caches, and hard-refresh. User-generated content is intentionally not machine-translated.

### PayWay callback or KHQR verification fails

Confirm the sandbox base URL and credentials match, the callback uses the current public HTTPS host, and the provider can reach the configured route. Inspect local Laravel logs without publishing API keys, raw callback bodies, QR payloads, or transaction credentials.

### Telegram notification cannot be sent

Check the local `.env` bot token and group chat ID, bot membership/permissions, webhook URL/secret, and current supergroup ID. Rotate an exposed bot token through BotFather and update the local environment.

### POS price/discount audit is empty

The page can only show events written by the installed audit handler. Older price overrides/discounts that were not logged are not reconstructed. Check date, staff, and event filters, then inspect the related order history records using a read-only query.

### Product or purchase optional fields are incorrectly marked required

The shared browser validation system recognizes `data-optional` on optional inputs. An “Optional” label alone does not change validation. Check the relevant Blade input and ensure optional controls have the project-specific optional marker as well as nullable server-side validation.

## Known limitations

- The business database is partly SQL-managed. Historical Laravel migrations alone do not reproduce the full schema from an empty database.
- The demo SQL snapshot is ignored by the root `.gitignore` and should not be published unless sanitized and explicitly approved.
- Historical migration source files may be missing where changes were previously applied through SQL or older project copies. V2 records missing applied migration sources as warnings; it does not fabricate source files.
- Product price history and POS offer attribution are prospective and cannot reconstruct events that the application did not record in the past.
- Historical COGS can be approximate where the original sale-time product cost was not saved.
- Order correction and POS price/discount audit pages show events recorded by their respective handlers; unlogged legacy activity cannot be reconstructed reliably.
- POS audit history is an application record, not independent proof of physical cash collection or refund. Reconcile with cash/payment-provider records.
- Report “Excel” exports are UTF-8 CSV, not native `.xlsx`. Report PDF actions use browser print-to-PDF where implemented.
- The POS receipt popup reflects saved order/payment records. It should not be treated as confirmation of a KHQR payment until server-side provider verification has succeeded.
- Backup V2 protects the configured database and managed file directories; it does not back up the source code, `.env`, server configuration, dependencies, or every file on the machine.
- A database restore can be destructive. A failed SQL import may partially change the target database. Always keep an independent database export and test restore in a disposable environment.
- The Master Account feature is scoped to the current single-store installation. Shared-database multi-store support would require store-level tenancy and ownership keys.
- Telegram and ABA PayWay depend on valid external configuration and reachable HTTPS callbacks/webhooks.
- A production deployment still requires HTTPS, `APP_DEBUG=false`, secure cookies, least-privilege database credentials, off-site backups, monitoring, dependency audits, mail configuration, server-level upload restrictions, and end-to-end testing.

## Contributing

For project contributions and local changes:

1. Create a feature branch before larger changes.
2. Keep schema changes additive where practical and document the exact migration/SQL procedure.
3. Back up the database before schema or restore changes.
4. Validate authorization, request data, stock movement, order totals, payment transitions, and audit records on the server.
5. Run PHP syntax checks, route checks, frontend builds, automated tests, and relevant browser/database workflow checks.
6. Preserve previously installed routes and integrations when editing shared files such as `routes/web.php`.
7. Update this README whenever installation, database upgrades, integrations, backup behavior, roles, or workflows change.

## License

This project is distributed under the [MIT License](LICENSE). Third-party packages, fonts, icons, images, and other assets remain subject to their own licenses. Confirm that the project team has the right to redistribute all included assets before making the repository public.

---

**SK Coffee Aura / Sarana 01** — one workspace for the storefront, POS, inventory, orders, and store operations.
