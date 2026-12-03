@php
	use App\Studio\Presentation\ServicesPageData;
	$pageData = ServicesPageData::build($_GET, $_COOKIE);
@endphp

<x-studio::page
    title="Services — Numerimondes"
    description="Digital assets, systems and teams, built to compound. Fixed-scope, partner-led mandates from Numerimondes.">
    <main class="nm-page nm-services-marketplace">

        <style>
        .nm-services-marketplace .nm-services-hero {
	min-height:53vh; padding:clamp(10rem,22vh,13rem) 0 4rem; align-content:center;
        }
        .nm-services-kicker { margin:0; color:#77746e; font:400 10px/1.35 var(--nm-title); letter-spacing:.15em; text-transform:uppercase; }
        .nm-services-intro { max-width:38rem; margin:0; font:400 16px/1.5 var(--nm-body); }
        .nm-services-hero__illustration { width:100%; aspect-ratio:2.2; max-height:540px; background:var(--surface-muted,#e9e9e7); }
        .nm-services-hero__illustration .nm-imagen__image { object-position:center 48%; }
        @media (max-width:700px) {
          .nm-services-marketplace .nm-services-hero { min-height:36vh; padding:7rem 0 2rem; }
          .nm-services-kicker { font-size:8px; }
          .nm-services-intro { font-size:15px; }
          .nm-services-hero__illustration { aspect-ratio:1.25; max-height:none; }
        }
        </style>
        <x-hero class="nm-services-hero">
            <x-slot name="eyebrow"><x-text tag="eyebrow" class="nm-services-kicker">Numerimondes Practice · Commissioned work · {{ $pageData['mandateCount'] }} mandates</x-text></x-slot>
            <x-slot name="header"><x-text tag="h1">Find the right mandate for your next move.</x-text></x-slot>
            <x-slot name="description"><x-text tag="lead" class="nm-services-intro">Commissioned outcomes, scoped with clarity. Select individual deliverables, operational sprints, or retained desks—every engagement is led directly by Numerimondes partners under a single written brief.</x-text></x-slot>
            <x-slot name="actions">
                <x-webkernel-platform::button tag="a" :href="simple_site('studio', 'contact')" color="primary">Discuss a mandate <x-webkernel::icon icon="arrow-right" set="lucide" width="14" height="14" aria-hidden="true" /></x-webkernel-platform::button>
                <x-webkernel-platform::button tag="a" :href="simple_site('studio', 'projects')" color="gray" outlined>View projects <x-webkernel::icon icon="arrow-right" set="lucide" width="14" height="14" aria-hidden="true" /></x-webkernel-platform::button>
            </x-slot>
            <x-studio::imagen :images="[['src' => 'services/img/business-journey-workshop.jpg', 'alt' => 'A team mapping a business journey in a workshop', 'width' => 1200, 'height' => 800]]" storage-key="services-hero-illustration" :priority="true" class="nm-services-hero__illustration" />
        </x-hero>

        @include('studio::pages.services.inc.personalization.personalization-selector.inc', $pageData['selector'])

        <div hidden data-nm-text-prototype><x-text tag="p"></x-text></div>
    </main>
</x-studio::page>
