# Remote Articles MCP

The Laravel articles MCP server is available at:

```text
https://andixilaptop.com/mcp/app
```

It exposes article listing and detail, category/tag lookup, image inspection and management, draft creation, article updates, and scheduled publication.

## Article access (BL-10)

Every remote request requires an active OAuth user. Public read tools (`list_articles`, `get_article`, `list_article_categories`, and `list_article_tags`) require `mcp:use` and expose only published content. Editorial tools require `mcp:editorial` plus Laravel permission and ownership checks. Content Staff can create and edit their own non-published articles; users with `publish_posts` can manage publication, scheduling, and all articles.

The `editor` role is created by migration `2026_12_06_000000_add_article_editor_role`. Assign it explicitly to the intended staff account after deploying the migration. Existing users are not promoted automatically.

The remote server exposes the complete article tool set through `/mcp/app`, including publication, scheduling, revisions, previews, media, taxonomy, and trash restoration. The server never grants editorial access based on OAuth scope alone; role, permission, ownership, and confirmation checks remain enforced in Laravel.

OAuth clients must request both `mcp:use` and `mcp:editorial` when editorial operations are needed. Existing access tokens keep their original scopes. If a tool reports `INSUFFICIENT_SCOPE`, disconnect the Andixi connector in ChatGPT, remove its saved authorization if shown, and connect `https://andixilaptop.com/mcp/app` again. Approve the consent screen with the editorial scope visible. Do not copy or manually edit access or refresh tokens.

Desktop MCP clients such as Codex use a loopback OAuth callback. The server permits only `localhost`, `127.0.0.1`, and `::1` for this purpose; arbitrary redirect domains remain blocked.

Editorial tool calls made with a read-only token return an OAuth `insufficient_scope` challenge for `mcp:editorial` at the HTTP transport layer. The MCP client must follow that challenge and complete authorization again; a normal MCP tool error is not sufficient to upgrade an existing token.

## Production configuration

Set these values in the server environment, never in Git:

```dotenv
APP_URL=https://andixilaptop.com
MCP_AUTHORIZATION_SERVER_URL=https://andixilaptop.com
# Comma-separated HTTPS hosts allowed for direct article image downloads.
MCP_ARTICLE_IMAGE_HOSTS=
```

Generate Passport keys on the server:

```bash
php artisan passport:keys
php artisan optimize:clear
php artisan config:cache
```

Run migrations after reviewing them:

```bash
php artisan migrate --force
```

The Passport private/public keys must remain outside Git and must be backed up securely.

## Local development

```bash
php artisan serve
```

For an HTTPS tunnel, use ngrok or Cloudflare Tunnel and set `APP_URL` to the public HTTPS URL before clearing and rebuilding the config cache. The OAuth redirect domain allowlist must remain restricted; do not enable wildcard redirect domains.

## Claude connector

In claude.ai:

1. Open **Settings → Connectors**.
2. Choose **Add custom connector**.
3. Enter:

   ```text
   https://andixilaptop.com/mcp/app
   ```

4. Select **Sign in now**.
5. Use Claude's published OAuth identity when offered.
6. Log in with an Andixi staff account and review the consent page before approving.
7. Verify the available tools and the signed-in staff role before using write actions.

## ChatGPT connector

Use the same `https://andixilaptop.com/mcp/app` URL in ChatGPT's custom connector flow. If only read tools are available or editorial calls return `INSUFFICIENT_SCOPE`, disconnect the connector and connect it again so ChatGPT performs OAuth authorization again and requests `mcp:editorial`.

## Troubleshooting

- Confirm the URL uses HTTPS and points to `/mcp/app`.
- Confirm `APP_URL` matches the public canonical HTTPS URL.
- Check `/.well-known/oauth-protected-resource` and `/.well-known/oauth-authorization-server` return JSON.
- Ensure the proxy does not block `/.well-known/*`, `/oauth/*`, or `POST /mcp/app`.
- Ensure Passport public/private keys exist on the same server and are readable by PHP.
- If OAuth registration reports empty `redirect_uris`, verify Claude supplied the callback URL and do not use a manually invented callback.
- Verify Claude callback domains remain within the configured `https://claude.ai` and `https://claude.com` allowlist.
- A `403` with `INSUFFICIENT_SCOPE` means the token must be reauthorized; do not weaken middleware or assign Admin to fix it.
- A `NOT_FOUND` response from `get_article` means the article is not visible under the token's current scope and ownership rules; it is not an empty article response.
- Do not expose the legacy `/mcp` static-token endpoint as a replacement for OAuth.
- Do not commit `.env`, Passport keys, client secrets, or access tokens.

## Manual inspection

After database connectivity and Passport keys are available:

```bash
php artisan mcp:inspector /mcp/app
```
