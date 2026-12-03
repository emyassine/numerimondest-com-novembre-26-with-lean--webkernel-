@props([
    'tag' => 'a',
    'icon' => 'link',
    'title',
    'description' => '',
    'href' => null,
    'trailingIcon' => null,
    'iconClass' => '',
])

@php
    $tag = in_array($tag, ['a', 'button'], true) ? $tag : 'a';
    $trailingIcon ??= $tag === 'a' ? 'arrow-up-right' : 'chevron-right';
@endphp

@if ($tag === 'a')
<a {{ $attributes->class(['nm-contact__item']) }} href="{{ $href ?? '#' }}">
@else
<button {{ $attributes->class(['nm-contact__item']) }} type="button">
@endif
    <span class="nm-contact__icon {{ $iconClass }}" aria-hidden="true">
        <x-webkernel::icon :icon="$icon" set="lucide" width="19" height="19" />
    </span>
    <span class="nm-contact__item-copy">
        <strong data-card-item-title>{{ $title }}</strong>
        @if ($description !== '') <small data-card-item-description>{{ $description }}</small> @endif
    </span>
    <span class="nm-contact__end" aria-hidden="true">
        <x-webkernel::icon :icon="$trailingIcon" set="lucide" width="16" height="16" />
    </span>
@if ($tag === 'a')
</a>
@else
</button>
@endif
