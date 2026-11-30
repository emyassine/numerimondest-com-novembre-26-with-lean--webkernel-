@php
$var = (bool) true;
@endphp
@if($var)
@php
    /*
     * Visual variants. One is picked at random on every render.
     * Force one while designing with ?engines=columns (any key below).
     */
    $variants = ['columns', 'icons', 'arches', 'numerals', 'ledger'];
    $requested = request()->query('engines');
    $variant = in_array($requested, $variants, true)
        ? $requested
        : $variants[random_int(0, count($variants) - 1)];

    $threeEngines = [
        ['number' => '01', 'label' => 'Flagship assets', 'title' => 'For established groups and institutions', 'description' => 'Search-engineered platforms, proprietary software and institutional brand doctrine. Mandates from 150,000 MAD.'],
        ['number' => '02', 'label' => 'Revenue force', 'title' => 'For owner-led businesses that need to sell', 'description' => 'We recruit the salesperson, install the CRM and supervise the rhythm. The owner keeps control; we supply the method.'],
        ['number' => '03', 'label' => 'Vertical software', 'title' => 'For sectors still run on paper and spreadsheets', 'description' => 'One software engine deployed sector by sector: driving schools, private schools, bookshops. Monthly subscription.'],
    ];

    $svgAttrs = 'viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
    $icons = [
        '<svg ' . $svgAttrs . '><path d="M3 21h18M5 18h14M7 10v8M12 10v8M17 10v8M3 10l9-6 9 6H3z"/></svg>',
        '<svg ' . $svgAttrs . '><path d="M3 17l6-6 4 4 8-8M15 7h6v6"/></svg>',
        '<svg ' . $svgAttrs . '><path d="M12 3l9 5-9 5-9-5 9-5zM3 13l9 5 9-5"/></svg>',
    ];

    // Ionic column: capital + flexible fluted shaft + base. The shaft grows with the card.
    $column = '<span class="nm-col">'
        . '<svg class="nm-col-cap" viewBox="0 0 48 20" aria-hidden="true"><rect x="3" y="1" width="42" height="5" rx="1"/><circle cx="10" cy="12" r="4.5"/><circle cx="38" cy="12" r="4.5"/><path d="M14.5 12h19M13 19h22"/></svg>'
        . '<span class="nm-col-shaft"></span>'
        . '<svg class="nm-col-base" viewBox="0 0 48 17" aria-hidden="true"><rect x="9" y="1" width="30" height="5"/><rect x="5" y="6" width="38" height="5"/><rect x="2" y="11" width="44" height="5"/></svg>'
        . '</span>';

    $numerals = ['I', 'II', 'III'];
@endphp

<style>
.nm-three-engines {
    --te-accent: rgb(var(--primary-600, 37 99 235));
    --te-line: color-mix(in srgb, currentColor 16%, transparent);
    --te-tint: color-mix(in srgb, var(--te-accent) 10%, transparent);
    margin-bottom: 2rem;
}

/* Three columns on desktop, one column on mobile. */
.nm-three-engines .nm-te-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1rem;
    align-items: start; /* Each card keeps its natural height. */
}
@media (max-width: 767px) {
    .nm-three-engines .nm-te-grid { grid-template-columns: 1fr; gap: .625rem; }
}

/* Interactive wrapper around the section. */
.nm-three-engines .nm-te {
    position: relative;
    cursor: pointer;
    outline: none;
    border-radius: .75rem;
    transition: transform .2s ease;
}
.nm-three-engines .nm-te:focus-visible { box-shadow: 0 0 0 2px var(--te-accent); }

/* Expand indicator. */
.nm-three-engines .nm-te::after {
    content: "+";
    position: absolute;
    top: .8rem;
    right: 1rem;
    font-size: 1.1rem;
    line-height: 1;
    opacity: .45;
    transition: transform .25s ease, opacity .25s ease;
    pointer-events: none;
}

.nm-three-engines .nm-te__row { display: flex; gap: .9rem; align-items: flex-start; }
.nm-three-engines .nm-te__art { flex: none; color: var(--te-accent); transition: background-color .25s ease; }
.nm-three-engines .nm-te__text { min-width: 0; flex: 1; }

/* Compact title. Reset any letter spacing or casing inherited from the theme. */
.nm-three-engines .nm-te .nm-te__title {
    margin: .4rem 0 0;
    padding-right: 1.5rem;
    font-size: .95rem;
    font-weight: 600;
    line-height: 1.35;
    letter-spacing: 0;
    text-transform: none;
}

/* Description is collapsed by default (height animation without a fixed height). */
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

/* Open state: tap or keyboard (JavaScript toggles .is-open), hover on desktop. */
.nm-three-engines .nm-te.is-open .nm-te__body { grid-template-rows: 1fr; opacity: 1; }
.nm-three-engines .nm-te.is-open .nm-te__body > p { padding-top: .5rem; }
.nm-three-engines .nm-te.is-open::after { transform: rotate(45deg); opacity: .8; }
.nm-three-engines .nm-te.is-open .nm-te__art { background-color: var(--te-tint); }

@media (hover: hover) {
    .nm-three-engines .nm-te:hover { transform: translateY(-2px); }
    .nm-three-engines .nm-te:hover .nm-te__body { grid-template-rows: 1fr; opacity: 1; }
    .nm-three-engines .nm-te:hover .nm-te__body > p { padding-top: .5rem; }
    .nm-three-engines .nm-te:hover::after { transform: rotate(45deg); opacity: .8; }
    .nm-three-engines .nm-te:hover .nm-te__art { background-color: var(--te-tint); }
}

@if ($variant === 'columns')
/* Variant: Roman columns. The shaft stretches when the card opens. */
.nm-three-engines .nm-te__art { align-self: stretch; display: flex; flex-direction: column; width: 2.4rem; min-height: 4.5rem; background: none !important; }
.nm-three-engines .nm-col { display: flex; flex-direction: column; flex: 1; }
.nm-three-engines .nm-col-cap,
.nm-three-engines .nm-col-base { display: block; width: 100%; height: auto; fill: none; stroke: currentColor; stroke-width: 1.5; stroke-linejoin: round; }
.nm-three-engines .nm-col-shaft {
    flex: 1;
    width: 62%;
    margin: 0 auto;
    border-inline: 1.5px solid currentColor;
    background: repeating-linear-gradient(90deg, transparent 0 .22rem, color-mix(in srgb, currentColor 45%, transparent) .22rem calc(.22rem + 1px));
}
.nm-three-engines .nm-te .nm-te__title { font-family: ui-serif, Georgia, "Times New Roman", serif; font-size: 1.05rem; }
@endif

@if ($variant === 'icons')
/* Variant: icon tile. */
.nm-three-engines .nm-te__art { display: grid; place-items: center; width: 2.5rem; height: 2.5rem; border-radius: .75rem; background-color: var(--te-tint); }
@endif

@if ($variant === 'arches')
/* Variant: arch frame holding the icon. */
.nm-three-engines .nm-te__art {
    display: grid;
    place-items: center;
    width: 2.75rem;
    height: 3.25rem;
    padding-top: .5rem;
    border: 1.5px solid currentColor;
    border-radius: 1.375rem 1.375rem 0 0;
}
.nm-three-engines .nm-te .nm-te__title { font-family: ui-serif, Georgia, "Times New Roman", serif; font-size: 1.05rem; }
@endif

@if ($variant === 'numerals')
/* Variant: stele with a double frame and a large Roman numeral. */
.nm-three-engines .nm-te { overflow: hidden; }
.nm-three-engines .nm-te::before {
    content: "";
    position: absolute;
    inset: 5px;
    border: 1px solid var(--te-line);
    border-radius: .5rem;
    pointer-events: none;
}
.nm-three-engines .nm-te__art {
    position: absolute;
    right: .9rem;
    bottom: -.4rem;
    font: 700 4rem/1 ui-serif, Georgia, "Times New Roman", serif;
    color: currentColor;
    opacity: .07;
    background: none !important;
    pointer-events: none;
}
.nm-three-engines .nm-te .nm-te__title { font-family: ui-serif, Georgia, "Times New Roman", serif; font-size: 1.1rem; }
@endif

@if ($variant === 'ledger')
/* Variant: full-width ledger rows. */
.nm-three-engines .nm-te-grid { grid-template-columns: 1fr; gap: .5rem; }
.nm-three-engines .nm-te__art { min-width: 1.75rem; padding-top: .55rem; font-size: .85rem; font-weight: 600; font-variant-numeric: tabular-nums; background: none !important; }
.nm-three-engines .nm-te__row { align-items: baseline; }
@endif

@media (prefers-reduced-motion: reduce) {
    .nm-three-engines .nm-te,
    .nm-three-engines .nm-te__art,
    .nm-three-engines .nm-te__body,
    .nm-three-engines .nm-te__body > p,
    .nm-three-engines .nm-te::after { transition: none; }
}
</style>

<div class="nm-three-engines" id="nm-three-engines" data-variant="{{ $variant }}">
    <div class="nm-te-grid">
        @foreach ($threeEngines as $i => $engine)
            @php
                $art = match ($variant) {
                    'columns'        => $column,
                    'icons', 'arches' => $icons[$i],
                    'numerals'       => $numerals[$i],
                    'ledger'         => $engine['number'],
                };
                $badgeText = in_array($variant, ['icons', 'arches'], true)
                    ? $engine['number'] . ' · ' . $engine['label']
                    : $engine['label'];
            @endphp
            <div class="nm-te" tabindex="0" role="button" aria-expanded="false">
                <x-webkernel-platform::section :compact="true">
                    <div class="nm-te__row">
                        <span class="nm-te__art" aria-hidden="true">{!! $art !!}</span>
                        <div class="nm-te__text">
                            <x-webkernel-platform::badge color="gray" size="sm">{{ $badgeText }}</x-webkernel-platform::badge>
                            <h3 class="nm-te__title">{{ $engine['title'] }}</h3>
                            <div class="nm-te__body"><p>{{ $engine['description'] }}</p></div>
                        </div>
                    </div>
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
            // Touch devices: accordion behaviour, one open card at a time.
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
