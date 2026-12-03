@php
	use App\Studio\Presentation\ServicesPageData;
	$pageData = ServicesPageData::build($_GET, $_COOKIE);
@endphp

<x-studio::page
    title="Services — Numerimondes"
    description="Digital assets, systems and teams, built to compound. Fixed-scope, partner-led mandates from Numerimondes.">
    <main class="nm-page nm-services-marketplace">

      @include('studio::pages.services.inc.content.introduction.inc', [
            'mandate_count' => $pageData['mandateCount'],
        ])

        @include('studio::pages.services.inc.personalization.personalization-selector.inc', $pageData['selector'])

        <div hidden data-nm-text-prototype><x-text tag="p"></x-text></div>
    </main>
</x-studio::page>
