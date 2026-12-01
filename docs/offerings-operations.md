# Offerings catalogue operations

## Initialize the catalogue

The application never creates or publishes catalogue data during a web request. The published SQLite catalogue is persistent production data and is excluded from ordinary code synchronization. On first installation, restore the approved catalogue backup and run `./platform migrate:run`; normal deployments run pending versioned migrations before activating the new site artifact. Runtime routes fail explicitly when no publication exists.

Set `NM_OFFERINGS_DATABASE` to the shared SQLite path when the default `storage/databases/offerings.sqlite` is not suitable. The Webkernel database configuration accepts an absolute path only when explicitly supplied through this environment variable. Keep the database directory writable by PHP-FPM and outside the document root.

## Administration

The Perfex module at `account/modules/nm_offerings` is the staff interface. Its `composer.json` requires the shared `numerimondes/offerings` package through a local Composer path repository, so the module and website use one package source. Run `composer install --no-dev` in that module directory during deployment. When the package is published to Private Packagist, replace the path repository with the authenticated Composer repository entry and retain the same package constraint. Activate **Numerimondes Offerings** from Perfex's Setup → Modules, then grant staff the `view`, `edit`, and `publish` capabilities as appropriate. It uses Perfex staff authentication and CSRF-protected forms; there is no separate Numerimondes admin password or login route.

The module opens the same `storage/databases/offerings.sqlite` file used by the website. It loads only the `Numerimondes\Offerings` classes from the shared package, validates changes with `OfferingCatalogValidator`, saves drafts and publishes revisions through `OfferingStore`, and logs the staff ID for each change. It does not load the Webkernel runtime or store catalogue data in Perfex's CRM database. The PHP process serving Perfex must have read/write access to the SQLite file and write access to its directory for SQLite WAL/SHM files. Keep this database outside the document root and back up the SQLite file using SQLite's online backup mechanism below.

The module lists catalogue records and edits one offering JSON object at a time, with a create flow for new IDs. It validates the complete resulting catalogue, including translations, taxonomies, prices, and relationships, before saving; publishing revalidates the saved draft. The current published snapshot and append-only publication history continue to serve the website and partner API; drafts are not distributed. Other Perfex modules can retrieve published records with `nm_offerings_all()` or a specific record with `nm_offerings_find('offering-id')` after loading `nm_offerings/nm_offerings` helper.

## Partner registry

Copy `config/partners.example.php` to the ignored local file `config/partners.php`. Generate a token with `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`; put its SHA-256 hex digest in `secret_hash`, and store the original token only in the partner's secret manager. Keep `enabled` false until credential delivery and the partner's authorized offering IDs and domains are confirmed. The registry is intentionally absent by default, which denies partner API access.

The reference integration under `packages/numerimondes-offerings/examples/partner-storefront` demonstrates server-rendered catalogue sync, nested parent-only extensions and authoritative quote requests. Its README documents the environment variables and offline failure behaviour.

## Backups

The repository includes a local SQLite snapshot for development and initial provisioning. Deployments preserve the configured production database; Perfex publications write to that same database and preserve publication history. Never replace it with the repository copy after initial provisioning.

Back up the SQLite database using SQLite's online backup command so the WAL is checkpointed consistently:

```sh
mkdir -p storage/backups
sqlite3 storage/databases/offerings.sqlite ".backup 'storage/backups/offerings-$(date -u +%Y%m%dT%H%M%SZ).sqlite'"
```

Restrict backup permissions and copy them to the organization's encrypted backup location. Test restores on a separate database path before relying on a backup. Database files and backup files are excluded from version control.

## Indicative currency rates

Schedule `./platform simple-site:currencies-refresh` once daily from the HestiaCP cron interface. Simple Site runs it only for sites that opt in with `currency_refresh.enabled`; it downloads their configured reference quotes and atomically replaces their private snapshot. Failed refreshes leave the last valid snapshot and configured fallback rates intact. Each site's configured minimum interval applies to successful and failed attempts. Hosting providers limited to HTTP cron can request `/cron` with `GET` or `POST` on an opted-in site. It invokes the same command and responds with a `303` redirect; the home page uses the result to display a Webkernel notification. The page keeps the indicative-rate disclaimer and reports the source date.
# Shared package boundary

`numerimondes/offerings` owns the catalogue model, taxonomy and questionnaire validation, recommendation scoring, public visibility rules, price resolution, quote snapshots, partner pricing rules, and partner settlement calculations. The website and Perfex depend on this same Composer package.

`app/src/Studio` owns website adapters: HTTP request and response handling, authentication against the site's partner registry, session and cookie state, telemetry storage, page discovery, currency selection, and view data composition. These adapters call the package for catalogue decisions and calculations; they do not define those rules a second time.

