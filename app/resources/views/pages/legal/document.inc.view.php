@props(['document' => [], 'documentContent' => '', 'documentPath' => '', 'documentNavigation' => [], 'searchDocuments' => []])

@php
    $menuSlideOverPosition = \Webkernel\Platform\Support\Enums\SlideOverPosition::Start;
    $documentSections = [];
    $usedSectionIds = [];
    $insideFence = false;
    $documentLines = preg_split('/\R/', $documentContent) ?: [];
    foreach ($documentLines as &$documentLine) {
        if (preg_match('/^\s*```/', $documentLine) === 1) {
            $insideFence = ! $insideFence;
            continue;
        }
        if ($insideFence || preg_match('/^##\s+(.+)$/', $documentLine, $heading) !== 1) {
            continue;
        }

        $label = trim(strip_tags(str_replace(['**', '__', '`', '*', '_'], '', $heading[1])));
        $asciiLabel = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $label) : false;
        $slugSource = is_string($asciiLabel) ? $asciiLabel : $label;
        $baseId = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $slugSource) ?? '', '-'));
        $baseId = $baseId !== '' ? $baseId : 'section-'.(count($documentSections) + 1);
        $id = $baseId;
        for ($suffix = 2; isset($usedSectionIds[$id]); $suffix++) {
            $id = $baseId.'-'.$suffix;
        }
        $usedSectionIds[$id] = true;
        $documentSections[] = ['id' => $id, 'label' => $label];
        $documentLine = '<h2 class="markdown-heading" id="'.$id.'">'.htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</h2>';
    }
    unset($documentLine);
    $documentContent = implode("\n", $documentLines);
    $isPolicy = ($document['kind'] ?? '') === 'policy';
    $catalogPath = $isPolicy ? 'policies' : 'legal';
    $catalogLabel = $isPolicy ? 'Policies' : 'Legal documents';
    $legalSidebarItems = [];
    $activeSidebarHref = simple_site('studio', $documentPath);
    $registeredDocuments = config('legal-documents.documents', []);
    foreach ([['kind' => 'legal', 'label' => 'Legal documents'], ['kind' => 'policy', 'label' => 'Policies']] as $sidebarGroup) {
        $sidebarChildren = [];
        foreach ($registeredDocuments as $registeredPath => $registeredDocument) {
            if (($registeredDocument['kind'] ?? null) !== $sidebarGroup['kind']) {
                continue;
            }
            $sidebarChildren[] = [
                'value' => simple_site('studio', $registeredPath),
                'label' => (string) ($registeredDocument['label'] ?? $registeredPath),
            ];
        }
        if ($sidebarChildren !== []) {
            $legalSidebarItems[] = ['label' => $sidebarGroup['label'], 'children' => $sidebarChildren];
        }
    }
@endphp
<x-studio::page :title="$document['title']" :description="$document['description']">


  <style>
  .nm-legal-document { width:100%; margin:0; padding:0 0 100px; }
  .nm-legal-document .nm-hero { gap:0; padding-block:clamp(7rem,13vh,9rem) 2.5rem; }
  .nm-legal-document .nm-hero__header { gap:1rem; }
  .nm-legal-document .nm-hero__copy { gap:.65rem; }
  .studio-page-subheader:has(.nm-legal-mobile-toolbar) { background:var(--nm-paper); border-bottom:1px solid var(--nm-line); }
  .nm-legal-menu-modal.fi-modal-open { position:fixed; inset:0; z-index:1000; }
  .nm-legal-menu-modal > .fi-modal-close-overlay,.nm-legal-menu-modal > .fi-modal-window-ctn { z-index:60; }
  .nm-legal-document__layout { display:grid; grid-template-columns:minmax(190px,248px) minmax(0,1fr) minmax(160px,200px); grid-template-rows:auto auto; gap:clamp(1.25rem,2.2vw,2rem); align-items:start; }
  .nm-legal-document__sidebar,.nm-legal-document__contents { position:sticky; top:5.5rem; grid-row:2; min-width:0; display:grid; align-content:start; gap:.4rem; padding-block:.4rem; }
  .nm-legal-document__sidebar { grid-column:1; }
  .nm-legal-document__hero { grid-column:2; grid-row:1; min-width:0; }
  .nm-legal-document__article { grid-column:2; grid-row:2; min-width:0; max-width:58rem; }
  .nm-legal-document__contents { grid-column:3; }
  .nm-legal-document__sidebar { border-inline-end:1px solid var(--border-default,#d4d4d8); padding-inline-end:clamp(.75rem,1.4vw,1.25rem); }
  .nm-legal-document__contents { border-inline-start:1px solid var(--border-default,#d4d4d8); padding-inline-start:clamp(.75rem,1.4vw,1.25rem); }
  .nm-legal-document__layout:has(.nm-legal-document__sidebar [data-menu-root-toggle][aria-expanded="false"]) { grid-template-columns:42px minmax(0,1fr) minmax(160px,200px); }
  .nm-legal-document__layout:has(.nm-legal-document__contents [data-legal-rail-toggle][aria-expanded="false"]) { grid-template-columns:minmax(190px,248px) minmax(0,1fr) 42px; }
  .nm-legal-document__layout:has(.nm-legal-document__sidebar [data-menu-root-toggle][aria-expanded="false"]):has(.nm-legal-document__contents [data-legal-rail-toggle][aria-expanded="false"]) { grid-template-columns:42px minmax(0,1fr) 42px; }
  .nm-legal-document__sidebar:has([data-menu-root-toggle][aria-expanded="false"]),.nm-legal-document__contents:has([data-legal-rail-toggle][aria-expanded="false"]) { padding-inline:5px; }
  .nm-legal-document__sidebar [data-menu-root-toggle][aria-expanded="false"],.nm-legal-document__contents [data-legal-rail-toggle][aria-expanded="false"] { justify-content:center; overflow:hidden; font-size:0; }
  .nm-legal-document__rail-heading { display:flex; align-items:center; justify-content:space-between; gap:.5rem; width:100%; margin:0 0 .45rem; padding:0; border:0; background:none; color:var(--text-primary,#18181b); font:600 .82rem/1.4 var(--nm-body); text-align:start; cursor:pointer; }
  .nm-legal-document__rail-heading::after { width:7px; height:7px; flex:0 0 7px; border-inline-end:1.5px solid currentColor; border-block-end:1.5px solid currentColor; content:''; transform:rotate(45deg); transition:transform 180ms ease; }
  .nm-legal-document__rail-heading[aria-expanded="false"]::after { transform:rotate(225deg); }
  .nm-legal-document__rail-content[hidden] { display:none; }
  .nm-legal-document__contents-title { margin:0 0 .35rem; color:var(--text-secondary,#64748b); font-size:.75rem; font-weight:600; letter-spacing:.08em; text-transform:uppercase; }
  .nm-legal-document__contents a { padding:.32rem 0; color:var(--text-secondary,#64748b); font-size:.84rem; line-height:1.4; text-decoration:none; }
  .nm-legal-document__contents a:hover { color:var(--text-primary,#18181b); }
  .nm-legal-document__article .markdown-heading { margin:2.5rem 0 .85rem; color:var(--text-primary,#18181b); font:500 1.25rem/1.3 var(--nm-text-font,"Timeless Sans",ui-sans-serif,system-ui,sans-serif); letter-spacing:-.025em; text-transform:none; scroll-margin-top:7rem; }
  .nm-legal-document__article .markdown-heading:first-child { margin-top:0; }
  .nm-legal-document__article p,.nm-legal-document__article li { color:var(--text-primary,#242424); font:400 1rem/1.7 var(--nm-text-font,"Timeless Sans",ui-sans-serif,system-ui,sans-serif); letter-spacing:0; }
  .nm-legal-document__article p { margin:0 0 1rem; }
  .nm-legal-document__article ul,.nm-legal-document__article ol { display:grid; gap:.45rem; margin:0 0 1rem; padding-inline-start:1.35rem; }
  .nm-legal-document__article a { text-decoration:underline; text-underline-offset:.18em; }
  .nm-legal-document-nav a { border-radius:5px; padding:.45rem .65rem; color:var(--text-secondary,#64748b); text-decoration:none; }
  .nm-legal-document-nav a:hover { color:var(--text-primary,#18181b); background:var(--surface-muted,#f4f4f5); }
  .nm-legal-document-nav [aria-current="page"] { color:var(--text-primary,#18181b); font-weight:600; }
  .nm-legal-mobile-toolbar { width:100%; display:flex; align-items:center; justify-content:space-between; }
  .nm-legal-mobile-toolbar button { display:inline-flex; align-items:center; gap:.45rem; border:0; padding:.25rem .15rem; background:transparent; color:var(--text-primary,#18181b); font:inherit; cursor:pointer; }
  .nm-legal-mobile-menu { display:grid; gap:.25rem; padding:.75rem; }
  .nm-legal-mobile-menu a { display:block; border-radius:5px; padding:.65rem .75rem; color:var(--text-secondary,#52525b); text-decoration:none; }
  .nm-legal-mobile-menu a:hover,.nm-legal-mobile-menu [aria-current="page"] { background:var(--surface-muted,#f4f4f5); color:var(--text-accent,#3451b2); }
  .nm-legal-mobile-toc { min-width:min(20rem,calc(100vw - 2rem)); }
  @media(min-width:761px) and (max-width:1050px) {
      .nm-legal-document__layout { grid-template-columns:minmax(130px,180px) minmax(0,1fr) minmax(120px,155px); gap:1rem; }
      .nm-legal-document__layout:has(.nm-legal-document__sidebar [data-menu-root-toggle][aria-expanded="false"]) { grid-template-columns:36px minmax(0,1fr) minmax(120px,155px); }
      .nm-legal-document__layout:has(.nm-legal-document__contents [data-legal-rail-toggle][aria-expanded="false"]) { grid-template-columns:minmax(130px,180px) minmax(0,1fr) 36px; }
      .nm-legal-document__layout:has(.nm-legal-document__sidebar [data-menu-root-toggle][aria-expanded="false"]):has(.nm-legal-document__contents [data-legal-rail-toggle][aria-expanded="false"]) { grid-template-columns:36px minmax(0,1fr) 36px; }
  }
  @media(max-width:760px) {
      .nm-legal-document { padding-bottom:64px; }
      .nm-legal-document .nm-hero { padding-block:6.5rem 2rem; }
      .studio-page-subheader:has(.nm-legal-mobile-toolbar) { display:flex; position:sticky; z-index:30; top:56px; min-height:52px; padding-inline:18px; background:var(--nm-paper); border-bottom:1px solid var(--nm-line); }
      .nm-legal-document__layout { grid-template-columns:minmax(0,1fr); gap:1.5rem; }
      .nm-legal-document__layout:has(.nm-legal-document__sidebar [data-menu-root-toggle][aria-expanded="false"]),.nm-legal-document__layout:has(.nm-legal-document__contents [data-legal-rail-toggle][aria-expanded="false"]) { grid-template-columns:minmax(0,1fr); }
      .nm-legal-document__layout:has(.nm-legal-document__sidebar [data-menu-root-toggle][aria-expanded="false"]):has(.nm-legal-document__contents [data-legal-rail-toggle][aria-expanded="false"]) { grid-template-columns:minmax(0,1fr); }
      .nm-legal-document__hero { grid-column:1; grid-row:1; }
      .nm-legal-document__article { grid-column:1; grid-row:2; }
      .nm-legal-document__sidebar,.nm-legal-document__contents { display:none; }
  }
  </style>
    <x-slot name="subheader">
        <div class="nm-legal-mobile-toolbar">
            <button type="button" x-on:click="$dispatch('open-modal', { id: 'nm-legal-menu' })"><x-webkernel::icon icon="menu" set="lucide" width="16" height="16" aria-hidden="true" /> Menu</button>

            <x-webkernel-platform::dropdown placement="bottom-end" width="sm" offset="4" shift teleport>
                <x-slot name="trigger">
                    <button type="button">On this page <x-webkernel::icon icon="chevron-down" set="lucide" width="14" height="14" aria-hidden="true" /></button>
                </x-slot>
                <x-webkernel-platform::dropdown.list class="nm-legal-mobile-toc" aria-label="On this page">
                    <x-webkernel-platform::dropdown.list.item tag="a" href="#nm-legal-document-top">Return to top</x-webkernel-platform::dropdown.list.item>
                    @php $mobileContentsSections = $documentSections; @endphp
                    @foreach ($mobileContentsSections as $section)
                        <x-webkernel-platform::dropdown.list.item tag="a" :href="'#'.$section['id']">{{ $section['label'] }}</x-webkernel-platform::dropdown.list.item>
                    @endforeach
                </x-webkernel-platform::dropdown.list>
            </x-webkernel-platform::dropdown>
        </div>
    </x-slot>

    <main id="nm-legal-document-top" class="nm-page nm-legal-document">
        <div class="nm-legal-document__layout">
              <x-studio::hero class="nm-legal-document__hero">
                  <x-slot name="eyebrow"><x-text tag="eyebrow">{{ $document['eyebrow'] }}</x-text></x-slot>
                  <x-slot name="header"><x-text tag="h1-display">{{ $document['label'] }}</x-text></x-slot>
                  <x-slot name="description"><x-text tag="p-muted">{{ $document['summary'] }}</x-text></x-slot>
              </x-studio::hero>
              <article class="nm-legal-document__article">
                  @markdown($documentContent, true)
              </article>
              <nav class="nm-legal-document__sidebar" aria-label="Legal documents">
                  <x-webkernel-platform::button color="gray" outlined icon="heroicon-o-magnifying-glass" data-local-search-open="nm-local-search-modal" aria-label="Search legal documents">Search documents <kbd>⌘ K</kbd></x-webkernel-platform::button>
                  <div style="margin-top:1rem;" >
                    <x-hierarchical-menu title="Menu" :items="$legalSidebarItems" :active="$activeSidebarHref" :collapsible="false" :collapsible-children="false" />
                  </div>
              </nav>
              @php $contentsSections = $documentSections; @endphp
              <aside class="nm-legal-document__contents">
                  <button class="nm-legal-document__rail-heading" type="button" data-legal-rail-toggle aria-expanded="true" aria-controls="nm-legal-toc">On this page</button>
                  <nav id="nm-legal-toc" class="nm-legal-document__rail-content" aria-label="On this page">
                      <x-text tag="a-quiet" href="#nm-legal-document-top">Return to top</x-text>
                      @foreach ($contentsSections as $section)
                          <x-text tag="a-quiet" :href="'#'.$section['id']">{{ $section['label'] }}</x-text>
                      @endforeach
                  </nav>
              </aside>
        </div>
        <script>
          document.querySelectorAll('[data-legal-rail-toggle]').forEach((button) => {
              button.addEventListener('click', () => {
                  const expanded = button.getAttribute('aria-expanded') === 'true';
                  button.setAttribute('aria-expanded', String(!expanded));
                  const content = document.getElementById(button.getAttribute('aria-controls'));
                  if (content) content.hidden = expanded;
              });
          });
        </script>
    </main>
    {{-- Keep the dialog outside the sticky subheader: that nav creates a stacking context which can hide the slide-over panel. --}}
    <x-webkernel-platform::modal id="nm-legal-menu" class="nm-legal-menu-modal" slide-over :slide-over-position="$menuSlideOverPosition" heading="Menu" width="sm" close-button>
        <x-webkernel-platform::button color="gray" outlined icon="heroicon-o-magnifying-glass" data-local-search-open="nm-local-search-modal" x-on:click="$dispatch('close-modal', { id: 'nm-legal-menu' })">Search documents</x-webkernel-platform::button>
        <x-hierarchical-menu :items="$legalSidebarItems" :active="$activeSidebarHref" />
    </x-webkernel-platform::modal>
    <x-webkernel::local-search :documents="$searchDocuments" id="nm-local-search-modal" label="Search legal documents" trigger-label="Search documents" show_trigger="false" />
</x-studio::page>
