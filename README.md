# Crisp WP MCP Bridge — Free (read-only) edition

[![Listed on mcpservers.org](https://mcpservers.org/badge.svg)](https://mcpservers.org/servers/crisp-studio-free/crisp-wp-mcp-bridge)

**Give Claude Desktop, Cursor, Claude Code or Codex CLI read-only access to your WordPress posts and pages through a small local MCP server and a scoped bearer token.**

This repository is the **Free edition** of Crisp WP MCP Bridge v1.0.0: a read-only WordPress plugin (WordPress 6.4+, PHP 8.0+) plus a zero-dependency local stdio MCP server (Node.js 18+). It can only read. It has no write routes.

**Why Pro is different — Preview → Approve → One-click Undo.** In the Pro edition an AI client can only *propose* changes. Every proposal waits in a staging queue; WP Admin shows a before/after diff; Approve saves a snapshot first and only then applies the change; one-click Undo restores that snapshot. The REST API has no approve, reject, publish or undo route. The four steps are spelled out [below](#how-the-pro-edition-keeps-ai-edits-safe-preview--approve--one-click-undo).

## Try it → Live demo → Pro ($39)

| Step | Where | What you get |
| --- | --- | --- |
| 1. Free — this repository | [`plugin/`](plugin/crisp-wp-mcp-bridge) · [`mcp/`](mcp) · [Install](#install) | Read-only WordPress plugin + 2-tool MCP server (`wp_list_content`, `wp_get_content`). No licence key. |
| 2. Live demo | [Open the WP Admin workflow demo](https://crisp-studio-hub.pages.dev/crisp-wp-mcp-bridge/demo/?utm_source=github&utm_medium=readme_mcp&utm_campaign=crisp-wp-mcp-bridge) | Offline walkthrough of Preview → Approve → Undo |
| 3. Product page | [crisp-studio-hub.pages.dev/p/crisp-wp-mcp-bridge/](https://crisp-studio-hub.pages.dev/p/crisp-wp-mcp-bridge/?utm_source=github&utm_medium=readme_mcp&utm_campaign=crisp-wp-mcp-bridge) | Full contents, requirements, licence and refund terms |
| 4. Pro — US$39 one-time | [Buy on Polar](https://buy.polar.sh/polar_cl_A416z45SfGHUyNDaRf8l28XY75Ar19I5Iblby1Usj7X?utm_source=github&utm_medium=readme_mcp&utm_campaign=crisp-wp-mcp-bridge) · [Buy on Gumroad](https://8563461999652.gumroad.com/l/crisp-wp-mcp-bridge?utm_source=github&utm_medium=readme_mcp&utm_campaign=crisp-wp-mcp-bridge) | Staging queue, snapshot approve, one-click undo, SEO meta, JSON-LD schema, redirects, audit log and all 8 MCP tools |
| 5. Listed | [Crisp WP MCP Bridge on mcpservers.org](https://mcpservers.org/servers/crisp-studio-free/crisp-wp-mcp-bridge) | Public MCP server directory listing |

- **Buying on Polar** ($39) gives you a `CWMB-` licence key — up to 5 site activations, self-serve deactivation in the Polar customer portal — and the ZIP is in your Polar receipt and customer portal.
- **Buying on Gumroad** ($39) gives you the full edition as one unlocked ZIP: no licence key, no activation step, no outbound licence call.
- **Version:** 1.0.0 · **Free tools:** 2 read-only MCP tools · **Runtime dependencies:** none (Node 18+)
- **Support:** a27685608@gmail.com · [CS Crisp Studio store](https://crisp-studio-hub.pages.dev/?utm_source=github&utm_medium=readme_mcp&utm_campaign=crisp-wp-mcp-bridge)

**Quick start (free, 3 steps)**

1. Copy `plugin/crisp-wp-mcp-bridge` into `wp-content/plugins/` and activate **Crisp WP MCP Bridge (Free)**.
2. Create a token in **Crisp MCP Bridge → Tokens** (it is shown once).
3. Point your MCP client at `mcp/server.mjs` with `CWMB_WP_URL` and `CWMB_WP_TOKEN`.

Client configs for Claude Desktop, Cursor, Claude Code and Codex CLI are under [Install](#install).

---

## How the Pro edition keeps AI edits safe: Preview → Approve → One-click Undo

The idea behind Crisp WP MCP Bridge is that an AI client should never be able to change a live WordPress site by itself. In the Pro edition:

```
MCP client ──▶ local MCP server ──HTTPS + cwmb_ token──▶ WordPress REST (/wp-json/crisp-mcp/v1/)
                                                            │ writes only to the staging table
                                          WP Admin → Preview → Approve → Undo
```

1. **Propose.** The AI calls an MCP tool such as `wp_propose_post_edit`, `wp_propose_seo_meta`, `wp_propose_schema` or `wp_propose_redirect`. The proposal is validated, sanitized and written to a staging table (`wp_crisp_mcp_drafts`) as `pending`. The live post, meta and redirect tables are untouched; every propose response says so and returns the `review_url`.
2. **Preview.** In **WP Admin → Crisp MCP Bridge → Pending Drafts** you see a before/after diff — `wp_text_diff` for post fields (title, content, excerpt, slug), a field table for SEO meta, side-by-side JSON for schema, a row table for redirects — plus a warning if the live item changed after the proposal was made.
3. **Approve.** Approval atomically claims the draft, captures the current live state into `wp_crisp_mcp_snapshots`, and only then applies the change. You can also **Reject**; unreviewed drafts expire after 14 days (configurable).
4. **One-click Undo.** Restores the snapshot (post fields, `_cwmb_seo`, `_cwmb_schema`, or the previous redirect row). Changes to the same item undo newest-first.

The REST API (`/wp-json/crisp-mcp/v1/`) has **no route to approve, reject, publish or undo** — those actions exist only in WP Admin, guarded by `manage_options` and nonces. MCP clients can only read or propose. Post status is never changed and publishing is never possible.

**This Free edition has none of that: it can only read.**

| | Free edition (this repository) | Pro — US$39 lifetime |
|---|---|---|
| REST read routes (`/health`, `/content`, `/content/{id}`) | ✅ | ✅ |
| Scoped bearer tokens, rate limit, settings | ✅ | ✅ |
| MCP tools | 2 read-only (`wp_list_content`, `wp_get_content`) | 8 (read + propose + queue + audit) |
| Staged drafts + before/after diff preview | — | ✅ 4 types (`post_edit`, `seo_meta`, `schema`, `redirect`) |
| Snapshot approve + one-click undo / reject | — | ✅ |
| SEO meta · JSON-LD schema · redirects (301/302/307/410) | — | ✅ |
| Audit log · draft expiry | — | ✅ |
| Licence gate | none | `CWMB-…` key, up to 5 site activations |

**Not in this repository:** the Pro plugin classes (staging queue, snapshots, diff, audit, redirects, front-end output, licence), the 6 Pro MCP tools and the paid ZIP (`crisp-wp-mcp-bridge-1.0.0.zip`). Those ship in the Pro ZIP (Polar or Gumroad).

---

## What is in this repository

```
plugin/crisp-wp-mcp-bridge/   Installable WordPress plugin (read-only REST + tokens + admin)
mcp/                          Local stdio MCP server (Node.js 18+, zero dependencies)
LICENSE                       GPL-2.0-or-later
README.md
```

## Install

1. **WordPress** — copy `plugin/crisp-wp-mcp-bridge` into `wp-content/plugins/` (or zip the folder and upload it under Plugins → Add New → Upload Plugin), then activate **Crisp WP MCP Bridge (Free)**.
2. **Token** — open **Crisp MCP Bridge → Tokens**, create a token and copy it (it is shown once).
3. **MCP client** — point your client at `mcp/server.mjs` with two environment variables:

```json
{
  "mcpServers": {
    "crisp-wp-mcp-bridge": {
      "command": "node",
      "args": ["/absolute/path/to/crisp-wp-mcp-bridge/mcp/server.mjs"],
      "env": {
        "CWMB_WP_URL": "https://your-site.example",
        "CWMB_WP_TOKEN": "cwmb_…"
      }
    }
  }
}
```

- **Claude Desktop**: Settings → Developer → Edit Config → add the block above to `claude_desktop_config.json`, restart.
- **Cursor**: `~/.cursor/mcp.json` (or `.cursor/mcp.json` in the project) → add the block above.
- **Claude Code**: `claude mcp add crisp-wp-mcp-bridge --env CWMB_WP_URL=https://your-site.example --env CWMB_WP_TOKEN=cwmb_… -- node /absolute/path/to/crisp-wp-mcp-bridge/mcp/server.mjs`
- **Codex CLI**: `~/.codex/config.toml`:

```toml
[mcp_servers.crisp-wp-mcp-bridge]
command = "node"
args = ["/absolute/path/to/crisp-wp-mcp-bridge/mcp/server.mjs"]

[mcp_servers.crisp-wp-mcp-bridge.env]
CWMB_WP_URL = "https://your-site.example"
CWMB_WP_TOKEN = "cwmb_…"
```

## Tools (free edition)

| Tool | What it does |
|---|---|
| `wp_list_content` | List posts/pages (id, type, status, title, slug, url, modified, excerpt). Filters: `type`, `status`, `search`, `per_page`, `page`. |
| `wp_get_content` | Read one post/page in full: title, content HTML, excerpt, slug, url. |

## REST routes (free edition)

All under `/wp-json/crisp-mcp/v1/`:

| Method | Route | Auth |
|---|---|---|
| GET | `/health` | none (public, no sensitive data) |
| GET | `/content` | `Authorization: Bearer cwmb_…` |
| GET | `/content/{id}` | `Authorization: Bearer cwmb_…` |

There are no write routes in this edition.

## Security

- Tokens are random 192-bit values (`cwmb_` + 48 hex chars), stored only as an HMAC-SHA256 hash keyed with your site salt. The raw token is shown once.
- WordPress cookies / admin passwords are never accepted on these routes.
- Per-token rate limit (default 60 requests/minute, adjustable in Settings).
- Only the post types ticked in **Crisp MCP Bridge → Settings** are readable.
- The MCP server sends no telemetry. Its only network destination is the `CWMB_WP_URL` you configure, and it refuses plain `http://` for public hosts.

## Honest status of this release

- The plugin was tested against a WordPress function stub + in-memory `$wpdb` harness (PHP logic suite **230/230** in the full build; free edition suite **27/27**), and the MCP server over real JSON-RPC stdio against a local HTTP WordPress stand-in (**17/17** in the full build; free edition **3/3**).
- **Execution inside a live WordPress installation has not been tested yet** — no WordPress runtime was available in the build environment. The code follows core WordPress APIs (REST, `$wpdb`, `manage_options`, nonces, `wp_hash`/`wp_salt`), but run it on a staging site before production use.
- Actual card checkout → licence key → activation has not been tested either (that path exists only in the Polar Pro edition; the Gumroad build is unlocked and has no licence gate).
- Parts of this product were developed with AI assistance; the author reviewed, edited and tested the code and is responsible for its quality and licensing.

## Requirements

- WordPress 6.4+ · PHP 8.0+
- Node.js 18+ (for the MCP server)

## License

GPL-2.0-or-later. See `LICENSE`.

WordPress is a trademark of the WordPress Foundation. Claude, Claude Desktop, Cursor and Codex CLI are trademarks of their respective owners. Crisp WP MCP Bridge is an independent product and is not affiliated with or endorsed by them.

## Links

- Listed on mcpservers.org: https://mcpservers.org/servers/crisp-studio-free/crisp-wp-mcp-bridge
- Live demo (offline WP Admin workflow): https://crisp-studio-hub.pages.dev/crisp-wp-mcp-bridge/demo/?utm_source=github&utm_medium=readme_mcp&utm_campaign=crisp-wp-mcp-bridge
- Product page: https://crisp-studio-hub.pages.dev/p/crisp-wp-mcp-bridge/?utm_source=github&utm_medium=readme_mcp&utm_campaign=crisp-wp-mcp-bridge
- Store: https://crisp-studio-hub.pages.dev/?utm_source=github&utm_medium=readme_mcp&utm_campaign=crisp-wp-mcp-bridge
- Pro checkout (US$39 one-time): [Polar](https://buy.polar.sh/polar_cl_A416z45SfGHUyNDaRf8l28XY75Ar19I5Iblby1Usj7X?utm_source=github&utm_medium=readme_mcp&utm_campaign=crisp-wp-mcp-bridge) · [Gumroad](https://8563461999652.gumroad.com/l/crisp-wp-mcp-bridge?utm_source=github&utm_medium=readme_mcp&utm_campaign=crisp-wp-mcp-bridge)
- Support and refunds: a27685608@gmail.com — digital download, final once downloaded except where a consumer-law withdrawal right applies; a broken or missing file is replaced
