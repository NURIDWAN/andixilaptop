# Andixi Articles MCP

Standalone MCP server for managing the Laravel blog articles in `posts` and their category, tag, and related-product relations.

## Tools

- `list_articles`: paginated list with search/status filters
- `get_article`: read one article by ID or slug
- `create_article`: create an article; defaults to a draft when status is omitted
- `update_article`: update supplied fields only
- `publish_article`: publish immediately
- `delete_article`: reversible soft-delete; requires `confirm: true`

The server uses the application's Laravel models, so model casts, excerpts, reading time, slug redirects, revisions, activity logging, and soft deletes remain consistent with the admin panel.

## Configure an MCP client

### Local stdio client

Point your local MCP client to this command:

```json
{
  "mcpServers": {
    "andixi-articles": {
      "command": "php",
      "args": ["/absolute/path/to/andixi-laptop/mcp/articles-server.php"],
      "env": {
        "MCP_ARTICLES_WRITE_ENABLED": "false",
        "MCP_ARTICLES_ACTOR_ID": "1"
      }
    }
  }
}
```

### Claude Web / HTTP connector

The Laravel HTTP adapter is available at `/mcp` and requires a Bearer token. Configure these values in the server environment (never commit them):

```dotenv
MCP_ARTICLES_HTTP_TOKEN=<long-random-token>
MCP_ARTICLES_WRITE_ENABLED=false
MCP_ARTICLES_ACTOR_ID=
```

Then configure Claude's custom connector with:

```text
https://andixilaptop.com/mcp
```

The connector must send:

```text
Authorization: Bearer <the-same-token>
Content-Type: application/json
```

The endpoint is rate-limited and returns `401` until `MCP_ARTICLES_HTTP_TOKEN` is configured. Keep writes disabled until the endpoint has been tested; enabling writes also requires an authorized `MCP_ARTICLES_ACTOR_ID`.

## Security

The server is **read-only by default**. Keep `MCP_ARTICLES_WRITE_ENABLED=false` unless this MCP client runs on a trusted machine and only the intended operator can edit its configuration.

To enable writes, set both:

- `MCP_ARTICLES_WRITE_ENABLED=true`
- `MCP_ARTICLES_ACTOR_ID` to an existing Laravel user with role `owner`, `admin`, or `content_staff`

The actor is loaded from the database and checked with the application's Spatie role system before every write operation. Do not use a customer account. Do not expose this MCP through a public HTTP endpoint, and do not put database passwords or application secrets in this file. Prefer OS-level secret/configuration permissions and run the process as a dedicated non-root OS user with access only to the application directory.

## Test the protocol

From the project root:

```bash
printf '%s\n' '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-03-26"}}' | php mcp/articles-server.php
```

The server communicates over stdio using newline-delimited JSON-RPC. Do not print logs to stdout; Laravel/PHP errors should go to stderr/logs so the MCP protocol remains valid.

Recommended file permissions:

```bash
chmod 750 mcp/articles-server.php
chmod 700 /path/to/your-mcp-client-config
```

For production, add OS/container controls as well: dedicated user, no root, no shell access for the MCP user, read-only filesystem except required Laravel storage, outbound network denied unless explicitly needed, process timeout/memory limits, and backups before enabling delete operations.
