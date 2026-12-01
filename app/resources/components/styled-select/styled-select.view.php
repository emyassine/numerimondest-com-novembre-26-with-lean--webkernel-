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

<style>
.nm-color-select { position: relative; display: inline-block; min-width: 0; max-width: 100%; vertical-align: middle; --nm-color-select-accent: #64748b; }
.nm-color-select__native { min-width: 0; max-width: 100%; }
.nm-color-select.is-enhanced .nm-color-select__native { display: none !important; }
.nm-color-select__trigger[hidden], .nm-color-select__menu[hidden] { display: none !important; }
.nm-color-select__trigger:not([hidden]) { display: inline-flex; width: auto; max-width: 100%; min-height: 2rem; align-items: center; gap: .45rem; padding: .2rem .55rem; border: 1px solid color-mix(in srgb, var(--nm-color-select-accent) 42%, white); border-radius: .55rem; color: var(--nm-color-select-accent); background: color-mix(in srgb, var(--nm-color-select-accent) 8%, white); font: inherit; line-height: 1.25; text-align: left; cursor: pointer; vertical-align: middle; }
.nm-color-select__current-label { min-width: 0; overflow-wrap: anywhere; }
.nm-color-select__trigger > svg { flex: 0 0 auto; margin-left: .2rem; }
.nm-color-select__menu:not([hidden]) { position: absolute; z-index: 30; top: calc(100% + .35rem); left: 0; display: grid; width: max-content; min-width: 100%; max-width: min(22rem, calc(100vw - 2rem)); max-height: min(19rem, 55vh); overflow: auto; padding: .3rem; border: 1px solid var(--nm-fit-line); border-radius: .65rem; background: var(--surface-panel, #fff); box-shadow: 0 12px 32px rgb(15 23 42 / .16); }
.nm-color-select__option { display: flex; align-items: center; gap: .6rem; width: 100%; min-height: 2.4rem; padding: .45rem .6rem; border: 0; border-radius: .4rem; color: var(--text-primary, #1f2937); background: transparent; font: 400 .88rem/1.35 var(--nm-body, sans-serif); text-align: left; cursor: pointer; }
.nm-color-select__option:hover, .nm-color-select__option:focus-visible, .nm-color-select__option[aria-selected="true"] { color: var(--nm-option-accent); background: color-mix(in srgb, var(--nm-option-accent) 10%, white); outline: none; }
.nm-color-select__option-icon, .nm-color-select__current-icon { display: inline-flex; flex: 0 0 auto; color: var(--nm-option-accent, var(--nm-color-select-accent)); }
.nm-color-select__option { --nm-option-accent: var(--option-accent, #64748b); }
</style>

@once
<script>
window.NMStyledSelect = window.NMStyledSelect || (function () {
    function sync(select) {
        var wrapper = select.closest('[data-nm-color-select]');
        if (!wrapper) return;
        var trigger = wrapper.querySelector('[data-nm-color-trigger]');
        var label = wrapper.querySelector('[data-nm-current-label]');
        var icon = wrapper.querySelector('[data-nm-current-icon]');
        var option = select.selectedOptions[0];
        if (!trigger || !option) return;
        var tint = option.dataset.color ? 'color-mix(in srgb, ' + option.dataset.color + ' 10%, white)' : 'transparent';
        wrapper.style.setProperty('--nm-color-select-accent', option.dataset.color || '#64748b');
        trigger.style.backgroundColor = tint;
        trigger.style.borderColor = option.dataset.color || '#cbd5e1';
        trigger.style.color = option.dataset.color || 'inherit';
        if (label) label.textContent = option.textContent.trim();
        var choice = wrapper.querySelector('.nm-color-select__option[data-value="' + CSS.escape(option.value) + '"]');
        if (icon) {
            icon.replaceChildren();
            var choiceIcon = choice?.querySelector('.nm-color-select__option-icon');
            if (choiceIcon) icon.append(...Array.from(choiceIcon.cloneNode(true).childNodes));
        }
        wrapper.querySelectorAll('.nm-color-select__option').forEach(function (button) {
            button.setAttribute('aria-selected', button.dataset.value === option.value ? 'true' : 'false');
        });
    }

    function close(wrapper, returnFocus) {
        var menu = wrapper.querySelector('[data-nm-color-menu]');
        var trigger = wrapper.querySelector('[data-nm-color-trigger]');
        if (menu) menu.hidden = true;
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
        if (returnFocus && trigger) trigger.focus();
    }

    function enhance(wrapper) {
        var select = wrapper.querySelector('select');
        var trigger = wrapper.querySelector('[data-nm-color-trigger]');
        var menu = wrapper.querySelector('[data-nm-color-menu]');
        if (!select || !trigger || !menu || wrapper.dataset.enhanced === 'true') return;
        wrapper.dataset.enhanced = 'true';
        wrapper.classList.add('is-enhanced');
        trigger.hidden = false;
        trigger.setAttribute('aria-controls', (select.id || 'nm-select') + '-options');
        menu.id = (select.id || 'nm-select') + '-options';
        sync(select);

        trigger.addEventListener('click', function () {
            var opening = menu.hidden;
            menu.hidden = !opening;
            trigger.setAttribute('aria-expanded', opening ? 'true' : 'false');
            if (opening) (menu.querySelector('[aria-selected="true"]') || menu.querySelector('.nm-color-select__option'))?.focus();
        });
        menu.querySelectorAll('.nm-color-select__option').forEach(function (button) {
            button.addEventListener('click', function () {
                select.value = button.dataset.value;
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
                sync(select);
                close(wrapper, true);
            });
            button.addEventListener('keydown', function (event) {
                var options = Array.from(menu.querySelectorAll('.nm-color-select__option'));
                var index = options.indexOf(button);
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    options[(index + (event.key === 'ArrowDown' ? 1 : options.length - 1)) % options.length]?.focus();
                } else if (event.key === 'Home' || event.key === 'End') {
                    event.preventDefault();
                    options[event.key === 'Home' ? 0 : options.length - 1]?.focus();
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    close(wrapper, true);
                }
            });
        });
        select.addEventListener('change', function () { sync(select); });
        trigger.addEventListener('keydown', function (event) {
            if (event.key !== 'ArrowDown' && event.key !== 'Enter' && event.key !== ' ') return;
            event.preventDefault();
            menu.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            (menu.querySelector('[aria-selected="true"]') || menu.querySelector('.nm-color-select__option'))?.focus();
        });
    }

    document.addEventListener('click', function (event) {
        document.querySelectorAll('[data-nm-color-select]').forEach(function (wrapper) {
            if (!wrapper.contains(event.target)) close(wrapper, false);
        });
    });

    return { sync: sync, enhance: enhance };
})();
</script>
@endonce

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
<script>window.NMStyledSelect.enhance(document.currentScript.previousElementSibling);</script>
