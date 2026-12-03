@props(['grid'])

<style>
.nm-marketplace-commitments { display:grid; gap:10px; }
.nm-marketplace-commitments h2 { margin:0 0 4px; font:400 10px/1.4 var(--nm-title); letter-spacing:.14em; text-transform:uppercase; }
.nm-marketplace-commitment { min-height:150px; padding:18px 16px; border:1px solid var(--border-default,var(--nm-line)); border-radius:var(--radius-md,.375rem); background:var(--surface-panel,#fff); box-shadow:0 1px 2px rgba(15,23,42,.06),0 8px 24px rgba(15,23,42,.04); }
.nm-marketplace-commitment-number { margin:0 0 18px; color:#77746e; font:400 9px/1.3 var(--nm-title); letter-spacing:.12em; }
.nm-marketplace-commitment h3 { margin:0 0 8px; font:400 11px/1.4 var(--nm-title); letter-spacing:.08em; text-transform:uppercase; }
.nm-marketplace-commitment p { margin:0; font:400 13px/1.45 var(--nm-body); }
.nm-commitments-section { margin-top:2rem; }
@media (max-width:900px) { .nm-marketplace-commitments { grid-column:1/-1; grid-template-columns:repeat(2,minmax(0,1fr)); } .nm-marketplace-commitments h2 { grid-column:1/-1; } .nm-marketplace-commitment { min-height:0; } }
@media (max-width:700px) { .nm-marketplace-commitments { width:100%; grid-template-columns:1fr; } .nm-marketplace-commitments h2 { grid-column:auto; } .nm-marketplace-commitment { padding:18px; } .nm-marketplace-commitment-number { margin-bottom:12px; } }
</style>
<x-webkernel-platform::section heading="Our commitments" class="nm-commitments-section">
    <div {{ $grid }}>
        <x-webkernel-platform::card compact><x-webkernel-platform::badge color="gray" size="sm">01 · Clarity</x-webkernel-platform::badge><x-text tag="h3">Scope fixed upfront</x-text><x-text tag="p">Objectives, responsibilities and terms agreed before any work starts.</x-text></x-webkernel-platform::card>
        <x-webkernel-platform::card compact><x-webkernel-platform::badge color="gray" size="sm">02 · Team</x-webkernel-platform::badge><x-text tag="h3">A team built for the mandate</x-text><x-text tag="p">Specialists are assembled for each engagement, not allocated from a bench.</x-text></x-webkernel-platform::card>
        <x-webkernel-platform::card compact><x-webkernel-platform::badge color="gray" size="sm">03 · Accountability</x-webkernel-platform::badge><x-text tag="h3">One accountable lead</x-text><x-text tag="p">Numerimondes orchestrates the whole and owns the quality of the result.</x-text></x-webkernel-platform::card>
        <x-webkernel-platform::card compact><x-webkernel-platform::badge color="gray" size="sm">04 · Transparency</x-webkernel-platform::badge><x-text tag="h3">Clear milestones</x-text><x-text tag="p">Timeline, deliverables and fees are detailed and accepted before commitment.</x-text></x-webkernel-platform::card>
    </div>
</x-webkernel-platform::section>
