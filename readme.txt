=== eyedia AI Ready ===
Contributors: eyedia
Tags: ai, llms.txt, agents.json, schema, robots.txt
Requires at least: 6.2
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Make your WordPress site AI-ready. Generates llms.txt, agents.json, JSON-LD schemas, and manages AI bot access — all from one dashboard.

== Description ==

**eyedia AI Ready** makes your WordPress website discoverable by AI agents, LLM search engines, and AI-powered tools — in one click, without code.

AI systems like ChatGPT, Claude, Perplexity, and Google AI need structured discovery files to understand your site. This plugin generates all of them automatically.

= What it does (Free) =

* **llms.txt & llms-full.txt** — Generates structured content files following the [llmstxt.org](https://llmstxt.org) standard so AI systems can understand your site
* **agents.json** — Creates a discovery file at `/.well-known/agents.json` describing your site's AI capabilities
* **JSON-LD Schema** — Outputs WebSite and Organization/Person structured data (auto-disables when SEO plugins are active)
* **AI Bot Manager** — Control which AI bots (GPTBot, ClaudeBot, PerplexityBot, etc.) can crawl your site via robots.txt
* **Markdown Endpoints** — Every page available as clean Markdown at `/your-page.md`
* **AI Readiness Score** — Dashboard widget with 10+ checks showing how AI-ready your site is

= Pro Features =

Upgrade to [eyedia AI Ready Pro](https://eyedia.de/ai-ready/pricing) for the complete agent discovery stack:

* **Agent Card (A2A)** — Google Agent-to-Agent Protocol v1.0 at `/.well-known/agent-card.json` with skills, capabilities, and authentication config
* **MCP Server Card** — Describe your site as an MCP server at `/.well-known/mcp.json` with resources, tools, and prompts for Claude, ChatGPT, and IDEs
* **API Catalog (RFC 9727)** — Standards-compliant API discovery in linkset+json format
* **Agent Skills Index** — Enumerate all actions AI agents can perform on your site
* **Extended JSON-LD** — Article, FAQPage (auto-detected), BreadcrumbList, WebPage, CollectionPage, and Blog schemas
* **Crawler Analytics** — Track which AI bots visit your site, how often, and which pages they access. Daily trends, CSV export, dashboard widget
* **AI Checker Integration** — One-click scan from your dashboard via mcp.eyedia.de with inline results and auto-fix links
* **WooCommerce Integration** — Product schema (with variants, ratings, brands), product catalog as agent skills, products in llms.txt
* **White Label** — Remove eyedia branding on Agency plans

= Key Features =

* Zero configuration needed — activate and your site is AI-ready
* No external API calls in the free version — everything generated locally
* No physical files written — all endpoints served via WordPress rewrite rules
* ETag/304 support — proper HTTP caching for all endpoints
* Compatible with caching plugins (WP Super Cache, W3 Total Cache, LiteSpeed, etc.)
* SEO plugin aware — detects Yoast, Rank Math, SEOPress, AIOSEO, The SEO Framework, Squirrly, SmartCrawl, and Slim SEO
* Clean uninstall — removes all options, transients, database tables, and rewrite rules
* WPCS compliant — follows WordPress Coding Standards
* Accessible — ARIA attributes, keyboard navigation, screen reader support

= The Companion Tool =

eyedia AI Ready is the counterpart to the **eyedia AI Checker** at [mcp.eyedia.de](https://mcp.eyedia.de) — the Checker scans websites for AI readiness gaps, this plugin closes them.

= Supported AI Bots =

GPTBot, ChatGPT-User, OAI-SearchBot, ClaudeBot, Claude-Web, PerplexityBot, GoogleOther, Google-Extended, Bytespider, CCBot, FacebookBot, Applebot-Extended, cohere-ai

== Installation ==

1. Upload the `eyedia-ai-ready` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to **Settings → AI Ready** to configure
4. Your site is now AI-ready — check the Score tab to verify

For Pro features, enter your license key in **Settings → AI Ready → License**.

== Frequently Asked Questions ==

= Does this plugin slow down my site? =

No. All generated content is cached using WordPress transients and only regenerated when content changes. Endpoints support ETag/304 caching for zero-overhead repeat requests.

= Will it conflict with my SEO plugin? =

No. The plugin automatically detects 8+ popular SEO plugins (Yoast, Rank Math, SEOPress, AIOSEO, The SEO Framework, Squirrly, SmartCrawl, Slim SEO) and disables its own JSON-LD schema output to avoid conflicts. Discovery files (llms.txt, agents.json) work alongside any SEO plugin.

= What are llms.txt files? =

llms.txt is an emerging standard ([llmstxt.org](https://llmstxt.org)) that provides a structured text file for AI systems to understand your website's content, similar to how robots.txt guides search engine crawlers.

= What is agents.json? =

agents.json is a discovery file at `/.well-known/agents.json` that tells AI agents what your site can do, what languages it supports, and where to find content. Think of it as a business card for AI systems.

= Can I control which AI bots access my site? =

Yes. The Bot Management tab lets you allow or block 13 AI bots individually via robots.txt rules.

= What is the AI Readiness Score? =

A score from 0-100% based on 10+ checks: Are your discovery files valid? Is SSL active? Are meta descriptions present? Is a sitemap available? The score helps you identify and fix gaps.

= Do I need the Pro version? =

The free version covers all essential discovery files. Pro adds the complete agent discovery stack (A2A, MCP, API Catalog), advanced schemas, crawler analytics, and WooCommerce support — ideal for businesses and agencies that want maximum AI visibility.

= Does the Pro version require an external service? =

Only the AI Checker Integration feature connects to mcp.eyedia.de for scanning. All other Pro features (agent-card.json, mcp.json, schemas, analytics) are generated locally.

== Screenshots ==

1. Discovery tab — llms.txt and agents.json preview with regenerate button
2. Bot Management — per-bot allow/block toggles for 13 AI crawlers
3. Schema configuration — Organization/Person type, name, logo, contact info
4. AI Readiness Score — visual score with detailed check results
5. Pro Features — feature cards with endpoint preview links
6. Crawler Analytics (Pro) — bot visit trends, top pages, endpoint breakdown
7. AI Checker Integration (Pro) — one-click scan with inline results

== Changelog ==

= 1.1.0 =
* Added: Pro module infrastructure with license validation
* Added: Agent Card (A2A v1.0) at /.well-known/agent-card.json
* Added: MCP Server Card (SEP-1649) at /.well-known/mcp.json with resources, tools, and prompts
* Added: API Catalog (RFC 9727) at /.well-known/api-catalog
* Added: Agent Skills Index at /.well-known/agent-skills/index.json
* Added: Extended JSON-LD schemas — Article, FAQPage (auto-detect), BreadcrumbList, WebPage, CollectionPage
* Added: Crawler Analytics — AI bot tracking, daily trends, CSV export, dashboard widget, auto-cleanup
* Added: AI Checker Integration — one-click scan via mcp.eyedia.de with auto-fix links
* Added: WooCommerce Integration — Product/AggregateOffer schema, product skills, llms.txt products section
* Added: White Label support for agency plans
* Added: Pro upsell UI with 9 feature cards
* Added: License tab with activation/deactivation
* Improved: Prevent trailing slash redirect on .well-known/ paths
* Improved: WPCS compliance — 0 errors across all files
* Fixed: Readiness Score now uses internal checks (no self-HTTP-requests)
* Fixed: Memory exhaustion from recursive singleton instantiation

= 1.0.0 =
* Initial release
* llms.txt and llms-full.txt generation
* agents.json at /.well-known/agents.json
* JSON-LD Schema output with SEO plugin detection
* AI bot management via robots.txt
* Markdown endpoints for all public content
* AI Readiness Score with 10 checks
* Admin settings page with 4 tabs

== Upgrade Notice ==

= 1.1.0 =
Major update: Pro features with agent-card.json (A2A), MCP Server Card, extended schemas, crawler analytics, WooCommerce support, and AI Checker integration. Free features remain fully functional.
