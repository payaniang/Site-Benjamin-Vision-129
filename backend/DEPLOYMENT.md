# Production and staging checklist

## Separate environments

- Keep the local `.env`, staging settings, and production settings separate. Copy the appropriate example file into the hosting provider's secret environment settings; do not commit a real `.env` file.
- Use a new `APP_KEY` for each environment. Never reuse the local key or commit it.
- Use separate database instances and credentials for staging and production. The PHPUnit suite already uses an in-memory SQLite database.
- Do not copy real member records or production uploads into staging. Use fictitious test accounts and content.
- `DatabaseSeeder` contains demonstration content and refuses to run in production. Do not use `migrate:fresh` against production.

## First administrator

After creating the empty production database and running migrations, create the first administrator from the hosting shell:

```text
php artisan migrate --force
php artisan admin:create-first "Administrator Name" admin@example.com
```

The command prompts for a password without echoing it, requires at least 8 characters, and refuses to create another initial admin if one already exists. Add additional administrators from the protected admin area.

To reset an administrator password from the hosting shell, use the exact account email:

```text
php artisan --env=production admin:reset-password admin@example.com
```

The command only updates an existing administrator and prompts twice for a password without echoing it. It requires at least 8 characters and does not change the account email or administrator access.

## HTTPS and application secrets

- Set `APP_ENV=production`, `APP_DEBUG=false`, and `APP_URL` to the real `https://` address.
- Configure the host to redirect all HTTP traffic to HTTPS and to provide a valid TLS certificate. `AppServiceProvider` generates HTTPS URLs in production, and the session cookie is secure and encrypted by default in production.
- If TLS terminates at a reverse proxy, configure Laravel to trust only the proxy addresses documented by the hosting provider.
- Store `APP_KEY` and database credentials in the host's secret-variable settings. Do not reuse local credentials. Restrict database access to the application host and enable database TLS where available.
- The root `Dockerfile` starts Laravel with FrankenPHP and serves the root `public` directory. Keep Vercel's project root at the repository root; Laravel code remains in `backend` and the separate `frontend` directory is not copied into the runtime image.
- Vercel's Container runtime is beta and uses a read-only filesystem except for `/tmp`. The Docker image precompiles Blade views, and production logs go to stderr; keep sessions and cache on TiDB and uploads in Blob.
- The container listens on the configured `PORT`, defaulting to 80 for Vercel.
- Confirm the Container runtime is enabled and available for this project before selecting it. Do not deploy if Vercel does not offer the required container runtime.
- For TiDB Cloud, set `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt` and `MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=true`. The image installs the system CA bundle and the MySQL PDO extension.

## Passwords, uploads, and backups

- User, member, and membership-application password attributes are hashed automatically and hidden from model serialization. Passwords cannot be recovered in plain text.
- Create two Vercel Blob stores before enabling production uploads: a **public** store for media and a **private** store for commission follow-up documents. Blob access mode is fixed when the store is created.
- Add the stores' read-write tokens to Vercel as the secret environment variables `BLOB_PUBLIC_READ_WRITE_TOKEN` and `BLOB_PRIVATE_READ_WRITE_TOKEN`, and set `VERCEL_BLOB_REQUIRED=true`. Never add token values to Git or share them in chat. Local development continues to use Laravel's local disks when Blob is not required.
- Event media is uploaded by the administrator's browser directly to the public Blob store, avoiding Vercel's request-body limit. Laravel issues a short-lived client token restricted to one `events/` pathname, the detected file type, and a maximum size of 35 MiB; the read-write token stays server-side. Deploy the updated `public/assets/js/site.js` with the Laravel changes for this flow to work.
- Private follow-up files are fetched with the private store token and streamed by Laravel through the existing administrator-only routes with `Cache-Control: private, no-store`; do not expose their Blob URLs in public pages.
- Backups are not configured yet. Before entering real data, enable encrypted daily TiDB backups with off-site retention, back up Blob files separately, restrict backup access, and perform a restore test. Keep backup files out of the repository.
- Set up a real mail provider if the application needs to send email; do not use production member data for delivery tests.
