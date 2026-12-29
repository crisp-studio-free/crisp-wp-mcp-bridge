# Crisp WP MCP Bridge MCP server — free (read-only) edition

Local stdio MCP server (Model Context Protocol, protocol versions `2025-06-18`, `2025-03-26`, `2024-11-05`). Node.js 18+, zero dependencies, no telemetry.

## Run

```bash
CWMB_WP_URL=https://your-site.example CWMB_WP_TOKEN=cwmb_… node server.mjs
```

## Environment

| Variable | Required | Meaning |
|---|---|---|
| `CWMB_WP_URL` | yes | WordPress site URL. `https://` for public sites; `http://` is accepted only for localhost / `*.local` / `*.test`. A pasted `/wp-json/...` URL is normalized to the site root. |
| `CWMB_WP_TOKEN` | yes | Read-only token from WP Admin → Crisp MCP Bridge → Tokens. |

## Tools

- `wp_list_content` — list posts/pages.
- `wp_get_content` — read one post/page in full.

## Tests

```bash
node --test test/
```
