@props(['service' => [], 'card_class' => ''])
@php
    use Webkernel\Utilities\Str;
    $card_classes = implode(' ', array_filter(['nm-marketplace-card', $service['class'] ?? '', $card_class]));
    $engagement_slug = Str::slug($service['engagement'] ?? 'Project');
    $description = __t($service['summary'] ?? $service['description'] ?? []);
    $is_priced = ! empty($service['price_display']) ? 'true' : 'false';
    $search_text = mb_strtolower(implode(' ', array_filter([
        __t($service['name'] ?? []), $service['category'] ?? '', $description,
        $service['format'] ?? '', $service['price_display'] ?? '',
    ])));
    $industries = implode(',', $service['industries'] ?? []);
    $business_needs = implode(',', $service['business_needs'] ?? []);
    $dialogId = 'offering-details-'.$service['id'];
@endphp

@once
<style>
.nm-marketplace-card.is-removing { opacity:0; transform:translateY(5px); }
.nm-marketplace-card:hover { transform:translateY(-2px); }
.nm-marketplace-card-link:hover .nm-marketplace-card-image { transform:scale(1.018); }
.nm-marketplace-card-modal-content > a:hover { text-decoration:underline; text-underline-offset:.2em; }
.nm-marketplace-card { min-width:0; overflow:hidden; border:1px solid var(--border-default,var(--nm-line)); border-radius:var(--radius-md,.375rem); background:var(--surface-panel,#fff); transition:opacity .2s ease,transform .2s ease; }
.nm-marketplace-card-link { position:relative; height:100%; display:flex; flex-direction:column; color:var(--nm-ink); text-decoration:none; }
.nm-marketplace-card-image-wrap { position:relative; min-height:125px; aspect-ratio:2.15; overflow:hidden; background:linear-gradient(135deg,#e2e8f0,#f8fafc); }
.nm-marketplace-card-image { display:block; width:100%; height:100%; object-fit:cover; transition:transform .55s ease; }
.nm-marketplace-card-image-wrap > span { position:absolute; left:16px; bottom:14px; z-index:1; }
.nm-marketplace-card-content { padding:20px; display:flex; flex:1; flex-direction:column; gap:12px; }
.nm-marketplace-card-heading { margin:0; font:400 var(--nm-text-leading)/1.25 var(--nm-title); letter-spacing:.01em; }
.nm-marketplace-card-scope { flex:1; margin:0 0 8px; color:var(--text-secondary,#475569); font:400 var(--nm-text-size)/1.5 var(--nm-body); }
.nm-marketplace-card-footer { display:grid; gap:12px; padding:0 20px 20px; }
.nm-marketplace-card-status { margin:0; color:#065f46; font:400 13px/1.4 var(--nm-body); }
.nm-marketplace-card-actions { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.nm-marketplace-card-modal-format { margin:0; color:var(--text-secondary,#77746e); font:400 11px/1.5 var(--nm-body); letter-spacing:.08em; text-transform:uppercase; }
.nm-marketplace-card-modal-price { margin:0; font:400 14px/1.4 var(--nm-body); }
.nm-marketplace-card-modal-content { display:grid; gap:16px; }
.nm-marketplace-card-modal-description { margin:0; font:400 16px/1.5 var(--nm-body); }
.nm-marketplace-card-price { margin:0; padding-top:13px; border-top:1px solid var(--border-subtle,#e2e8f0); font:600 14px/1.4 var(--nm-body); }
.nm-marketplace-card-badge { display:inline-flex; align-items:center; padding:5px 9px; border:1px solid var(--border-subtle,#e2e8f0); border-radius:999px; color:var(--text-primary,var(--nm-ink)); background:var(--surface-panel,#fff); font:500 10px/1.3 var(--nm-body); }
.nm-marketplace-card-action { display:inline-flex; min-height:36px; align-items:center; justify-content:center; padding:7px 10px; border:1px solid var(--border-default,#cbd5e1); border-radius:var(--radius-md,.375rem); color:var(--text-primary,var(--nm-ink)); background:var(--surface-panel,#fff); font:500 10px/1.3 var(--nm-body); text-decoration:none; cursor:pointer; }
.nm-marketplace-card-action--primary { color:#fff; border-color:var(--primary-600,#2563eb); background:var(--primary-600,#2563eb); }
.nm-offering-extension { display:grid; gap:8px; padding:14px; border:1px solid var(--border-subtle,#e2e8f0); border-radius:var(--radius-md,.375rem); }
.nm-offering-extension p { margin:0; }
.nm-offering-dialog__link { width:fit-content; color:var(--primary-600); font:500 11px/1.4 var(--nm-body); text-decoration:none; text-transform:uppercase; }
.nm-offering-dialog { width:min(42rem,calc(100vw - 2rem)); max-height:min(85vh,52rem); padding:0; border:1px solid var(--border-subtle,#e2e8f0); border-radius:var(--radius-md,.375rem); color:var(--nm-ink); background:var(--surface-panel,#fff); box-shadow:0 24px 80px #0f172a44; }
.nm-offering-dialog::backdrop { background:#0f172a88; }
.nm-offering-dialog__body { padding:clamp(20px,4vw,36px); }
.nm-offering-dialog__close { float:right; min-width:36px; min-height:36px; border:1px solid var(--border-default,#cbd5e1); border-radius:var(--radius-md,.375rem); background:transparent; cursor:pointer; }
@media (max-width:700px) { .nm-marketplace-card-image-wrap { aspect-ratio:1.8; } .nm-marketplace-card-content { padding:16px; } .nm-marketplace-card-status { font-size:8px; } .nm-marketplace-card-heading { font-size:18px; } .nm-marketplace-card-footer { padding:0 16px 16px; } }
@media (prefers-reduced-motion:reduce) { .nm-marketplace-card, .nm-marketplace-card-image { transition:none; } }
</style>
@endonce

<section
    class="{{ $card_classes }}"
    data-engagement="{{ $engagement_slug }}"
    data-priced="{{ $is_priced }}"
    data-price="{{ $service['price_mad'] ?? '' }}"
    data-search="{{ $search_text }}"
    data-industries="{{ $industries }}"
    data-business-needs="{{ $business_needs }}"
    data-offering-id="{{ $service['id'] }}"
>
    <a class="nm-marketplace-card-link" href="{{ $service['href'] }}">
        <div class="nm-marketplace-card-image-wrap">
            <img class="nm-marketplace-card-image" src="{{ $service['image'] }}" alt="{{ $service['image_alt'] ?? __t($service['name'] ?? []) }}" width="{{ $service['image_width'] ?? 1200 }}" height="{{ $service['image_height'] ?? 800 }}" loading="lazy">
            <span><span class="nm-marketplace-card-badge">{{ $service['category'] }}</span></span>
        </div>
        <div class="nm-marketplace-card-content">
            <x-text tag="h3" class="nm-marketplace-card-heading">{{ __t($service['name'] ?? []) }}</x-text>
            <x-text tag="p" class="nm-marketplace-card-scope">{{ $description }}</x-text>
            @if (! empty($service['extensions']))<span class="nm-marketplace-card-badge">Configurable · {{ count($service['extensions']) }} {{ count($service['extensions']) === 1 ? 'extension' : 'extensions' }} available</span>@endif
            @if (! empty($service['price_display']))<x-text tag="p" class="nm-marketplace-card-price">{{ $service['price_display'] }}</x-text>@endif
        </div>
    </a>
    <div class="nm-marketplace-card-footer">
        <x-text tag="p" class="nm-marketplace-card-status">{{ $service['status'] }} · {{ $service['format'] }}</x-text>
        <div class="nm-marketplace-card-actions">
            <a class="nm-marketplace-card-action" href="{{ $service['href'] }}">View offer</a>
            <button class="nm-marketplace-card-action nm-marketplace-card-action--primary" type="button" data-open-offering="{{ $dialogId }}">Details</button>
        </div>
    </div>
    <dialog class="nm-offering-dialog" id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-title">
        <div class="nm-offering-dialog__body nm-marketplace-card-modal-content">
            <button class="nm-offering-dialog__close" type="button" data-close-offering aria-label="Close details">×</button>
            <x-text tag="h2" id="{{ $dialogId }}-title">{{ __t($service['name'] ?? []) }}</x-text>
            <x-text tag="p" class="nm-marketplace-card-modal-description">{{ $description }}</x-text>
            <x-text tag="p" class="nm-marketplace-card-modal-format">{{ $service['format'] }}</x-text>
            @if (! empty($service['price_display']))<x-text tag="p" class="nm-marketplace-card-modal-price">{{ $service['price_display'] }}</x-text>@endif
            @if (! empty($service['catalog_mandate']))<x-studio::shortlist-button :service="$service" :compact="true" />@endif
            @if (! empty($service['extensions']))
                <x-text tag="h3">Configurable · {{ count($service['extensions']) }} {{ count($service['extensions']) === 1 ? 'extension' : 'extensions' }} available</x-text>
                @foreach ($service['extensions'] as $extension)
                    <article class="nm-offering-extension">
                        <strong>{{ __t($extension['name'] ?? []) }}</strong>
                        @if (! empty($extension['description']))<x-text tag="p">{{ $extension['description'] }}</x-text>@endif
                        @if (! empty($extension['price_display']))<x-text tag="p">+ {{ $extension['price_display'] }}</x-text>@endif
                        <x-studio::shortlist-button :service="$extension" :compact="true" />
                    </article>
                @endforeach
            @endif
            <a class="nm-offering-dialog__link" href="{{ $service['href'] }}">View full offer</a>
        </div>
    </dialog>
</section>
