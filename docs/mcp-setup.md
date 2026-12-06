# Remote Articles MCP

The Laravel articles MCP server is available at:

```text
https://andixilaptop.com/mcp/app
```

It exposes article listing and detail, category/tag lookup, image inspection and management, draft creation, article updates, and scheduled publication.

## Article access (BL-10)

Every remote request requires an active Owner, Admin, Editor, or Content Staff account. Content Staff can access their own articles and edit them while they are draft, pending review, or private. Editing published or scheduled articles and scheduling publication requires Owner, Admin, or Editor access. Lists, article detail, and missing-image results use the same ownership restrictions as the Filament article resource.

The `editor` role is created by migration `2026_12_06_000000_add_article_editor_role`. Assign it explicitly to the intended staff account after deploying the migration. Existing users are not promoted automatically.

The current remote tools still list and retrieve published articles only, except the missing-image tool which includes authorized drafts. Expanded status filters, editorial OAuth scopes, immediate publication, revisions, previews, and trash restoration are pending implementation.

## Production configuration

Set these values in the server environment, never in Git:

```dotenv
APP_URL=https://andixilaptop.com
MCP_AUTHORIZATION_SERVER_URL=https://andixilaptop.com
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

## Troubleshooting

- Confirm the URL uses HTTPS and points to `/mcp/app`.
- Confirm `APP_URL` matches the public canonical HTTPS URL.
- Check `/.well-known/oauth-protected-resource` and `/.well-known/oauth-authorization-server` return JSON.
- Ensure the proxy does not block `/.well-known/*`, `/oauth/*`, or `POST /mcp/app`.
- Ensure Passport public/private keys exist on the same server and are readable by PHP.
- If OAuth registration reports empty `redirect_uris`, verify Claude supplied the callback URL and do not use a manually invented callback.
- Verify Claude callback domains remain within the configured `https://claude.ai` and `https://claude.com` allowlist.
- Do not expose the legacy `/mcp` static-token endpoint as a replacement for OAuth.
- Do not commit `.env`, Passport keys, client secrets, or access tokens.

## Manual inspection

After database connectivity and Passport keys are available:

```bash
php artisan mcp:inspector /mcp/app
```
