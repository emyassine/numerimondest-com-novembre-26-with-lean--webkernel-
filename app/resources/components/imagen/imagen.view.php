@php
use App\Studio\Presentation\ImagenPreloads;
@endphp
@props([
    'images' => [],
    'alt' => '',
    'interval' => 5000,
    'storage_key' => null,
    'decorative' => false,
    'priority' => false,
])

@php
    $normalizedImages = [];
    foreach (is_array($images) ? $images : [] as $image) {
        $image = is_string($image) ? ['src' => $image] : $image;
        if (! is_array($image) || ! is_string($image['src'] ?? null) || trim($image['src']) === '') {
            continue;
        }

        $src = trim($image['src']);
        $isAbsoluteUrl = preg_match('/\A(?:https?:)?\/\//i', $src) === 1 || str_starts_with($src, '/');
        $normalizedImages[] = [
            'src' => $isAbsoluteUrl ? $src : simple_site('studio', ltrim($src, '/')),
            'alt' => $decorative ? '' : (string) ($image['alt'] ?? $alt),
            'width' => is_numeric($image['width'] ?? null) ? (int) $image['width'] : null,
            'height' => is_numeric($image['height'] ?? null) ? (int) $image['height'] : null,
        ];
    }
    $rotatorKey = is_string($storage_key) && $storage_key !== ''
        ? $storage_key
        : 'imagen-'.substr(sha1(json_encode(array_column($normalizedImages, 'src')) ?: ''), 0, 12);
    $rotationInterval = max(1000, (int) $interval);
    if ($priority && isset($normalizedImages[0]['src'])) {
        ImagenPreloads::register($normalizedImages[0]['src']);
    }
@endphp

@once
<style>
    .nm-imagen { position:relative; display:block; overflow:hidden; }
    .nm-imagen__slides { position:absolute; inset:0; overflow:hidden; }
    .nm-imagen__image { position:absolute; inset:0; display:block; width:100%; height:100%; object-fit:cover; opacity:0; transition:opacity .8s ease; }
    .nm-imagen__image.is-active { opacity:1; }
    .nm-imagen__content { position:relative; z-index:2; }
    @media (prefers-reduced-motion:reduce) { .nm-imagen__image { transition:none; } }
</style>
<script>
    window.initStudioImagen = window.initStudioImagen || ((rotator) => {
        const images = [...rotator.querySelectorAll('.nm-imagen__image')];
        if (images.length < 2) return;

        const key = `nm-imagen:${rotator.dataset.storageKey}`;
        let previousIndex = -1;
        try {
            const storedIndex = sessionStorage.getItem(key);
            if (storedIndex !== null) previousIndex = Number(storedIndex);
            if (!Number.isInteger(previousIndex) || previousIndex < 0 || previousIndex >= images.length) previousIndex = -1;
        } catch {}

        let activeIndex = previousIndex < 0
            ? Math.floor(Math.random() * images.length)
            : (previousIndex + 1) % images.length;
        const showImage = (index) => {
            images.forEach((image, imageIndex) => {
                image.classList.toggle('is-active', imageIndex === index);
                image.setAttribute('aria-hidden', imageIndex === index ? 'false' : 'true');
            });
            try { sessionStorage.setItem(key, String(index)); } catch {}
        };

        showImage(activeIndex);
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        window.setInterval(() => {
            if (document.hidden) return;
            activeIndex = (activeIndex + 1) % images.length;
            showImage(activeIndex);
        }, Number(rotator.dataset.interval) || 5000);
    });
</script>
@endonce

<div {{ $attributes->class(['nm-imagen']) }} data-storage-key="{{ $rotatorKey }}" data-interval="{{ $rotationInterval }}">
    <div class="nm-imagen__slides" @if ($decorative) aria-hidden="true" @endif>
        @foreach ($normalizedImages as $image)
            <img
                class="nm-imagen__image{{ $loop->first ? ' is-active' : '' }}"
                src="{{ $image['src'] }}"
                alt="{{ $image['alt'] }}"
                aria-hidden="{{ $loop->first ? 'false' : 'true' }}"
                @if ($image['width']) width="{{ $image['width'] }}" @endif
                @if ($image['height']) height="{{ $image['height'] }}" @endif
                @if ($priority && $loop->first) fetchpriority="high" @endif
                loading="{{ $priority ? 'eager' : 'lazy' }}"
            >
        @endforeach
    </div>
    @if (! $slot->isEmpty())
        <div class="nm-imagen__content">{{ $slot }}</div>
    @endif
    <script>window.initStudioImagen(document.currentScript.parentElement);</script>
</div>
