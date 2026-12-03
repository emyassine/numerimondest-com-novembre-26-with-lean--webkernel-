# Webkernel Local Search

Client-side full-text search for Webkernel sites. Search indexes are provided by the host application; the package does not make requests or send index content to a server.

## Component

```blade
<x-webkernel::local-search
    :documents="$documents"
    id="site-search"
    label="Search this site"
    trigger-label="Search"
/>
```

Each document must have an `id` URL and may include `title`, `titles`, and `text` strings. The package renders its own Webkernel button and modal. It supports `Ctrl+K` / `⌘K` and `/` shortcuts.

Additional triggers can open the same modal with `data-local-search-open="site-search"` on any button or link. Set `hotkey="false"` to disable keyboard shortcuts.

MiniSearch and Mark.js are bundled under their respective MIT licenses in `resources/assets/vendor/`.
