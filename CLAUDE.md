# Restwell Retreats: working rules

The theme is in `restwell-theme/`. The project's other rules are in
`.cursorrules` and `.cursor/rules/`. This file only adds the rule below.

## SEO code lives in `restwell-theme/inc/seo/` (Nov 2026)

The theme is staying, but its SEO should be able to move into its own plugin
later as a folder move, not an untangling job. So:

- **All SEO code goes in `inc/seo/`:** titles, descriptions, sharing tags,
  canonical, robots and `robots.txt`, sitemap rules, JSON-LD, analytics and
  webmaster tags, redirects, `llms.txt`, and the SEO admin screens and
  checklist. Nothing outside that folder prints SEO tags in the page head or
  hooks `wp_robots`, `document_title_*`, `wp_sitemaps_*` or `robots_txt`.
- **What stays outside, on purpose:**
  - JSON-LD that describes one page's own content may stay in that template.
  - The access statement (`inc/access-statement.php`) is a standalone print
    document that does not run `wp_head`, so it writes its own head tags.
  - The `seo-content-seed-*.php` files are page and article copy, loaded by
    theme setup. They are content, not SEO code.
  - `inc/social-profiles.php` is shared by the footer, contact page and
    JSON-LD. `inc/internal-links.php` adds links inside page content.
- **New code in `inc/seo/` uses theme code defensively.** Wrap calls to theme
  functions outside the folder in `function_exists()`, so the folder still
  runs if those helpers are missing. Older code in the folder does not all do
  this yet; don't add to the list.
- **No SEO plugin without a switch.** The theme has no check for Yoast, Rank
  Math or similar. Installing one would put two sets of titles, descriptions,
  canonical and JSON-LD on every page. Add a switch that makes the theme step
  aside before any SEO plugin goes on.
