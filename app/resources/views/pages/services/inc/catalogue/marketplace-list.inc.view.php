@props([
    'services' => [],
    'id' => null,
    'label' => 'Numerimondes service marketplace',
])
<style>
.nm-marketplace-layout { max-width:1600px; margin:0 auto; }
.nm-marketplace-main { min-width:0; }
.nm-marketplace-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr));
  align-items: stretch;
  gap: 12px;
}

.nm-marketplace-results { margin:0 0 15px; color:#77746e; font:400 10px/1.4 var(--nm-title); letter-spacing:.1em; text-transform:uppercase; }
.nm-marketplace-practice-group { margin:0 0 34px; }
.nm-marketplace-practice-heading { margin:0 0 14px; padding:0 0 9px; display:flex; align-items:baseline; justify-content:space-between; gap:16px; border-bottom:1px solid var(--border-default,var(--nm-line)); }
.nm-marketplace-practice-heading h2 { margin:0; font:400 11px/1.4 var(--nm-title); letter-spacing:.13em; text-transform:uppercase; }
.nm-marketplace-practice-heading span { color:#77746e; font:400 9px/1.4 var(--nm-title); letter-spacing:.08em; }
.nm-marketplace-empty { padding:70px 30px; border-top:1px solid rgba(17,17,17,.2); text-align:center; }
.nm-marketplace-empty h2 { margin:0 0 12px; font:400 13px/1.4 var(--nm-title); letter-spacing:.13em; text-transform:uppercase; }
.nm-marketplace-empty p { margin:0 0 20px; font:400 16px/1.45 var(--nm-body); }
.nm-marketplace-empty a { width:fit-content; display:inline-flex; align-items:center; gap:5px; color:var(--primary-600); font:400 9px/1.4 var(--nm-title); letter-spacing:.14em; text-transform:uppercase; text-underline-offset:5px; }
.nm-services-marketplace [hidden] { display:none !important; }

@media (max-width: 700px) {
  .nm-marketplace-grid { gap: 8px; }
  .nm-marketplace-results { font-size:8px; }
  .nm-marketplace-empty { padding:50px 15px; }
  .nm-marketplace-empty h2 { font-size:11px; }
  .nm-marketplace-empty p { font-size:14px; }
}
</style>
<section
    class="nm-marketplace-grid"
    @if (is_string($id) && $id !== '') id="{{ $id }}" @endif
    aria-label="{{ $label }}"
>

  <style>
  .fi-section.nm-marketplace-card[class*=" nm-marketplace-card-item-"]:not(.fi-section-not-contained):not(.fi-divided) > .fi-section-content-ctn > .fi-section-content,
  .fi-section.nm-marketplace-card[class*=" nm-marketplace-card-item-"]:not(.fi-section-not-contained).fi-divided > .fi-section-content-ctn > .fi-section-content > * {
      padding: 0;
  }
  </style>
    @foreach ($services as $service)
        @include('studio::pages.services.inc.catalogue.marketplace-card.inc', [
            'service' => $service,
            'card_class' => 'nm-marketplace-card-item-'.$loop->iteration,
        ])
    @endforeach
</section>
