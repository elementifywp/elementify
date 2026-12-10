# Elementify theme: WordPress.org review audit (Phase 1)

Date: 2026-12-09. Audited: the source theme at `wp-content/themes/elementify` (commit `69169a1`) and the shipped build `dist/elementify/` (built from that commit). No code has been changed yet.

## What the theme is

A **classic** theme (PHP templates, `header.php`/`footer.php`, Customizer) with a `theme.json` (version 2) for editor settings. It has no `templates/*.html`, `parts/` or `patterns/`, so the FSE sections of the request (block templates, template parts, patterns) don't apply. Classic themes are still accepted by WordPress.org; converting to a block theme would be a rewrite and is **not** required (see "Decisions").

Shipped files (`package.json` `files` / Gruntfile): 13 root templates, `inc/` (12 classes, 4 helpers, 1 trait), 16 `template-parts/`, `assets/build/` (CSS, JS, Inter fonts, 404 image), `languages/elementify.pot`, `theme.json`, `wpml-config.xml`, `readme.txt`, `style.css`, `screenshot.png`. 3,889 lines of PHP in `inc/classes/`, ~12k lines of CSS in `assets/src/css/main.css`.

## Automated results (all actually run)

| Tool | Result |
|---|---|
| `php -l`, all 44 shipped PHP files | clean |
| PHPCS, project ruleset (WordPress-Extra + Docs + PHPCompatibilityWP), 44 files | 0 errors, 0 warnings, but see M1: ~50 lines carry `phpcs:ignore` |
| PHPCS, full `WordPress` standard | only `Universal.Arrays.DisallowShortArraySyntax` (225), which the ruleset allows on purpose |
| PHPCompatibilityWP, `testVersion 7.4-` | clean |
| PHPStan (project config, level 5 + baseline) | no errors |
| ESLint (`pnpm run lint:js`, Node 24) | passes |
| Stylelint (`pnpm run lint:css`) | 4 errors, `comment-empty-line-before` (main.css 3671, 7107, 10630, +1) |
| Theme Check (latest, on `dist/elementify`) | 0 REQUIRED, 0 WARNING; 3 RECOMMENDED (no block patterns, no block styles, no `custom-header`), 2 INFO (`require_once` in the autoloader; single text domain `elementify`) |
| `theme.json` | valid JSON, version 2, `$schema` 6.4 |
| Front end on elewp.test (WP 7.2), with and without Elementify Framework | home, post, page, category, author, date archive, search with/without results, 404: right status codes, header and footer present, no fatal, **no PHP notices/warnings from theme files** (error handler logging theme files, debug off on the site) |

Not run / not possible here: Theme Check's screenshot is only checked for dimensions; no axe/Lighthouse accessibility tool; no run on WP 6.4 or PHP 7.4 (static checks only); multisite; WooCommerce pages (the store is "Coming soon" for guests); browsers other than the HTTP checks.

## Findings

Severity: **Critical** = submission blocker; **High** = required by the guidelines or a real functional/performance problem; **Medium** = standards/compatibility; **Low** = cleanup. "Required" / "Recommended" says which guideline category it falls under.

### Critical

**C1. The screenshot is a blank white image.** `screenshot.png`: 1200×900 (right size), but 264 bytes, 1-bit palette, entirely white. Required: the screenshot must reasonably represent the theme. Needs a real 1200×900 capture of the theme with GPL-compatible content. *I can capture one from elewp.test once it has representative content, or you supply one.*

**C2. Theme URI and Author URI don't resolve.** `style.css:3-5` and the footer credit `template-parts/footer/copyright.php:17` point at `elementifythemes.com` (`www.` in the footer). The domain has no DNS record (checked `elementifythemes.com` and `www.`). Required: theme/author URIs must work and point to the theme/author; reviewers open them. `https://elementifywp.com/` responds and is what the plugin uses. *Needs your decision (see Decisions).*

### High

**H1. Source files for the compiled assets aren't shipped.** `dist/elementify/assets/` contains only `build/` (minified CSS/JS); `assets/src/`, `webpack.config.js`, `postcss.config.js`, `package.json` are left out and `readme.txt` doesn't link a public repository. Required: a theme with minified/compiled files must include the source or say where to get it. Fix: add `assets/src/**` and the build config to the release `files`, plus a short "Source code" note in `readme.txt` (same approach as the plugin).

**H2. A remote HTTP request for every author meta on listing pages.** `template-parts/components/entry-meta.php:35` calls `elementify_has_gravatar()` (`inc/helpers/template-tags.php:349-366`), which runs a blocking `wp_remote_head()` to Gravatar for each card's author, uncached, on every page view (only skipped when the avatar was uploaded through wp-admin). A 9-post archive by different authors makes up to 9 serial requests to a third party server-side before the page renders; a slow Gravatar stalls the site. The function's own docblock warns about this. Fix: cache the result per email hash (transient, e.g. 1 day) or drop the check and let `get_avatar()` fall back with `default => 'mystery'`/a CSS fallback.

### Medium

**M1. Output-escaping suppressions.** PHPCS is clean only because ~50 lines use `phpcs:ignore WordPress.Security.EscapeOutput`. I checked each:
- Safe and documented: the `Utils::microdata_attr()` calls (built with `esc_attr()` in `Utils::schema_org_definitions()`), `class-utils.php:86`, `class-walker-comment.php:71`, `class-breadcrumb-trail.php:304`, `paginate_links()` in `template-tags.php:285`.
- Safe in practice but **undocumented**: `inc/helpers/functions.php:88, 135, 190` (title/description/logo HTML assembled from escaped parts, then filtered), `functions.php:424` (SVG from the theme's static registry, size via `%d`), `template-tags.php:61, 99, 117, 390, 397`, `entry-cats.php:27`, `entry-tags.php:26`, `entry-meta.php:110` (core term lists), `template-parts/header/nav.php:40` (`get_bloginfo( 'description', 'display' )`, as Underscores does).
- **Not escaped**: `inc/helpers/template-tags.php:209` `echo wpautop( $text );` prints the trimmed excerpt, which is plain text after `wp_strip_all_tags()` but never `esc_html()`'d, and the `$tail` appended without a link (line 205) is unescaped. Low exploitability (post content is kses-filtered for users without `unfiltered_html`), but it's exactly the "escape late" pattern reviewers reject. Fix: `esc_html()` the text and tail before `wpautop()`.
- Broken annotations: `inc/helpers/template-functions.php:55` reads `// phpcs:ignore$classes;` (stray text); `inc/helpers/autoloader.php:82` is a bare `phpcs:ignore` with no sniff or reason.
Fix: escape where it costs nothing (H-level for line 209), add a reason to every remaining ignore.

**M2. Schema.org markup with its own setting may be read as plugin territory.** The theme prints schema.org microdata throughout (`Utils::schema_org_definitions()`) and registers a "Schema Markup" Customizer section (`inc/classes/class-customizer.php:117-140`) described as being for search engines. Themes may print semantic markup, but SEO features are on the plugin-territory list, and a dedicated SEO toggle invites that discussion in review. Recommended, not required: keep the microdata (it's markup), consider moving the on/off switch to the plugin or describing it as markup, not SEO. *Your call.*

**M3. Product naming.** The theme's `Theme Name` is "Elementify" by "Elementify Themes"; the plugin and its new notice call it "Elementify WP" (elementifywp.com). WordPress.org derives the slug from the name: "Elementify" → `elementify` (not taken today; the plugin's `ThemeNotice::THEME_SLUG` is `elementify`). Renaming to "Elementify WP" would make the slug `elementify-wp`, change the text domain, folder and the plugin's slug constant. *Decide before submitting; recommend keeping `Elementify` as the name and fixing the author/URIs only.*

**M4. "Tested up to: 7.1".** `style.css:9`, `readme.txt:6`. The site and the latest release are 7.2. Update to 7.2.

**M5. Stylelint errors.** 4× `comment-empty-line-before` in `assets/src/css/main.css` (CI fails on CSS lint). Auto-fixable.

### Low

- **L1.** Dead constants `ELEMENTIFY_BUILD_*`, `ELEMENTIFY_IMG_URI` point at `/build` (`functions.php:26-56`); nothing reads them.
- **L2.** Underscores leftover comment `add_post_type_support( 'page', 'excerpt' ); // change page with your post type slug.` (`inc/classes/class-elementify.php:117`).
- **L3.** Text fields show focus only through a border-colour change (`main.css:1182`, `7078`). Fine if the change has 3:1 contrast against the unfocused border (WCAG 2.2, 1.4.11/2.4.13); worth verifying with the default palette.
- **L4.** Theme Check recommendations (block patterns, block styles, custom header): optional.
- **L5.** `AGENTS.md` is out of date: it reports 407 PHPCS errors, legacy function names (`bizness_*`, `twenty_twenty_one_*`, `elemetify_pagination`) and readme boilerplate that are all gone now.
- **L6.** Footer credit link: `target="_self"` is redundant; fold the URL into C2.

## Verified as correct

- **Security surface is small**: no `$_GET`/`$_POST`/`$_REQUEST`/`$_COOKIE`/`$_SERVER` reads, no AJAX or REST handlers, no option writes, no file writes, no `$wpdb`, no `eval`/`base64`/obfuscation. So nonces and capability checks aren't needed anywhere; `content-none.php` checks `publish_posts` before linking to the editor. Dark mode is not cookie-based any more (`data-theme` is always `light` server-side, `inc/helpers/functions.php:724`).
- **Customizer**: every setting has a sanitize callback (`wp_validate_boolean` for the schema switch); site title/description use `postMessage`.
- **No plugin-territory features** beyond M2: no CPTs, shortcodes, widgets with data, analytics, admin notices, upsells, TGM/plugin installers or bundled plugins. WooCommerce/Elementor classes are compatibility/styling only.
- **Works without the companion plugin**: every call into Elementify Framework is guarded (`function_exists`, `class_exists`, reading its theme mods with defaults); tested above.
- **No remote assets**: fonts are bundled (Inter, OFL with `OFL.txt`); no Google Fonts or CDNs. The only remote call is H2.
- **Licensing**: `readme.txt` credits Underscores (GPL), normalize.css (MIT), Breadcrumb Trail (GPL), Inter (OFL), Feather (MIT), Twenty Twenty-One icons (GPL), own 404 image and screenshot (GPL). All GPL-compatible. The screenshot credit must be re-checked once C1 is fixed.
- **i18n**: one text domain `elementify` matching the slug; translators comments present; `languages/elementify.pot` exists (regenerated by `pnpm i18n:pot`; it's currently modified in git, date only).
- **Accessibility basics**: skip link (`template-functions.php:158`), `:focus-visible` styles, `prefers-reduced-motion` rule, menus with labelled `<nav>`, decorative SVGs `aria-hidden`.
- **Theme supports** match the readme tags (`custom-background`, `custom-logo`, menus, `post-thumbnails`, `threaded-comments` via comment list support).

## Decisions needed (Phase 2)

1. **URIs (C2)**: switch Theme URI, Author URI and the footer credit to `https://elementifywp.com/` (and Author to "ElementifyWP"?), or will `elementifythemes.com` go live?
2. **Name (M3)**: keep "Elementify" (slug `elementify`) or rename to "Elementify WP"?
3. **Screenshot (C1)**: capture from elewp.test, or will you supply one?
4. **Schema switch (M2)**: leave as is, reword, or move the switch to the plugin?
5. **Block theme**: confirm the theme stays classic (no FSE conversion).

## Proposed batches (after approval)

- **A. Required / security**: H1 (ship sources + readme note), M1 (escape the excerpt and tail; document or remove each remaining ignore, fix the two broken annotations), M4 (Tested up to 7.2).
- **B. Performance**: H2 (cache the Gravatar check).
- **C. Branding / assets**: C1 screenshot, C2 URIs, M3 per your decision.
- **D. Cleanup**: M5 Stylelint, L1 dead constants, L2 comment, L5 AGENTS.md.
- **E. Validation**: rebuild `dist`, rerun PHPCS, PHPStan, ESLint, Stylelint, Theme Check, the with/without-plugin page tests, regenerate the `.pot`.

---

# Phases 3-5: implementation and validation (2026-12-09)

Approved: batches A-D; URIs → `https://elementifywp.com/`; name stays "Elementify" (slug and text domain `elementify` unchanged); schema switch reworded, not moved; theme stays classic.

## Done

| Item | Change |
|---|---|
| H1 | The release now ships `assets/src/**`, `package.json`, `webpack.config.js`, `postcss.config.js`, `babel.config.js`, `.browserslistrc` (`Gruntfile.js` `themeFiles`, mirrored in `package.json` `files`); `readme.txt` FAQ "Where is the source code…" explains how to rebuild. `package.json` keyword `wordpress` → `WordPress` (Theme Check REQUIRED once the file ships) |
| H2 | `elementify_has_gravatar()` caches its answer per address hash in a transient (`elementify_gravatar_*`, 1 day; 1 hour after a failed request), 3 s timeout, `d=404` set with `add_query_arg()` instead of appending a second `d` |
| M1 | Excerpt (`template-tags.php`) now prints `wpautop( esc_html( $text ) . $more )`; the plain tail is `esc_html()`'d too. Site description `nav.php` printed with `esc_html()`. Every remaining `phpcs:ignore` carries a reason; the broken `// phpcs:ignore$classes;` and the bare autoloader ignore are gone |
| M2 | "Schema Markup" description (both the theme's own section and the copy shown in the plugin's Performance section) and the readme FAQ describe markup, not SEO |
| M4 | "Tested up to: 7.2" in `style.css` and `readme.txt` |
| M5 | Stylelint fixed (4 blank lines before comments in `main.css`) |
| C2 | Theme URI, Author URI and the footer credit point to `https://elementifywp.com/`; the credit link drops the redundant `target="_self"`/`noopener` |
| L1 | `ELEMENTIFY_BUILD_*` / `ELEMENTIFY_IMG_URI` kept for child themes, now pointing at `/assets/build` (also in the PHPStan bootstrap) |
| L2 | Underscores leftover comment replaced |
| L5 | `AGENTS.md`: lint table, dark mode, release contents, known inconsistencies updated |
| Build | `assets/build` was a committed **development** build (unminified); `pnpm run release` replaced it with the production build, which is what CI compares against |

## Validation actually run

- `php -l` on all 44 shipped PHP files: clean.
- PHPCS (project ruleset, all 44 files, fresh cache): 0 findings. PHPCompatibilityWP 7.4-: 0. PHPStan: no errors. ESLint, Stylelint, `lint:pkg`: pass.
- `pnpm run release` (Node 24.21, clean build + `.pot` + ZIP) succeeded; the `.pot` has the new strings and no old URL.
- **Theme Check** on the rebuilt `dist/elementify`: **0 REQUIRED, 0 WARNING**, 3 RECOMMENDED (block patterns, block styles, custom header: optional), 1 INFO (single text domain `elementify`). Installed for the run and deleted afterwards.
- Runtime (theme forced per request; the site's active theme was not switched): home, post, page, category, author, date archive, search with/without results and 404, plus the Customizer, each **with and without Elementify Framework**: expected status codes, header and footer present, no fatals, **0 PHP notices from theme files**.
- Excerpt with `<`, `&amp;` and an escaped `<script>` in content: escaped once, no double encoding, no raw tags; tail escaped.
- Gravatar check: three calls (incl. upper-case address) → one remote request, then the cache; test transients deleted.

Not tested: WordPress 6.4 / PHP 7.4 at runtime (static checks only), multisite, WooCommerce pages, real browsers and an accessibility tool (axe/Lighthouse), the Site Editor (not applicable: classic theme).

## Still open

| | Item |
|---|---|
| **Blocker (C1)** | `screenshot.png` is still blank. elewp.test is now a fresh install ("Hello world!", no media), so a capture from it wouldn't represent the theme. Needs demo content with GPL-compatible images (or a screenshot you supply), then a 1200×900 capture; update the readme's screenshot credit if the images aren't yours. |
| Confirm | `readme.txt` `Contributors: elementifythemes` must be an existing WordPress.org username (the plugin uses `rabindratharu`). |
| Optional | `package.json` points at the public repo `github.com/elementifywp/elementify` (responds): the readme could link it as the source too. |
| Optional | Theme Check recommendations (block patterns, block styles, custom header). |
| Optional | L3: check that the focused text-field border has 3:1 contrast against the unfocused one in both palettes. |

**Verdict: ready to submit once the screenshot is replaced** and the Contributors name is confirmed. Everything else that the guidelines require passes the automated checks above.
