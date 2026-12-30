# Changelog

## Unreleased

- Added: The EMCP Lite dashboard invites you to review the plugin on WordPress.org once, after successful tool calls more than three days apart.

## 1.0.26

- Fixed: Export Content wrote empty files. On a page that isn't built with Elementor it reported success, but the file had no content in it. It now says the page has no Elementor content and writes nothing. An export made while Elementor is switched off, or of a page whose Elementor data is damaged, no longer replaces a good file with an empty one.

## 1.0.25

- Changed: Cloud Config Sync is now three tools. `cloud-config-read` shows what is stored in EMCP Cloud, `cloud-config-push` stores this site's settings (or a brand kit or tool toggles), and `cloud-settings-apply` applies the stored settings to this site. The old tool did all three behind one switch. If you had it switched off, all three stay off; if it was on, they stay on. On new sites push and apply start switched off. Reconnect your AI app to see the new names.
- Changed: An AI app that applies stored settings leaves some tools off. Tools that ship switched off and are off on this site stay off, the rest is applied, and the answer names what stayed off. Pull on the Connection screen works as before.
- Fixed: Tools you switched off could come back on. A save while a module was off, or while the site wasn't connected to EMCP Cloud, could forget which of their tools were off.

## 1.0.24

- Security: Astra Write and Kadence Write check every value. These themes print their settings into the page's CSS, and the tools stored any text for a colour, font or size, so a value could add its own CSS rules. Values are now checked for each setting, and refused ones come back in `rejected` with the reason. Only connected users who may edit theme options could use the tools.
- Fixed: Kadence Write now changes the global colour palette. It reported the palette as updated but saved it where Kadence doesn't read it. Send only the palettes you change; the others are kept.
- Fixed: Astra Write reported header and footer changes nobody could see. Current Astra builds its header and footer with the Header/Footer Builder and ignores the older layout settings `header-layouts`, `footer-adv` and `footer-sml-layout`, but the tool still reported them as updated. It now refuses them on such sites and names what to use instead: the Customizer, or Astra's own tools. Astra Read marks them as not in use. Sites that still use Astra's old header and footer work as before.

## 1.0.23

- Fixed: AI apps got no tools while Mail Mint was active. Mail Mint applies the rules for its own AI tools to every MCP server on the site. It counted all EMCP Lite tools as switched off, so AI apps connected and saw an empty list, and it limited calls to EMCP Lite to 60 a minute. EMCP Lite's server now leaves those rules out. Mail Mint's own MCP servers and tools keep them, and filters you added yourself still work.
- Improved: Find Broken Links checks links Elementor stores as a post ID. An Elementor link can point at a post by its number instead of an address, and the scan missed it when that post was unpublished or deleted. It now checks Elementor Pro's Internal URL tag, links of atomic elements and the "Existing Page" links of Premium Addons widgets. The result names the element and setting to change.

## 1.0.22

- Security: Saved keys are safe on sites without security keys. If `wp-config.php` has no `AUTH_KEY` and `SECURE_AUTH_KEY`, or still WordPress's sample text, EMCP Lite encrypted saved keys (stock images, the EMCP Cloud connection and the data sharing credential) in a way that anyone with a copy of the database could undo. Such a site now gets a random key in the file `wp-content/emcp-key.php`, outside the database, and the saved values are encrypted again the next time an administrator opens wp-admin. Nothing has to be entered again. Sites with their own security keys, which is nearly all, do not change. Back up the file like `wp-config.php`; without it the keys must be entered again.
- Fixed: Editing pages that already hold custom code. EMCP Lite refused every change to a page when any element on it had Custom CSS or other code added in Elementor or the block editor, even a change of a heading. It now checks only what a change adds or edits. Adding or changing code through EMCP Lite is still not possible. Reported by a customer.
- Fixed: Find Broken Links reported working links as dead. It only knew single posts and pages, so links to images and other uploads, category and tag pages, archives, author pages and feeds were listed as dead. It now recognises all of these and asks your own site about any address it doesn't know, such as pages another plugin creates. Links it can't settle are listed separately as `unverified` instead of dead. Links that your site already redirects are reported with the address they lead to. Reported by a customer.

## 1.0.21

- New: Blocksy, Yoast SEO, WPForms, Flamingo and FluentSMTP. Read and change Blocksy theme layout settings and add Blocksy's own blocks to pages (choose Blocksy Blocks under Page Builders, needs Blocksy Companion), read and change the SEO title, description and social fields Yoast SEO stores, read WPForms forms and change their email notifications (entries need WPForms Pro), mark Flamingo messages as spam or move them to the trash with undo from History, and read FluentSMTP's status and send one confirmed test email. Each pair of tools appears only while its plugin or theme is active. Their read tools are switched on, the tools that write ship switched off.
- Changed: Update Post and the block tools refuse the content of pages built with the Enfold theme's layout builder. Enfold shows visitors its own copy of such a page, so the change was reported as done while the page looked the same as before. The call now says so, and nothing is changed. Title, status, terms and other fields work as before.
- Improved: Get Post and List Posts name the builder of such a page: `builder` is `enfold`.

## 1.0.20

- Security: Create Post and Update Post could write protected post fields. A user with the Contributor role could write protected post fields, Elementor's page data included, by disguising the name of a custom field, and so place a script in a draft that runs when an editor opens it. The check now looks at the name that is saved. Names that end up empty, or the same as another name in the call, are refused, and custom fields registered with their own permission rule keep that rule.
- Security: Apply Template copied from pages the user may not read. It checked only the page it writes to, so a user could copy the Elementor content of another user's private or draft page. The template must now be one the user may read.
- Security: Text that looks like JSON could carry script markup past the filter that keeps code out of EMCP Lite. The filter now reads that text as well.
- Fixed: Update Post changes a custom field with capital letters in its name under its own name, so undoing the change puts the old value back. Before, the undo could remove the field.

## 1.0.19

- Improved: Analyze Performance checks that OPcache actually caches. It reported OPcache as a pass whenever it was switched on, also on hosts that keep plugin files out of it with an OPcache blacklist. It now reports the hit rate, blacklisted misses and free memory, and warns when the hit rate is below 90%, when most misses are blacklisted files (naming the blacklist file) or when the cache is full.
- Changed: The Content Mirror folder has a private name. Exports were written to `uploads/emcp-content-mirror/` with guessable file names, and only Apache and IIS honoured the files that close it, so on nginx, Caddy and FrankenPHP the JSON of a draft or private page could be downloaded. The folder is now `uploads/emcp-content-mirror-` followed by 20 characters taken from your site's security keys, and an existing folder moves there, with its `.git` folder, on the first wp-admin visit after the update. If your version control or CI points at the old path, point it at the new one (`list-content-exports` returns it).
- Improved: The Dashboard warns when your server serves the Content Mirror folder. Once a week, while the folder holds exports, EMCP Lite fetches a test file from it; if the web server hands it out, the Dashboard names the folder and the nginx and Caddy rules that close it. The folder stays as it is until you add the rule.

## 1.0.18

- Fixed: A staging copy could use, and disconnect, the original site's EMCP Cloud connection. Staging tools rewrite the site address everywhere, also in the note EMCP uses to recognise a copy. Such a copy is now recognised, its Cloud requests are paused, and it offers "Connect as a separate site".
- Fixed: Disconnecting from EMCP Cloud did not hold when the page was refreshed before Cloud had answered.
- Fixed: "Connect as a separate site" looked as if nothing happened. The question now says what will happen, and afterwards the Cloud tab opens with a message and the Connect button.
- Fixed: Elementor content added over MCP to a page that was not made with Elementor did not show on the front end ([#187](https://github.com/msrbuilds/elementor-mcp/issues/187)). Such a page is now marked as an Elementor page when it is saved.
- Fixed: Cached copies of an Elementor page lost their styles after an edit over MCP ([#223](https://github.com/msrbuilds/elementor-mcp/pull/223), contributed by ustramooner). Elementor deletes a page's stylesheet on every save and builds it again when someone opens the page, so a copy in a page cache or CDN linked to a missing file until then. The previous stylesheet now stays until the new one is built.
- Improved: Regenerate CSS & Data writes the page's stylesheet at once instead of waiting for the next visit (#223), and says when it cannot.
- Improved: Visitors' pages load far less of EMCP Lite. A page view, or a REST call of another plugin, loaded all of the plugin's runtime code. It now loads a part only when something uses it: about 45 files instead of 210. On a server without PHP's OPcache, or where it is full, starting the plugin takes about 2 milliseconds instead of 20.
- Improved: Admin pages run about half the database queries ([#226](https://github.com/msrbuilds/elementor-mcp/issues/226), reported by ustramooner). The list of people who may manage EMCP Lite is read once per page instead of at every access check. Somebody you remove from it still loses access at their next request.
- Fixed: Switching Gateway access off, or disconnecting, said it worked when the Gateway's sign-in was in use and stayed on the site.

## 1.0.17

- Fixed: Update Post scheduled drafts went live at once. WordPress resets a draft's date to now when an update does not say the date was edited, so `status: "future"` published the post immediately and the tool still answered "future". Create Post and Update Post now send the date with its GMT time and mark it as edited, `status: "future"` needs a date in the future (given, or already stored on the post) and is refused otherwise, a date without a time means midnight, a date with its own time zone (`Z`, `+01:00`) is converted to site time, an unreadable date is refused, and both tools report the status WordPress actually saved.
- Changed: A Winter Sale strip (40% off EMCP Pro and Cloud) replaces the Black Friday notice, which is over. It shows only on EMCP Lite pages, makes no remote requests, can be dismissed, and is gone after December 31, 2026.

## 1.0.16

- Fixed: Every EMCP Lite admin screen showed "This screen didn't load" on WordPress 7.2. WordPress 7.2's HTML filter removes a <noscript> notice and everything after it, which took out the place the screen draws into. The notice is now printed outside the filter.
- New: Other plugins' MCP tools on EMCP's connection ([#224](https://github.com/msrbuilds/elementor-mcp/issues/224)). Plugins such as FluentCart, FluentCRM and WooCommerce register abilities and mark them for MCP clients. With "Include other plugins' MCP tools" switched on under EMCP Lite, Tools, those abilities join EMCP's MCP server, in both tool modes, so one connection reaches them. Each runs with its plugin's own permission checks, and single ones can be switched off on the Plugins tab. Off by default. Elementor's own abilities are left to Elementor's MCP server.
- Improved: Other plugins' REST requests no longer load EMCP's tools. Every `/wp-json/` request (Elementor, core, any plugin) loaded EMCP's tool code and registered all of its abilities. The Elementor editor sends about 30 of them when it opens, and on shared hosting that could hit the host's process limit (HTTP 508). Now only EMCP's own routes, the MCP routes, the Abilities API and batch requests load them, and EMCP's MCP server is created only for MCP requests. A plugin that runs EMCP's abilities from its own REST route can return true from the `emcp_tools_rest_needs_abilities` filter.
- Improved: EMCP Cloud shows the site's current name. Cloud kept the title a site had when it connected, so a site renamed later kept its old name in the dashboard and the Gateway. The plugin now reports the WordPress site title once a day and a minute after it changes, only when Cloud does not have it yet.
- Improved: Fewer object cache writes per web request when History reads its state options (contributed by Ben van Klinken in [#222](https://github.com/msrbuilds/elementor-mcp/pull/222)). Long-running WP-CLI MCP servers still clear WordPress's whole list of missing options.
- Fixed: The read-only query timeout no longer logs an "Unknown system variable" database error on MySQL, which error trackers such as Sentry reported (contributed by Ben van Klinken in [#221](https://github.com/msrbuilds/elementor-mcp/pull/221)).
- Security: Every tool now checks access to the post or term it names. Read-only tools need read access and every other tool edit access, including ids passed inside a tool's `arguments`. A negative `post_id` no longer slips past the read check added in 1.0.15.
- Security: Switching EMCP off now also stops WordPress's own Abilities route (`/wp-json/wp-abilities/v1/abilities/emcp-tools/.../run`), which still ran EMCP's tools for anyone holding an administrator application password. Tools that ship switched off are now switched off on the first request after an install or update, not on the first admin page load.
- Security: Set Post Terms, Create Post and Update Post need permission to assign terms in the taxonomy, and to create a new term in a hierarchical taxonomy such as categories, as WordPress itself requires.
- Security: Export Content needs edit access to each page it exports (all pages: permission to edit other users' pages and posts), lists only pages you can edit, and its folder gets files that stop Apache and IIS serving it.
- Security: Search Content no longer shows pages or templates you cannot read, Get Theme Template and Get Media check read access, and the OAuth challenge and host check match the MCP route without regard to case.

## 1.0.15

- Fixed: Disconnecting from EMCP Cloud left the site under Account, Connected Sites, where it still counted toward the plan's site limit. Disconnect now removes it there too.
- Fixed: A host malware scanner could stop the plugin from loading ([#216](https://github.com/msrbuilds/elementor-mcp/issues/216)). The security scanner's rule file has to describe malware, so some host scanners (for example Imunify360) delete, empty or rewrite it, and the plugin then failed on every admin page and REST request and could not be activated. Now scan-security runs its other checks and reports the malware check unavailable, an admin notice names the file to add to the scanner's ignore list, and every other tool keeps working.
- Fixed: AI clients could not sign in on hosts that answer /.well-known/ requests themselves, such as SiteGround ([#1](https://github.com/msrbuilds/emcp-lite/issues/1)). The Connection screen's discovery check now offers "Create discovery files", which writes the two sign-in documents as plain files where clients look for them. EMCP never overwrites a file it did not write, keeps its files up to date when the site address changes, removes them when permalinks are set to Plain or the plugin is uninstalled, and refuses sites in a subfolder of their domain.
- Fixed: AI clients could not sign in while a security plugin limited the REST API to logged-in users. EMCP now lets through only its own public sign-in routes for requests without credentials, and the MCP route only for a valid EMCP access token. This overrides a "REST API for logged-in users only" setting for AI clients that hold a valid EMCP token; the token still grants nothing more. The filter emcp_tools_oauth_rest_exemption turns it off.
- Fixed: An AI client could be told its registration worked when it had not been saved. Registration now reads the new client back and answers with an error if it is missing. The Connection screen lists the last sign-in events under Connected apps, with a short client code and never a token.
- Fixed: Saving a large Elementor page could run out of memory, because WordPress loaded a copy of the page from every revision while saving. A save also no longer reports failure when the page was stored but its History record could not be written.
- Fixed: The WP Mail SMTP, LiteSpeed Cache, Wordfence, Custom Post Type UI, Pods and Redirection tools stopped at the next minor release of their plugin. They now accept the tested version and any later release in the same major series.
- Security: Read tools check access to each post. Tools given a post id checked only that the user could edit posts, so an author could read another user's drafts, private posts and password-protected content; they now follow WordPress's own read rules, and list-posts and list-pages list only posts the user may read.
- Security: A tool switched off on the Tools screen no longer runs through WordPress's own Abilities REST endpoint.
- Security: The sign-in consent screen shows where the sign-in goes, warns that the app chose its own name, and warns when the app registered a few minutes earlier.
- Security: Elementor writes by users without unfiltered_html are filtered the way Elementor filters them. EMCP Lite's direct save path skipped Elementor's own filter, so an editor could store scripts in an HTML widget.
- Improved: When a tool call is refused, the AI client now sees its error code and short, safe details such as the version to retry with.

## 1.0.14

- New: An optional opt-in the first time an administrator opens EMCP Lite: share a few site details with EMCP and get product news by email after confirming. Skip is always one click, and Data sharing shows the state and turns sharing off at any time.
- New: When you deactivate EMCP Lite you can tell us why in a short popup, or skip it. The reason goes through your own site, never from your browser.

## 1.0.13

- Changed: The Black Friday notice now sits inside the EMCP Lite Dashboard, below its top bar, instead of above the admin screen.
- Fixed: The announcement bar at the top of EMCP Lite screens stacks on phones instead of squeezing its text and overlapping its button.

## 1.0.12

- Fixed: Activating EMCP Lite no longer breaks every request on sites where another plugin builds REST URLs while options are saved (seen with Lumios Agent Markdown Mirror and pretty permalinks). Module defaults are now saved on init instead of plugins_loaded.
- New: A Black Friday sale notice on EMCP Lite's own screens, with 40% off EMCP Pro until December 1, 2026. It shows only on EMCP Lite pages, makes no remote requests, and once dismissed it stays gone.

## 1.0.11

- Fixed: Backslashes in custom field values, ACF values and Slim SEO and Visibility fields are kept when they are saved. Before, Windows paths, regular expressions and escaped quotes lost their backslashes.
- Fixed: Undoing the trash of a post puts it back with the status it had. Before, it came back as a draft.
- Fixed: Undoing the deletion of a post no longer leaves duplicate custom fields when a plugin writes them while the post is restored.

## 1.0.10

- Fixed: Sites connected to the EMCP Cloud Gateway could lose the connection when a token renewal took longer than the Gateway waited. The previous refresh token now keeps working until the new one is used.

## 1.0.9

- Fixed: get-element-settings, get-post and other tools sent an empty list where their output schema declares an object, so MCP clients that check the schema rejected the answer.
- Fixed: update-global-typography added a duplicate global for a system typography id. System ids are now refused with a pointer to the right tool, and custom ids update in place.
- Fixed: Post Title, Post Excerpt and other Elementor Pro theme widgets added with add-pro-widget or build-page showed placeholder text. They now get the same default dynamic tag the editor gives them.
- Fixed: Atomic paragraphs, headings and buttons written to Elementor 4.3 or later stored their text in the old format. They now use the format each Elementor version expects.
- Fixed: The WordPress admin menu collapsed every time an EMCP screen opened. It now follows WordPress's own setting.

## 1.0.8

- Fixed: **Claude could not connect on sites where another plugin answers the shared OAuth discovery address** (reported in a support ticket; the same cause as earlier Tropk and SiteGround reports). Claude signed in with the other plugin, so EMCP rejected its tokens and the MCP Log showed every request failing with "Sorry, you are not allowed to do that." EMCP's OAuth issuer is now its own REST address (`/wp-json/emcp-tools/oauth/v1`), so clients look for its settings at addresses only EMCP answers. Sites with plain permalinks keep the old address. Existing connections keep working; a client that failed this way needs to be removed and added again.
- Fixed: **Atomic paragraphs, headings and buttons removed inline HTML** (#180). They now keep the inline tags Elementor accepts for each element and remove everything else, including scripts and event attributes.
- Fixed: **The `query` tool refused a SELECT that used `REPLACE()` or `INSERT()`** (#181). The string functions are now allowed when followed by an opening parenthesis; `REPLACE INTO` and `INSERT INTO` are still refused.

## 1.0.7

- Fix quiet sites needing a reconnect in wp-admin: Gateway credentials keep their full life when they rotate, live credentials already cut short get it back once, and a daily background check renews a Cloud connection that has not renewed for a week. A site that already lapsed needs one last reconnect. The check runs on WP-Cron, so a site with no visits at all can still lapse.
- Fix Disconnect, Gateway off and Re-issue on the Connection screen failing with an expired-link error.
- Fix OAuth sign-in on every subsite of a subdirectory multisite.
- Make Compact tool mode report which tools only read.
- List each EMCP Pro builder's tested version on the Page Builders screen as a minimum, because later versions are supported too.

## 1.0.6

- Fix every wp-admin page failing for users who are not administrators when another plugin adds a menu item with no capability (EMCP Tools issue #174).
- Fix pulling settings from EMCP Cloud: explain why a pull failed (for example, nothing pushed yet), report how many settings it applied, keep tools that newer versions switch off switched off.
- Make the cloud-config-sync MCP tool apply pulled settings and push this site's own settings.
- Correct the ChatGPT App connection steps to match the app's Plugins flow.

## 1.0.5

- Add native integrations for LiteSpeed Cache, Redirection, WP Mail SMTP, Custom Post Type UI, Wordfence and Pods. Wordfence is read-only; LiteSpeed invalidation requires a supported server.
- Keep new write tools disabled until explicitly enabled, with capability checks, confirmation, native storage verification and conflict-aware History recovery.
- Preserve quoted CPT UI labels and descriptions, verify Pods writes after native hooks, and prevent conflicting SMTP plugins or uncertain receipts from causing accidental mail-test replay.

## 1.0.4

- Use the official MCP Adapter plugin from WordPress.org instead of a bundled copy, with a one-click install and activation notice.
- Use the EMCP Lite name throughout the dashboard, notices, messages and Claude Desktop bundle.
- First release on WordPress.org.

## 1.0.3

- Remove site-settings writes: Lite reads site settings but never changes them, including through History undo.
- Verify the OAuth consent nonce before reading any submitted field, and use standard nonce checks for downloads.
- Update enshrined/svg-sanitize to 1.0.0 and the WordPress MCP adapter to 0.7.1.
- Avoid WordPress debug notices on sites without Elementor.

## 1.0.2

* Security: remove arbitrary SQL reads from Lite to prevent credential-bearing database values being exposed. Structured content queries and database schema inspection remain available.

- Revalidate OAuth consent scope and PKCE, reject malformed request types, and limit OAuth authentication to the MCP route.
- Escape dashboard, consent and Themer output at rendering boundaries; protect inline data and stylesheet output.
- Return log exports through WordPress JSON responses while retaining CSV formula protection.
- Resolve configured content directories and REST paths, and read Spectra defaults from its verified local directory.
- Preserve WordPress error reporting and exclude dependency development directories from release packages.

## 1.0.1

Addresses the WordPress.org review: removes remote plugin, theme and user administration and arbitrary code insertion; limits settings writes; scopes notices to EMCP screens; uses WordPress asset APIs; validates authentication inputs; escapes dynamic callbacks; updates bundled dependencies and service disclosures. Preserves the dashboard, content and design tools, and optional Cloud/Gateway connections.

## 1.0.0

Initial WordPress.org edition based on EMCP Free 3.19.0. Preserves the dashboard, content tools, Elementor and Gutenberg editing, History, and ordinary Themer templates. Removes licensing, external updates, executable code tools, sandbox deployment, and remote marketplace installation. Cloud and Gateway are optional connections.
