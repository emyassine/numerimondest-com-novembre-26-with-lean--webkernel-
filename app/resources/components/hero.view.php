@props([
    'eyebrow' => null,
    'header' => null,
    'description' => null,
    'actions' => null,
])
@php
use function Webkernel\Platform\Support\is_slot_empty;
@endphp

@once
<style data-nm-hero>
.nm-hero {
    display: grid;
    gap: clamp(3rem, 6vw, 4.5rem);
    width: 100%;
    padding-block: clamp(10rem, 22vh, 13rem) clamp(4rem, 8vh, 5.5rem);
}
.nm-hero__header {
    display: grid;
    gap: clamp(2.5rem, 5vw, 4rem);
    width: 100%;
    max-width: none;
}
.nm-hero__copy {
    display: grid;
    justify-items: start;
    gap: clamp(.75rem, 1.4vw, 1.125rem);
    min-width: 0;
    width: 100%;
    max-width: none;
}
.nm-hero__eyebrow,
.nm-hero__heading,
.nm-hero__description,
.nm-hero__actions,
.nm-hero__after { min-width: 0; }
.nm-hero__heading,
.nm-hero__description { width: 100%; }
.nm-hero__heading > :is(h1, h2, h3, h4, h5, h6),
.nm-hero__description > :is(p, div) { margin-block: 0; }
.nm-hero__description { max-width: 62rem; }
.nm-hero__description .nm-t-lead { font-size: clamp(1rem, 1.1vw, 1.125rem); line-height: 1.5; }
.nm-hero__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    width: 100%;
}
.nm-hero__after { width: 100%; }
@media (max-width: 700px) {
    .nm-hero { gap: 2.5rem; padding-block: 7rem 3rem; }
    .nm-hero__header { gap: 2rem; }
    .nm-hero__copy { gap: .75rem; }
    .nm-hero__actions { justify-content: flex-start; }
}
</style>
@endonce

<section {{ $attributes->class(['nm-hero']) }}>
    @if (! is_slot_empty($eyebrow) || ! is_slot_empty($header) || ! is_slot_empty($description) || ! is_slot_empty($actions))
        <header class="nm-hero__header">
            <div class="nm-hero__copy">
                @if (! is_slot_empty($eyebrow))
                    <div class="nm-hero__eyebrow">{{ $eyebrow }}</div>
                @endif
                @if (! is_slot_empty($header))
                    <div class="nm-hero__heading">{{ $header }}</div>
                @endif
                @if (! is_slot_empty($description))
                    <div class="nm-hero__description">{{ $description }}</div>
                @endif
            </div>
            @if (! is_slot_empty($actions))
                <div class="nm-hero__actions">{{ $actions }}</div>
            @endif
        </header>
    @endif

    @if (! is_slot_empty($slot))
        <div class="nm-hero__after">{{ $slot }}</div>
    @endif
</section>
