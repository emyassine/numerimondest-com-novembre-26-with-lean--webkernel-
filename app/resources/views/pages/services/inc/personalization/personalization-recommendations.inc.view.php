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

<h3 class="nm-fit__result-title">Mandates for your brief</h3>
<p class="nm-fit__result-note" data-nm-result-note></p>
<div class="nm-marketplace-layout" id="nm-services-catalogue" hidden>
    <section class="nm-marketplace-main" aria-label="Recommended mandates">
        @include('studio::pages.services.inc.catalogue.filters.inc', ['practiceMap' => $practiceMap, 'engagementMap' => $engagementMap, 'searchQuery' => $searchQuery, 'selectedPractice' => $selectedPractice, 'selectedEngagement' => $selectedEngagement, 'ownerOnly' => $ownerOnly])
        <p class="nm-marketplace-results" id="services-results" role="status" aria-live="polite"></p>
        @include('studio::pages.services.inc.catalogue.catalogue-grid.inc', ['services' => $services, 'practiceMap' => $practiceMap, 'servicesByPractice' => $servicesByPractice])
        <div class="nm-marketplace-empty" id="services-empty" hidden>
            <h2>No matching mandate was found.</h2>
            <p>Adjust the filters or add more details to your answers.</p>
        </div>
    </section>
</div>
<x-webkernel-platform::button type="button" color="gray" outlined size="sm" data-nm-reset-result>Start over</x-webkernel-platform::button>
