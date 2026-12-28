# ShareNivo roadmap

## WordPress.org priorities for 12 December 2026

GitHub readme stable tag **2.2.4**. [Directory snapshot](https://wordpress.org/plugins/sharenivo-fast-social-sharing/) **2.2.4**, fewer than 10 active installations.

Show the real page cost and what loads before a visitor clicks. A script-free alternative already exists.

### Alternatives a user might consider

| Directory listing | Documented workflow | Active installs |
| --- | --- | --- |
| [Listing](https://wordpress.org/plugins/add-to-any/) | AddToAny offers broad network coverage and multiple sharing placements. | 300,000+ |
| [Listing](https://wordpress.org/plugins/scriptless-social-sharing/) | Scriptless Social Sharing offers link-based controls without a sharing script. | 10,000+ |

These are published descriptions and rounded install bands observed on the review date. They do not measure search position or comparative performance.

### Next two decisions

1. **First release check** — Capture requests and transferred bytes for an archive, post, manual-only page and disabled placement in classic and block themes. Separate follow widgets from sharing assets.
2. **Next milestone** — Test keyboard ordering, settings import and excerpt generation. Require no duplicate controls in the documented placement combinations and no pre-click network calls to social providers.

### Listing experiment

- **Proposed short description** — Add local social sharing buttons without social SDKs or remote fonts. Choose placements and customize post previews.
- **First screenshot** — Show the same post with automatic placement and a manual block, then show the archive with an excerpt. Explain which controls display.
- **FAQ to answer** — Which assets load on pages with no buttons?

Record the first 20 WordPress.org results for “WordPress share buttons without tracking” in the same locale each week for eight weeks. Record absence as outside the first 20. Keep the slug fixed. Compare four weeks before and after the description change, log release dates and track the public install band. Treat 10+ active installs as a planning target, not a prediction. If visibility improves without a band change, observe five first-time users attempting the pictured task before adding features.

## 2.2.4 verification

- Keep share controls out of excerpt generation. Cover automatic and manual excerpts, sharing metadata overrides, and button placement in the WordPress smoke test. Evidence: the first-use tutorial uncovered a crash with inline sharing and no manually written excerpt.

## Verify before each release

- Verify settings import, keyboard focus, and uninstall cleanup. Evidence: the existing import handler leaves stale controls, reorder moves the focused DOM node, and uninstall omits the plugin's share metadata.
- Verify the installed ZIP, dashboard keyboard and mobile behavior, and the release asset screenshots before publishing. Evidence: the dashboard browser test covers one reference configuration; it does not cover every placement and theme.

## Next (version pending)

- Compare basic inline asset cost with [Scriptless Social Sharing](https://wordpress.org/plugins/scriptless-social-sharing/) and [Sharelet](https://wordpress.org/plugins/sharelet-social-share-buttons/). Measure the default and a plain-link configuration before deciding whether a script-free mode is worth adding.
- Add a theme-compatibility fixture for manual blocks, inline placement, and social previews on the same post. [AddToAny](https://wordpress.org/plugins/add-to-any/) documents several placement choices; ShareNivo should make its own placement precedence predictable before adding integrations.

- Measure asset and query costs on a post with automatic placements, a manual-only page, and an archive. Include a classic and a block theme. Evidence: `PublicDisplay::request_needs_assets()` has multiple eligibility paths and a configured follow profile can cause broader enqueueing.
- Verify which assets load when a post type has no ShareNivo settings box. Evidence: the editor stylesheet is enqueued by screen hook, whereas the meta box checks configured post types.

## Later (no date)

- Compare editor placement and site-builder support against [AddToAny](https://wordpress.org/plugins/add-to-any/) before proposing new integrations. Validate any gaps against user reports and a runnable example.

## Won’t do (and why)

- Add remote share-count calls or background social SDKs. The [directory listing](https://wordpress.org/plugins/sharenivo-fast-social-sharing/) documents local rendering without these requests.

## Additional browser release gate

- Run cold-cache Chromium on WordPress 6.0/PHP 7.4 (classic Twenty Twenty-One) and WordPress 7.2/PHP 8.5 (block Twenty Twenty-Five). Test all settings tabs and automatic/manual/disabled sharing routes at 320, 390, 768 and 1440 CSS pixels. Gate uncaught JavaScript exceptions, console errors, unexpected HTTP 4xx/5xx and failed requests; retain warnings, screenshots and failure traces for diagnosis.
- Check that a subscriber cannot access the settings endpoint. Measure actual frontend transfer size (one local CSS and one JS file, budget 48 KiB including HTTP overhead); excluded pages and the inactive home must request no ShareNivo assets. The frontend fixture blocks off-site requests and fails when any are attempted. Production-site credentials and traffic are not needed.
