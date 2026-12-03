@props([
    'title',
    'description',
    'heading',
    'summary',
    'groups' => [],
])

@once
<style>
.nm-legal-pages { max-width:1120px; margin-inline:auto; padding:0 28px 100px; }
.nm-legal-pages .nm-hero { gap:0; padding-block:clamp(7rem,13vh,9rem) 3rem; }
.nm-legal-pages .nm-hero__copy { gap:.75rem; }
.nm-legal-pages__groups { display:grid; gap:clamp(2.5rem,5vw,4rem); }
.nm-legal-pages__group { display:grid; gap:1rem; }
.nm-legal-pages__group-heading { display:grid; gap:.45rem; }
.nm-legal-pages__group-heading p { margin:0; }
.nm-legal-pages__cards { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
.nm-legal-pages__cards .nm-card-item { min-width:0; border:1px solid var(--border-default,#e4e4e7); border-radius:8px; background:var(--surface-panel,#fff); }
.nm-legal-pages__cards .nm-card-item:hover { border-color:color-mix(in srgb,var(--border-default,#e4e4e7) 65%,var(--text-primary,#18181b) 35%); }
@media(max-width:760px) {
    .nm-legal-pages { padding:0 20px 64px; }
    .nm-legal-pages .nm-hero { padding-block:6.5rem 2rem; }
    .nm-legal-pages__cards { grid-template-columns:minmax(0,1fr); }
}
</style>
@endonce

<x-studio::page :title="$title" :description="$description">
    <main class="nm-page nm-legal-pages">
        <x-studio::hero>
            <x-slot name="eyebrow"><x-text tag="eyebrow">Numerimondes</x-text></x-slot>
            <x-slot name="header"><x-text tag="h1-display">{{ $heading }}</x-text></x-slot>
            <x-slot name="description"><x-text tag="p-muted">{{ $summary }}</x-text></x-slot>
        </x-studio::hero>

        @php $pageGroups = $groups; @endphp
        <div class="nm-legal-pages__groups">
            @foreach ($pageGroups as $group)
                @php $groupDocuments = $group['documents'] ?? []; @endphp
                <section class="nm-legal-pages__group" aria-labelledby="{{ $group['id'] }}">
                    <header class="nm-legal-pages__group-heading">
                        <x-text tag="h2-section" :id="$group['id']">{{ $group['heading'] }}</x-text>
                        @if (! empty($group['description']))
                            <x-text tag="p-muted">{{ $group['description'] }}</x-text>
                        @endif
                    </header>
                    <div class="nm-legal-pages__cards">
                        @foreach ($groupDocuments as $document)
                            <x-studio::card-item
                                :href="simple_site('studio', $document['path'])"
                                :icon="$document['icon']"
                                :title="$document['title']"
                                :description="$document['description']"
                                icon-color="gray"
                            />
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    </main>
</x-studio::page>
