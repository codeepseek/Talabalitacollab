# Talabalita — Filipino Digital Agency

## Overview

**Talabalita** is a digital agency built in the Philippines. Clients request coordinated web, creative, marketing, content, and business support services through one agency contact. Filipino professionals can apply to join the delivery team; their profiles are reviewed internally and are not listed in a public talent directory.

---

## Quick Start

### 1. Start the development server

From the project root:

```powershell
D:\xammp\php\php.exe -S localhost:8080 router.php
```

Or use Apache pointing at `D:\xammp\htdocs\talabalita\`.

### 2. Access the site

| URL | Description |
|-----|-------------|
| `http://localhost:8080/` | Homepage |
| `http://localhost:8080/#services` | Agency services |
| `http://localhost:8080/guides/<slug>` | Guide page |
| `http://localhost:8080/contact` | Project inquiry and proposal request |
| `http://localhost:8080/join-team` | Team application information |
| `http://localhost:8080/privacy` | Privacy policy |
| `http://localhost:8080/terms` | Terms of service |
| `http://localhost:8080/login` | Team portal login |
| `http://localhost:8080/register` | Create a team application account |

### 3. Demo credentials

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@talabalita.com` | `Admin2026!` |
| Demo team applicant | `maria.santos@example.com` | `VAdemo2026!` |
| Pending team applicant | `bea.ramos@example.com` | `VAdemo2026!` |

---

## Architecture & Stack

| Layer | Technology |
|-------|------------|
| PHP | 8.0.30 (EOL — recommend upgrade before production) |
| Database | MariaDB 10.4.32 via PDO, database `talabalita_platform` |
| Schema | `database/schema.sql` — all tables with `CREATE TABLE IF NOT EXISTS`, safe to re-run |
| Install / upgrades | `install.php` (web UI or `php install.php` CLI) applies the schema, adds missing columns, upgrades team account statuses, and seeds only empty tables; `php install.php --fresh` rebuilds from scratch. Delete `install.php` after use. |
| Templates | Plain PHP + Lucide SVG icons (rendered client-side) + Markdown renderer |
| CSS | **Tailwind CSS 3.4.17 + daisyUI 4.12.24** with the custom `talabalita` theme, plus `@tailwindcss/typography` and `@tailwindcss/forms`. One locally built stylesheet: `assets/css/app.css`, generated from `assets/css/app-tailwind.css`. Legacy Semantic tokens are adapted to daisyUI components; no CSS CDN. |
| JS | **HTMX 2.0.4**, **Alpine.js 3.14.9**, **Lucide 0.468.0**, and **Motion One 12.0.0**, then `assets/js/app.js` — mobile navigation, dashboard interactions, confirmation dialogs, counters, photo previews, and toasts. All libraries are vendored locally in `assets/vendor/`. |
| Forms | CSRF-protected POST, honeypot (`website` field), project inquiry and team application forms |
| Authentication | Role-based (admin / team applicant / guest); team applications are reviewed internally |
| Uploads | Application photos, work samples, and credentials stored in `uploads/`, validated as JPG/PNG/WebP via `save_upload()` helper |

---

## Agency Website Features

- **Managed agency positioning** — clients request scoped services and receive a proposal with total client pricing
- **Project inquiries** — service-area selection and project details are stored in the existing admin message workflow
- **Team recruitment** — applicants create an account and submit experience for internal review; applications are not publicly browsable
- **Legacy URL redirects** — former VA marketplace/profile paths redirect to the agency service overview
- **Admin lead inbox** — project inquiries are saved to the existing site-message queue and can be reviewed and answered by email
- **Internal application review** — admins can review, approve, request changes, and manage team applications
- **Team account management** — admins can disable or enable sign-in and archive or restore accounts without deleting associated data
- **Editorial insights** — existing guides and community articles remain available as supporting resources
- **Technical SEO** — canonical URLs, unique page titles/descriptions, Open Graph/Twitter metadata, organization schema, `sitemap.xml`, `robots.txt`, and `llms.txt`
- **Private workspaces** — account and admin areas are noindex and excluded from public discovery

---

## Admin Area

| Path | Function |
|------|----------|
| `/admin` | Dashboard overview |
| `/admin/team` | Search team accounts; disable, enable, archive, and restore access |
| `/admin/profiles` | Review team applications; approve/submit for review / hide |
| `/admin/profiles/<id>/action` | Approve / hide / delete application |
| `/admin/categories` | Manage internal skill categories |
| `/admin/categories/<id>/edit|save|delete` | Edit/delete category |
| `/admin/guides` | CRUD guides (CKEditor rich text) |
| `/admin/guides/<id>/edit|save|delete` | Edit/delete guide |
| `/admin/reports` | View all reports; resolve/action |
| `/admin/messages` | Review project inquiries and historical profile messages |
| `/admin/settings` | Admin photo + Google Analytics / AdSense / Trustpilot IDs |
| `/admin/sponsors` | Add, edit, hide, delete homepage sponsors |
| `/admin/messages/site/<id>/read` / `/admin/messages/contact/<id>/read` | Mark as read |

---

## Security Notes

- **CSRF protection** — all state-changing POST requests require a `_token` field; the `verify_csrf()` helper now checks that both the submitted token and the session token are non-empty before comparing via `hash_equals`. This prevents CSRF bypass on sessions that haven't had a token generated.
- **Session expiry 419** — any POST without a valid CSRF token returns HTTP 419 with a `pages/419` view.
- **Honeypot spam protection** — the `website` field in contact/report forms is a hidden honeypot; if filled, the submission is rejected.
- **Session throttling** — login throttling is in place; do not share credentials.
- **No client portal yet** — clients submit inquiries through the public form; project proposals and delivery coordination currently happen outside a client account area.
- **Private team applications** — team-member profile routes no longer publish application details; legacy profile URLs redirect to the agency services section.
- **Password hashing** — use bcrypt or argon2id; this seed uses plain-text passwords for demo only — upgrade before production.
- **Do not design around AdSense** — the admin subtitle references future advertising/cookie disclosures only; no AdSense integration.
- **PHP 8.0.30 is EOL** — upgrade to a supported PHP version before any production deployment.

---

## QA Checklist

| Item | Status |
|------|--------|
| Public agency pages render without server errors | ✅ |
| Public pages have unique titles, descriptions, and canonicals | ✅ |
| Home organization schema is valid JSON-LD | ✅ |
| Former marketplace URLs redirect to the agency services section | ✅ |
| Team applications are private and marked noindex | ✅ |
| Sitemap contains agency pages, not retired profile/category URLs | ✅ |
| Internal crawl found no broken links after missing upload fallbacks | ✅ |
| PHP syntax check across application and view files | ✅ |

---

## Directory Structure (key folders)

```
D:\xammp\htdocs\talabalita\
├── config.php                # DB config, constants, app settings
├── router.php                # Front controller (captures all requests)
├── .htaccess                # URL rewrites for clean paths
├── assets/
│   ├── css/app.css             # ONLY stylesheet: built Tailwind + daisyUI
│   ├── css/app-tailwind.css    # Source CSS + component adapters
│   ├── vendor/htmx/            # Local HTMX 2.0.4 build
│   ├── vendor/alpine/          # Local Alpine.js 3.14.9 build
│   ├── vendor/lucide/          # Local Lucide 0.468.0 build
│   ├── vendor/motion/          # Local Motion One 12.0.0 build
│   └── js/app.js               # Vanilla JS integrations + progressive enhancements
├── views/
│   ├── layouts/             # main.php, dashboard.php
│   ├── pages/               # home, browse, profile, guides, about, etc.
│   ├── partials/            # va-card, profile-header, etc.
│   ├── auth/                # login.php, register.php
│   └── dashboard/           # overview, profile, skills, portfolio, testimonials, messages
│   └── admin/               # overview, profiles, profile-detail, categories, category-form, guides, guide-form, reports, messages
├── scripts/
│   └── install.php          # Fresh DB schema + seed data
├── uploads/                 # Profile photos + portfolio images (created at runtime)
├── storage/logs/            # PHP error logs (may contain pre-existing notices)
└── talabalita_platform      # MariaDB database
```

### Rebuilding the Tailwind/daisyUI stylesheet

1. Edit colours in `tailwind.config.js` (theme `talabalita`) or the component
   adapters/layout bridge in `assets/css/app-tailwind.css`.
2. Rebuild the only stylesheet:

   ```bash
   npm install
   npm run build:css
   ```

3. Bump `ASSET_VERSION` in `config.local.php` so browsers fetch the new CSS.

---

## Roadmap / Next Steps Before Launch

1. **Upgrade PHP** from 8.0.30 to 8.2+ (EOL → security risk).
2. **Hash passwords** — replace plain-text demo passwords with bcrypt/argon2id.
3. **Add rate limiting** on contact/report forms beyond current throttle.
4. **Add email verification** on register (currently email is accepted as-is).
5. **Add favicon** (`assets/img/favicon.svg`) and open Graph images.
6. **Configure `base_url`** in `config.php` for production domain.
7. **Review privacy policy** text for cookie/AdSense disclosures as needed.
8. **Run a full accessibility audit** (contrast ratios, keyboard focus, ARIA labels).
9. **Set up production web server** (Apache/Nginx) with proper `DocumentRoot` and SSL.
10. **Write production README** with deployment steps and environment variables.

---

## Contact & Support

- **GitHub issues**: report bugs or feature requests.
- **Security**: do not post vulnerabilities publicly; email the maintainer.
- **License**: free to use, modify, and extend — no attribution required, but credit is appreciated.

---
*Talabalita — "Story of the VAs" in Filipino. A platform built by VAs, for VAs and the clients who hire them.*