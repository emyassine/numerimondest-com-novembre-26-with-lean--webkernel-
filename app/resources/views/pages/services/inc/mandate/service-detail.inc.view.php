@props([
    'service' => [],
    'relatedServices' => [],
])

@php
use App\Studio\Analytics\MarketFitAnalytics;
use App\Studio\Presentation\ImagenPreloads;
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
@once
<style>
.nm-service-detail { padding-bottom: 80px; }

.nm-service-detail-intro {
  width: min(100%, 1080px);
  min-height: 64vh;
  margin: 0 auto;
  padding: 150px 0 65px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: flex-start;
}

.nm-service-detail-category,
.nm-service-detail-cta,
.nm-service-detail-close a {
  margin: 0;
  font: 400 10px/1.35 var(--nm-body);
  letter-spacing: .15em;
  text-transform: uppercase;
}

.nm-service-detail-actions .nm-service-detail-cta { margin-top: 0; }

.nm-service-detail-category { color: #77746e; }

.nm-service-detail-intro h1 {
  max-width: 850px;
  margin: 27px 0;
  font: 400 clamp(20px, 2.2vw, 32px)/1.45 var(--nm-title);
  letter-spacing: .16em;
  text-transform: uppercase;
}

.nm-service-detail-lead {
  max-width: 730px;
  margin: 0;
  font: 400 19px/1.4 var(--nm-body);
}

.nm-service-detail-price {
  margin: 24px 0 0;
  font: 400 20px/1.4 var(--nm-body);
}

.nm-service-detail-price span {
  color: #77746e;
  font: 400 10px/1.45 var(--nm-body);
  letter-spacing: .08em;
  text-transform: uppercase;
}

.nm-service-detail-cta,
.nm-service-detail-close a {
  margin-top: 32px;
  padding-bottom: 8px;
  color: var(--primary-600);
  text-decoration: none;
  border-bottom: 1px solid currentColor;
}

.nm-service-detail-image { margin: 0; }
.nm-service-detail-image img { display: block; width: 100%; height: auto; }

.nm-service-detail-sections {
  width: min(100%, 1120px);
  margin: 0 auto;
  padding: 80px 0 30px;
}

.nm-service-detail-section {
  padding: 45px 0;
  display: grid;
  grid-template-columns: 1fr 1.2fr;
  gap: 40px;
  border-bottom: 1px solid rgba(17, 17, 17, .16);
}

.nm-service-detail-section h2,
.nm-service-detail-close h2 {
  margin: 0;
  font: 400 14px/1.5 var(--nm-title);
  letter-spacing: .16em;
  text-transform: uppercase;
}

.nm-service-detail-section p,
.nm-service-detail-close p {
  margin: 0 0 16px;
  font: 400 17px/1.4 var(--nm-body);
}

.nm-service-detail-section li { margin: 0 0 16px; font: 400 17px/1.4 var(--nm-body); }

.nm-service-detail-section p:last-child { margin-bottom: 0; }
.nm-service-detail-section ul { margin: 0; padding-left: 20px; }

.nm-service-detail-close {
  width: min(100%, 1120px);
  margin: 0 auto;
  padding: 65px 0 10px;
}

.nm-service-detail-related {
  width: min(100%, 1120px);
  margin: 0 auto;
  padding: 70px 0 10px;
}

.nm-service-detail-related > h2 {
  margin: 0 0 22px;
  font: 400 12px/1.5 var(--nm-title);
  letter-spacing: .15em;
  text-transform: uppercase;
}

.nm-service-detail-close p { margin-top: 18px; color: #77746e; }

.nm-service-detail-close .nm-inquiry-request-form { display: inline-block; margin-top: 32px; }

@media (max-width: 700px) {
  .nm-service-detail { padding-bottom: 40px; }
  .nm-service-detail-intro { min-height: 58vh; padding: 125px 0 45px; }
  .nm-service-detail-category,
  .nm-service-detail-cta,
  .nm-service-detail-close a { font-size: 8px; }
  .nm-service-detail-intro h1 { margin: 22px 0; font-size: 18px; }
  .nm-service-detail-lead { font-size: 15px; }
  .nm-service-detail-price { font-size: 17px; }
  .nm-service-detail-price span { font-size: 8px; }
  .nm-service-detail-sections { padding: 45px 0 15px; }
  .nm-service-detail-section { grid-template-columns: 1fr; gap: 20px; padding: 30px 0; }
  .nm-service-detail-section h2,
  .nm-service-detail-close h2 { font-size: 12px; }
  .nm-service-detail-section p,
  .nm-service-detail-section li,
  .nm-service-detail-close p { font-size: 15px; }
  .nm-service-detail-close { padding: 40px 0 0; }
  .nm-service-detail-related { padding: 45px 0 0; }
  .nm-service-detail-related > h2 { font-size: 10px; }
}
</style>
@endonce


    <main class="nm-page nm-service-detail">
        <header class="nm-service-detail-intro">
            <x-text tag="p" class="nm-service-detail-category">{{ $service['category'] }} <span aria-hidden="true">·</span> {{ $service['status'] }}</x-text>
            <h1>{{ __t($service['name'] ?? '') }}</h1>
            <x-text tag="p" class="nm-service-detail-lead">{{ $service['introduction'] }}</x-text>
            @if (! empty($service['price_display']))
                <x-text tag="p" class="nm-service-detail-price">{{ $service['price_display'] }} <span>· final scope confirmed in writing</span></x-text>
            @endif
            <div class="nm-service-detail-actions">
                <x-studio::shortlist-button :service="$service" />
                @include('studio::pages.services.inc.inquiry.inquiry-request-form.inc', ['services' => [$service['slug']], 'class' => 'nm-service-detail-cta', 'label' => 'Request a private discussion', 'arrow' => true])
            </div>
        </header>

        @if ($imageSource !== '')
            <figure class="nm-service-detail-image bleed-page">
                <img
                    src="{{ $imageSource }}"
                    alt="{{ $service['image_alt'] ?? __t($service['name'] ?? '') }}"
                    width="{{ $imageDimensions[0] }}"
                    height="{{ $imageDimensions[1] }}"
                    fetchpriority="high"
                >
            </figure>
        @endif

        <div class="nm-service-detail-sections">
            @foreach ($service['sections'] as $section)
                <section class="nm-service-detail-section">
                    <h2>{{ $section['title'] }}</h2>
                    <div>
                        @foreach ($section['paragraphs'] ?? [] as $paragraph)
                            <x-text tag="p">{{ $paragraph }}</x-text>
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
                                <x-text tag="p">{{ $extension['description'] }}</x-text>
                            @endif
                            <x-text tag="p">+ {{ $extension['price_display'] }}</x-text>
                            <x-studio::shortlist-button :service="$extension" :compact="true" />
                        </x-webkernel-platform::card>
                    @endforeach
                </div>
            </x-webkernel-platform::section>
        @endif

        @if ($relatedServices !== [])
            <section class="nm-service-detail-related" aria-labelledby="nm-service-related-title">
                <h2 id="nm-service-related-title">Services that work alongside this offer</h2>
                @include('studio::pages.services.inc.catalogue.marketplace-list.inc', [
                    'services' => $relatedServices,
                    'id' => 'related-'.$service['slug'],
                    'label' => 'Related services for '.__t($service['name'] ?? ''),
                ])
            </section>
        @endif

        <section class="nm-service-detail-close">
            <h2>A considered next step</h2>
            <x-text tag="p">Yassine, Numerimondes’ founder, and the account manager personally review each request. They will contact you to understand your priorities and identify the right next step.</x-text>
            @include('studio::pages.services.inc.inquiry.inquiry-request-form.inc', ['services' => [$service['slug']], 'class' => 'nm-service-detail-cta', 'label' => 'Request a private discussion', 'arrow' => true])
        </section>
    </main>
</x-studio::page>
