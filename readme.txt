=== EMCP Tools – MCP Server for Claude, ChatGPT & AI Agents: Build Pages, Undo Changes ===
Contributors: mianshahzadraza
Tags: mcp, mcp-server, wordpress-mcp, claude, elementor-mcp
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.27
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPress MCP server: connect Claude, ChatGPT or Cursor to design pages, edit content and manage media, with permissions, history and undo.

== Description ==

EMCP Lite, the free edition of EMCP Tools, lets your AI assistant design pages on your site, not just write posts. Ask Claude, ChatGPT, Cursor or Claude Code to "build a pricing page in our brand colors", and it lays out the page with Elementor containers and widgets or block editor blocks and patterns, using your brand kit.

It works by turning your site into a WordPress MCP server through the [Model Context Protocol](https://modelcontextprotocol.io/) (MCP), the open standard AI assistants use to work with external tools. The same tools handle everyday work too: drafting posts, organizing media and updating menus.

Every request acts as the connected WordPress user, within that user's permissions and only through the tools you enable. Changes are logged, and supported changes can be undone from History.

https://www.youtube.com/watch?v=8eHKzdzj2s0

= What your AI assistant can do =

* Create and edit posts, pages, categories, tags and menus.
* Upload, organize and resize media, and add stock photos from Unsplash, Pexels or Pixabay using your own API key.
* Build and edit Elementor pages: containers, widgets, templates, global colors and fonts (when Elementor is active).
* Build and edit block editor (Gutenberg) blocks and patterns, including supported block plugins such as Spectra and Kadence Blocks.
* Design headers, footers and content templates with the optional Themer module.
* Inspect your site: plugins, themes, users, database structure, performance and security checks.
* Read your site settings.
* Use bundled prompts and brand kits to keep results on brand.

= Free modules =

Turn modules on or off on the Modules screen. All of these are included in EMCP Lite:

* [Themer](https://emcptools.com/features/themer/): build headers, footers, single, archive, search and 404 layouts and Loop Items with any page builder, and choose where each one applies.
* [Brand Kits](https://emcptools.com/features/brand-kits/): one-click color and typography kits, with bundled free kits, so AI-built pages stay on brand.
* [Prompts](https://emcptools.com/features/prompts/): ready-to-use prompt blueprints for building pages.
* [Image Optimization](https://emcptools.com/features/image-optimization/): compress uploaded images and generate WebP versions automatically.
* [SVG Uploads](https://emcptools.com/features/svg-uploads/): allow SVG uploads to the Media Library, with every file sanitized before it is saved.
* [Redirect Manager](https://emcptools.com/features/redirects/): manage 301 and 302 redirects, get a suggested redirect when a page is removed or renamed, and scan for broken internal links.
* [EMCP Cloud](https://emcptools.com/cloud/): optional configuration management and Gateway access. Off until you connect it.

= Tools and abilities =

EMCP Lite registers 185 tools as WordPress abilities through the Abilities API, and also exposes three read-only WordPress core abilities (site, user and environment info). Tools for Elementor, block plugins, themes and integrations appear only when that product is active, and a few Elementor widget and template tools also need Elementor Pro. Browse every tool in the [EMCP tool catalog](https://emcptools.com/tools/), which also lists tools from other EMCP editions.

**WordPress (37 tools)**

* Posts, pages and taxonomies: 9
* Media and stock images: 8
* Navigation menus: 2
* Content search: 2
* Redirects: 5
* Site inspection, read-only (plugins, themes, users, settings, database, performance and security): 11

**Elementor (64 tools)**

* Query and discovery: 8
* Page management: 6
* Layout and structure: 11
* Widgets: 3
* Templates: 8
* Global colors and typography: 2
* One-call page builder: 1
* SVG icons: 1
* Atomic layout, classes and variables (Elementor 4.0+): 14
* Atomic widgets (Elementor 4.0+): 10

**Block editor (42 tools)**

* Blocks and patterns: 10
* Spectra: 10
* Kadence Blocks: 12
* Blocksy Blocks: 10

**Themes (7 tools)**

* Active theme: 1
* Astra: 2
* Kadence: 2
* Blocksy: 2

**Plugin integrations (29 tools)**

* ACF (Advanced Custom Fields): 2
* Meta Box: 2
* Contact Form 7: 2
* WPForms: 2
* Slim SEO: 2
* Visibility: 2
* Yoast SEO: 2
* Flamingo: 2
* Redirection: 2
* Custom Post Type UI: 2
* Pods: 2
* WP Mail SMTP: 2
* FluentSMTP: 2
* LiteSpeed Cache: 2
* Wordfence: 1 (read-only)

**History and safety (6 tools)**

* Changes and rollback: 3
* Content Mirror (Git export and restore): 3

= Stay in control =

* Choose exactly which tools AI clients may use on the Tools screen.
* Every request runs with the connected user's WordPress capabilities.
* [History](https://emcptools.com/features/history/) records the changes made through EMCP, with one-click undo where supported.
* The [MCP Log](https://emcptools.com/features/mcp-log/) shows each request from your connected clients.
* [Management access](https://emcptools.com/features/management-access/) lets you decide which administrators can change EMCP settings.

EMCP Lite does not install, update or remove plugins or themes, manage users, change site settings or run custom code.

= Connect your AI client =

EMCP Lite uses the free, official [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/) plugin from WordPress.org to provide the MCP endpoint. If it is not active yet, EMCP Lite shows a notice with a one-click button that installs and activates it for you.

The Connection screen then guides you through setup for Claude Desktop, Claude.ai, Claude Code, Cursor, ChatGPT, Antigravity and other MCP clients, using OAuth sign-in or a WordPress Application Password.

= Video tutorials =

Walkthroughs from the EMCP community:

**Build a full site without opening the Elementor editor**

https://www.youtube.com/watch?v=KkOioXKT_Eo

**Use EMCP with open models such as DeepSeek, Kimi and MiniMax**

https://www.youtube.com/watch?v=wAEJORy5eek

**Build Elementor websites with Claude Code**

https://www.youtube.com/watch?v=1cMBIzc78XU

**Build a website with Claude and Elementor**

https://www.youtube.com/watch?v=p5Yu-LCCS7U

**Design Elementor pages with Claude Code**

https://www.youtube.com/watch?v=nS8ecyBqzds

= Documentation =

Step-by-step guides are on the [EMCP documentation site](https://emcptools.com/docs/):

* [Installation](https://emcptools.com/docs/getting-started/installation/)
* [Requirements](https://emcptools.com/docs/getting-started/requirements/)
* [First steps](https://emcptools.com/docs/getting-started/first-steps/)
* [Connection screen overview](https://emcptools.com/docs/admin/connection/)
* [Connect Claude Desktop](https://emcptools.com/docs/connecting/claude-desktop/)
* [Connect Claude Code](https://emcptools.com/docs/connecting/claude-code/)
* [Connect ChatGPT](https://emcptools.com/docs/connecting/chatgpt-app/)
* [Connect Cursor](https://emcptools.com/docs/connecting/cursor/)
* [Connect VS Code](https://emcptools.com/docs/connecting/vscode/)
* [Connect Antigravity](https://emcptools.com/docs/connecting/antigravity/)
* [Connect with OAuth](https://emcptools.com/docs/connecting/oauth/)
* [Turn tools on or off](https://emcptools.com/docs/advanced/disabling-tools/)
* [History and undo](https://emcptools.com/docs/admin/history/)
* [MCP Log](https://emcptools.com/docs/admin/mcp-log/)
* [How the MCP endpoint works](https://emcptools.com/docs/advanced/mcp-protocol/)
* [Documentation FAQ](https://emcptools.com/docs/faq/)

The documentation covers every EMCP edition, so some pages describe tools that EMCP Lite does not include.

Elementor is optional: the WordPress and Gutenberg tools work without it, and some integrations need their respective plugins. EMCP Lite is independently developed and is not affiliated with WordPress, Elementor, Anthropic or OpenAI.

= Privacy and external services =

EMCP Lite does not send data anywhere until you connect an AI client, enable an optional service, or choose to share details with EMCP.

**AI clients.** A direct MCP connection communicates only with the AI client you choose. The client receives the results of the tools it calls, which can include site content or personal data the connected WordPress user can access. Check your AI client's privacy policy before connecting it. Activity and History records are stored on your own site.

**EMCP Cloud (optional).** Local tools work without a Cloud account. Choosing Connect sends your site URL, site name, an installation identifier and OAuth registration and authorization details to emcptools.com. Once connected, the plugin exchanges and refreshes tokens, including a background renewal about once a week so an idle site stays connected, and can request account and service status. Settings sync sends supported EMCP preferences, including tool toggles, modules and your free-text site context. Credentials are excluded, but site-context text is not redacted, so do not put passwords or API keys in it. Hosted services may require a paid plan. A developer or administrator can configure a different Cloud endpoint.

**Gateway access (optional).** Gateway is a separate opt-in that is off by default. Enabling it creates a revocable EMCP OAuth token for the authorizing WordPress user and sends it to the EMCP service. It does not send a WordPress password or Application Password. The token works only on the EMCP MCP endpoint, not wp-admin, the WordPress REST API or EMCP settings. Gateway requests act as that user, within the enabled tools and that user's permissions, and can include write operations. Gateway relays MCP requests and responses, including any content or personal data the selected tools return. You can turn off Gateway and disconnect Cloud on the Connection screen at any time.

* Service: [emcptools.com](https://emcptools.com/)
* [Terms of service](https://emcptools.com/terms-of-service/)
* [Privacy policy](https://emcptools.com/privacy/)

**EMCP opt-in and feedback (emcptools.com, optional).** The first time an administrator opens EMCP Lite, it asks whether to share details with EMCP. Nothing is sent unless you choose Allow. Allow sends your name and email address, the site address and title, the WordPress, PHP and EMCP Lite versions, the site language, whether the site is a multisite network, the active theme, the active plugins (folder name, name and version) and the selected page builder. EMCP emails you a confirmation link, and you join EMCP product emails only after you confirm. For an HTTPS site, emcptools.com then fetches a one-time random code from your site's REST API to check that the request came from it. While sharing is on, the site details (never your name or email) are sent again when they change and once a month, both only during an admin's visit to wp-admin. Turning sharing off under Data sharing, or uninstalling the plugin, asks emcptools.com to delete the site's record; a record that emcptools.com does not hear from for 180 days is deleted. Separately, when you deactivate EMCP Lite you can send a reason and comment, with the EMCP Lite, WordPress and PHP versions. This goes through your own site, never from your browser, and includes the site's EMCP id only when the site shares its details.

* Service: [emcptools.com](https://emcptools.com/)
* [Terms of service](https://emcptools.com/terms-of-service/)
* [Privacy policy](https://emcptools.com/privacy/)

**Stock photos (optional).** Unsplash, Pexels and Pixabay are contacted only after you add that provider's API key and request a search or download. Requests send your API key, search terms and selected image identifiers, and images are downloaded from the provider's servers. Unsplash download notifications are sent when its API requires them. Provider terms and image licenses apply:

* Unsplash: [terms](https://unsplash.com/terms) and [privacy policy](https://unsplash.com/privacy)
* Pexels: [terms](https://www.pexels.com/terms-of-service/) and [privacy policy](https://www.pexels.com/privacy-policy/)
* Pixabay: [terms](https://pixabay.com/service/terms/) and [privacy policy](https://pixabay.com/service/privacy/)

**Other requests.** When you click Install and activate MCP Adapter, the plugin is downloaded from WordPress.org. Plugin and theme search uses the WordPress.org API, sending your search terms and page number. When a security check runs, it looks up your installed plugins' slugs on the WordPress.org API to compare versions. Page inspection and media import tools request only the URLs you provide or select. Tutorial videos open on YouTube only when you click them; their thumbnails are bundled with the plugin.

= Source code =

The full source code, including the uncompressed admin interface source in the admin-src folder, ships with the plugin and is available on [GitHub](https://github.com/msrbuilds/emcp-lite).

To rebuild the admin scripts, run `npm ci` and then `npm run build` with a current Node.js LTS release. Composer dependencies are included in the vendor folder, with composer.json and composer.lock.

Bundled libraries:

* [Swiper](https://github.com/nolimits4web/swiper) 14.3.0 (MIT)
* [Fuse.js](https://github.com/krisk/Fuse) (Apache-2.0)
* [jsdiff](https://github.com/kpdecker/jsdiff) (BSD-3-Clause)
* [Lucide](https://github.com/lucide-icons/lucide) (ISC)
* [svg-sanitize](https://github.com/darylldoyle/svg-sanitizer) (GPL-2.0-or-later)

License notices are included in the assets/licenses, assets/fonts and assets/lib/swiper folders.

== Installation ==

The [installation guide](https://emcptools.com/docs/getting-started/installation/) covers these steps in more detail.

1. In your WordPress dashboard, go to Plugins > Add New, search for "EMCP Lite", then install and activate it.
2. If prompted, click Install and activate MCP Adapter. EMCP Lite needs this official WordPress.org plugin to connect AI clients.
3. Open EMCP in the admin menu and choose Connection.
4. Pick your AI client and follow the steps to connect it. The [connection guides](https://emcptools.com/docs/admin/connection/) walk through each client.
5. On the Tools screen, review which tools your AI client may use before allowing write operations.

== Frequently Asked Questions ==

= What is MCP? =

The [Model Context Protocol](https://modelcontextprotocol.io/) is an open standard that lets AI assistants use external tools. EMCP Lite adds a WordPress MCP server to your site, so a compatible assistant can read and update your content through the tools you allow.

= Which AI clients work with EMCP Lite? =

Any client that supports remote MCP servers. The Connection screen has guided setup for Claude Desktop, Claude.ai, Claude Code, Cursor, ChatGPT, Antigravity, OpenClaw and Hermes, plus a generic option for other clients. See the [connection guides](https://emcptools.com/docs/admin/connection/) for details.

= Do I need Elementor? =

No. The WordPress, media and block editor tools work on any site. Elementor tools appear when Elementor is active.

= Why do I need the MCP Adapter plugin? =

[MCP Adapter](https://wordpress.org/plugins/mcp-adapter/) is the official WordPress plugin that turns WordPress abilities into an MCP server. EMCP Lite adds its tools to that server. Using the official plugin means it is updated by the WordPress team and shared with other MCP plugins on your site. EMCP Lite installs and activates it in one click.

= Do I need an EMCP Cloud account? =

No. Connecting directly works without an account or license key. EMCP Cloud and Gateway are optional hosted services with their own plans.

= What can an AI assistant change on my site? =

Only what you allow. It uses the tools enabled on the Tools screen and the permissions of the WordPress user it connects as. EMCP Lite cannot install or remove plugins or themes, manage users, change site settings or run custom code. Review changes in History and undo them where supported.

= Where is the documentation? =

On the [EMCP documentation site](https://emcptools.com/docs/). Questions and bug reports are welcome in the [support forum](https://wordpress.org/support/plugin/emcp-lite/).

= Can I use EMCP Lite alongside another EMCP Tools edition? =

Please activate only one EMCP edition at a time. EMCP Lite pauses automatically when another edition is active.

= Does uninstalling delete my pages or designs? =

No. Your content, Themer layouts, brand kits and History are kept. Uninstalling removes local connection credentials and scheduled maintenance tasks. If you use EMCP Cloud, disconnect it before uninstalling to remove the connection on the service side too.

= Can every change be undone? =

Not every change. History shows which entries support undo. An undo can be refused if the item changed again afterwards.

== Screenshots ==

1. Dashboard: recent AI activity, connected clients and tool status at a glance.
2. Connection: guided setup for Claude, ChatGPT, Cursor and other MCP clients.
3. Tools: choose exactly which tools your AI clients may use.
4. History: review changes made through EMCP and undo them.
5. MCP Log: every request from your connected clients.

== Changelog ==

= 1.0.27 =

* Added: The EMCP Lite dashboard invites you to review the plugin on WordPress.org once, after successful tool calls more than three days apart.

= 1.0.26 =

* Fixed: Export Content wrote empty files. On a page that isn't built with Elementor it reported success, but the file had no content in it. It now says the page has no Elementor content and writes nothing. An export made while Elementor is switched off, or of a page whose Elementor data is damaged, no longer replaces a good file with an empty one.

= 1.0.25 =

* Changed: Cloud Config Sync is now three tools. `cloud-config-read` shows what is stored in EMCP Cloud, `cloud-config-push` stores this site's settings (or a brand kit or tool toggles), and `cloud-settings-apply` applies the stored settings to this site. The old tool did all three behind one switch. If you had it switched off, all three stay off; if it was on, they stay on. On new sites push and apply start switched off. Reconnect your AI app to see the new names.
* Changed: An AI app that applies stored settings leaves some tools off. Tools that ship switched off and are off on this site stay off, the rest is applied, and the answer names what stayed off. Pull on the Connection screen works as before.
* Fixed: Tools you switched off could come back on. A save while a module was off, or while the site wasn't connected to EMCP Cloud, could forget which of their tools were off.

= 1.0.24 =

* Security: Astra Write and Kadence Write check every value. These themes print their settings into the page's CSS, and the tools stored any text for a colour, font or size, so a value could add its own CSS rules. Values are now checked for each setting, and refused ones come back in `rejected` with the reason. Only connected users who may edit theme options could use the tools.
* Fixed: Kadence Write now changes the global colour palette. It reported the palette as updated but saved it where Kadence doesn't read it. Send only the palettes you change; the others are kept.
* Fixed: Astra Write reported header and footer changes nobody could see. Current Astra builds its header and footer with the Header/Footer Builder and ignores the older layout settings `header-layouts`, `footer-adv` and `footer-sml-layout`, but the tool still reported them as updated. It now refuses them on such sites and names what to use instead: the Customizer, or Astra's own tools. Astra Read marks them as not in use. Sites that still use Astra's old header and footer work as before.

= 1.0.23 =

* Fixed: AI apps got no tools while Mail Mint was active. Mail Mint applies the rules for its own AI tools to every MCP server on the site. It counted all EMCP Lite tools as switched off, so AI apps connected and saw an empty list, and it limited calls to EMCP Lite to 60 a minute. EMCP Lite's server now leaves those rules out. Mail Mint's own MCP servers and tools keep them, and filters you added yourself still work.
* Improved: Find Broken Links checks links Elementor stores as a post ID. An Elementor link can point at a post by its number instead of an address, and the scan missed it when that post was unpublished or deleted. It now checks Elementor Pro's Internal URL tag, links of atomic elements and the "Existing Page" links of Premium Addons widgets. The result names the element and setting to change.

= 1.0.22 =

* Security: Saved keys are safe on sites without security keys. If `wp-config.php` has no `AUTH_KEY` and `SECURE_AUTH_KEY`, or still WordPress's sample text, EMCP Lite encrypted saved keys (stock images, the EMCP Cloud connection and the data sharing credential) in a way that anyone with a copy of the database could undo. Such a site now gets a random key in the file `wp-content/emcp-key.php`, outside the database, and the saved values are encrypted again the next time an administrator opens wp-admin. Nothing has to be entered again. Sites with their own security keys, which is nearly all, do not change. Back up the file like `wp-config.php`; without it the keys must be entered again.
* Fixed: Editing pages that already hold custom code. EMCP Lite refused every change to a page when any element on it had Custom CSS or other code added in Elementor or the block editor, even a change of a heading. It now checks only what a change adds or edits. Adding or changing code through EMCP Lite is still not possible. Reported by a customer.
* Fixed: Find Broken Links reported working links as dead. It only knew single posts and pages, so links to images and other uploads, category and tag pages, archives, author pages and feeds were listed as dead. It now recognises all of these and asks your own site about any address it doesn't know, such as pages another plugin creates. Links it can't settle are listed separately as `unverified` instead of dead. Links that your site already redirects are reported with the address they lead to. Reported by a customer.

= 1.0.21 =

* New: Blocksy, Yoast SEO, WPForms, Flamingo and FluentSMTP. Read and change Blocksy theme layout settings and add Blocksy's own blocks to pages (choose Blocksy Blocks under Page Builders, needs Blocksy Companion), read and change the SEO title, description and social fields Yoast SEO stores, read WPForms forms and change their email notifications (entries need WPForms Pro), mark Flamingo messages as spam or move them to the trash with undo from History, and read FluentSMTP's status and send one confirmed test email. Each pair of tools appears only while its plugin or theme is active. Their read tools are switched on, the tools that write ship switched off.
* Changed: Update Post and the block tools refuse the content of pages built with the Enfold theme's layout builder. Enfold shows visitors its own copy of such a page, so the change was reported as done while the page looked the same as before. The call now says so, and nothing is changed. Title, status, terms and other fields work as before.
* Improved: Get Post and List Posts name the builder of such a page: `builder` is `enfold`.

= 1.0.20 =

* Security: Create Post and Update Post could write protected post fields. A user with the Contributor role could write protected post fields, Elementor's page data included, by disguising the name of a custom field, and so place a script in a draft that runs when an editor opens it. The check now looks at the name that is saved. Names that end up empty, or the same as another name in the call, are refused, and custom fields registered with their own permission rule keep that rule.
* Security: Apply Template copied from pages the user may not read. It checked only the page it writes to, so a user could copy the Elementor content of another user's private or draft page. The template must now be one the user may read.
* Security: Text that looks like JSON could carry script markup past the filter that keeps code out of EMCP Lite. The filter now reads that text as well.
* Fixed: Update Post changes a custom field with capital letters in its name under its own name, so undoing the change puts the old value back. Before, the undo could remove the field.

= 1.0.19 =

* Changed: Content Mirror exports move from uploads/emcp-content-mirror to a folder with a private name, because nginx and Caddy do not honour the files that close it, so exports of drafts and private pages could be downloaded there. The move happens on the first wp-admin visit and keeps your .git folder. If Git or CI points at the old path, use the new one: list-content-exports returns it.
* Improved: The Dashboard warns when your web server lets anyone download Content Mirror exports, with the nginx and Caddy rules that close the folder.
* Improved: Analyze Performance reports OPcache's real hit rate and warns when the server keeps plugin files out of it or the cache is full.

= 1.0.18 =

* Fixed: A staging copy no longer uses or disconnects the original site's EMCP Cloud connection. Such a copy is recognised, its Cloud requests are paused, and it offers "Connect as a separate site".
* Fixed: Disconnecting from EMCP Cloud holds when the page is refreshed before Cloud answers, and "Connect as a separate site" says what it does and shows the result.
* Fixed: Switching Gateway access off, or disconnecting, no longer says it worked while the Gateway's sign-in stays on the site.
* Fixed: Elementor content added over MCP to a page not made with Elementor shows on the front end (#187).
* Fixed: Cached copies of an Elementor page keep their styles after an edit over MCP (#223, contributed by ustramooner), and Regenerate CSS & Data writes the stylesheet at once.
* Improved: Visitors' pages load far less of EMCP Lite: about 45 files instead of 210, and about 2 milliseconds instead of 20 without PHP's OPcache.
* Improved: Admin pages run about half the database queries (#226).

= 1.0.17 =

* Fixed: Update Post no longer publishes a draft at once when asked to schedule it. Scheduling needs a date in the future, and dates with a time zone are converted to the site's time.
* Improved: Create Post and Update Post report the status WordPress actually saved.
* Changed: A Winter Sale strip (40% off EMCP Pro and Cloud) replaces the Black Friday notice, which is over. It shows only on EMCP Lite pages, makes no remote requests, can be dismissed, and is gone after December 31, 2026.

= 1.0.16 =

* Fixed: Every admin screen showed "This screen didn't load" on WordPress 7.2.
* New: "Include other plugins' MCP tools" under Tools adds the abilities other plugins mark for MCP clients (such as FluentCart or WooCommerce) to EMCP's connection. Off by default; single tools can be switched off on the Plugins tab (#224).
* Improved: Other plugins' REST requests, such as the Elementor editor's, no longer load EMCP's tools, which could hit a shared host's process limit.
* Improved: EMCP Cloud shows the site's current name after the site is renamed.
* Security: Every tool checks access to the post or term it names, including ids inside a tool's arguments: read access for read tools, edit access for writes. A negative post id no longer slips past the read check.
* Security: Switching EMCP off also stops WordPress's own Abilities route for EMCP's tools, and tools that ship switched off are switched off on the first request after an update, not on the first admin page load.
* Security: Setting terms needs the taxonomy's permissions; creating a category needs permission to manage categories, as WordPress itself requires.
* Security: Export Content needs edit access to the pages it exports, and its folder gets files that stop Apache and IIS serving it.
* Security: Search Content, Get Theme Template and Get Media check read access.
* Improved: Fewer object cache writes per web request when History reads its state (contributed in #222).
* Fixed: The read-only query timeout no longer logs a database error on MySQL (contributed in #221).

= 1.0.15 =

* Fixed: Disconnecting from EMCP Cloud left the site under Account, Connected Sites, where it still counted toward the plan's site limit. Disconnect now removes it there too.
* Fixed: A host malware scanner could stop the plugin from loading (#216 (https://github.com/msrbuilds/elementor-mcp/issues/216)). The security scanner's rule file has to describe malware, so some host scanners (for example Imunify360) delete, empty or rewrite it, and the plugin then failed on every admin page and REST request and could not be activated. Now scan-security runs its other checks and reports the malware check unavailable, an admin notice names the file to add to the scanner's ignore list, and every other tool keeps working.
* Fixed: AI clients could not sign in on hosts that answer /.well-known/ requests themselves, such as SiteGround (#1 (https://github.com/msrbuilds/emcp-lite/issues/1)). The Connection screen's discovery check now offers "Create discovery files", which writes the two sign-in documents as plain files where clients look for them. EMCP never overwrites a file it did not write, keeps its files up to date when the site address changes, removes them when permalinks are set to Plain or the plugin is uninstalled, and refuses sites in a subfolder of their domain.
* Fixed: AI clients could not sign in while a security plugin limited the REST API to logged-in users. EMCP now lets through only its own public sign-in routes for requests without credentials, and the MCP route only for a valid EMCP access token. This overrides a "REST API for logged-in users only" setting for AI clients that hold a valid EMCP token; the token still grants nothing more. The filter emcp_tools_oauth_rest_exemption turns it off.
* Fixed: An AI client could be told its registration worked when it had not been saved. Registration now reads the new client back and answers with an error if it is missing. The Connection screen lists the last sign-in events under Connected apps, with a short client code and never a token.
* Fixed: Saving a large Elementor page could run out of memory, because WordPress loaded a copy of the page from every revision while saving. A save also no longer reports failure when the page was stored but its History record could not be written.
* Fixed: The WP Mail SMTP, LiteSpeed Cache, Wordfence, Custom Post Type UI, Pods and Redirection tools stopped at the next minor release of their plugin. They now accept the tested version and any later release in the same major series.
* Security: Read tools check access to each post. Tools given a post id checked only that the user could edit posts, so an author could read another user's drafts, private posts and password-protected content; they now follow WordPress's own read rules, and list-posts and list-pages list only posts the user may read.
* Security: A tool switched off on the Tools screen no longer runs through WordPress's own Abilities REST endpoint.
* Security: The sign-in consent screen shows where the sign-in goes, warns that the app chose its own name, and warns when the app registered a few minutes earlier.
* Security: Elementor writes by users without unfiltered_html are filtered the way Elementor filters them. EMCP Lite's direct save path skipped Elementor's own filter, so an editor could store scripts in an HTML widget.
* Improved: When a tool call is refused, the AI client now sees its error code and short, safe details such as the version to retry with.

= 1.0.14 =

* New: An optional opt-in the first time an administrator opens EMCP Lite: share a few site details with EMCP and get product news by email after confirming. Skip is always one click, and Data sharing shows the state and turns sharing off at any time.
* New: When you deactivate EMCP Lite you can tell us why in a short popup, or skip it. The reason goes through your own site, never from your browser.

= 1.0.13 =

* Changed: The Black Friday notice now sits inside the EMCP Lite Dashboard, below its top bar, instead of above the admin screen.
* Fixed: The announcement bar at the top of EMCP Lite screens stacks on phones instead of squeezing its text and overlapping its button.

= 1.0.12 =

* Fixed: Activating EMCP Lite no longer breaks every request on sites where another plugin builds REST URLs while options are saved (seen with Lumios Agent Markdown Mirror and pretty permalinks). Module defaults are now saved on init instead of plugins_loaded.
* New: A Black Friday sale notice on EMCP Lite's own screens, with 40% off EMCP Pro until December 1, 2026. It shows only on EMCP Lite pages, makes no remote requests, and once dismissed it stays gone.

= 1.0.11 =

* Fixed: Backslashes in custom field values, ACF values and Slim SEO and Visibility fields are kept when they are saved. Before, Windows paths, regular expressions and escaped quotes lost their backslashes.
* Fixed: Undoing the trash of a post puts it back with the status it had. Before, it came back as a draft.
* Fixed: Undoing the deletion of a post no longer leaves duplicate custom fields when a plugin writes them while the post is restored.

= 1.0.10 =

* Fixed: Sites connected to the EMCP Cloud Gateway could lose the connection when a token renewal took longer than the Gateway waited. The previous refresh token now keeps working until the new one is used.

= 1.0.9 =

Fixes from user reports: MCP clients that check output schemas, global typography, Elementor Pro theme widgets, atomic text on Elementor 4.3 or later and the collapsing admin menu.

* Fixed: get-element-settings, get-post and other tools sent an empty list where their output schema declares an object, so MCP clients that check the schema rejected the answer.
* Fixed: update-global-typography added a duplicate global for a system typography id. System ids are now refused with a pointer to the right tool, and custom ids update in place.
* Fixed: Post Title, Post Excerpt and other Elementor Pro theme widgets added with add-pro-widget or build-page showed placeholder text. They now get the same default dynamic tag the editor gives them.
* Fixed: Atomic paragraphs, headings and buttons written to Elementor 4.3 or later stored their text in the old format. They now use the format each Elementor version expects.
* Fixed: The WordPress admin menu collapsed every time an EMCP screen opened. It now follows WordPress's own setting.

= 1.0.8 =

Claude connects on sites where another OAuth plugin owns the shared discovery address, plus two fixes from user reports.

* Fixed: Claude could not connect on sites where another plugin answers the shared OAuth discovery address. EMCP's OAuth issuer is now its own REST address. A client that failed this way needs to be removed and added again.
* Fixed: Atomic paragraphs, headings and buttons kept no inline HTML. They now keep the inline tags Elementor accepts and remove the rest.
* Fixed: The query tool refused a SELECT that used the REPLACE() or INSERT() string functions.

= 1.0.7 =

Quiet sites stay connected to EMCP Cloud, and the Connection screen's Disconnect, Gateway off and Re-issue buttons work again.

* Fixed: Quiet sites needed a reconnect in wp-admin. Gateway credentials keep their full life when they rotate, and a daily background check renews a Cloud connection that has not renewed for a week. A site that already lapsed needs one last reconnect.
* Fixed: Disconnect, Gateway off and Re-issue on the Connection screen failed with an expired-link error.
* Fixed: OAuth sign-in failed on every subsite of a subdirectory multisite.
* Improved: Compact tool mode now reports which tools only read.
* Improved: The Page Builders screen lists each EMCP Pro builder's tested version as a minimum, because later versions are supported too.

= 1.0.6 =

Fixes pulling settings from EMCP Cloud and wp-admin errors for non-administrators on some sites, and corrects the ChatGPT App connection steps.

* Fixed: Every wp-admin page showed a critical error for users who are not administrators when another plugin added a menu item with no capability.
* Fixed: Pulling settings from EMCP Cloud now explains why it failed (for example, nothing pushed yet), reports how many settings it applied, keeps tools that newer versions switch off switched off.
* Fixed: The cloud-config-sync MCP tool now applies pulled settings and pushes this site's own settings.
* Fixed: The ChatGPT App steps on the Connection screen now match the app's Plugins flow.

= 1.0.5 =

Six native plugin integrations with guarded writes and History recovery.

* New: LiteSpeed Cache, Redirection, WP Mail SMTP, Custom Post Type UI, Wordfence and Pods integrations. Wordfence is read-only; LiteSpeed invalidation requires a supported server.
* New write tools start disabled. Enable them explicitly on the Tools screen.
* Fixed: MCP clients and EMCP Cloud that leave out the MCP-Protocol-Version header failed after initialize with MCP Adapter 0.7. A missing header now uses the version the session negotiated.
* Improved: Native write verification, quoted text preservation, conflict-aware undo and replay protection for mail tests.

= 1.0.4 =

* First release on WordPress.org.

== Upgrade Notice ==

= 1.0.21 =

Adds tools for Blocksy, Yoast SEO, WPForms, Flamingo and FluentSMTP. On sites with the Enfold theme, content changes to pages built with its layout builder are refused, because visitors would not see them.

= 1.0.20 =

Security release: closes a way for Contributors to place a script in a draft, and for users to copy private Elementor pages. Please update.

= 1.0.19 =

Security: Content Mirror exports move to a folder with a private name. If Git or CI uses the old path in uploads, point it at the new one. Also: a better OPcache check in Analyze Performance.

= 1.0.18 =

Fixes staging copies using or disconnecting the original site's EMCP Cloud connection, and keeps Elementor pages styled in page caches after an edit. Lighter page views and admin pages.

= 1.0.17 =

Fixes scheduled posts: a draft scheduled through Update Post was published at once.

= 1.0.16 =

Fixes admin screens not loading on WordPress 7.2. Security: every tool checks access to the post or term it names, and switching EMCP off stops every route. Also: other plugins' MCP tools on EMCP's connection, and lighter REST requests.

= 1.0.15 =

Fixes AI sign-in on hosts that answer /.well-known/ themselves or limit the REST API, memory use on large Elementor pages, and loading when a host scanner removes a file. Security: read tools check access to each post; switched-off tools no longer run by any route.

= 1.0.14 =

Adds an optional opt-in for product news and an optional deactivation feedback popup. Nothing is sent unless you choose to.

= 1.0.13 =

Moves the Black Friday notice into the EMCP Lite Dashboard.

= 1.0.12 =

Fixes a crash on activation alongside plugins that build REST URLs early.

= 1.0.11 =

Keeps backslashes in saved field values and restores trashed posts with their original status.

= 1.0.10 =

Keeps EMCP Cloud Gateway connections working when a token renewal is slow.

= 1.0.9 =

Fixes MCP clients rejecting answers with empty fields, and four other fixes from user reports.

= 1.0.8 =

Fixes Claude connections on sites where another OAuth plugin owns the shared discovery address.

= 1.0.7 =

Keeps quiet sites connected to EMCP Cloud. A site that already lapsed needs one last reconnect.

= 1.0.6 =

Fixes pulling settings from EMCP Cloud and a critical error on wp-admin pages for non-administrators on some sites.

= 1.0.5 =

Adds six plugin integrations. New write tools start disabled; review them on the Tools screen.

= 1.0.4 =

First release on WordPress.org. Review the enabled tools before connecting an AI client.
