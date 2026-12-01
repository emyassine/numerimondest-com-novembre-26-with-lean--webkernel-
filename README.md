# Numerimondes website

Standalone Numerimondes Studio site built with Webkernel and Simple Site.

The Studio pages are served from the domain root. Page templates live directly
in `app/resources/views/`; reusable components are in `app/resources/components/`.
Projects and offerings live in the published SQLite catalogue at
`storage/databases/offerings.sqlite`. There are no parallel PHP data catalogues.
Shared offering models, validation, pricing and persistence live in
`packages/numerimondes-offerings`; the Perfex module supplies its admin interface,
while `app/src/Studio` contains Webkernel-specific controllers and presentation.
The project pages, services marketplace and partner API read the same published
revision. Team capability pages and their duplicate data were removed.
Fonts are in `app/resources/assets/fonts/`.
Studio stylesheets live in `app/resources/css/studio/`; the website component
loads every CSS file in that directory from the wildcard configured in
`config/dependable-ui.php`.

Set `APP_URL` for the deployment URL. The contact page embeds the Numerimondes
ticket form hosted at `numerimondes.com`.

Service enquiry forms create Perfex leads through a server-side Perfex Connect
inbound hook. Set `PERFEX_CONNECT_LEAD_HOOK_URL` and
`PERFEX_CONNECT_LEAD_HOOK_TOKEN` in the PHP runtime environment. The hook should
target Leads, use token authentication, map `name`, `email`, `company`, `phone`
and `message`, set the desired lead defaults, and deduplicate by email. Never
put the hook token in browser code or a public config file.

## Currency display rates

Service prices are authored in MAD. Non-MAD display prices use indicative
conversions with a 2% buffer and cosmetic rounding. Refresh the private
reference-rate snapshot with `./platform simple-site:currencies-refresh`. Sites opt in through their `simple-site.sites.{site}.currency_refresh` configuration. The configured minimum interval applies to failed attempts too.
For cron, use a deployment-specific absolute project path, for example:

```cron
0 2 * * * cd /path/to/numerimondes && ./platform simple-site:currencies-refresh >> storage/private/fx-rates.log 2>&1
```

Hosting providers can request `/cron` with `GET` or `POST` on an opted-in site. Both methods run the same Simple Site command and respond with a `303` redirect to the site's home page; the page turns the command result into a Webkernel notification. Overlapping and too-frequent attempts are skipped.

The refresh leaves the existing snapshot untouched if the provider is
unavailable. Currencies not supplied by the provider keep their last known
configured or cached rate and show that rate's date.
# numerimondest-com-novembre-26-with-lean--webkernel-
