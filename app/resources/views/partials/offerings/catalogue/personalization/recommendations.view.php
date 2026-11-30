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

<h3 class="nm-fit__result-title">Mandates for your brief</h3>
<p class="nm-fit__result-note" data-nm-result-note></p>
<div class="nm-marketplace-layout" id="nm-services-catalogue" hidden>
    <section class="nm-marketplace-main" aria-label="Recommended mandates">
        @include('studio::partials.offerings.catalogue.filters', ['practiceMap' => $practiceMap, 'engagementMap' => $engagementMap, 'searchQuery' => $searchQuery, 'selectedPractice' => $selectedPractice, 'selectedEngagement' => $selectedEngagement, 'ownerOnly' => $ownerOnly])
        <p class="nm-marketplace-results" id="services-results" role="status" aria-live="polite"></p>
        @include('studio::partials.offerings.catalogue.catalogue-grid', ['services' => $services, 'practiceMap' => $practiceMap, 'servicesByPractice' => $servicesByPractice])
        <div class="nm-marketplace-empty" id="services-empty" hidden>
            <h2>No matching mandate was found.</h2>
            <p>Adjust the filters or add more details to your answers.</p>
        </div>
    </section>
</div>
<x-webkernel-platform::button type="button" color="gray" outlined size="sm" data-nm-reset-result>Start over</x-webkernel-platform::button>
