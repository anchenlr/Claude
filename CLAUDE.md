# Notes for Claude

## Claude Desktop MCP config (WordPress sites)
- Anchen's Claude Desktop has no Developer settings in the Settings menu. Edit the config file directly:
  `~/Library/Application Support/Claude/claude_desktop_config.json` (Finder → Cmd+Shift+G), then quit Claude Desktop (Cmd+Q) and reopen.
- WordPress MCP Adapter sites use the local proxy, not `npx`:
  `"command": "/usr/local/bin/node"` with args
  `/Users/anchenleroux/.npm-global/lib/node_modules/@automattic/mcp-wordpress-remote/dist/proxy.js`,
  plus `WP_API_URL` (`https://<site>/wp-json/mcp/mcp-adapter-default-server`), `WP_API_USERNAME`,
  `WP_API_PASSWORD` (an Application Password) and `"OAUTH_ENABLED": "false"`.
- To add a site, copy an existing block and change the name, URL, username and password.
- Never ask for real passwords in chat; ask for configs with passwords replaced by `xxxx`.

## Summit Speaker Manager plugin
- Source: `summit-speaker-manager/`, install zip: `summit-speaker-manager.zip`.
- Per-site settings live at Settings → Summit Speaker Manager in wp-admin.
- Requires the MCP Adapter plugin and WordPress 6.9+. Plugin text must not mention Claude or AI.
