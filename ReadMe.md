# 🌸 Piwonie od Pawła

An online shop selling peony roots, built from scratch in PHP and MySQL without a framework.


**Live:** [piwonieodpawla.com](https://piwonieodpawla.com) · **In production since:** 28 December 2026 **First vesion:** since 25 April 2025

The project covers the whole path of an order: from the product page, through checkout and e-mail with a PDF, to digging the roots, creating a parcel and printing its label. The shop runs in two languages and two currencies, and the owner manages it from a dedicated panel.

## Contents

- [Highlights](#highlights)
- [Features](#features)
- [Tech stack](#tech-stack)
- [Architecture](#architecture)
- [Security](#security)
- [Getting started](#getting-started)
- [Configuration](#configuration)
- [Tests](#tests)
- [Author](#author)

## Highlights

- **Own MVC core:** router, middleware pipeline, dependency injection container with autowiring, repositories and managers.
- **Safe ordering under load:** a database lock keeps order numbers unique and stock correct when many customers order at the same moment.
- **Prices and stock always checked on the server:** the customer is told when a price or an available quantity has changed before the order is placed.
- **Real integrations:** Google sign-in, Furgonetka shipping API with an InPost parcel locker map, SMTP e-mails and PDF documents.
- **389 automated tests** that run without a database.

## Features

### Customers

- Product catalogue with search by name and filters
- Cart and checkout for guests and registered users
- Delivery by DPD, InPost parcel locker or own pickup
- Payment by bank transfer or cash on delivery
- Prices in PLN and EUR, interface in Polish and English
- Account with order history, PDF confirmations, and e-mail and password changes
- Sign-in with a password or with Google

### Shop owner

- Products: photos with automatic thumbnails, prices, stock and visibility
- Orders: search and filters, statuses, discounts, deposits, editing and bulk actions
- Shipping: InPost parcels created through Furgonetka, labels sent by e-mail
- Digging module: what to dig, how much is already done, printable list
- Customer accounts and a quick cart for editing orders
- Editor for the home page slider and sections, preview of every e-mail
- Live traffic view and a cash summary per season

### Shop operation

- Countdown page that opens the shop automatically at a set time
- Sitemap, structured product data and page descriptions for search engines
- Automatic e-mails for orders, payments and delivery statuses

## Tech stack

| Area | Technology |
|---|---|
| Backend | PHP 8.5 |
| Database | MySQL / MariaDB |
| Frontend | HTML, CSS, vanilla JavaScript |
| E-mail | PHPMailer |
| PDF | tc-lib-pdf |
| Sign-in | Google API Client |
| Shipping | furgonetka-api-php |
| Tests | PHPUnit 13 |
| Dependencies | Composer |

## Architecture

```text
Request → index.php → Kernel → Middleware → Router → Controller → Manager → Repository → Database
                                                          ↓
                                                        View
```

| Directory | Responsibility |
|---|---|
| `app/Core` | Kernel, container, base classes, page rendering, cart and pricing |
| `app/Router` | Maps addresses to controllers |
| `app/Middleware` | CSRF protection, language, currency and user session |
| `app/Controllers` | Handle requests and choose the response |
| `app/Managers` | Business logic |
| `app/Repositories` | Database queries |
| `app/Entities` | Objects representing database rows |
| `app/Validator` | Form rules shared by PHP and JavaScript |
| `app/Services`, `app/Helpers` | Files, images, rate limiting, SEO |
| `app/Mails` | E-mail templates |
| `Views` | Page templates |
| `Public` | CSS, JavaScript, fonts and images |
| `lang` | Polish and English texts |
| `database` | Table structure and migrations |
| `tests` | Unit and project consistency tests |

## Security

- Prepared statements for database queries
- CSRF tokens on every POST request
- Content Security Policy with a nonce for every request
- Passwords hashed with `password_hash`, reset tokens stored only as SHA-256 hashes
- Rate limits for sign-in, registration, password reset and orders
- `HttpOnly`, `Secure` and `SameSite` session cookies, session ID renewed at sign-in
- Other devices signed out after a password change
- Uploaded images checked by their real type and saved under random names
- Direct access to application code, configuration and logs blocked in `.htaccess`

Secrets are kept only in `.env`, which is never committed.

## Getting started

### Requirements

- PHP 8.5 or newer with `gd`, `mysqli`, `mbstring` and `fileinfo`
- MySQL or MariaDB
- Apache with `mod_rewrite`
- Composer

### Installation

1. Clone the project into a directory served by Apache and install the dependencies:

   ```bash
   git clone --depth 1 https://github.com/03sjakub/PiwonieOdPawla2.0.git
   cd PiwonieOdPawla2.0
   composer install
   ```

2. Create a database and import its structure:

   ```bash
   mysql -u root -p -e "CREATE DATABASE piwonie_od_pawla CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
   mysql -u root -p piwonie_od_pawla < database/schema.sql
   ```

3. Create a `.env` file in the project root, as described in [Configuration](#configuration).

4. Make sure the web server can write to `storage`, `app/AutoPdf` and `Public/img`.

5. Open the shop in a browser and register an account. To give it access to the owner panel, run:

   ```sql
   UPDATE clients SET status = 2 WHERE login = 'your_login';
   ```

## Configuration

A minimal `.env` for local work:

```ini
APP_URL=http://localhost
APP_DEBUG=true
SESSION_COOKIE_SECURE=false

DB_HOST=localhost
DB_PORT=3306
DB_USER=root
DB_PASS=
DB_NAME=piwonie_od_pawla
```

The remaining settings turn on individual features:

| Variables | Purpose |
|---|---|
| `APP_KEY` | Key for trusted devices, at least 32 characters. Generated automatically when empty. |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Sending e-mails |
| `SHOP_OWNER_EMAIL` | Address that receives shipping labels |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Google sign-in, callback path `/googleCallback` |
| `FURGONETKA_ENV` | `sandbox` or `production`. **Production is used when empty.** |
| `FURGONETKA_CLIENT_ID`, `FURGONETKA_CLIENT_SECRET`, `FURGONETKA_REDIRECT_URI` | Furgonetka API, callback path `/furgonetkaCallback` |
| `FURGONETKA_MAP_KEY` | Parcel locker map |
| `FURGONETKA_SENDER_NAME`, `_STREET`, `_POSTCODE`, `_CITY`, `_EMAIL`, `_PHONE`, `_POINT` | Sender details printed on labels |
| `MAINTENANCE_MODE`, `MAINTENANCE_UNTIL` | Countdown page and opening time, e.g. `2026-12-28 18:00` |
| `MAINTENANCE_BYPASS_TOKEN` | Secret address that lets you in during the countdown |

In production set `APP_DEBUG=false`, keep `SESSION_COOKIE_SECURE=true` and use a database user limited to `SELECT`, `INSERT`, `UPDATE` and `DELETE`.

## Tests

```bash
composer test
```

The suite covers validation, pricing and delivery costs, the cart, sign-in limits, sessions, shipping and routing. It also checks the project itself: both languages have the same keys, every referenced view and asset exists, entities match the database structure, and owner pages require authorisation.

## Author

Designed, developed and maintained by **Jakub Szymański** · [@03sjakub](https://github.com/03sjakub)