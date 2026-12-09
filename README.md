# Traffic Citation and Enforcement System

A CodeIgniter 4 application for traffic citation records, violator histories, payments, inspections, and administrative reporting.

## Requirements

- PHP 8.2 or newer with `intl`, `mbstring`, and `mysqli`
- Composer
- MySQL or MariaDB for the application database
- XAMPP, or another PHP-compatible web server

## Local setup (XAMPP)

1. Start Apache and MySQL from the XAMPP Control Panel.
2. Create an empty MySQL/MariaDB database for the app.
3. Install PHP dependencies:

   ```powershell
   composer install
   ```

4. Configure the application in `.env`. Set `app.baseURL` and the `database.default.*` values for the database you created. Do not commit credentials.
5. Apply the schema and seed the violation catalog:

   ```powershell
   php spark migrate
   php spark db:seed ViolationTypesSeeder
   ```

   The seeder is safe to re-run: it only adds missing violation types and never deletes existing ones.

6. Point Apache's document root at the project's `public` folder, or use CodeIgniter's development server:

   ```powershell
   php spark serve --host=0.0.0.0
   ```

   `php spark serve` alone binds only to loopback (`localhost`, often just
   IPv6 `::1`), so phones on the WiFi cannot reach it. Use `--host=0.0.0.0`
   whenever another device needs to connect.

7. Open the configured base URL. User accounts are created by an administrator in **User Management** and must use a `@gmail.com` address. For an empty installation, provision the first administrator through a controlled database setup using a password hash (never a plaintext password); create later accounts through the admin user-management screen.

The legacy `database.sql` dump is provided for existing installations. For a new installation, use migrations rather than importing the dump and then running migrations against the same database.

## Accessing from a phone / another device on the same network

The app builds its links from the request host, so no code changes are needed
for LAN access. Three things can still block it:

1. **The server must listen on the LAN, not loopback.** Apache listens on all
   interfaces, but the PHP dev server does not by default: `php spark serve`
   binds to `localhost` only (on this PC that means IPv6 `::1`), and the phone
   gets "connection refused/timeout". Start it as
   `php spark serve --host=0.0.0.0`. Verify on the PC that
   `http://127.0.0.1:8080/` works — if only `http://localhost:8080/` works,
   it is still loopback-only.
2. **Windows Firewall.** By default inbound port 80 is blocked. Run
   `allow-lan-access.bat` (double-click it, or right-click → **Run as
   administrator**) and approve the UAC prompt. This opens ports 80 (Apache)
   and 8080 (`php spark serve`). It only needs to be done once.
3. **Same network.** The phone and the PC must be on the same WiFi. If the WiFi
   has "AP isolation / client isolation" enabled, devices cannot reach each
   other — disable it on the router.

Then find the PC's LAN address (`ipconfig`, the `IPv4 Address` of the active
Wi‑Fi adapter) and open it on the phone. With the dev server that is
`http://192.168.1.4:8080/`; with Apache it is `http://192.168.1.4/traffic-/public/`.
Private ranges (`10.x`, `172.16-31.x`, `192.168.x`) and the PC's own IP are
trusted automatically, so DHCP address changes keep working. Fixed hostnames
can be added to `app.allowedHostnames` in `.env`.

Do not use `localhost` on the phone — that points at the phone itself.

## Installing as an app (PWA)

The app is installable from a supported browser and keeps a small offline shell.

- **Secure origin required.** Service workers (and therefore install and
  offline mode) only run over HTTPS or `localhost`. A LAN address such as
  `http://192.168.1.4/` is a plain-HTTP origin: the site still works there, but
  phones cannot install it or open it offline. Put the site behind HTTPS for
  field devices.
- **Install.** When the app is installable, an install banner pops up
  automatically. Browsers do not let a site open the native install dialog
  without a tap, so tap **Install** in the banner to open it. You can also use
  the browser's install control or choose **Install App** in the sidebar of a
  signed-in screen. The sign-in and public lookup pages also carry an install
  button. On iPhone/iPad, tap **How to install** in the banner, or use Share →
  **Add to Home Screen**. The banner is shown once per browser session; use
  `?pwa-install=1` on any app page to show it again.
- **Offline behaviour.** Static assets (CSS, JS, fonts, icons) and an offline
  fallback page are cached. Rendered citation, payment and driver screens are
  deliberately never written to the cache, so an offline navigation shows the
  offline page instead of leaving personal data readable after sign-out.
- **Updating.** A new worker activates automatically and offers a Reload
  notice. When changing the cache list or strategy, bump `VERSION` at the top of
  `public/sw.js` so existing installs drop the old cache.

PWA files: `public/manifest.webmanifest`, `public/sw.js`, `public/js/pwa.js`,
`public/css/pwa.css`, `public/offline.html`, and `public/pwa-icons/`. The icon
folder is named `pwa-icons/` because XAMPP's Apache already reserves `/icons/`
for its own sample icons.

## Main workflows

- **Officer/enforcer:** set duty status, issue multi-infraction citations with TCT numbers, review violator history, and manage pending citations.
- **Driver:** review citations and payment history, and view payment receipts.
- **Administrator:** manage users and violation types, review violators, record payments, and produce reports.
- **Inspection:** create, update, review, and print inspection reports.
- **Public lookup:** search citation records through the public lookup page.

## Tests

Run the PHPUnit suite from the repository root:

```powershell
vendor\bin\phpunit
```

Tests use the in-memory SQLite test connection configured in `app/Config/Database.php`; they do not need the application MySQL database. Enable both `sqlite3` and `pdo_sqlite` in PHP to run the database tests. In XAMPP, uncomment their extension entries in `C:\xampp\php\php.ini` and restart PHP/Apache.

## Deployment notes

- Serve only the `public` directory; do not expose the repository root.
- Set `CI_ENVIRONMENT = production` and use a strong encryption key in the deployment environment.
- Apply schema changes with `php spark migrate` against the production database. The Docker entrypoint
  on Render runs `php spark migrate` at startup, so a deploy that adds migrations applies them before
  Apache starts. Set `RUN_MIGRATIONS=false` only to hold a migration back temporarily.
- Public sign-ups are disabled. An administrator creates every account in **User Management**, and
  each account must use a `@gmail.com` address. Users who need access should contact the administrator.
- Configure and verify the database backup process before entering operational records.
- Never commit `.env`, passwords, or analytics credentials.
