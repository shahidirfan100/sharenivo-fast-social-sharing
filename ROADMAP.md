# ShareNivo roadmap

## Now (2.2.3 candidate)

- Verify settings import, keyboard focus, and uninstall cleanup. Evidence: the existing import handler leaves stale controls, reorder moves the focused DOM node, and uninstall omits the plugin's share metadata.
- Verify the installed ZIP, dashboard keyboard and mobile behavior, and the release asset screenshots before publishing. Evidence: the CI smoke tests check lifecycle and registration, so they do not cover browser interactions.

## Next (version pending)

- Measure asset and query costs on a post with automatic placements, a manual-only page, and an archive. Include a classic and a block theme. Evidence: `PublicDisplay::request_needs_assets()` has multiple eligibility paths and a configured follow profile can cause broader enqueueing.
- Verify which assets load when a post type has no ShareNivo settings box. Evidence: the editor stylesheet is enqueued by screen hook, whereas the meta box checks configured post types.

## Later (no date)

- Evaluate a script-free mode for basic links if measured performance or support evidence justifies it. [Scriptless Social Sharing](https://wordpress.org/plugins/scriptless-social-sharing/) demonstrates a script-free baseline.
- Compare editor placement and site-builder support against [AddToAny](https://wordpress.org/plugins/add-to-any/) before proposing new integrations. Validate any gaps against user reports and a runnable example.

## Won’t do (and why)

- Add remote share-count calls or background social SDKs. The [directory listing](https://wordpress.org/plugins/sharenivo-fast-social-sharing/) documents local rendering without these requests.

## WordPress 7.2 compatibility and next audit priority

[AddToAny](https://wordpress.org/plugins/add-to-any/): AddToAny offers broad network coverage and placement options. Prioritize measurable script weight and keyboard-accessible sharing controls; check default and opt-in behavior before promising any performance gains.

Keep WordPress compatibility claims tied to the exact release and checkout exercised by GitHub Actions. Runtime, security, and performance evidence should be reported separately.
