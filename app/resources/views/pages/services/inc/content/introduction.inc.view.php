@props(['mandate_count'])

<style>
.nm-services-marketplace .nm-page-heading {
	min-height:53vh; padding:110px 0 40px; display:flex; flex-direction:column; justify-content:center; gap:22px;
}
.nm-services-kicker { margin:0; color:#77746e; font:400 10px/1.35 var(--nm-title); letter-spacing:.15em; text-transform:uppercase; }
.nm-services-marketplace .nm-page-heading h1 { margin:0; }
.nm-services-intro { max-width:730px; margin:0; font:400 18px/1.4 var(--nm-body); }
@media (max-width:700px) {
  .nm-services-marketplace .nm-page-heading { min-height:36vh; padding:95px 0 30px; gap:17px; }
  .nm-services-kicker { font-size:8px; }
  .nm-services-intro { font-size:15px; }
}
</style>
<header class="nm-page-heading">
    <x-text tag="p" class="nm-services-kicker">Numerimondes Practice · Commissioned work · {{ $mandate_count }} mandates</x-text>
    <h1>Find the right mandate for your next move.</h1>
    <x-text tag="p" class="nm-services-intro">Commissioned outcomes, scoped with clarity. Select individual deliverables, operational sprints, or retained desks—every engagement is led directly by Numerimondes partners under a single written brief.</x-text>
</header>
