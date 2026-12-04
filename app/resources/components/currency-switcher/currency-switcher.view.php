@props([
    'currency' => 'MAD',
    'currency_options' => [],
    'default_currency' => 'MAD',
    'show_symbol' => false,
    'site_prefix' => '',
    'current_path' => '/',
    'trigger_role' => null,
    'trigger_tabindex' => null,
    'trigger_label' => null,
    'trigger_icon' => null,
])
@php
    // Callers pass the site's already ordered public currency options. Sorting
    // them again here repeats configuration and rate snapshot lookup during
    // both desktop and mobile navigation rendering.
    $ordered_currency_options = $currency_options;
@endphp
@once
<style>
    .nm-currency-switcher-trigger {
        min-height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 0;
        border: 0;
        color: inherit;
        background: transparent;
        font: 400 10px/1.2 var(--nm-body);
        letter-spacing: .12em;
        text-transform: uppercase;
        cursor: pointer;
    }
    .nm-currency-switcher-trigger svg {
        width: 11px;
        height: 11px;
    }
    .nm-currency-switcher-trigger--nav-row {
        box-sizing:border-box;
        width:100%;
        min-height:48px;
        justify-content:space-between;
        padding:10px 8px;
        font:inherit;
        letter-spacing:normal;
        text-transform:none;
    }
    .nm-currency-switcher-trigger--nav-row > svg {
        width:14px;
        height:14px;
        flex:0 0 auto;
    }
    .nm-currency-switcher-trigger-label {
        display:inline-flex;
        align-items:center;
        gap:10px;
        margin-right:auto;
        text-align:start;
    }
    .nm-currency-switcher-trigger-label svg {
        width:16px;
        height:16px;
        flex:0 0 auto;
    }
    .nm-currency-switcher-item {
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
        white-space: nowrap;
        line-height: 1.25;
    }
    .nm-currency-switcher-flag {
        flex: 0 0 18px;
        width: 18px;
        height: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
    }
    .nm-currency-switcher-flag svg,
    .nm-currency-switcher-flag img {
        display: block;
        width: 16px;
        height: 12px;
        object-fit: cover;
        border-radius: 2px;
    }
    .nm-currency-switcher-label {
        flex: 1 1 auto;
        min-width: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        text-align: start;
        line-height: 1.25;
    }
    .nm-currency-switcher-code {
        flex: 0 0 auto;
        white-space: nowrap;
        line-height: 1.25;
    }
    .nm-currency-switcher-symbol {
        flex: 0 0 auto;
        margin-left: auto;
        white-space: nowrap;
        line-height: 1.25;
        text-align: right;
    }
</style>
@endonce
@if (count($currency_options) > 1)
    <x-webkernel-platform::dropdown
        placement="bottom-end"
        width="xs"
        offset="4"
        maxHeight="min(60dvh, 24rem)"
        shift
        teleport>
        <x-slot name="trigger">
            <button
                type="button"
                class="nm-currency-switcher-trigger @if (filled($trigger_label)) nm-currency-switcher-trigger--nav-row @endif"
                @if (filled($trigger_role)) role="{{ $trigger_role }}" @endif
                @if (filled($trigger_tabindex)) tabindex="{{ $trigger_tabindex }}" @endif
                aria-label="Currency {{ $currency }}; choose quote currency">
                @if (filled($trigger_label))
                    <span class="nm-currency-switcher-trigger-label">
                        @if (filled($trigger_icon))
                            <x-webkernel::icon :icon="$trigger_icon" set="lucide" width="16" height="16" aria-hidden="true" />
                        @endif
                        <span>{{ $trigger_label }}</span>
                    </span>
                @endif
                <span>{{ $currency }}</span>
                <x-webkernel::icon
                    icon="chevron-down"
                    set="lucide"
                    width="12"
                    height="12"
                    aria-hidden="true"
                />
            </button>
        </x-slot>
        <form
            action="{{ rtrim($site_prefix, '/') }}/currency"
            method="post">
            @csrf
            <input
                type="hidden"
                name="return_to"
                value="{{ $current_path }}">
            <x-webkernel-platform::dropdown.list>
                @foreach ($ordered_currency_options as $currency_code => $option)
                    <button class="fi-dropdown-list-item" role="menuitem" tabindex="-1" type="submit" name="currency" value="{{ $currency_code }}" @if ($currency === $currency_code) aria-current="true" @endif>
                        <span class="nm-currency-switcher-item">
                            <span
                                class="nm-currency-switcher-flag"
                                aria-hidden="true">
                                  {!! flag_markup($option['flag'] ?? '') !!}
                            </span>
                            <span class="nm-currency-switcher-label">
                                {{ $option['label'] ?? $currency_code }}
                            </span>
                            <small class="nm-currency-switcher-code">
                                {{ $currency_code }}
                            </small>
                            @if ($show_symbol && is_string($option['symbol'] ?? null))
                                <bdi
                                    class="nm-currency-switcher-symbol"
                                    aria-hidden="true">
                                  {{ $option['symbol'] }}
                                </bdi>
                            @endif
                        </span>
                    </button>
                @endforeach
            </x-webkernel-platform::dropdown.list>
        </form>
    </x-webkernel-platform::dropdown>
@endif
