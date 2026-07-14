# Zoom Rent A Car Website

A bilingual, mobile-first car-rental website and content-management system built with PHP and SQLite. It combines a public English/Arabic vehicle catalogue with WhatsApp conversion flows, structured SEO, media optimization, and a protected administration panel.

The project is designed for straightforward deployment on shared hosting such as Hostinger: no framework, build service, or external database server is required.

## Features

### Public website

- English and Arabic content with automatic RTL layout
- Browser-language detection and manual language switching
- Responsive vehicle catalogue with category filters
- Vehicle detail pages with availability status
- WhatsApp enquiry links with vehicle context
- Full-screen optional intro video with configurable replay timing
- Campaign/banner section
- Trust and “Why Us” content blocks
- FAQ and custom SEO landing pages
- Dynamic sitemap and robots endpoints
- Product and FAQ structured data
- Open Graph previews for shared vehicle links
- Optional Google Analytics 4 and WhatsApp click events

### Administration panel

- Vehicle create, edit, delete, ordering, and status management
- Available, rented, and hidden vehicle states
- English and Arabic content fields
- Category, banner, FAQ, trust-block, and SEO-page management
- Contact, social-link, currency, footer, map, and GA4 settings
- Image crop UI and server-side WebP conversion/resizing
- Credential management and private admin-link regeneration
- SQLite database backup download
- Per-IP login throttling and CSRF protection

## Security design

The administration login is protected by two factors inside the application flow:

1. A random private URL key generated during first database initialization
2. A username and password stored as a password hash

Direct visits to `/admin/` without the key return a 404 response. Login attempts are rate-limited in SQLite and successful sessions regenerate their session ID.

> The source contains development bootstrap credentials for a new database. Change them immediately after first login. Never deploy a public installation with the defaults.

## Technology

- PHP 8.1+
- PDO SQLite
- Vanilla JavaScript and CSS
- GD for image processing
- Apache `.htaccess` rules
- JSON-LD, Open Graph, sitemap, and robots SEO support

## Requirements

- PHP 8.1 or newer
- PHP extensions: `pdo_sqlite`, `gd`
- Apache with `mod_rewrite`
- Writable `data/` and `uploads/` directories
- HTTPS for production

## Local setup

```bash
git clone https://github.com/stardust07a/zoom-rent-car.git
cd zoom-rent-car
php -S localhost:8000
```

Open `http://localhost:8000`. PHP creates `data/site.db` automatically on first use.

The built-in PHP server does not apply `.htaccess` rules, so production URL rewriting and access-control behavior must also be tested under Apache/XAMPP or the target hosting environment.

## Shared-hosting deployment

1. Upload the repository contents to `public_html` while preserving hidden `.htaccess` files.
2. Select PHP 8.1+ and enable `pdo_sqlite` and `gd`.
3. Ensure `data/` and `uploads/` are writable by PHP.
4. Open the site once to initialize the SQLite database.
5. Find the generated private admin link and change the bootstrap password immediately.
6. Enable the hosting provider's SSL certificate.
7. Enable the HTTPS redirect rules in `.htaccess` after SSL is active.
8. Replace example contact details, vehicles, images, and social links.

The Turkish operational guide in [`KULLANIM.md`](KULLANIM.md) contains detailed Hostinger, admin, media, SEO, backup, and SSL instructions.

## Data model

The SQLite database is created at runtime and stores:

- site and contact settings;
- the password hash and generated private admin key;
- vehicles and categories;
- banners, FAQ entries, trust blocks, and SEO pages;
- login-attempt throttling state.

`data/site.db` is intentionally excluded from Git because it can contain credentials and live business data.

## Project structure

```text
├── admin/               # Protected CMS pages and shared admin helpers
├── assets/              # Styles, scripts, logo, images, and optional intro video
├── data/                # Runtime SQLite database; not committed
├── templates/           # Shared public header and footer
├── uploads/             # Vehicle/banner media
├── config.php           # Schema, seed data, helpers, translation, and media utilities
├── index.php            # Home page and intro experience
├── car.php              # Vehicle details
├── faq.php              # FAQ page
├── page.php             # Dynamic SEO content pages
├── robots.php           # Dynamic robots output
└── sitemap.php          # Dynamic sitemap output
```

## Image pipeline

The administration UI provides aspect-ratio-aware cropping for vehicle, banner, and badge images. On upload, the server applies orientation correction when possible, converts supported formats to WebP, and limits the maximum dimension to reduce page weight.

## Current limitations

- SQLite is intended for a single-site/shared-hosting workload, not horizontally scaled traffic.
- There is no booking calendar, payment gateway, customer account system, or fleet synchronization API.
- WhatsApp is the primary conversion/booking channel.
- Admin access still depends on protecting the generated URL and changing bootstrap credentials.
- Uploaded files require periodic filesystem backup in addition to database backups.
- The PHP built-in server cannot reproduce Apache access rules.
- Automated PHP and browser test suites are not included.

## Privacy

Do not commit or share `data/site.db`, production backups, analytics identifiers, real customer messages, or private admin URLs. Review uploaded vehicle media before publishing the repository.

## Author

Built by **Aziz** as a bilingual PHP/SQLite content-management and car-rental website.
