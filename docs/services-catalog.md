# Services catalogue

The published SQLite snapshot in `storage/databases/offerings.sqlite` is the sole source for offerings and project records. It currently contains 58 offers and four projects. Drafts and publications use the same revision document, so a publication cannot expose one without the other.

The catalogue includes 16 active mandates, a separate Revenue Force offer, three vertical software modules, five executive playbooks, and parent-linked detail-only extensions. Cards, details, recommendations, shortlist, inquiry quotes, Perfex administration and the partner API read that publication.

## Operations

See [Offerings catalogue operations](offerings-operations.md) for database setup, administration, partner setup, backups and currency-rate refresh.

The service selector reads published taxonomy and questionnaire data. Selector analytics contain daily aggregate counts only. Partner distribution uses the authenticated API and client package under `packages/numerimondes-offerings/`.

## Pending business decisions

- Confirm extension amounts before commercial use.
- Confirm partner-specific price overrides and settlement shares before enabling a partner registry entry.
- Enable currency refresh in the production site's Simple Site config, then schedule `./platform simple-site:currencies-refresh` in HestiaCP or configure an HTTP cron caller to `POST /cron`.
- Configure the production Perfex lead-hook URL and secret in PHP-FPM before accepting live service inquiries.
- Run a representative production partner integration after partner credentials and allowed offering IDs are provisioned.
