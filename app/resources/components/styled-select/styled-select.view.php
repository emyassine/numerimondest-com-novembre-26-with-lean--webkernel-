@props([
    'id',
    'name' => null,
    'ariaLabel' => 'Choose an option',
    'summaryAnswer' => null,
    'className' => '',
    'options' => [],
    'optionStyles' => [],
    'selected' => '',
    'placeholder' => null,
])

@php
    $hasEmptyOption = array_key_exists('', $options);
    $firstStyle = $optionStyles[$selected] ?? ['color' => '#64748b', 'icon' => 'circle-help'];
@endphp

<div class="nm-color-select {{ $className }}" data-nm-color-select style="--nm-color-select-accent: {{ $firstStyle['color'] }}">
    <select id="{{ $id }}" @if ($name) name="{{ $name }}" @endif aria-label="{{ $ariaLabel }}" @if ($summaryAnswer) data-nm-summary-answer="{{ $summaryAnswer }}" @endif class="nm-color-select__native">
        @if (! $hasEmptyOption && $placeholder)
            <option value="" disabled @selected($selected === '')>{{ $placeholder }}</option>
        @endif
        @foreach ($options as $value => $label)
            @php $style = $optionStyles[$value] ?? $firstStyle; @endphp
            <option value="{{ $value }}" data-color="{{ $style['color'] }}" data-icon="{{ $style['icon'] }}" @selected((string) $selected === (string) $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="nm-color-select__trigger" type="button" data-nm-color-trigger hidden aria-haspopup="listbox" aria-expanded="false" aria-label="{{ $ariaLabel }}">
        <span class="nm-color-select__current-icon" data-nm-current-icon aria-hidden="true"></span>
        <span class="nm-color-select__current-label" data-nm-current-label></span>
        <x-webkernel::icon icon="chevron-down" set="lucide" width="16" height="16" aria-hidden="true" />
    </button>
    <div class="nm-color-select__menu" role="listbox" data-nm-color-menu hidden>
        @if (! $hasEmptyOption && $placeholder)
            <button class="nm-color-select__option" type="button" role="option" data-value="" aria-selected="false" style="--option-accent:#64748b">
                <span class="nm-color-select__option-icon" aria-hidden="true"><x-webkernel::icon icon="circle-help" set="lucide" width="17" height="17" /></span>
                <span>{{ $placeholder }}</span>
            </button>
        @endif
        @foreach ($options as $value => $label)
            @php $style = $optionStyles[$value] ?? $firstStyle; @endphp
            <button class="nm-color-select__option" type="button" role="option" data-value="{{ $value }}" data-color="{{ $style['color'] }}" data-icon="{{ $style['icon'] }}" aria-selected="{{ (string) $selected === (string) $value ? 'true' : 'false' }}" style="--option-accent:{{ $style['color'] }}">
                <span class="nm-color-select__option-icon" aria-hidden="true"><x-webkernel::icon :icon="$style['icon']" set="lucide" width="17" height="17" /></span>
                <span>{{ $label }}</span>
            </button>
        @endforeach
    </div>
</div>
