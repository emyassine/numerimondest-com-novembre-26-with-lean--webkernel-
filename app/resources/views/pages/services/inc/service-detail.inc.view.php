<?php
use App\Studio\Analytics\MarketFitAnalytics;
use App\Studio\Presentation\ImagenPreloads;
?>
@props([
    'service' => [],
    'relatedServices' => [],
])

@php
    MarketFitAnalytics::recordEvent('detail_open');
    $imageSource = $service['image'] ?? '';
    if (is_string($imageSource) && $imageSource !== '') {
        ImagenPreloads::register($imageSource);
    }
    $imagePath = base_path('app/resources/views/pages/'.($service['image_source'] ?? ''));
    $imageDimensions = is_file($imagePath) ? @getimagesize($imagePath) : false;
    $imageDimensions = $imageDimensions ?: [1200, 800];
@endphp

<x-studio::page
    :title="__t($service['name'] ?? '').' — Numerimondes'"
    :description="$service['summary'] ?? $service['description'] ?? $service['introduction'] ?? ''"
>
    <main class="nm-page nm-service-detail">
        <header class="nm-service-detail-intro">
            <p class="nm-service-detail-category">{{ $service['category'] }} <span aria-hidden="true">·</span> {{ $service['status'] }}</p>
            <h1>{{ __t($service['name'] ?? '') }}</h1>
            <p class="nm-service-detail-lead">{{ $service['introduction'] }}</p>
            @if (! empty($service['price_display']))
                <p class="nm-service-detail-price">{{ $service['price_display'] }} <span>· final scope confirmed in writing</span></p>
            @endif
            <div class="nm-service-detail-actions">
                <x-studio::shortlist-button :service="$service" />
                <x-studio::service-inquiry-launch :services="[$service['slug']]" class="nm-service-detail-cta">
                    Request a private discussion <x-webkernel::icon icon="arrow-up-right" set="lucide" width="14" height="14" class="nm-icon-arrow" aria-hidden="true" />
                </x-studio::service-inquiry-launch>
            </div>
        </header>

        <figure class="nm-service-detail-image bleed-page">
            <img
                src="{{ $imageSource }}"
                alt="{{ $service['image_alt'] ?? __t($service['name'] ?? '') }}"
                width="{{ $imageDimensions[0] }}"
                height="{{ $imageDimensions[1] }}"
                fetchpriority="high"
            >
        </figure>

        <div class="nm-service-detail-sections">
            @foreach ($service['sections'] as $section)
                <section class="nm-service-detail-section">
                    <h2>{{ $section['title'] }}</h2>
                    <div>
                        @foreach ($section['paragraphs'] ?? [] as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                        @if (! empty($section['items']))
                            <ul>
                                @foreach ($section['items'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>

        @if (! empty($service['extensions']))
            <x-webkernel-platform::section :heading="'Configurable · '.count($service['extensions']).' extensions available'" style="margin-top:2rem">
                <div style="display:grid;gap:1rem">
                    @foreach ($service['extensions'] as $extension)
                        <x-webkernel-platform::card compact>
                            <h3>{{ __t($extension['name'] ?? []) }}</h3>
                            @if (! empty($extension['description']))
                                <p>{{ $extension['description'] }}</p>
                            @endif
                            <p>+ {{ $extension['price_display'] }}</p>
                            <x-studio::shortlist-button :service="$extension" :compact="true" />
                        </x-webkernel-platform::card>
                    @endforeach
                </div>
            </x-webkernel-platform::section>
        @endif

        @if ($relatedServices !== [])
            <section class="nm-service-detail-related" aria-labelledby="nm-service-related-title">
                <h2 id="nm-service-related-title">Services that work alongside this offer</h2>
                @include('studio::pages.services.inc.marketplace-list.inc', [
                    'services' => $relatedServices,
                    'id' => 'related-'.$service['slug'],
                    'label' => 'Related services for '.__t($service['name'] ?? ''),
                ])
            </section>
        @endif

        <section class="nm-service-detail-close">
            <h2>A considered next step</h2>
            <p>Yassine, Numerimondes’ founder, and the account manager personally review each request. They will contact you to understand your priorities and identify the right next step.</p>
            <x-studio::service-inquiry-launch :services="[$service['slug']]" class="nm-service-detail-cta">Request a private discussion <x-webkernel::icon icon="arrow-up-right" set="lucide" width="14" height="14" class="nm-icon-arrow" aria-hidden="true" /></x-studio::service-inquiry-launch>
        </section>
    </main>
</x-studio::page>
