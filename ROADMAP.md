# ShareNivo roadmap

## Now (2.2.4)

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

## WordPress 7.2 compatibility and next audit priority

[AddToAny](https://wordpress.org/plugins/add-to-any/): AddToAny offers broad network coverage and placement options. Prioritize measurable script weight and keyboard-accessible sharing controls; check default and opt-in behavior before promising any performance gains.

Keep WordPress compatibility claims tied to the exact release and checkout exercised by GitHub Actions. Runtime, security, and performance evidence should be reported separately.
