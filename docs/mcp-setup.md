# Remote Articles MCP

The read-only Laravel MCP server is available at:

```text
https://andixilaptop.com/mcp/app
```

It exposes `list_articles` and `get_article` only. Write and delete operations are not registered.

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
7. Keep the connector in read-only mode.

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
