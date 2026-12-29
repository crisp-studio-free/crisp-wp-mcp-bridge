=== Crisp WP MCP Bridge (Free) ===
Contributors: crispstudio
Tags: mcp, ai, claude, cursor, read-only
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Read-only WordPress access for AI assistants through a local MCP server and a scoped bearer token.

== Description ==

Crisp WP MCP Bridge (Free) lets Claude Desktop, Cursor, Claude Code and Codex CLI browse and read your WordPress posts and pages through a small local MCP server. This edition is strictly read-only: no route can create, edit or delete anything.

**What is included**

* Scoped bearer tokens (`cwmb_…`), shown once, stored only as an HMAC-SHA256 hash keyed with your site salt, revocable at any time.
* Per-token rate limit (default 60 requests/minute).
* Read-only REST routes: `GET /wp-json/crisp-mcp/v1/health`, `/content`, `/content/{id}`.
* Two MCP tools: `wp_list_content`, `wp_get_content`.
* Admin screens: Content Access, Tokens, Settings, Upgrade.

**Pro edition** adds a staging queue where AI edits wait for a human: before/after diff preview, Approve (snapshot saved first), Reject, one-click Undo, SEO meta, JSON-LD schema, redirects (301/302/307/410) and a full audit log — eight MCP tools in total.

== Installation ==

1. Upload the `crisp-wp-mcp-bridge` folder to `/wp-content/plugins/` and activate it.
2. Open **Crisp MCP Bridge → Tokens** and create a token. Copy it — it is shown once.
3. Run the bundled MCP server from the package's `mcp/` folder with Node.js 18+:
   `CWMB_WP_URL=https://your-site.example CWMB_WP_TOKEN=cwmb_… node mcp/server.mjs`
4. Configure your MCP client (Claude Desktop, Cursor, Claude Code) as shown in `mcp/README.md`.

== Frequently Asked Questions ==

= Can the AI change anything with the free edition? =

No. Only GET routes exist in this edition; tokens only grant `content:read`.

= Does this plugin phone home? =

Never. The MCP server talks only to the WordPress URL you configure.

== Changelog ==

= 1.0.0 =
* Initial free edition: scoped read-only tokens, rate limiting, read-only REST routes, two MCP tools, token and settings screens.
