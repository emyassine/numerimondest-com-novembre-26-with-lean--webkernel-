@php
use App\Studio\Presentation\ServicesPageData;

$pageData = ServicesPageData::build($_GET, $_COOKIE);
@endphp

<x-studio::page
    title="Services — Numerimondes"
    description="Digital assets, systems and teams, built to compound. Fixed-scope, partner-led mandates from Numerimondes."
>
    <main class="nm-page nm-services-marketplace">
        @include('studio::pages.services.inc.content.introduction.inc', [
            'mandate_count' => $pageData['mandateCount'],
        ])

        @include('studio::pages.services.inc.personalization.personalization-selector.inc', $pageData['selector'])
        <dialog id="nm-welcome-dialog" data-storage-key="nm_visited" aria-labelledby="nm-welcome-heading">
            <h2 id="nm-welcome-heading">Find the right support</h2>
            <p>Explore services or get recommendations for your business.</p>
            <button type="button" data-intent="revenue">Grow revenue</button>
            <button type="button" data-intent="systems">Improve systems</button>
            <button type="button" data-nm-welcome-dismiss>Continue to services</button>
        </dialog>
    </main>
</x-studio::page>
