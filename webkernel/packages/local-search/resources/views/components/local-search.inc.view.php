@php
    $searchUiId = $search_id;
    $searchUiLabel = $search_label;
    $searchUiPlaceholder = $search_placeholder;
    $searchUiDocuments = is_array($search_documents) ? $search_documents : [];
    $searchUiHotkeyEnabled = $search_hotkey_enabled === true || $search_hotkey_enabled === 'true';
@endphp

<section class="wk-local-search" data-local-search="{{ $searchUiId }}" data-hotkey="{{ $searchUiHotkeyEnabled ? 'true' : 'false' }}" aria-label="{{ $searchUiLabel }}">
    <div class="backdrop" data-search-backdrop></div>
    <div class="shell">
        <form class="search-bar" data-search-form>
            <label title="Search" id="{{ $searchUiId }}-label" for="{{ $searchUiId }}-input">
                <x-webkernel::icon icon="search" set="lucide" class="search-icon local-search-icon" aria-hidden="true" />
            </label>
            <div class="search-actions before">
                <x-webkernel-platform::icon-button color="gray" icon="heroicon-o-arrow-left" label="Close search" class="back-button" data-search-close />
            </div>
            <x-webkernel-platform::input :id="$searchUiId.'-input'" class="search-input" data-search-input type="search" :placeholder="$searchUiPlaceholder" maxlength="64" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="go" :aria-labelledby="$searchUiId.'-label'" aria-autocomplete="both" :aria-controls="$searchUiId.'-results'" />
            <div class="search-actions">
                <x-webkernel-platform::icon-button color="gray" icon="heroicon-o-list-bullet" label="Display detailed list" class="toggle-layout-button" data-search-details aria-pressed="false" />
                <x-webkernel-platform::icon-button color="gray" icon="heroicon-o-x-mark" label="Reset search" class="clear-button" data-search-reset :disabled="true" />
            </div>
        </form>
        <ul id="{{ $searchUiId }}-results" class="results" data-search-results role="listbox" aria-labelledby="{{ $searchUiId }}-label" aria-live="polite"></ul>
        <div class="search-keyboard-shortcuts" aria-label="Search keyboard shortcuts">
            <span><kbd><x-webkernel::icon icon="arrow-up" set="lucide" class="navigate-icon" aria-hidden="true" /></kbd><kbd><x-webkernel::icon icon="arrow-down" set="lucide" class="navigate-icon" aria-hidden="true" /></kbd> to navigate</span>
            <span><kbd><x-webkernel::icon icon="corner-down-left" set="lucide" class="navigate-icon" aria-hidden="true" /></kbd> to select</span>
            <span><kbd>esc</kbd> to close</span>
        </div>
        <script type="application/json" data-search-index>{!! json_encode($searchUiDocuments, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
    </div>
</section>
