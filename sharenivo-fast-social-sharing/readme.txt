=== ShareNivo - Fast Social Sharing ===
Contributors: shahidirfan100
Tags: social share, share buttons, social media, privacy, lightweight
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.2.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Fast, privacy-first social sharing and follow tools with flexible placements, smart local triggers, and zero automatic external requests.

== Description ==

ShareNivo adds sharing buttons without loading social SDKs, remote fonts, tracking pixels, analytics beacons, or share-count APIs. The plugin can load one local stylesheet and one local script on eligible pages, even when no buttons appear.

= Video walkthrough =

Place Facebook and Copy Link buttons below a post and check the result on desktop and mobile. The video uses ShareNivo 2.2.3.

https://www.youtube.com/watch?v=vK0XCoE8gvU

= What makes ShareNivo different? =

ShareNivo combines six placements and behavior-based prompts in a local, privacy-first engine. Delay, reading progress, inactivity, comment return, exit intent, and WooCommerce confirmation triggers run in the browser without analytics collection or background calls to social networks. Its compact and full-width mobile bars preserve configured shapes and use equal responsive columns without forcing page-level horizontal scrolling.

= ShareNivo 2.2 features =

* Active browser-sharing options: Facebook, X, LinkedIn, WhatsApp, Pinterest, Threads, Bluesky, Telegram, Reddit, LINE, Snapchat, Email, and Copy Link.
* Floating desktop rail, inline buttons, mobile sticky bar, popup, fly-in, and image sharing.
* Local triggers for delay, scroll depth, reading completion, inactivity, desktop exit intent, comments, and WooCommerce order confirmation.
* Frequency controls stored in the visitor's browser with no server call.
* Follow profiles for Facebook, X, LinkedIn, WhatsApp Channels, Pinterest, Threads, Bluesky, Telegram, Reddit, LINE, Instagram, YouTube, TikTok, GitHub, Mastodon, Snapchat, Twitch, Discord, Patreon, Vimeo, Medium, and Substack.
* Original ShareNivo deep-plum and vivid-coral design system with network, brand, and minimal color modes.
* Shape, size, spacing, labels, button order, eight hover choices, and entrance controls.
* Accessible keyboard navigation, visible focus, dialog semantics, live copy feedback, and reduced-motion support.
* Per-post placement overrides and custom share title, description, X text, Pinterest image, and Pinterest description.
* Optional duplicate-safe Open Graph and X preview metadata, disabled by default and skipped when common SEO plugins are active.
* Click-to-share quote block and shortcode with four original local styles and accessible keyboard/focus behavior.
* Image sharing controls with minimum width/height, four positions, per-image opt-out classes, and selectable Pinterest image/description sources.
* Separate floating-rail shape/color/hover settings, button limits, and mobile edge positioning.
* Share and Follow blocks, quote/share shortcodes, widgets, actions, and filters.
* Share shortcode support for explicit post_id and selected comma-separated networks while preserving existing ShareNivo and ShareNova names.
* Validated JSON import/export.
* Upgrade migration for existing ShareNivo and ShareNova settings and integrations.

Share counts were removed in 2.0. They require external requests, add latency, and are increasingly unavailable or inconsistent across social platforms.

== External services ==

ShareNivo does not contact external services automatically, collect analytics, or send visitor data to ShareNivo servers. When a visitor deliberately clicks a share button, their browser opens the selected network's sharing page and sends the current page URL and, where supported, its title, text, or selected image. A follow button opens the full profile URL entered by the site owner. The destination receives the request only after that click and may receive standard connection data from the visitor's browser. ShareNivo adds no tracking parameters.

Supported destinations and their policies:

* Facebook: [Terms](https://www.facebook.com/terms.php), [Privacy Policy](https://www.facebook.com/privacy/policy/)
* X: [Terms](https://x.com/en/tos), [Privacy Policy](https://x.com/en/privacy)
* LinkedIn: [User Agreement](https://www.linkedin.com/legal/user-agreement), [Privacy Policy](https://www.linkedin.com/legal/privacy-policy)
* WhatsApp: [Terms](https://www.whatsapp.com/legal/terms-of-service), [Privacy Policy](https://www.whatsapp.com/legal/privacy-policy)
* Pinterest: [Terms](https://policy.pinterest.com/terms-of-service), [Privacy Policy](https://policy.pinterest.com/privacy-policy)
* Threads: [Terms](https://help.instagram.com/769983657850450), [Supplemental Privacy Policy](https://help.instagram.com/515230437301944)
* Bluesky: [Terms](https://bsky.social/about/support/tos), [Privacy Policy](https://bsky.social/about/support/privacy-policy)
* Telegram: [Terms](https://telegram.org/tos), [Privacy Policy](https://telegram.org/privacy)
* Reddit: [User Agreement](https://redditinc.com/policies/user-agreement), [Privacy Policy](https://redditinc.com/policies/privacy-policy)
* LINE: [Terms](https://terms.line.me/line_terms?lang=en_GB), [Privacy Policy](https://line.me/terms/policy/)
* Snapchat: [Terms](https://www.snap.com/terms?lang=en-US), [Privacy Policy](https://values.snap.com/privacy/privacy-policy)

Follow-only destinations and their policies:

* Instagram: [Terms of Use](https://help.instagram.com/581066165581870), [Meta Privacy Policy](https://privacycenter.instagram.com/policy)
* YouTube: [Terms of Service](https://www.youtube.com/t/terms), [Google Privacy Policy](https://policies.google.com/privacy)
* TikTok: [Terms of Service](https://www.tiktok.com/legal/page/us/terms-of-service/en?region=us), [Privacy Policy](https://www.tiktok.com/legal/page/us/privacy-policy/en?appLaunch=app). TikTok provides region-specific policies; the destination may show a different version based on the visitor's location.
* GitHub: [Terms of Service](https://docs.github.com/en/site-policy/github-terms/github-terms-of-service), [Privacy Statement](https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement)
* Mastodon: policies are set by each server. See the selected server's policy links; for example, [mastodon.social Terms](https://mastodon.social/terms-of-service) and [Privacy Policy](https://mastodon.social/privacy-policy).
* Twitch: [Terms of Service](https://www.twitch.tv/p/terms-of-service), [Privacy Notice](https://legal.twitch.com/en/legal/privacy-notice/)
* Discord: [Terms of Service](https://discord.com/terms), [Privacy Policy](https://discord.com/privacy)
* Patreon: [Terms of Use](https://www.patreon.com/policy/legal), [Privacy Policy](https://privacy.patreon.com/)
* Vimeo: [Terms of Service](https://vimeo.com/legal), [Privacy Policy](https://vimeo.com/legal/privacy)
* Medium: [Terms of Service](https://help.medium.com/hc/en-us/articles/213481318-Medium-Terms-of-Service), [Privacy Policy](https://help.medium.com/hc/en-us/articles/213481328-Medium-Privacy-Policy)
* Substack: [Terms of Use](https://substack.com/tos), [Privacy Policy](https://substack.com/privacy)

Profile URLs are entered by the site owner. The browser opens a profile destination only after a visitor clicks a follow button; no social profile URL is fetched or embedded on page load. Each destination's terms and privacy policy apply.

Email uses the visitor's configured mail application. Copy Link stays in the browser.

== Installation ==

1. Upload the `sharenivo-fast-social-sharing` folder to `/wp-content/plugins/`, or install the ZIP from Plugins > Add New > Upload Plugin.
2. Activate ShareNivo from the Plugins screen.
3. Open Settings > ShareNivo.
4. Select networks, placements, and design options, then save.

== Screenshots ==

1. Overview dashboard with network and placement counts, guided setup cards, and the master switch.
2. Current sharing-network selector and deterministic display-order controls.
3. Placement controls for floating, inline, mobile sticky, popup, fly-in, and image sharing.
4. Button design, color, motion, labels, spacing, and live-preview controls.
5. Responsive inline and full-width mobile sticky buttons with equal columns and no horizontal scrolling.
6. Follow profile settings for current networks, including LINE, Snapchat, and WhatsApp Channels.

== Frequently Asked Questions ==

= Does ShareNivo make frontend API requests? =

No. ShareNivo does not fetch counts, load social SDKs, download fonts, or send analytics. A network is contacted only after a visitor clicks its share or follow link.

= Can assets load when no buttons are visible? =

Yes. A post that qualifies for automatic placement can load the local CSS and JavaScript even if every placement is off. Configured follow profiles can also load these files for widgets. Disabling ShareNivo stops its automatic frontend enqueue.

= Why are share counts gone? =

Most networks no longer provide reliable public counters. Fetching counts adds latency, caching work, failure modes, and privacy disclosures. ShareNivo prioritizes speed and predictable output.

= How can I place sharing manually? =

Use `[sharenivo_share]`, add the ShareNivo Share Buttons block, or call `do_action( 'sharenivo_display_buttons' )` in a theme template.

= How can I add a click-to-share quote? =

Use the ShareNivo Click-to-Share Quote block or the sharenivo_quote shortcode with style="accent". The older sharenivo_click_to_share name is also supported.

= Does image sharing track visitors? =

No. Image eligibility, opt-out classes such as no-pin, and source selection are handled locally in the browser. Pinterest is contacted only after a visitor deliberately clicks a Pinterest button.

= How can I display follow links? =

Configure profiles on the Follow tab, then use `[sharenivo_follow]`, the ShareNivo Follow Links block, the ShareNivo Follow widget, or `do_action( 'sharenivo_display_follow' )`.

= Does it support existing ShareNova content? =

Yes. Legacy settings, the `[sharenova_share]` shortcode, the `sharenova_display_buttons` action, compatibility filters, and the original block name continue to work.

= Does ShareNivo respect accessibility preferences? =

Yes. Controls have accessible names and focus states, popup focus is contained, Escape closes transient interfaces, status messages use live regions, and motion is minimized when the operating system requests reduced motion.

== Changelog ==

= 2.2.5 =
* Use Block API v3 in WordPress 6.3 and newer while retaining v2 for earlier supported versions.
* Return keyboard focus to More when Escape closes its list of sharing links.
* Load only the two post box styles in supported editors. Skip them on other post types.
* Reject empty and unrelated JSON imports without overwriting saved settings.
* Show the tab containing the first invalid field when saving.
* Improve active tab contrast and name the network in each reorder control.

= 2.2.4 =
* Fix a crash on posts and pages that use inline sharing without a manual excerpt.

= 2.2.3 =
* Refresh the settings dashboard after importing a configuration so the next save uses the imported values.
* Keep keyboard focus on a network when changing its order and keep save feedback visible.
* Make keyboard focus indicators easier to see in the settings dashboard.
* Remove ShareNivo’s per-post sharing metadata on uninstall.

= 2.2.2 =
* Added LINE and Snapchat share buttons and ten new follow profile destinations, including WhatsApp Channels.
* Reworked the settings overview with guided setup, configuration counts, clearer profile URL fields, and keyboard-accessible tabs.
* Use the WordPress admin system font stack for the dashboard; frontend font behavior is unchanged.
* Kept sharing, profile settings, and rendering local. Networks are contacted only after a visitor clicks a share or follow link.

= 2.2.1 =
* Avoid repeated shortcode and block parsing on ordinary frontend post content to reduce unnecessary work.
* Sanitize and type-check each per-post sharing field before saving; malformed values are ignored.
* Keep the admin settings interface usable when browser session storage is unavailable.
* Preserve ShareNova compatibility hooks and document the narrowly scoped legacy-name exceptions.

= 2.2.0 =
* Refined the responsive Locations dashboard so each placement card uses its natural height without large empty areas.
* Added per-post custom share title, description, X text, Pinterest image, and Pinterest description fields.
* Added optional duplicate-safe Open Graph and X preview metadata without tracking or remote requests.
* Added an accessible Click-to-Share Quote block and shortcode with four original local styles.
* Added image minimum-height filtering, four overlay positions, per-image opt-out classes, and configurable Pinterest image/description sources.
* Added separate floating-rail design controls, outline/contrast presets, individual network hover colors, floating button limits, and mobile edge positioning.
* Added explicit post_id and selected-network attributes to the share shortcode while preserving ShareNivo and ShareNova compatibility.
* Kept the existing current-network registry unchanged and excluded obsolete networks, share counts, analytics, UTM, Bitly, and remote API integrations.

= 2.1.2 =
* Updated the WordPress.org compatibility metadata for WordPress 7.1.
* Audited the plugin release for WordPress 7.1 compatibility, security, and privacy requirements.
* Completed the developer documentation included with the plugin source.

= 2.1.1 =
* Removed the custom CSS editor, storage path, configuration import key, and frontend output to follow WordPress.org directory requirements.
* Added a settings-schema migration that retains supported 2.x options while removing unsupported top-level values.
* Verified the contributor metadata and confirmed that no obsolete share-count service references remain.
* Clarified ShareNivo's local trigger engine and responsive mobile-bar focus.

= 2.1.0 =
* Added Glow, Tilt, Pulse, and Icon twist hover effects alongside Lift, Grow, Icon slide, and None.
* Added live dashboard previews for every hover choice.
* Kept all hover effects CSS-only with no extra requests, libraries, or frontend JavaScript.
* Preserved reduced-motion support for animated effects.

= 2.0.0 =
* Rebuilt the frontend as a zero-request, privacy-first placement engine.
* Removed share counts, count caches, API keys, count endpoints, and all related admin controls.
* Added floating, inline, mobile sticky, popup, fly-in, and image-sharing locations.
* Added delay, scroll, bottom-of-content, inactivity, exit-intent, comment, and purchase triggers using local browser logic.
* Added session, daily, and weekly prompt frequency controls without tracking requests.
* Added Share and Follow blocks, follow shortcode, follow widget, and follow action.
* Added per-post location overrides and validated settings portability.
* Added Threads, Bluesky, and current network-browser share flows while removing obsolete integrations.
* Introduced the original ShareNivo plum/coral dashboard and button design system.
* Preserved selected button shapes and labels across desktop, tablet, and mobile layouts.
* Standardized labeled button dimensions so short and long network names render at equal sizes.
* Added compact/full-width mobile sticky layouts with left, center, and right alignment controls.
* Made full-width sticky buttons use responsive equal columns without horizontal scrolling or oversized empty gaps.
* Refined the dashboard and default brand treatment with a prominent deep-plum and vivid-coral palette.
* Added conditional assets, keyboard-safe dialogs, live copy feedback, and reduced-motion support.
* Preserved existing ShareNivo and ShareNova settings and developer integrations.

= 1.4.1 =
* Refined the ShareNivo admin dashboard and WordPress.org metadata.
* Preserved ShareNova upgrade compatibility.

== Upgrade Notice ==

= 2.2.2 =
Adds LINE and Snapchat sharing, ten follow-profile destinations, and setup and accessibility improvements. Existing settings and ShareNivo/ShareNova integrations are preserved.

= 2.2.1 =
Improves frontend asset detection and hardens post metadata and admin behavior without changing existing settings or compatibility hooks.

= 2.2.0 =
Adds privacy-safe per-post sharing data, quote sharing, advanced image controls, floating-rail styling, and flexible share shortcodes. Existing settings and compatibility names are preserved.

= 2.1.2 =
Compatibility and documentation maintenance release for WordPress 7.1.

= 2.1.1 =
Compliance update that removes arbitrary CSS input while preserving supported ShareNivo settings.

= 2.1.0 =
Adds four lightweight hover effects and matching live previews without increasing frontend requests.

= 2.0.0 =
Major privacy and performance release. Share-count requests and related settings are removed; existing placement, network, styling, shortcode, action, filter, and block integrations are migrated where possible.
