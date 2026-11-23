# Restwell Retreats — WordPress theme

| | |
|---|---|
| **Type** | Standalone custom theme (not a child theme) |
| **PHP** | 7.4+ (`style.css` → `Requires PHP`) |
| **WordPress** | 6.4+ (`Requires at least`) |
| **Stack** | PHP templates, `shared.css`, vanilla JS (no React/npm runtime in production) |

Custom front end for [Restwell Retreats](https://restwellretreats.co.uk/): accessible holiday property marketing, enquiry flows, blog, and guest arrival guide. CRM, enquiries, and transactional email live in the **Restwell CRM** must-use plugin (`wp-content/mu-plugins/restwell-crm/`); the theme loads that plugin from the monorepo when it is not already active.

---

## Quickstart

| Step | Command / action |
|------|------------------|
| 1. Clone | Clone the monorepo and `cd restwell-theme` |
| 2. Install | Optional: `npm install` is not required for CSS. Use it only if you need the JS minify script |
| 3. Develop CSS/JS | Edit `assets/css/shared.css` and `assets/js/*.js`. Run `npm run build` to minify JS |
| 4. WordPress | Symlink or copy `restwell-theme` into `wp-content/themes/`; activate **Restwell Retreats** |
| 5. CRM (local) | Ensure `wp-content/mu-plugins/restwell-crm/` is present (theme `functions.php` can bootstrap it from the monorepo sibling path) |
| 6. First-time content | **WP Admin → Restwell → Theme Setup** — create pages, seed home meta; tick **Seed media** on first install (logos/partners + image sizes) |
| 7. Deploy | Commit, then `./tools/build-release-zips.sh` (two zips, see the deploy checklist) |

---

## Build commands

| Script | What it does | Output |
|--------|----------------|--------|
| `npm run build` | Terser on front-end JS | `assets/js/*.min.js` |

Production enqueues **minified** JS when `SCRIPT_DEBUG` is not set (`inc/enqueue.php`). After changing `assets/js/*.js`, run `npm run build` before deploy. Public CSS is `assets/css/shared.css` (edit in place; not compiled). Unused Tailwind source lives in `docs/archive/tailwind-source/` and is not enqueued.

Phosphor icon CSS and self-hosted Inter/Lora fonts are committed under `assets/`; they are not built by npm.

---

## Linting

PHP in `restwell-theme/` is checked from the **monorepo root** (not inside `restwell-theme/`) with [WordPress Coding Standards](https://github.com/WordPress/WordPress-Coding-Standards) (WPCS 3, `WordPress-Extra`) and PHPCompatibilityWP (PHP 7.4+).

| Step | Command (repo root) |
|------|---------------------|
| Install (once) | `composer install` |
| Check | `composer phpcs` |
| Auto-fix (safe fixes only) | `composer phpcbf` |

**Requirements:** PHP and [Composer](https://getcomposer.org/) on your machine. Dev dependencies live in root `composer.json`; `vendor/` is gitignored.

**Config:** [`phpcs.xml.dist`](../phpcs.xml.dist) — scans `restwell-theme/**/*.php`; `minimum_wp_version` 6.4; `testVersion` 7.4-; `text_domain` `restwell-retreats`; `prefix` `restwell`. Excludes `node_modules`, `vendor`, migration archives, and archived `docs/archive/tailwind-source/tailwind.css`. CLI flags: progress, sniff codes, source (`psn`).

`composer phpcs` exits **2** when violations are found (expected on first run). Fix incrementally with `composer phpcbf` where marked `[x]`, then hand-fix the rest.

---

## Local helpers

- `scripts/local/commit-push-main.sh` — quick commit + push to main from repo root.
  Usage: `./restwell-theme/scripts/local/commit-push-main.sh -m "feat(theme): your message"`

---

## `inc/` modules

Loaded from `functions.php` unless noted. One-line purpose each.

| File | Loaded | Description |
|------|--------|-------------|
| `admin/video-compressor.php` | admin only | Media Library “Compress for web” (FFmpeg → MP4 + WebM); requires system `ffmpeg` |
| `admin-meta-boxes.php` | ✓ | Post editor: always show Excerpt box; meta box order |
| `blog-categories.php` | ✓ | Canonical blog category slugs, seeding, footer category list |
| `csp.php` | ✓ | Content-Security-Policy (Report-Only by default; optional enforce) |
| `enqueue.php` | ✓ | `wp_enqueue_scripts`: Tailwind, Phosphor, main/analytics JS, cache-busting versions |
| `faq.php` | ✓ | FAQ data by scope (homepage / FAQ page / How It Works); FAQPage schema helpers |
| `faq-question-handler.php` | ✓ | FAQ “Ask a question” form: validate, store, email, redirect flash |
| `guest-guide.php` | ✓ | Email-gated guest arrival guide: OTP, guest list, cron invites, admin UI hooks |
| `homepage-faq.php` | ✓ | **Git-managed** homepage FAQ copy (five Q&A pairs) |
| `llms-txt.php` | ✓ | Serve theme `llms.txt` at `/llms.txt` for AI crawlers |
| `litespeed-compat.php` | ✓ | Exclude theme `/assets/` from LiteSpeed JS/CSS combine (crawler stability) |
| `meta-fields.php` | ✓ | **Page Content Fields** meta box (native post meta, not ACF) |
| `nav.php` | ✓ | Primary menu filters, slug URL resolution, fallback nav tree/markup |
| `page-meta-definitions.php` | ✓ | Field schemas per page template (used by `meta-fields.php`) |
| `performance.php` | ✓ | Responsive image sizes, LCP hero preload, bulk image regen helper |
| `post-helpers.php` | ✓ | Blog: primary category label, read-time estimate |
| `privacy-page-bootstrap.php` | ✓ | On theme activation: ensure `/privacy-policy/` shell page exists |
| `redirects.php` | ✓ | 301s: contact→enquire, legacy slugs, canonical host, author archives |
| `security-rest.php` | ✓ | Block anonymous `GET /wp/v2/users` (username enumeration) |
| `seo.php` | ✓ | Title override, canonical, JSON-LD, breadcrumbs integration |
| `seo-admin.php` | ✓ | **Search & Social** meta box + live SEO checks on pages/posts |
| `seo-dashboard.php` | ✓ | Admin dashboard widget + off-site SEO reminder notice |
| `seo-social-meta.php` | ✓ | Open Graph + Twitter Card `<meta>` output |
| `sitemap-robots.php` | ✓ | `robots.txt` sitemap line, AI crawler Allow rules, drop attachment sitemaps |
| `smtp-config.php` | ✓ | Optional `wp_mail()` SMTP when `RESTWELL_SMTP_*` constants are set |
| `social-profiles.php` | ✓ | Hardcoded official profile URLs + `sameAs` for schema |
| `theme-setup.php` | ✓ | Admin **Theme Setup**: pages, home meta seed, media, blog seed, image regen |
| `tldr.php` | ✓ | TL;DR line under heroes from post meta + fallbacks |
| `wif-helpers.php` | ✓ | Who It’s For: bullet lists and paragraph helpers from meta |
| `wp-runtime-optimization.php` | ✓ | Disable emoji scripts/styles; light runtime hygiene |
| `seo-content-seed.php` | via `theme-setup` | Default SEO meta per slug; hub/blog HTML seed for Theme Setup |
| `seo-content-seed-blog-cluster-a.php` | via `seo-content-seed` | Seeded blog post HTML (cluster A) |
| `seo-content-seed-blog-cluster-b.php` | via `seo-content-seed` | Seeded blog post HTML (cluster B) |

**Related (not in `inc/`):** `functions.php` — theme supports, image sizes, security headers (HSTS, X-Frame-Options, etc.), CRM bootstrap, Gutenberg disabled.

---

## Page templates & URLs

WordPress resolves URLs from **page slug** (`post_name`), not the PHP filename. Slugs below match **Theme Setup** (`restwell_get_theme_setup_pages()`). Assign templates under **Page → Template** if pages already exist.

| PHP template | Admin template name | Typical slug | URL path |
|--------------|---------------------|--------------|----------|
| `front-page.php` | *(static front page)* | `home` | `/` (when set as front page) |
| `template-property.php` | The Property | `the-property` | `/the-property/` |
| `template-how-it-works.php` | How It Works | `how-it-works` | `/how-it-works/` |
| `template-accessibility.php` | Accessibility | `accessibility` | `/accessibility/` |
| `template-who-its-for.php` | Who It's For | `who-its-for` | `/who-its-for/` |
| `template-whitstable-guide.php` | Whitstable Guide | `whitstable-area-guide` | `/whitstable-area-guide/` |
| `template-faq.php` | FAQ | `faq` | `/faq/` |
| `template-enquire.php` | Enquire | `enquire` | `/enquire/` |
| `template-pricing.php` | Pricing & dates | `pricing` | `/pricing/` |
| `template-resources.php` | Resources | `resources` | `/resources/` |
| `page-guest-guide.php` | Guest Arrival Guide | `guest-guide` | `/guest-guide/` *(email-gated)* |
| `template-privacy-policy.php` | Privacy Policy | `privacy-policy` | `/privacy-policy/` *(may follow Settings → Privacy)* |
| `template-terms-and-conditions.php` | Terms & Conditions | `terms-and-conditions` | `/terms-and-conditions/` |
| `template-accessibility-policy.php` | Accessibility Policy | `accessibility-policy` | `/accessibility-policy/` |
| `page.php` | Default | *(varies)* | Generic pages |
| `single.php` | — | *(post slug)* | `/blog/{post-slug}/` when posts page is `blog` |
| `index.php` | — | — | Fallback loop |

**Also created by Theme Setup:** `blog` → posts index (`page_for_posts`); no `template-blog.php` (WordPress uses the posts page + `index.php` / archive templates).

**Redirects (see `inc/seo/redirects.php`):** `/contact/` → `/enquire/`, legacy blog slugs, `?page_id=3`, old beach URL, www/apex host, author archives → home. There is no Contact page or template.

---

## `template-parts/`

| Partial | Role |
|---------|------|
| `concept/photo-hero.php` | Photo hero on concept templates |
| `related-guides.php` | Related-guide links |
| `post-cluster-links.php` | Blog cluster links |
| `pricing-cross-links.php` | Pricing cross-links |

---

## Where content lives

This theme does **not** use ACF. Editors use native WordPress meta boxes and the classic editor.

| Content | Location | Editable how |
|---------|----------|----------------|
| Home hero, sections, images, CTAs | Post meta on front page | **Page Content Fields** metabox (`inc/meta-fields.php` + `page-meta-definitions.php`) |
| Template pages (property, FAQ, enquire, etc.) | Same meta keys per template | **Page Content Fields** (tabs vary by template) |
| SEO title, description, keyphrase | `meta_title`, `meta_description`, `focus_keyphrase` | **Search & Social** metabox (`inc/seo/seo-admin.php`) |
| TL;DR under hero | `tldr` meta | Search & Social / dedicated meta |
| Homepage FAQ (5 items) | `inc/homepage-faq.php` | **Code / Git** — change file, deploy theme |
| FAQ page + How It Works FAQs | `faq_{n}_q`, `faq_{n}_a`, `faq_{n}_cat` | FAQ template page in WP admin |
| FAQ “ask a question” submissions | Stored by handler | Form on `/faq/` → `inc/faq-question-handler.php` |
| Guest guide body | Guest template meta + CRM guest list | Page meta + **Restwell CRM → Guest Guide** |
| Blog posts | `post_content`, excerpt, categories | Classic editor + categories |
| Seeded blog/hub HTML | `inc/seo-content-seed*.php` | Re-run **Theme Setup** (force) or edit posts in admin |
| Social URLs, nav fallbacks | `inc/social-profiles.php`, `inc/nav.php` | **Code** unless overridden in menus |
| Access statement PDF URL | `restwell_access_statement_url` option | **Restwell CRM** settings |
| `llms.txt` | `restwell-theme/llms.txt` | Edit file in theme root |
| Enquiries, Mailchimp, reminders | CRM mu-plugin | `wp-content/mu-plugins/restwell-crm/` |
| Primary CTA / conversion events | `inc/ANALYTICS-PRIMARY-GOAL.md` | `restwell_cta_click`, `generate_lead` — see doc |

---

## Related documentation

| Doc | Scope |
|-----|-------|
| [DESIGN-SYSTEM.md](./DESIGN-SYSTEM.md) | Colours, type, spacing, components, Tailwind conventions |
| [VISUAL-FRONTEND-AUDIT.md](./VISUAL-FRONTEND-AUDIT.md) | UI audit notes and remediation tracking |
| [docs/PRODUCTION-AUDIT-2026-09-10.md](./docs/PRODUCTION-AUDIT-2026-09-10.md) | Production elevation audit (code + visual matrix + smoke, Sep 2026) |
| [docs/seo/](./docs/seo/) | **Agent entry pack** — `@` this folder; lanes + source pointers |
| [SEO-INTENT-ONPAGE-PLAN.md](./SEO-INTENT-ONPAGE-PLAN.md) | Deep SEO / AEO / GEO warehouse (not the daily brief) |
| [SEO-PROGRESS-MATRIX.md](./SEO-PROGRESS-MATRIX.md) | Progress scoreboard companion to the SEO plan |
| [docs/FRONT-PAGE-OPTIMIZATION.md](./docs/FRONT-PAGE-OPTIMIZATION.md) | Front page engineering handoff, editor guide, quarterly maintenance checklist |
| [docs/archive/](./docs/archive/) | Historical audit and planning docs (AUDIT.md, PERFECT-SITE-PLAN.md, front-page-polish.md) |

---

## Deploy checklist

Run after uploading a new theme zip or merging a release branch.

### Image weight (masters vs Opt)

- Runtime delivery prefers `assets/images/**/opt/*.webp` via `restwell_theme_image_url()` / SEO social helpers.
- Keep JPEG/PNG **masters** in the git working tree for regeneration (`tools/generate-opt-webp.sh`). Releases never ship them: the media zip holds the Opt WebPs only, and `restwell_theme_image_abs_path()` falls back to the widest Opt WebP wherever code needs a file on disk (Media Library copies, share-image checks).
- Every photo in `assets/images` is used by a page, a fallback or a migration. Delete a photo from the theme when it stops being used, rather than leaving an old copy behind.

**Two-zip release (how live is deployed).** Commit first, then:

```bash
./restwell-theme/tools/build-release-zips.sh
```

It builds from `HEAD` (never the working tree) and writes two zips to the repo root:

| Zip | What's in it | Where it goes |
|---|---|---|
| `restwell-theme-<version>.zip` | The theme without `assets/images` | WP Admin → Appearance → Themes → Add New Theme → Upload → **Replace active with uploaded** |
| `restwell-theme-media-<version>.zip` | `restwell-theme/assets/images` | WP Admin → Media → Restwell Media Import → **Upload photos** (sent in small pieces, so the host's upload limit doesn't matter). Or, with the hosting file manager, upload into `wp-content/themes/` and extract |

Upload the theme first, then the media straight away: replacing the theme removes the old images folder, and the photo upload screen comes with the new theme. Until the media is in, pages show no photos. The migrations that set hero photos wait for their files and run on the first page load after the media arrives, copying the Opt WebP into the Media Library.

The theme zip holds only what the site runs: no internal notes, docs, briefs, tests, build tools or mockups (the server would serve those files to anyone who guessed the address).

| # | Task | Why |
|---|------|-----|
| 1 | `npm run build` before packaging | Ship minified JS (`shared.css` is edited in place) |
| 1a | Access statement PDF: off for now (no file ships, so the Accessibility page hides its download box). To bring it back, run `node restwell-theme/tools/build-access-statement.mjs` and commit the PDF | The PDF is a snapshot of the print view; rebuild it whenever access copy or kit changes, or guests download old wording |
| 2 | `./restwell-theme/tools/build-release-zips.sh` | Optimised images only, no dev files |
| 3 | Upload & activate theme | WP Admin → Appearance → Themes |
| 4 | **Settings → Permalinks → Save** | Flush rewrite rules (redirects, `llms.txt`, CRM routes) |
| 5 | Regenerate thumbnails | CLI: `wp media regenerate --yes` or **Theme Setup** image regen — enables `restwell-hero` / `restwell-cta-bg` sizes |
| 6 | LiteSpeed / cache purge | Avoid stale CSS/JS after deploy |
| 7 | Verify security headers (HTTPS) | `Strict-Transport-Security`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` (`functions.php`) |
| 8 | CSP | Default **Report-Only** in `inc/csp.php`; review console, then enable enforce only when ready (`restwell_enable_csp_enforce`) |
| 9 | Smoke-test key URLs | `/`, `/enquire/`, `/faq/`, `/guest-guide/`, one blog post |
| 10 | CRM mu-plugin present on production | Enquiry forms and guest guide depend on `restwell-crm` |
| 11 | Optional: Theme Setup (non-destructive) | New environment only — creates pages/seeds meta without overwriting if already seeded |

---

## Repo layout (theme root)

```
restwell-theme/
├── assets/css|js|fonts|images/
├── inc/                 # PHP modules (see table above)
├── template-parts/
├── template-*.php       # Page templates
├── front-page.php
├── functions.php
├── package.json         # Tailwind + terser only
├── style.css            # Theme header (version, WP/PHP requirements)
├── DESIGN-SYSTEM.md
├── SEO-INTENT-ONPAGE-PLAN.md
├── SEO-PROGRESS-MATRIX.md
├── VISUAL-FRONTEND-AUDIT.md
└── README.md            # This file
```

**Monorepo sibling:** `wp-content/mu-plugins/restwell-crm/` — enquiries, admin CRM, Mailchimp, form notifications (not part of the theme zip unless you bundle it separately for your host).
