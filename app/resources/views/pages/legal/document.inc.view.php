@props(['document' => [], 'documentContent' => '', 'documentPath' => '', 'documentNavigation' => []])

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
@endphp

<style>
.nm-legal-document { width:100%; margin:0; padding:0 0 100px; }
.nm-legal-document .nm-hero { gap:0; padding-block:clamp(7rem,13vh,9rem) 2.5rem; }
.nm-legal-document .nm-hero__header { gap:1rem; }
.nm-legal-document .nm-hero__copy { gap:.65rem; }
.studio-page-subheader:has(.nm-legal-mobile-toolbar) { display:none; }
.nm-legal-mobile-toolbar { display:none; }
.nm-legal-document__layout { display:grid; grid-template-columns:minmax(170px,210px) minmax(0,1fr) minmax(145px,180px); gap:clamp(1.5rem,3vw,3rem); align-items:start; }
.nm-legal-document__sidebar,.nm-legal-document__contents { position:sticky; top:7rem; display:grid; align-content:start; gap:.4rem; padding-block:.4rem; }
.nm-legal-document__sidebar-title { margin:0 0 .3rem; color:var(--text-primary,#18181b); font-size:.83rem; font-weight:600; }
.nm-legal-document__sidebar a { padding:.32rem 0; color:var(--text-secondary,#64748b); font-size:.88rem; line-height:1.4; text-decoration:none; }
.nm-legal-document__sidebar a:hover,.nm-legal-document__sidebar [aria-current="page"] { color:var(--text-accent,#3451b2); }
.nm-legal-document__sidebar-divider { height:1px; margin:.8rem 0; border:0; background:var(--border-default,#e4e4e7); }
.nm-legal-document__contents-title { margin:0 0 .35rem; color:var(--text-secondary,#64748b); font-size:.75rem; font-weight:600; letter-spacing:.08em; text-transform:uppercase; }
.nm-legal-document__contents a { padding:.32rem 0; color:var(--text-secondary,#64748b); font-size:.84rem; line-height:1.4; text-decoration:none; }
.nm-legal-document__contents a:hover { color:var(--text-primary,#18181b); }
.nm-legal-document__article { min-width:0; max-width:58rem; }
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
    .nm-legal-document__layout { grid-template-columns:minmax(150px,190px) minmax(0,1fr); }
    .nm-legal-document__contents { grid-column:2; position:static; display:flex; flex-wrap:wrap; gap:.25rem .9rem; padding-top:1rem; border-top:1px solid var(--border-default,#e4e4e7); }
    .nm-legal-document__contents-title { flex-basis:100%; }
}
@media(max-width:760px) {
    .nm-legal-document { padding-bottom:64px; }
    .nm-legal-document .nm-hero { padding-block:6.5rem 2rem; }
    .studio-page-subheader:has(.nm-legal-mobile-toolbar) { display:flex; position:sticky; z-index:30; top:0; min-height:52px; margin-top:0; padding-inline:18px; background:var(--surface-panel,#fff); }
    .nm-legal-document__layout { grid-template-columns:minmax(0,1fr); gap:1.5rem; }
    .nm-legal-document__sidebar,.nm-legal-document__contents { display:none; }
}
</style>

<x-studio::page :title="$document['title']" :description="$document['description']">
    <x-slot name="subheader">
        <div class="nm-legal-mobile-toolbar">
            <x-webkernel-platform::modal id="nm-legal-menu" slide-over :slide-over-position="$menuSlideOverPosition" heading="Menu" width="sm" close-button>
                <x-slot name="trigger">
                    <button type="button"><x-webkernel::icon icon="menu" set="lucide" width="16" height="16" aria-hidden="true" /> Menu</button>
                </x-slot>
                <nav class="nm-legal-mobile-menu" aria-label="Legal document menu">
                    <a href="{{ simple_site('studio', $catalogPath) }}">{{ $catalogLabel }}</a>
                    @php $mobileDocumentItems = $documentNavigation; @endphp
                    @foreach ($mobileDocumentItems as $navigationDocument)
                        <a href="{{ simple_site('studio', $navigationDocument['path']) }}" @if ($navigationDocument['path'] === $documentPath) aria-current="page" @endif>{{ $navigationDocument['label'] }}</a>
                    @endforeach
                </nav>
            </x-webkernel-platform::modal>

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
        <x-studio::hero>
            <x-slot name="eyebrow"><x-text tag="eyebrow">{{ $document['eyebrow'] }}</x-text></x-slot>
            <x-slot name="header"><x-text tag="h1-display">{{ $document['label'] }}</x-text></x-slot>
            <x-slot name="description"><x-text tag="p-muted">{{ $document['summary'] }}</x-text></x-slot>
        </x-studio::hero>

        <div class="nm-legal-document__layout">
            @php $sidebarDocumentItems = $documentNavigation; @endphp
            <nav class="nm-legal-document__sidebar" aria-label="Legal documents">
                <x-text tag="p-small" class="nm-legal-document__sidebar-title">{{ $catalogLabel }}</x-text>
                <a href="{{ simple_site('studio', $catalogPath) }}">All {{ strtolower($catalogLabel) }}</a>
                @foreach ($sidebarDocumentItems as $navigationDocument)
                    <a href="{{ simple_site('studio', $navigationDocument['path']) }}" @if ($navigationDocument['path'] === $documentPath) aria-current="page" @endif>{{ $navigationDocument['label'] }}</a>
                @endforeach
            </nav>
            <article class="nm-legal-document__article">
                @markdown($documentContent, true)
            </article>
            @php $contentsSections = $documentSections; @endphp
            <nav class="nm-legal-document__contents" aria-label="On this page">
                <x-text tag="p-small" class="nm-legal-document__contents-title">On this page</x-text>
                @foreach ($contentsSections as $section)
                    <x-text tag="a-quiet" :href="'#'.$section['id']">{{ $section['label'] }}</x-text>
                @endforeach
            </nav>
        </div>
    </main>
</x-studio::page>
