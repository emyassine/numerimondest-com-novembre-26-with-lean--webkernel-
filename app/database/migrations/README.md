# Application database migrations

Application-owned Webkernel migrations live here and run through `./platform migrate:run` during deployment. Catalogue schema migrations remain in the `numerimondes/offerings` package beside the persistence code that owns them.
