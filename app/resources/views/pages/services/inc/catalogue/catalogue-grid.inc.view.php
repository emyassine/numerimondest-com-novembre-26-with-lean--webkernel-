@props([
    'services',
    'practiceMap',
    'servicesByPractice',
])

@if ($services !== [])
    @foreach ($practiceMap as $practiceSlug => $practiceName)
        @if (! empty($servicesByPractice[$practiceSlug]))
            @php
                $practiceServices = $servicesByPractice[$practiceSlug];
                $marketplaceId = 'marketplace-'.$practiceSlug;
                $marketplaceLabel = 'Services in '.$practiceName;
            @endphp
            <section class="nm-marketplace-practice-group" data-practice="{{ $practiceSlug }}" aria-labelledby="nm-marketplace-practice-{{ $practiceSlug }}">
                <header class="nm-marketplace-practice-heading">
                    <x-text tag="h2" id="nm-marketplace-practice-{{ $practiceSlug }}">{{ $practiceName }}</x-text>
                    <span data-practice-count>{{ count($servicesByPractice[$practiceSlug]) }} {{ count($servicesByPractice[$practiceSlug]) === 1 ? 'offer' : 'offers' }}</span>
                </header>
                @include('studio::pages.services.inc.catalogue.marketplace-list.inc', ['services' => $practiceServices, 'id' => $marketplaceId, 'label' => $marketplaceLabel])
            </section>
        @endif
    @endforeach
@endif
