=== VonSEO ===
Contributors: vondereich, kurama87
Tags: seo, toc, schema, sitemap, indexnow
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.5.8
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Lightweight SEO toolkit: metadata, schema, XML sitemaps, breadcrumbs, table of contents and local content analysis.

== Description ==

VonSEO is a lightweight SEO plugin for WordPress. It stores its data in native WordPress options and post/term metadata, runs content analysis in the browser, and sends no telemetry.

= Content SEO =

*   SEO title, meta description, focus keywords and noindex for posts, pages and selected public custom post types.
*   Social title, description and image for Open Graph and X (Twitter) cards, with Facebook and X previews in the editor.
*   Local content analysis with an SEO score, title and description length checks, keyword placement, headings, image ALT text and links.
*   Quick Edit fields and SEO columns in post lists.
*   SEO title, description, canonical URL, social description and noindex for categories, tags and selected public taxonomies.

= Structured data =

*   Organization or Person details, local business information and WebSite markup.
*   Article, NewsArticle, BlogPosting, WebPage, Product, Product Review and Service per post.
*   FAQ and Video markup from editor fields, and BreadcrumbList from the breadcrumb trail. Google no longer shows FAQ rich results.

= Technical SEO =

*   XML sitemap with a sitemap index and batches of up to 1,000 URLs.
*   Canonical URLs, robots directives through the WordPress robots API, and Google and Bing verification tags.
*   Site-wide and per-post snippet length limits, and an optional Google-Extended rule for Gemini.
*   Editable robots.txt and an optional llms.txt file.
*   Redirect rules, attachment page redirects and an optional 404 log.
*   Optional IndexNow notifications for Bing and Yandex.

= Site tools =

*   Table of contents, automatic or by shortcode.
*   Breadcrumbs by shortcode or theme function.
*   Manual Site Audit of technical settings and published content in batches of 25.
*   Manual Competitor comparison of word count, headings, images and reading ease.
*   Automatic image ALT and title attributes from attachment titles, and an optional RSS footer link.
*   Settings export and import with a preview before changes are saved.
*   Local URL Inspector with metadata sources and VonSEO sitemap eligibility, with a link to Search Console URL Inspection.

== Installation ==

1. Upload the `vonseo` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Access the VonSEO dashboard and save your settings.

== Frequently Asked Questions ==

= Does URL Inspector check whether Google indexed my URL? =
No. Open VonSEO > URL Inspector, select the homepage or find a post, page or taxonomy term by title/name or numeric ID, then select Inspect. It resolves local VonSEO metadata and explains sitemap eligibility without fetching a URL, changing content or contacting Google. Unpublished and password-protected post previews are withheld. Themes, redirects and other plugins can change the final public response; robots shown here are VonSEO's own directives, not the combined result of every robots filter.

For Google's own index status, select Open in Search Console. It opens Search Console URL Inspection for the site's URL-prefix property. If the site is verified as a Domain property, a developer can return "sc-domain:example.com" from the vonseowp_search_console_property filter.

= Can I export or import site settings? =
Use VonSEO > Import / Export to download supported site settings as versioned JSON. Upload a compatible JSON file, review the preview and confirm before saving. The preview is administrator-bound and expires after 10 minutes; confirmation or cancellation removes it.

Site Title and Tagline also synchronize with WordPress General Settings. Verification tokens, IndexNow consent/key, logs, caches, posts, term metadata and media files are not transferred. Unlisted and excluded settings are preserved. URLs are not rewritten for another site. Exports can contain business contact details and site rules, so keep them private. This is not a full-site backup or content migration tool; move content and its post/term SEO metadata separately using your WordPress migration workflow.

= Does this plugin slow down my site? =
VonSEO uses native WordPress storage, runs editor analysis in your browser and processes manual Site Audit results in 25-item batches. Actual performance depends on your content, theme, hosting and other plugins.

= Where is the content analyzer? =
Open an enabled post, page or public custom post type editor and use the VonSEO Content Intelligence sidebar/metabox. The analyzer does not run on the public frontend.

= Does the analyzer send my draft content anywhere? =
No. Content analysis runs locally in your browser and does not send draft text to an external API. Optional IndexNow notifications and manual Competitor scans make the requests described in the external-services section below.

= Does VonSEO support custom post types? =
Yes. Enable eligible public custom post types in SEO Content Types. Selected types receive the existing editor tools, metadata, schema, Quick Edit, Site Audit and sitemap coverage. Attachments and non-public types are excluded; posts and pages remain enabled by default.

= Can I control category and tag SEO? =
Yes. Categories and tags are enabled by default in SEO Taxonomies; eligible public custom taxonomies can be selected too. Add or edit a term in its native WordPress screen to set its SEO title, description, canonical URL, social description and noindex. Empty fields preserve native title/description fallbacks. Canonical overrides apply on page one only; later archive pages keep their own URLs. Empty, noindex and explicit-canonical terms are excluded from the sitemap.

= How do I control Google's AI features? =
Open VonSEO > Robots.txt > Search Snippets and AI. A maximum snippet length of 0 outputs nosnippet, which also keeps the page text out of AI Overviews and AI Mode input; posts can set their own value. Limit Gemini use adds a Google-Extended rule to robots.txt; it does not affect Google Search or rankings. To leave AI Overviews and AI Mode entirely, use the Search generative AI setting in Google Search Console.

= Does llms.txt help Google rankings? =
No. Google Search does not use llms.txt. VonSEO serves it for other AI tools that read the file, and it can be turned off.

= Does using VonSEO guarantee Google indexing or rankings? =
No. Metadata, sitemaps, schema, canonical hints and optional IndexNow notifications do not guarantee crawling, indexing, rankings, traffic or rich results. Search engines decide what to accept and display. VonSEO scores are local editorial checks, not Google scores or proof of indexing. The in-plugin Tutorial includes the usage guide, indexing disclaimer and Privacy & Data Policy.

= Can Site Audit check thousands of posts? =
Yes. Each run checks 25 items, with Previous/Next navigation through all published content in the selected types. It does not load or crawl thousands of posts in one request.

= Does the SEO Title work with older themes? =
VonSEO supports the modern WordPress document-title API and the legacy wp_title() API used by themes such as Twenty Eleven. Legacy themes may still append the site name themselves. Empty overrides keep the native title, and protected content does not expose its saved SEO title until the password is accepted.

= Does VonSEO create custom database tables? =
No. VonSEO uses native WordPress options and post/term metadata so it stays portable, backup-friendly, and easy to remove.

= Does VonSEO include paywalled Pro features? =
No. VonSEO is built as a complete lightweight toolkit without hidden Pro tabs or forced upgrades.

= Can I use VonSEO with the block editor and classic editor? =
Yes. The editor tools are designed to read content from the WordPress editor and include a fallback for classic editor content.

= Does VonSEO generate schema automatically? =
Yes. Supported output includes article variants, WebPage, Product, Product Review, Service, FAQ, Video and Breadcrumbs, according to the saved settings and available data. Incomplete rated Product/Review objects fall back to WebPage rather than inventing ratings. Schema output does not guarantee search-engine rich results.

= Does VonSEO support large sites? =
Yes. The sitemap system supports sitemap indexing and limits each batch to 1,000 URLs across selected content and eligible taxonomy archives, avoiding one oversized sitemap file.

= Does IndexNow require an external account? =
No external account is required. IndexNow is optional and defaults to off unless enablement was previously saved. Eligible canonical URLs are queued with native WordPress cron and checked again before delivery; drafts, password-protected and noindex content are excluded. Delivery timing depends on cron/site traffic, and notification does not guarantee indexing.

= Can I remove VonSEO cleanly? =
Deactivation keeps your saved data. Deleting the plugin runs cleanup for its stored options and SEO metadata, so take a backup first. Pending IndexNow events are cleared on both deactivation and deletion.

= What are the minimum requirements? =
WordPress 6.0 or later and PHP 7.4 or later. The current regression checks cover PHP 7.4 and 8.3; third-party theme/plugin compatibility should also be tested on your own site.

== External services and public discovery ==

= Local diagnostics and browser preferences =
VonSEO has no built-in telemetry or analytics tracking. Optional 404 logging stores up to 50 requested URLs locally, with hit counts and last-hit times, not visitor IP addresses or user-agent strings. URLs may contain sensitive query parameters. Disabling logging stops new entries but retains saved logs; deleting the plugin removes its local log. The admin settings screen uses sessionStorage only to remember the active settings tab.

= Manual validation links =
Schema testing buttons open Google or Schema.org with a page URL, falling back to the current editor URL if a permalink is unavailable. The URL Inspector's Open in Search Console button opens Google Search Console with the site address and the inspected URL; Google shows results only to users with access to that Search Console property. These services receive normal browser request information. Inspect the URL before submitting confidential addresses; these are user-initiated links, not background telemetry. Documentation and donation links also open third-party sites with their own privacy policies.

= IndexNow (Bing and Yandex) =
IndexNow is optional and defaults to off when no enablement has been saved. When enabled, eligible published posts/pages and selected public custom post types are queued for notification after 60 seconds using native WordPress cron; delivery can occur later depending on site traffic or cron configuration. Saved site visibility, password, noindex and content-type eligibility are checked again immediately before notification. Repeated pending updates to the same post share one event. Deactivation and uninstall remove queued events.

The server sends the canonical content URL, site hostname, IndexNow verification key and key-file location to https://www.bing.com/indexnow and https://yandex.com/indexnow. Post bodies, draft text and SEO descriptions are not included. The receiving services can also observe the server's IP address and normal HTTP request information. Notification does not guarantee indexing.

Documentation: https://www.indexnow.org/documentation
Terms: https://www.indexnow.org/terms
Microsoft privacy: https://www.microsoft.com/en-us/privacy/privacystatement
Yandex privacy: https://yandex.com/legal/confidential/en/

= Manual Competitor scans =
When an authorized editor requests a Competitor scan, the WordPress server fetches that editor-supplied URL directly, using the VonSEOWP-Bot/1.0 user agent. The destination website sees the requested URL, server IP address and ordinary HTTP request information; its own terms/privacy policy apply. Current editor content is not sent to that website or an AI service. Successful analysis metrics are cached in a local WordPress transient for 12 hours.

= llms.txt =
This is a public, curated text endpoint, not an access-control feature or automatic protected-post export. Publish only material intended for public reading. When search-engine visibility is off, or the feature is disabled, both the rewritten endpoint and its query alias return an uncached 404 with noindex/nofollow instead of curated/default text.

== Screenshots ==

1. Site Identity settings for the title separator, site title and tagline.
2. Search snippet length and Google-Extended controls on the Robots.txt tab.
3. URL Inspector showing resolved metadata, value sources and sitemap eligibility.

== Changelog ==

= 2.5.8 =
* Aligned the URL Inspector header, rounded workspace, controls and tables with the rest of VonSEO, including centered responsive spacing.
* Matched the Tutorial donation button to the sidebar's lime-green button.
* Replaced the editor suggestion buttons' multicolor gradient with solid blue.
* Prevented the General panel and tab selection from flashing when reloading a different settings tab, and refreshed cached settings assets when their files change.
* Showed the WordPress confirmation message after saving settings.
* Kept the settings save bar within its column, removing a horizontal scrollbar on narrower screens.
* Stopped the Site Audit completion notice from covering the last scan time.
* Stopped the Site Audit page from scrolling sideways on phones.
* Removed the sitemap and llms.txt URL rules on deactivation, so those addresses no longer show the homepage after VonSEO is turned off.

= 2.5.7 =
* Fixed settings tabs not working on a fresh installation or after uninstalling and reinstalling, before settings have been saved.

= 2.5.6 =
* Added a site-wide and per-post maximum snippet length; 0 outputs nosnippet.
* Added an optional Google-Extended rule in robots.txt to limit Gemini use.
* Added a Site Audit finding for posts without a social, featured or default image.
* Removed priority and changefreq from the XML sitemap and added a homepage lastmod.
* Reworded the llms.txt screen and default file without promotional AEO claims, and noted that Google no longer shows FAQ rich results.
* Replaced the Dashicons in the settings tabs, System Health heading and donate buttons with line icons drawn for VonSEO.
* Replaced the header icons on the settings and Site Audit screens with a brain mark.
* Restyled the support card and added a keyboard focus outline to the settings tabs.
* Changed the settings tabs to a menu on phones and tablets.
* Used the theme's custom logo, when at least 112 pixels on each side, as the Organization logo if there is no site icon.
* Removed the WebSite SearchAction, which Google no longer uses.
* Limited the author meta tag to posts and pages.
* Made settings import reset the entity type, snippet length and Google-Extended settings when a complete file leaves them out.
* Made a saved llms.txt that matches an earlier VonSEO default follow the current default template.
* Fixed the post title column being squeezed in the Posts list; the SEO Title and SEO Desc columns now show only on wider screens.
* Fixed the Schema Type field and schema test buttons overflowing the VonSEO editor panel.
* Fixed /sitemap.xml redirecting to /sitemap.xml/ on sites whose permalinks end in a slash.

= 2.5.5 =
* Added an Open in Search Console link to the URL Inspector and an Inspect link to Site Audit results.
* Added a choice between Organization and Person structured data for the site.
* Stopped publishing focus keywords in a meta keywords tag; they remain available to the editor analysis.
* Changed the Competitor scan user agent to VonSEOWP-Bot/1.0.
* Made the llms.txt Reset button use the same default template as the public file, and served llms.txt with LF line endings.
* Fixed the llms.txt status badge, Tutorial cards and Site Audit actions overflowing on narrow screens.

= 2.5.4 =
* Added local SEO URL Inspector with bounded search, metadata sources and VonSEO sitemap eligibility explanations.
* Withheld metadata previews for unpublished and password-protected posts; no external indexing check or content changes.
* Resolved native taxonomy canonicals independently of the admin request URL and kept result pagination correct with mixed editing permissions.

= 2.5.3 =
* Applied the saved Title Separator to document titles, keeping the theme's separator for the default dash.
* Used the homepage, posts page, archive or saved SEO title for social titles, with the post title as fallback.
* Gave a separate posts page its own SEO title, description and social fields, with page numbers on paginated views.
* Aligned description fallbacks across meta tags, structured data and Site Audit, and removed the duplicate description added by the WordPress "AI" plugin.
* Built breadcrumb structured data from the visible trail and hid unpublished parent pages.
* Fixed llms.txt Markdown output, settings backslashes, uninstall cleanup and the Organization name fallback.
* Retired the inactive Remove Category Base option and aligned the RSS footer default.
* Improved Competitor scans with main-content metrics, unsuccessful-response handling and blocking of local network targets.
* Fixed video schema URLs and thumbnails, relative social image URLs and the sitemap index lastmod.
* Hardened structured data escaping and editor content parsing.
* Disabled 404 log autoloading and limited writes during heavy 404 traffic.
* Added a translation template.

= 2.5.2 =
* Added versioned JSON export/import for supported site settings, with validated uploads, change previews and explicit confirmation.
* Preserved excluded settings and rejected expired previews, reused previews and changes made after preview.
* Kept verification tokens, IndexNow consent/key, logs, media and per-content metadata outside the transfer format.
* Added import failure recovery, first-save Site Title/Tagline synchronization and private, administrator-bound temporary previews.
* Updated the Tutorial and documented transfer scope, URL review and export privacy.

= 2.5.1 =
* Added SEO title, description, canonical, social description and noindex fields to native taxonomy term screens.
* Enabled category/tag SEO by default, with opt-in public custom taxonomies and retained unavailable selections.
* Applied archive metadata to modern/legacy titles, canonical, robots and social output, preserving native fallbacks and paginated canonicals.
* Included eligible nonempty taxonomy archives in bounded sitemap batches, excluding noindex/custom-canonical terms and counting unique terms.
* Required taxonomy-specific permissions and nonces for saves; added term SEO metadata cleanup on deletion.
* Updated the Tutorial, indexing/ranking disclaimer and privacy disclosures, including optional external requests and local diagnostics.
* Prevented a homepage title matching the site name from duplicating branding in legacy themes such as Twenty Eleven.
* Fixed paginated homepage/blog canonicals, including plain-permalink query parameters with a canonical host, and aligned Open Graph URLs.

= 2.5.0 =
* Added opt-in SEO tools for public custom post types, with post/page defaults and retained unavailable selections.
* Extended editor analysis, metadata, social fields, noindex, Quick Edit, score columns and Site Audit to selected types.
* Fixed sitemap selection/count/pagination, homepage duplication and invalid batch handling.
* Blocked self-redirect loops while preserving safe redirects and valid HTTP-to-HTTPS upgrades.
* Guarded ordinary WordPress identity-query canonical loops without blocking multipage or different-path same-slug CPT redirects.
* Fixed Competitor access for editors with custom CPT capabilities, with post-specific authorization and validated input.
* Made IndexNow explicit opt-in and blocked password, noindex, private-site and unselected content at the outbound boundary.
* Deferred/deduplicated automatic IndexNow work until after metadata saves, rechecking current eligibility before native-cron delivery.
* Suppressed llms.txt on non-public sites, with uncached noindex/nofollow 404 responses for rewrite and query-alias routes.
* Clarified optional external requests and public curated-content boundaries.
* Fixed schema author lookup before the theme Loop, preserving valid Reviews and avoiding unrelated or empty authors.
* Centered Site Audit Previous/Next arrows and matched button widths on desktop and mobile.
* Applied saved SEO titles on legacy wp_title() themes such as Twenty Eleven, preserving native fallbacks and password privacy.

= 2.4.5 =
*   Improved: Simplified donation styling with aligned coffee icons, readable labels, visible keyboard focus, and responsive placement.
*   Improved: Replaced the decorative donation panel with a compact support section while retaining the existing PayPal destination.

= 2.4.4 =
*   Security: Password-protected posts no longer expose protected descriptions, social fields, FAQ/video schema or custom SEO titles before the correct password is supplied.
*   Fixed: Avoided quadratic work for repeated TOC headings and retained direct theme shortcode rendering with native password protection.
*   Fixed: TOC links now target unique heading IDs, preserving valid existing IDs and inline heading markup.
*   Fixed: Manual TOC shortcodes resolve against rendered content even when automatic TOC is disabled, without duplicate TOCs.
*   Fixed: Packaged and conditionally loaded TOC assets with accessible, translated show/hide controls and corrected dark-mode styles.
*   Fixed: Clamped saved and legacy TOC minimum heading counts to 1-10.
*   Fixed: Integrated robots directives with the native WordPress filter, retaining embed noindex and independent crawler restrictions with one robots tag.

= 2.4.3 =
*   Fixed: Replaced analyzer script/style filtering regexes with browser DOM parsing and a safe non-DOM fallback.
*   Fixed: Hardened Table of Contents parsing against browser-tolerated closing tags in ignored content blocks.

= 2.4.1 =
*   Fixed: Escaped the final formatted Site Audit batch pagination label for WordPress Coding Standards compliance.
*   Improved: Confirmed compatibility with WordPress 7.1 and updated the Tested up to metadata.

= 2.4.0 =
*   New: Manual, local-only Site SEO Audit with safe 25-item batch navigation across all published posts and pages.
*   New: Actionable checks for effective metadata fallbacks, noindex, image ALT text, and internal or external links.
*   Improved: Release builds now verify the canonical `vonseo/` folder, synchronized metadata, required plugin files, and package exclusions.
*   Fixed: Prevented duplicate singular canonicals, restored virtual robots.txt on subdirectory installs, and made generated metadata truncate at word boundaries.
*   Improved: Site icon fallbacks now use the standard square Twitter summary card, while robots.txt and sitemap output stay aligned on fresh installs.
*   Security: Audit runs require administrator capability and a dedicated nonce, with no remote requests or background scanner.

= 2.3.6 =
*   Improved: All Posts SEO score now uses lean metadata rules aligned with the editor analyzer where practical.
*   Improved: Title and description guidance now distinguishes missing, short, long, and near-range values more clearly.
= 2.3.5 =
*   Improved: Removed the public generator tag and wrapper comments to keep frontend head output lean.
*   Improved: Added a WordPress site icon fallback for social image tags when no post/default image is configured.
*   Improved: Removed fixed Open Graph image dimension tags to avoid inaccurate dimensions on fallback images.

= 2.3.4 =
*   New: Local editor-only content analyzer for keyword density, heading structure, image ALT coverage, first-paragraph keyword usage, and link presence.
*   Improved: SEO Health score now uses explicit deterministic rules while staying lightweight and private.

= 2.3.3 =
*   Fixed: Settings pages now return to the active tab after saving instead of falling back to General.
*   Fixed: Subdirectory homepage canonicals no longer duplicate the WordPress base path.
*   Fixed: Empty homepage descriptions now fall back cleanly instead of rendering blank social meta tags.
*   Fixed: Added the missing get_pagenum_link() WordPress stub for static analysis.
*   Improved: Refined the admin header with a cleaner product description and aligned logo/title block.

= 2.3.2 =
*   Fixed: Backported PHP 8 mixed and union type hints to ensure PHP 7.4 compatibility.
*   Fixed: Corrected rewrite rules flush timing to prevent 404 errors on activation/update.
*   Fixed: Robots meta tag now respects site visibility preferences, search results, and 404 pages.
*   Fixed: Added rating_count storage and input field support for dynamic schema ratings.
*   Improved: Relocated security guards to the absolute top of template partials.

= 2.3.1 =
*   New: Sitemap Index system for automated scaling (sitemap_index.xml).
*   New: 12-hour caching for Competitor Analysis scans to improve performance.
*   Fixed: Sitemap pagination query variable conflict with WordPress core.
*   Fixed: Hardcoded ratingCount in Schema graph (now dynamic).
*   Fixed: 404 console errors on frontend due to missing public assets.
*   Improved: Security hardening with proper output escaping (wp_kses_post).
*   Improved: Standardized repository line endings to LF.

= 2.3.0 =
*   New: SEO Table of Contents (TOC) with automatic anchor injection.
*   New: System Health Monitor for real-time SEO diagnostics.
*   New: Admin Quick Edit columns for SEO Title, Description, and Score.
*   Improved: Hardened security posture across all core modules.

= 2.0.0 =
*   NEW: Full Professional Suite release with Sitemaps and Redirection.

== Upgrade Notice ==

= 2.5.8 =
Polishes the URL Inspector and settings screens, keeps the selected tab on reload and confirms saved settings. SEO behavior and saved settings are unchanged.

= 2.5.7 =
Fixes a settings-page fatal error and unresponsive tabs on fresh installations and reinstalls.

= 2.5.6 =
Adds snippet length and Google-Extended controls for Google's AI features and a missing preview image check, simplifies the XML sitemap, stops publishing meta keywords, and refreshes the settings screen.

= 2.5.5 =
Adds a Search Console link to the URL Inspector and an Organization or Person choice, and stops publishing focus keywords in a meta keywords tag.

= 2.5.4 =
Adds local SEO URL Inspector for metadata sources and sitemap eligibility. No Google indexing guarantee; existing settings and SEO metadata are preserved.

= 2.5.3 =
Stability, compatibility and security release. The Title Separator, social titles, posts page metadata and description fallbacks now follow VonSEO settings.
