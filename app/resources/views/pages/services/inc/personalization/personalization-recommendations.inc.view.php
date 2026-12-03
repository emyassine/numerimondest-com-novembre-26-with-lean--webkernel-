@props([
    'practiceMap',
    'engagementMap',
    'searchQuery',
    'selectedPractice',
    'selectedEngagement',
    'ownerOnly',
    'services',
    'servicesByPractice',
])

<style>
.nm-fit__result-note { margin: 0 0 1.25rem; color: var(--nm-fit-muted); font-size: .9rem; line-height: 1.5; }
.nm-page .nm-fit__result-title { margin: 1.25rem 0 .65rem; font: 500 1.1rem/1.35 var(--nm-body); letter-spacing: 0; text-transform: none; }
.nm-fit__result > p:last-child { margin: .75rem 0 0; }
</style>

<x-text tag="h3" class="nm-fit__result-title">Mandates for your brief</x-text>
<x-text tag="p" class="nm-fit__result-note" data-nm-result-note></x-text>
<div class="nm-marketplace-layout" id="nm-services-catalogue" hidden>
    <section class="nm-marketplace-main" aria-label="Recommended mandates">
        @include('studio::pages.services.inc.catalogue.filters.inc', ['practiceMap' => $practiceMap, 'engagementMap' => $engagementMap, 'searchQuery' => $searchQuery, 'selectedPractice' => $selectedPractice, 'selectedEngagement' => $selectedEngagement, 'ownerOnly' => $ownerOnly])
        <x-text tag="p" class="nm-marketplace-results" id="services-results" role="status" aria-live="polite"></x-text>
        <div id="nm-marketplace-practices" data-nm-marketplace-groups data-shortlist-action="{{ simple_site('studio', 'shortlist/toggle') }}"></div>
        <div class="nm-marketplace-empty" id="services-empty" hidden>
            <x-text tag="h2">No matching mandate was found.</x-text>
            <x-text tag="p">Adjust the filters or add more details to your answers.</x-text>
        </div>
    </section>
</div>
@php
    $browserOfferings = [];
    foreach ($services as $service) {
        $browserOffering = array_intersect_key($service, array_flip([
            'id', 'name', 'category', 'summary', 'description', 'format', 'status', 'href', 'price_mad', 'price_display',
            'image', 'image_alt', 'image_width', 'image_height', 'industries', 'business_needs', 'practice', 'practice_name', 'engagement',
        ]));
        $browserOffering['extensions'] = array_map(
            static fn (array $extension): array => array_intersect_key($extension, array_flip(['id', 'name', 'description', 'price_display'])),
            array_filter($service['extensions'] ?? [], 'is_array'),
        );
        $browserOfferings[] = $browserOffering;
    }
@endphp
<script type="application/json" id="nm-services-offerings">{!! json_encode($browserOfferings, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) !!}</script>
<x-webkernel-platform::button type="button" color="gray" outlined size="sm" data-nm-reset-result>Start over</x-webkernel-platform::button>
