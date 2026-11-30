@php
$var = (bool) true;
@endphp
@if($var)
<style>
.nm-three-engines { margin-bottom: 2rem; }

/* Three columns on desktop, one column on mobile. */
.nm-three-engines .nm-te-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1rem;
    align-items: start; /* Keep each card at its natural height. */
}
@media (max-width: 767px) {
    .nm-three-engines .nm-te-grid { grid-template-columns: 1fr; gap: .5rem; }
}

/* Interactive wrapper. */
.nm-three-engines .nm-te {
    position: relative;
    cursor: pointer;
    outline: none;
    border-radius: .75rem;
    transition: transform .2s ease;
}
.nm-three-engines .nm-te:focus-visible {
    box-shadow: 0 0 0 2px rgb(var(--primary-500, 59 130 246));
}

/* Expand indicator. */
.nm-three-engines .nm-te::after {
    content: "+";
    position: absolute;
    top: .85rem;
    right: 1rem;
    font-size: 1.1rem;
    line-height: 1;
    opacity: .45;
    transition: transform .25s ease, opacity .25s ease;
    pointer-events: none;
}

/* Compact title; reset inherited letter spacing. */
.nm-three-engines .nm-te h3 {
    margin: .5rem 0 0;
    padding-right: 1.5rem;
    font-size: .8125rem;
    font-weight: 600;
    line-height: 1.4;
    letter-spacing: .04em;
    text-transform: uppercase;
}

/* Keep the description collapsed by default with a smooth, height-free animation. */
.nm-three-engines .nm-te__body {
    display: grid;
    grid-template-rows: 0fr;
    opacity: 0;
    transition: grid-template-rows .28s ease, opacity .28s ease;
}
.nm-three-engines .nm-te__body > p {
    min-height: 0;
    overflow: hidden;
    margin: 0;
    padding-top: 0;
    font-size: .875rem;
    line-height: 1.6;
    transition: padding-top .28s ease;
}

/* Open on hover (desktop), keyboard focus, or tap (JavaScript). */
.nm-three-engines .nm-te.is-open .nm-te__body,
.nm-three-engines .nm-te:focus-within .nm-te__body {
    grid-template-rows: 1fr;
    opacity: 1;
}
.nm-three-engines .nm-te.is-open .nm-te__body > p,
.nm-three-engines .nm-te:focus-within .nm-te__body > p { padding-top: .5rem; }
.nm-three-engines .nm-te.is-open::after { transform: rotate(45deg); opacity: .8; }

@media (hover: hover) {
    .nm-three-engines .nm-te:hover { transform: translateY(-2px); }
    .nm-three-engines .nm-te:hover .nm-te__body { grid-template-rows: 1fr; opacity: 1; }
    .nm-three-engines .nm-te:hover .nm-te__body > p { padding-top: .5rem; }
    .nm-three-engines .nm-te:hover::after { transform: rotate(45deg); opacity: .8; }
}

@media (prefers-reduced-motion: reduce) {
    .nm-three-engines .nm-te,
    .nm-three-engines .nm-te__body,
    .nm-three-engines .nm-te__body > p,
    .nm-three-engines .nm-te::after { transition: none; }
}
</style>

<div class="nm-three-engines" id="nm-three-engines">
    <div class="nm-te-grid">
        @php
            $threeEngines = [
                ['number' => '01', 'label' => 'Flagship assets', 'title' => 'For established groups and institutions', 'description' => 'Search-engineered platforms, proprietary software and institutional brand doctrine. Mandates from 150,000 MAD.'],
                ['number' => '02', 'label' => 'Revenue force', 'title' => 'For owner-led businesses that need to sell', 'description' => 'We recruit the salesperson, install the CRM and supervise the rhythm. The owner keeps control; we supply the method.'],
                ['number' => '03', 'label' => 'Vertical software', 'title' => 'For sectors still run on paper and spreadsheets', 'description' => 'One software engine deployed sector by sector: driving schools, private schools, bookshops. Monthly subscription.'],
            ];
        @endphp

        @foreach ($threeEngines as $engine)
            <div class="nm-te" tabindex="0" role="button" aria-expanded="false">
                <x-webkernel-platform::section :compact="true">
                    <x-webkernel-platform::badge color="gray" size="sm">{{ $engine['number'] }} · {{ $engine['label'] }}</x-webkernel-platform::badge>
                    <h3>{{ $engine['title'] }}</h3>
                    <div class="nm-te__body"><p>{{ $engine['description'] }}</p></div>
                </x-webkernel-platform::section>
            </div>
        @endforeach
    </div>
</div>

<script>
(function () {
    var root = document.getElementById('nm-three-engines');
    if (!root) return;
    var cards = root.querySelectorAll('.nm-te');
    var canHover = window.matchMedia('(hover: hover)').matches;

    function setOpen(card, open) {
        card.classList.toggle('is-open', open);
        card.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    cards.forEach(function (card) {
        card.addEventListener('click', function () {
            var willOpen = !card.classList.contains('is-open');
            // Allow only one card to stay open on touch devices.
            if (!canHover) cards.forEach(function (c) { if (c !== card) setOpen(c, false); });
            setOpen(card, willOpen);
        });
        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); card.click(); }
            if (e.key === 'Escape') setOpen(card, false);
        });
    });
})();
</script>
@else

@endif
