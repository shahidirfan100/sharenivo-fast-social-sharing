# ShareNivo roadmap

## December 28 review

**In review, unreleased.** Verify that an invalid field opens its tab, a rejected import preserves the stored configuration, and a real export still reloads. Check that network reorder buttons identify the network and retain focus. The active tab text measured 4.38:1 against its tinted background. The revised color measures 5.13:1.

**Current cost.** ShareNivo’s public CSS and JS total 31,208 bytes on disk in 2.2.4 and 31,325 bytes in the 2.2.5 candidate after restoring More button focus. Record compressed transfer size separately. Test manual actions and widgets before narrowing asset loading. An eligible post currently requests assets even when all automatic placements are off.

**Verified on the branch.** The [WordPress tests](https://github.com/shahidirfan100/sharenivo-fast-social-sharing/actions/runs/52340127592) exercised a legacy upgrade, repeated schema normalization, a synthetic schema 2 import, a current export and rejected imports. The mobile post loaded public.css and public.js with no off-site HTTP requests during the test. This result covers one theme and one set of placements.

**Before release.** Check an ordinary save on a second theme and compare an archived customer export with the synthetic fixture. Keep the existing option names and schema 3. Roll back by restoring the previous plugin files. No database migration is planned.

## Competitive priorities

WordPress.org lists 2.2.4. The 2.2.5 changes are in review. The comparisons below use the plugins’ published descriptions on December 28, 2026. They describe workflows, not benchmark results.

| Alternative | What a site owner gets | ShareNivo decision |
| --- | --- | --- |
| [Scriptless Social Sharing](https://wordpress.org/plugins/scriptless-social-sharing/) | Plain links without JavaScript, accessible icon labels and a placement block | Test a three-link post with JavaScript disabled. Keep network names and keyboard focus available. |
| [Sharelet](https://wordpress.org/plugins/sharelet-social-share-buttons/) | The free version advertises no JavaScript and supports automatic placement and a shortcode | Measure the same Facebook, X and WhatsApp links. Keep Copy Link and email available without a paid upgrade. |
| [AddToAny](https://wordpress.org/plugins/add-to-any/) | Standard, floating, image and follow buttons with configurable floating breakpoints | Check collisions with theme navigation and other fixed controls before adding more placement options. |

### Work in order

1. **Reduce editor overhead in 2.2.5.** Move the two post box rules out of the 23,257-byte settings stylesheet. The replacement is 121 bytes on disk. When only posts are configured, verify the post editor receives metabox.css, the page editor receives neither admin stylesheet and Settings retains admin.css. Block editor resources are separate.
2. **Measure public pages next.** Use a classic theme and a block theme with the same article. Record a plugin-off baseline, an archive without a widget, an eligible post with all placements disabled, a three-link inline post, a manual block and a follow widget. Capture first-load requests, compressed bytes, query deltas and off-site hosts before any click. Publish the fixture and median of five cold loads for each case. Target zero ShareNivo assets on pages with no output and zero off-site requests. Test template actions, legacy shortcodes and widgets before changing eligibility.
3. **Decide when plain links need JavaScript.** Test a regular post with only direct links. If it still downloads public.js, prototype skipping the script for that case. Require working links without JavaScript and full behavior for Copy Link, More, sticky bars, quotes, image overlays and timed prompts. Do not introduce a new setting unless automatic detection fails on a documented use case.
4. **Make placement predictable.** Test manual blocks, shortcodes, excerpts and automatic placement together. Document expected output for each combination before changing precedence. At 320, 390, 782 and 1280 CSS pixels check the last paragraph, comment form and sticky navigation. Require keyboard access, visible focus, Escape and focus return for transient controls, and no horizontal page scroll. Repeat in RTL.
5. **Test first use.** Ask five first-time users to place Facebook and Copy Link below posts only, preview a phone, and disable sharing on one post. Record time and wrong turns. If fewer than four finish unaided in three minutes, fix the most common obstacle and repeat before adding integrations.

### Listing experiment

- **Proposed short description** — Add local social sharing buttons without social SDKs or remote fonts. Choose placements and customize post previews.
- **First screenshot** — Show the same post with automatic placement and a manual block, then show the archive with an excerpt. Explain which controls display.
- **FAQ in 2.2.5** — Explain when local files can load without visible buttons.

Record the first 20 WordPress.org results for “WordPress share buttons without tracking” in the same locale each week for eight weeks. Record absence as outside the first 20. Keep the slug fixed. Compare four weeks before and after the description change, log release dates and track the public install band. Treat 10+ active installs as a planning target, not a prediction. If visibility improves without a band change, observe five first-time users attempting the pictured task before adding features.

## Regression checks for every release

- Run the excerpt, migration, dashboard, keyboard, import and uninstall checks on the packaged plugin. Confirm unrelated post metadata survives uninstall.
- Review the six screenshots against their captions. Check that long settings panels remain readable and the mobile example shows real controls.
- Compare the current package to the prior tag. Verify header, constant, stable tag and changelog agree. Keep screenshot and test files out of the installable ZIP.

## Out of scope

Do not restore remote share counts or load social SDKs in the background. Both conflict with the [published privacy commitment](https://wordpress.org/plugins/sharenivo-fast-social-sharing/).

## Additional browser release gate

- Run cold-cache Chromium on WordPress 6.0/PHP 7.4 (classic Twenty Twenty-One) and WordPress 7.2/PHP 8.5 (block Twenty Twenty-Five). Test all settings tabs and automatic, manual shortcode, manual block and inactive sharing routes at 320, 390, 768 and 1440 CSS pixels. Gate uncaught JavaScript exceptions, console errors, unexpected HTTP 4xx/5xx and failed requests; retain warnings, screenshots and failure traces for diagnosis.
- Check that a subscriber cannot access the settings endpoint. Measure actual frontend transfer size (one local CSS and one JS file, budget 48 KiB including HTTP overhead); excluded pages and the inactive home must request no ShareNivo assets. The frontend fixture blocks off-site requests and fails when any are attempted. Production-site credentials and traffic are not needed.

- First Chromium compatibility check: 31,525 bytes transferred for two expected assets; WordPress 6.0 with Twenty Twenty-One exposed the global public stylesheet on an excluded plain page. Keep editor styles and load block CSS from the server-rendered block instead of registering an unconditional frontend block stylesheet. Verify automatic, shortcode and dynamic block rendering in both themes. The initial PHP 8.5 log contained only the known WP-CLI 2.12.0 Colors.php deprecation; use WP-CLI 3.0.1 rather than suppressing PHP diagnostics.
