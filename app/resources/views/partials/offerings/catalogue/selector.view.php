@props([
    'industries' => [],
    'business_needs' => [],
])

@php
    $featuredIndustrySlugs = [
        'retail', 'private-equity', 'advanced-manufacturing-services', 'technology', 'oil-gas',
        'healthcare-life-sciences', 'chemicals', 'consumer-products', 'mining', 'financial-services',
    ];
    $featuredIndustries = [];
    foreach ($featuredIndustrySlugs as $slug) {
        if (isset($industries[$slug])) {
            $featuredIndustries[$slug] = $industries[$slug];
        }
    }
    $otherIndustries = array_diff_key($industries, $featuredIndustries);
    $featuredNeeds = array_slice($business_needs, 0, 10, true);
    $otherNeeds = array_slice($business_needs, 10, null, true);
    $industryGrid = (new \Webkernel\Platform\Support\View\ComponentAttributeBag())->grid([
        'default' => 1,
        'sm' => 2,
        'lg' => 3,
    ])->class('nm-fit-grid');
    $expandedGrid = (new \Webkernel\Platform\Support\View\ComponentAttributeBag())->grid([
        'default' => 1,
        'sm' => 2,
        'lg' => 3,
    ])->class('nm-fit-expanded-grid');
@endphp

<style>
.nm-fit-selector-section { margin-bottom:2rem; }
.nm-fit-fieldset { margin:0 0 1.5rem; padding:0; border:0; }
.nm-fit-fieldset:last-of-type { margin-bottom:1.25rem; }
.nm-fit-legend { margin:0 0 1rem; font:500 1rem/1.4 var(--nm-body); }
.nm-fit-legend span,.nm-fit-optional { color:var(--text-secondary,#64748b); }
.nm-fit-grid,.nm-fit-expanded-grid { display:grid; gap:.75rem; }
.nm-fit-expanded-grid { margin-top:.75rem; }
.nm-fit-option { display:flex; align-items:center; gap:.75rem; min-height:48px; padding:.7rem .8rem; border:1px solid var(--border-default,#cbd5e1); border-radius:var(--radius-md,.375rem); background:var(--surface-panel,#fff); cursor:pointer; }
.nm-fit-more { margin-top:.75rem; }
.nm-fit-more summary,.nm-fit-journey summary { cursor:pointer; }
.nm-fit-journey { margin:0 0 1.25rem; }
.nm-fit-journey-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:.75rem; margin-top:1rem; }
.nm-fit-actions { display:flex; align-items:center; gap:.75rem; flex-wrap:wrap; }
.nm-fit-result { margin-top:1.25rem; padding-top:1rem; border-top:1px solid var(--border-default,#cbd5e1); }
.nm-fit-result p { margin:0 0 .75rem; }
.nm-fit-result h3 { margin:0 0 .75rem; }
.nm-fit-result ul { margin:0; padding-left:1.25rem; }
.nm-fit-result > p:last-child { margin:.75rem 0 0; }
</style>

<x-webkernel-platform::section heading="Answer two questions and put our thinking to work on your challenges." class="nm-fit-selector-section">
    <form id="nm-service-fit-selector" action="/services/recommendations" method="post">
        @csrf
        <fieldset class="nm-fit-fieldset">
            <legend class="nm-fit-legend">1. What is your industry? <span class="nm-fit-optional">Question 1 of 2</span></legend>
            <div {{ $industryGrid }}>
                @foreach ($featuredIndustries as $slug => $label)
                    <label for="service-industry-{{ $slug }}" class="nm-fit-option">
                        <x-webkernel-platform::input.radio id="service-industry-{{ $slug }}" name="industry" :value="$slug"></x-webkernel-platform::input.radio>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @if ($otherIndustries !== [])
                <details class="nm-fit-more">
                    <summary>View all industries</summary>
                    <div {{ $expandedGrid }}>
                        @foreach ($otherIndustries as $slug => $label)
                            <label for="service-industry-{{ $slug }}" class="nm-fit-option">
                            <x-webkernel-platform::input.radio id="service-industry-{{ $slug }}" name="industry" :value="$slug"></x-webkernel-platform::input.radio>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </details>
            @endif
        </fieldset>

        <fieldset class="nm-fit-fieldset">
            <legend class="nm-fit-legend">2. What is your business need? <span class="nm-fit-optional">Question 2 of 2</span></legend>
            <div {{ $industryGrid }}>
                @foreach ($featuredNeeds as $slug => $label)
                    <label for="service-need-{{ $slug }}" class="nm-fit-option">
                        <x-webkernel-platform::input.radio id="service-need-{{ $slug }}" name="business_need" :value="$slug"></x-webkernel-platform::input.radio>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @if ($otherNeeds !== [])
                <details class="nm-fit-more">
                    <summary>View all business needs</summary>
                    <div {{ $expandedGrid }}>
                        @foreach ($otherNeeds as $slug => $label)
                            <label for="service-need-{{ $slug }}" class="nm-fit-option">
                                <x-webkernel-platform::input.radio id="service-need-{{ $slug }}" name="business_need" :value="$slug"></x-webkernel-platform::input.radio>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </details>
            @endif
        </fieldset>

        <details class="nm-fit-journey">
            <summary>Where are you in your business journey? <span class="nm-fit-optional">Optional</span></summary>
            <div class="nm-fit-journey-grid">
                <label>Full-time team size<select name="team_size"><option value="">Any</option><option value="solo">Solo</option><option value="2-10">2–10</option><option value="11-50">11–50</option><option value="51+">51+</option></select></label>
                <label>Annual revenue<select name="annual_revenue"><option value="">Prefer not to say</option><option value="under-1m">Under 1M MAD</option><option value="1m-10m">1–10M MAD</option><option value="10m-50m">10–50M MAD</option><option value="50m+">50M+ MAD</option></select></label>
                <label>Net profit margin<select name="profit_margin"><option value="">Prefer not to say</option><option value="negative">Below 0%</option><option value="0-10">0–10%</option><option value="11-25">11–25%</option><option value="26+">26%+</option></select></label>
                <label>Ownership<select name="ownership"><option value="">Any</option><option value="solo">Solo owner</option><option value="partners">With partners</option></select></label>
                <label>When did you discover Numerimondes?<select name="discovery"><option value="">Prefer not to say</option><option value="recent">Recently</option><option value="months">A few months ago</option><option value="year+">Over a year ago</option></select></label>
            </div>
        </details>

        <div class="nm-fit-actions">
            <x-webkernel-platform::button type="submit" color="primary">See recommendations</x-webkernel-platform::button>
            <x-webkernel-platform::button type="button" color="gray" outlined data-reset-fit hidden>Reset</x-webkernel-platform::button>
        </div>
    </form>

    <div id="nm-service-fit-result" role="status" aria-live="polite" hidden class="nm-fit-result">
        <p id="nm-service-fit-summary"></p>
        <h3>Recommended for you</h3>
        <ul id="nm-service-fit-recommendations"></ul>
        <p>Explore all offerings below. Select an industry or business need to refine your recommendations.</p>
    </div>
</x-webkernel-platform::section>
