# Vexa Social

Vexa is a PHP / MariaDB social community platform.

## Run locally

1. Use PHP 8.2+ with the mysqli extension, and MySQL or MariaDB.
2. For a **new, empty database**, import `database/vexa.sql` (creates `vexa_minimal`).
   Do not re-import the full schema over an existing installation. This update requires no database migration.
3. Set the database environment variables as needed: `VEXA_DB_HOST`, `VEXA_DB_PORT`, `VEXA_DB_USER`,
   `VEXA_DB_PASSWORD`, `VEXA_DB_NAME`. Defaults are localhost, 3306, root, empty password, vexa_minimal.
4. Set `VEXA_UPLOAD_DIR` to a writable directory **outside** the web document root.
5. From the project directory, launch:
   ```sh
   php -d upload_max_filesize=25M -d post_max_size=40M -S 127.0.0.1:8093 router.php
   ```
   Open http://127.0.0.1:8093/ — the landing page is now the default for guests.

For Apache/XAMPP, enable PHP, Apache 2.4 mod_rewrite and the supplied `.htaccess` rules
(`AllowOverride All` for this project's directory, or equivalent server configuration).
Ensure internal project files and directory listings are not publicly served. Do not use PHP's development
server for a production deployment.

For first admin creation, set a strong environment-only `VEXA_ADMIN_SETUP_KEY` of at least 24 characters
and visit `setup-admin.php` from localhost; once an administrator exists, only a signed-in administrator
may create further admin accounts. Remove the first-time key after setup. Never deploy demo credentials.

## Tests

Use a dedicated disposable database. Import `tests/demo-data.sql` only for testing; it creates sample
content expected by the acceptance suites. See `.github/workflows/checks.yml` for the reproducible
lint, PHP, Node, database, HTTP and Playwright test commands. The browser suite covers 1440, 1024, 768 and 390 px.
The bundled PHPUnit runner needs PHP XML and mbstring; set `VEXA_TEST_DB=1` only on the disposable DB.
