@once
<style>
.nm-shortlist-button { margin: 0; }

.nm-shortlist-button button {
  min-height: 38px;
  padding: 9px 12px;
  border: 1px solid var(--border-default, var(--nm-line));
  border-radius: var(--radius-md, .375rem);
  color: var(--text-primary, var(--nm-ink));
  background: var(--surface-panel, #fff);
  box-shadow: 0 1px 2px rgba(15, 23, 42, .06), 0 8px 24px rgba(15, 23, 42, .04);
  font: 400 9px/1.3 var(--nm-body);
  letter-spacing: .1em;
  text-transform: uppercase;
  cursor: pointer;
}

.nm-shortlist-button button:hover,
.nm-shortlist-button button[aria-pressed="true"] { background: var(--surface-muted, #f1f5f9); }

.nm-service-detail-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; margin-top: 30px; }
.nm-service-detail-actions .nm-shortlist-button button { min-height: 42px; padding-inline: 15px; }

@media (max-width: 700px) {
  .nm-shortlist-button button { min-height: 36px; padding: 8px 10px; font-size: 8px; }
  .nm-service-detail-actions { gap: 10px; }
}
</style>
@endonce

@props([
    'service' => [],
    'return_to' => '',
    'compact' => false,
])

@php
  use App\Studio\Shortlist\ServiceShortlist;
    $savedSlugs = ServiceShortlist::all();
    $serviceId = $service['slug'] ?? $service['id'] ?? null;
    $isSaved = in_array($serviceId, $savedSlugs, true);
    $returnTo = $return_to !== '' ? $return_to : (string) ($_SERVER['REQUEST_URI'] ?? '/services');
@endphp

<form class="nm-shortlist-button @if ($compact) nm-shortlist-button--compact @endif" action="{{ simple_site('studio', 'shortlist/toggle') }}" method="post">
    @csrf
    <input type="hidden" name="service" value="{{ $serviceId ?? '' }}">
    <input type="hidden" name="action" value="{{ $isSaved ? 'remove' : 'add' }}">
    <input type="hidden" name="return_to" value="{{ $returnTo }}">
    <button type="submit" aria-label="{{ $isSaved ? 'Remove from shortlist' : 'Add to shortlist' }}: {{ __t($service['name'] ?? 'service') }}" @if ($isSaved) aria-pressed="true" @else aria-pressed="false" @endif>
        @if ($compact){{ $isSaved ? 'Remove' : 'Add' }}@else{{ $isSaved ? 'Remove from shortlist' : 'Add to shortlist' }}@endif
    </button>
</form>
