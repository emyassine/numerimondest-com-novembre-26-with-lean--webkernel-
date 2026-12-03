@props([
    'tag' => 'a',
    'icon' => 'link',
    'title',
    'description' => '',
    'href' => null,
    'trailing_icon' => null,
    'icon_color' => 'gray',
])

@php
    use Webkernel\Platform\Support\Facades\PlatformColor;
    use Webkernel\Platform\Support\View\Components\SectionComponent\IconComponent;

    $iconColorClasses = $icon_color === 'gray'
        ? []
        : [...PlatformColor::getComponentClasses(IconComponent::class, $icon_color), 'fi-text-color-600'];
@endphp

@once
<style>
.nm-card-item { display: flex; width: 100%; align-items: center; gap: 13px; padding: 13px 10px; border: 0; border-radius: 7px; color: var(--text-primary, inherit); background: transparent; text-align: left; text-decoration: none; cursor: pointer; font: inherit; line-height: 1.4; }
.nm-card-item + .nm-card-item { border-top: 1px solid var(--border-default, #e4e4e7); }
.nm-card-item:hover { color: var(--text-primary, inherit); background: var(--surface-muted, #f4f4f5); text-decoration: none; }
.nm-card-item__icon { display: grid; place-items: center; width: 36px; height: 36px; flex: 0 0 36px; border: 1px solid var(--border-default, #e4e4e7); border-radius: 8px; color: inherit; background: var(--surface-panel, transparent); }
.nm-card-item__icon.fi-color { color: var(--color-600); }
.nm-card-item__copy { display: grid; gap: 3px; min-width: 0; flex: 1; }
.nm-card-item__copy strong { font-size: 14px; font-weight: 550; overflow-wrap: anywhere; }
.nm-card-item__copy small { color: var(--text-secondary, #71717a); font-size: 12px; line-height: 1.45; overflow-wrap: anywhere; }
.nm-card-item__end { display: grid; place-items: center; width: 20px; flex: 0 0 20px; color: var(--text-secondary, #71717a); }
.nm-card-item__end svg { width: 16px; height: 16px; }
</style>
@endonce

@php
    $tag = in_array($tag, ['a', 'button'], true) ? $tag : 'a';
    $trailing_icon ??= $tag === 'a' ? 'arrow-up-right' : 'chevron-right';
    $rootAttributes = $attributes->class(['nm-card-item']);
    $rootAttributes = $tag === 'a'
        ? $rootAttributes->merge(['href' => $href ?? '#'])
        : $rootAttributes->merge(['type' => 'button']);
@endphp

{!! '<'.$tag.' '.$rootAttributes.'>' !!}
    <span @class(['nm-card-item__icon', ...$iconColorClasses]) aria-hidden="true">
        {!! icon($icon, set: 'lucide', width: 19, height: 19, attributes: ['aria-hidden' => true]) !!}
    </span>
    <span class="nm-card-item__copy">
        <strong data-card-item-title>{{ $title }}</strong>
        @if ($description !== '') <small data-card-item-description>{{ $description }}</small> @endif
    </span>
    <span class="nm-card-item__end" aria-hidden="true">
        {!! icon($trailing_icon, set: 'lucide', width: 16, height: 16, attributes: ['aria-hidden' => true]) !!}
    </span>
{!! '</'.$tag.'>' !!}
