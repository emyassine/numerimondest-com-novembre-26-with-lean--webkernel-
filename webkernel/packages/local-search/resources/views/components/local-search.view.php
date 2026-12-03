@props([
    'documents' => [],
    'id' => 'webkernel-local-search',
    'label' => 'Search documents',
    'trigger_label' => 'Search',
    'placeholder' => 'Search',
    'hotkey' => true,
])

@php
    $searchDocuments = is_array($documents) ? $documents : [];
    $searchModalId = is_string($id) && preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/D', $id) === 1 ? $id : 'webkernel-local-search';
    $searchModalIdJson = json_encode($searchModalId, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    $searchHotkeyEnabled = $hotkey === true || $hotkey === 'true';
@endphp

@once
<script src="{{ \Webkernel\Getters\GetAsset::url('webkernel/local-search', 'resources/assets/vendor/minisearch/minisearch-7.2.0.js') }}"></script>
<script src="{{ \Webkernel\Getters\GetAsset::url('webkernel/local-search', 'resources/assets/vendor/markjs/mark-8.11.1.min.js') }}"></script>
<style>
/* Adapted from VitePress local search; tokens use the host Webkernel theme. */
.wk-local-search-modal {
    --vp-local-search-bg: var(--surface-panel,#fff);
    --vp-c-divider: var(--border-default,#d4d4d8);
    --vp-c-brand-1: var(--text-accent,#3451b2);
    --vp-c-text-1: var(--text-primary,#18181b);
    --vp-c-text-2: var(--text-secondary,#71717a);
    --vp-local-search-result-bg: var(--surface-panel,#fff);
    --vp-local-search-result-border: var(--border-default,#d4d4d8);
    --vp-local-search-result-selected-bg: var(--surface-muted,#f4f4f5);
    --vp-local-search-result-selected-border: var(--text-accent,#3451b2);
    --vp-local-search-highlight-bg: var(--text-accent,#3451b2);
    --vp-local-search-highlight-text: #fff;
}
.wk-local-search-modal.fi-modal-open { position:fixed; inset:0; z-index:1000; }
.wk-local-search-modal > .fi-modal-close-overlay { z-index:60; background:rgb(0 0 0 / .6); }
.wk-local-search-modal > .fi-modal-window-ctn { z-index:60; overflow-y:auto; }
.wk-local-search-modal > .fi-modal-window-ctn > .fi-modal-window { width:100%; max-width:900px; margin:auto; padding:0; overflow:visible; border:0; background:transparent; box-shadow:none; outline:none; }
.wk-local-search-modal .fi-modal-content { display:block; gap:0; padding:0; }
.wk-local-search { position:relative; z-index:100; display:flex; justify-content:center; width:100%; pointer-events:none; color:var(--vp-c-text-1); font:400 14px/1.5 var(--nm-body,inherit); }
.wk-local-search .backdrop { display:none; }
.wk-local-search .shell { position:relative; display:flex; flex-direction:column; gap:12px; width:min(calc(100vw - 48px),900px); max-height:min(72dvh,680px); margin:0 auto; padding:12px; overflow:hidden; border-radius:6px; background:var(--vp-local-search-bg); pointer-events:auto; }
.wk-local-search .results { flex:0 1 auto; min-height:0; max-height:calc(min(72dvh,680px) - 112px); }
@media(max-width:767px) {
    .wk-local-search-modal > .fi-modal-window-ctn { display:flex; align-items:flex-start; justify-content:center; min-height:100dvh; padding:12px; overflow-y:auto; }
    .wk-local-search-modal > .fi-modal-window-ctn > .fi-modal-window { width:100%; max-width:none; margin:0; }
    .wk-local-search .shell { width:100%; max-height:calc(100dvh - 24px); gap:10px; padding:10px; border-radius:8px; }
    .wk-local-search .results { max-height:calc(100dvh - 118px); }
}
.wk-local-search .search-bar { display:flex; align-items:center; padding:0 12px; border:1px solid var(--vp-c-divider); border-radius:4px; cursor:text; }
@media(max-width:767px) { .wk-local-search .search-bar { padding:0 8px; } }
.wk-local-search .search-bar:focus-within { border-color:var(--vp-c-brand-1); }
.wk-local-search .local-search-icon { display:block; width:18px; height:18px; }
.wk-local-search .navigate-icon { width:14px; height:14px; }
.wk-local-search .search-icon { margin:8px; }
@media(max-width:767px) { .wk-local-search .search-icon { display:none; } }
.wk-local-search .search-input { width:100%; min-width:0; padding:6px 12px; border:0; outline:0; background:transparent; box-shadow:none; color:inherit; font:inherit; }
.wk-local-search .search-input:focus-visible { outline:0; box-shadow:none; }
@media(max-width:767px) { .wk-local-search .search-input { padding:6px 4px; } }
.wk-local-search .search-actions { display:flex; gap:4px; }
.wk-local-search .search-actions .fi-icon-btn { width:32px; height:32px; margin:0; padding:7px; border:0; border-radius:4px; background:transparent; box-shadow:none; color:var(--vp-c-text-2); }
.wk-local-search .search-actions .fi-icon-btn:hover { background:var(--vp-local-search-result-selected-bg); color:var(--vp-c-brand-1); }
.wk-local-search .search-actions .fi-icon-btn .fi-icon { width:18px; height:18px; }
@media(any-pointer:coarse) { .wk-local-search .search-actions { gap:8px; } }
@media(min-width:769px) { .wk-local-search .search-actions.before { display:none; } }
.wk-local-search .search-actions button { display:grid; place-items:center; padding:8px; border:0; background:transparent; color:var(--vp-c-text-2); cursor:pointer; }
.wk-local-search .search-actions button:not(:disabled):hover,.wk-local-search .toggle-layout-button.detailed-list { color:var(--vp-c-brand-1); }
.wk-local-search .search-actions button.clear-button:disabled { opacity:.37; cursor:default; }
.wk-local-search .search-keyboard-shortcuts { display:flex; flex-wrap:wrap; gap:16px; font-size:.8rem; line-height:14px; opacity:.75; }
.wk-local-search .search-keyboard-shortcuts span { display:flex; align-items:center; gap:4px; }
@media(max-width:767px) { .wk-local-search .search-keyboard-shortcuts { display:none; } }
.wk-local-search .search-keyboard-shortcuts kbd { display:inline-block; min-width:24px; padding:3px 6px; border:1px solid rgb(128 128 128 / .15); border-radius:4px; background:rgb(128 128 128 / .1); box-shadow:0 2px 2px rgb(0 0 0 / .1); text-align:center; vertical-align:middle; font:inherit; }
.wk-local-search .results { display:flex; flex-direction:column; gap:6px; overflow-x:hidden; overflow-y:auto; overscroll-behavior:contain; margin:0; padding:0; list-style:none; }
.wk-local-search .results:empty { display:none; }
.wk-local-search .result { display:flex; align-items:center; gap:8px; border:2px solid var(--vp-local-search-result-border); border-radius:4px; outline:none; line-height:1rem; text-decoration:none; transition:none; }
.wk-local-search .result>div { width:100%; margin:12px; overflow:hidden; }
@media(max-width:767px) { .wk-local-search .result>div { margin:8px; } }
.wk-local-search .titles { position:relative; z-index:1; display:flex; flex-wrap:wrap; gap:4px; padding:2px 0; }
.wk-local-search .title { display:flex; align-items:center; gap:4px; }
.wk-local-search .title.main { font-weight:500; }
.wk-local-search .title-icon { color:var(--vp-c-brand-1); font-weight:500; opacity:.5; }
.wk-local-search .title svg { opacity:.5; }
.wk-local-search .result.selected { --vp-local-search-result-bg:var(--vp-local-search-result-selected-bg); border-color:var(--vp-local-search-result-selected-border); }
.wk-local-search .excerpt-wrapper { position:relative; }
.wk-local-search .excerpt { position:relative; max-height:140px; margin-top:4px; overflow:hidden; opacity:.5; pointer-events:none; }
.wk-local-search .result.selected .excerpt { opacity:1; }
.wk-local-search .excerpt,.wk-local-search .excerpt * { font-size:.8rem !important; line-height:130% !important; }
.wk-local-search .titles mark,.wk-local-search .excerpt mark { padding:0 2px; border-radius:2px; background:var(--vp-local-search-highlight-bg); color:var(--vp-local-search-highlight-text); }
.wk-local-search .excerpt-gradient-bottom,.wk-local-search .excerpt-gradient-top { position:absolute; z-index:2; left:0; width:100%; height:8px; }
.wk-local-search .excerpt-gradient-bottom { bottom:-1px; background:linear-gradient(transparent,var(--vp-local-search-result-bg)); }
.wk-local-search .excerpt-gradient-top { top:-1px; background:linear-gradient(var(--vp-local-search-result-bg),transparent); }
.wk-local-search .result.selected .titles,.wk-local-search .result.selected .title-icon { color:var(--vp-c-brand-1); }
.wk-local-search .no-results { padding:12px; text-align:center; font-size:.9rem; }
.wk-local-search svg { flex:none; }
</style>
@endonce

<x-webkernel-platform::button color="gray" outlined icon="heroicon-o-magnifying-glass" :data-local-search-open="$searchModalId" :aria-label="$label">
    {{ $trigger_label }}
    @if ($searchHotkeyEnabled)<kbd>⌘ K</kbd>@endif
</x-webkernel-platform::button>

{{--
    Keep this Webkernel modal in its rendered DOM location.
    `teleport="body"` made the modal disappear in this app's
    deferred Alpine startup, so open-modal and the keyboard shortcut
    stopped working. Re-test both triggers before changing this.
    The open modal root owns the top stacking level so its overlay
    covers fixed site chrome such as the navigation header.
--}}
<x-webkernel-platform::modal :id="$searchModalId" width="5xl" class="wk-local-search-modal" :aria-label="$label" :autofocus="false">
    <section class="wk-local-search" data-local-search="{{ $searchModalId }}" data-hotkey="{{ $searchHotkeyEnabled ? 'true' : 'false' }}" aria-label="{{ $label }}">
        <div class="backdrop" data-search-backdrop></div>
        <div class="shell">
            <form class="search-bar" data-search-form>
                <label title="Search" id="{{ $searchModalId }}-label" for="{{ $searchModalId }}-input">
                    <x-webkernel::icon icon="search" set="lucide" class="search-icon local-search-icon" aria-hidden="true" />
                </label>
                <div class="search-actions before">
                    <x-webkernel-platform::icon-button color="gray" icon="heroicon-o-arrow-left" label="Close search" class="back-button" data-search-close />
                </div>
                <x-webkernel-platform::input :id="$searchModalId.'-input'" class="search-input" data-search-input type="search" :placeholder="$placeholder" maxlength="64" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="go" :aria-labelledby="$searchModalId.'-label'" aria-autocomplete="both" :aria-controls="$searchModalId.'-results'" />
                <div class="search-actions">
                    <x-webkernel-platform::icon-button color="gray" icon="heroicon-o-list-bullet" label="Display detailed list" class="toggle-layout-button" data-search-details aria-pressed="false" />
                    <x-webkernel-platform::icon-button color="gray" icon="heroicon-o-x-mark" label="Reset search" class="clear-button" data-search-reset :disabled="true" />
                </div>
            </form>
            <ul id="{{ $searchModalId }}-results" class="results" data-search-results role="listbox" aria-labelledby="{{ $searchModalId }}-label" aria-live="polite"></ul>
            <div class="search-keyboard-shortcuts" aria-label="Search keyboard shortcuts">
                <span><kbd><x-webkernel::icon icon="arrow-up" set="lucide" class="navigate-icon" aria-hidden="true" /></kbd><kbd><x-webkernel::icon icon="arrow-down" set="lucide" class="navigate-icon" aria-hidden="true" /></kbd> to navigate</span>
                <span><kbd><x-webkernel::icon icon="corner-down-left" set="lucide" class="navigate-icon" aria-hidden="true" /></kbd> to select</span>
                <span><kbd>esc</kbd> to close</span>
            </div>
            <script type="application/json" data-search-index>{!! json_encode($searchDocuments, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
        </div>
    </section>
</x-webkernel-platform::modal>

@once
<script>
(() => {
    const modalIdFor = component => component.dataset.localSearch;
    const initialize = (component) => {
        if (component.dataset.ready) return;
        component.dataset.ready = 'true';
        const modalId = modalIdFor(component);
        const modal = document.getElementById(modalId);
        const input = component.querySelector('[data-search-input]');
        const form = component.querySelector('[data-search-form]');
        const resultsElement = component.querySelector('[data-search-results]');
        const indexElement = component.querySelector('[data-search-index]');
        const resetButton = component.querySelector('[data-search-reset]');
        const detailsButton = component.querySelector('[data-search-details]');
        let documents = [];
        try { documents = JSON.parse(indexElement?.textContent || '[]'); } catch { return; }
        if (!input || !form || !resultsElement) return;
        if (!window.MiniSearch || !window.Mark) {
            input.disabled = true;
            const unavailable = document.createElement('li');
            unavailable.className = 'no-results';
            unavailable.textContent = 'Search is unavailable right now.';
            resultsElement.append(unavailable);
            return;
        }

        const index = new window.MiniSearch({
            fields: ['title', 'titles', 'text'],
            storeFields: ['title', 'titles', 'text'],
            searchOptions: { fuzzy: 0.2, prefix: true, boost: { title: 4, text: 2, titles: 1 } },
        });
        index.addAll(documents);

        const queryKey = 'webkernel:local-search-filter';
        const detailsKey = 'webkernel:local-search-detailed-list';
        const resultsMark = new window.Mark(resultsElement);
        let detailed = false;
        let currentResults = [];
        let selectedIndex = -1;
        let debounceTimer;
        try { input.value = sessionStorage.getItem(queryKey) || ''; } catch {}
        try { detailed = localStorage.getItem(detailsKey) === 'true'; } catch {}
        detailsButton?.classList.toggle('detailed-list', detailed);
        detailsButton?.setAttribute('aria-pressed', String(detailed));

        const updateSelection = () => {
            resultsElement.querySelectorAll('[data-index]').forEach((link, position) => {
                link.classList.toggle('selected', position === selectedIndex);
                link.parentElement?.setAttribute('aria-selected', String(position === selectedIndex));
            });
            const active = selectedIndex >= 0 ? `${modalId}-result-${selectedIndex}` : '';
            if (active) input.setAttribute('aria-activedescendant', active);
            else input.removeAttribute('aria-activedescendant');
            resultsElement.querySelector('.result.selected')?.scrollIntoView({ block: 'nearest' });
        };
        const markTerms = (terms) => {
            if (!terms.size) {
                resultsMark.unmark();
                return;
            }
            resultsMark.unmark({
                done: () => resultsMark.markRegExp(new RegExp([...terms].sort((a, b) => b.length - a.length).map((term) => `(${term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`).join('|'), 'gi')),
            });
        };
        const buildResult = (result, position) => {
            const item = document.createElement('li');
            item.id = `${modalId}-result-${position}`;
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', String(position === selectedIndex));
            const link = document.createElement('a');
            link.className = 'result';
            link.href = result.id;
            link.dataset.index = String(position);
            link.setAttribute('aria-label', [...(result.titles || []), result.title].join(' > '));
            const content = document.createElement('div');
            const titles = document.createElement('div');
            titles.className = 'titles';
            const hash = document.createElement('span');
            hash.className = 'title-icon';
            hash.textContent = '#';
            titles.append(hash);
            for (const parentTitle of result.titles || []) {
                const trail = document.createElement('span');
                trail.className = 'title';
                const text = document.createElement('span');
                text.className = 'text';
                text.textContent = parentTitle;
                trail.append(text, document.createTextNode(' '));
                const chevron = document.createElement('span');
                chevron.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>';
                trail.append(chevron.firstElementChild);
                titles.append(trail);
            }
            const mainTitle = document.createElement('span');
            mainTitle.className = 'title main';
            mainTitle.textContent = result.title || '';
            titles.append(mainTitle);
            content.append(titles);
            if (detailed) {
                const excerptWrapper = document.createElement('div');
                excerptWrapper.className = 'excerpt-wrapper';
                const excerpt = document.createElement('div');
                excerpt.className = 'excerpt';
                excerpt.setAttribute('inert', '');
                const excerptText = document.createElement('div');
                excerptText.className = 'vp-doc';
                excerptText.textContent = result.text || '';
                excerpt.append(excerptText);
                const bottom = document.createElement('div');
                bottom.className = 'excerpt-gradient-bottom';
                const top = document.createElement('div');
                top.className = 'excerpt-gradient-top';
                excerptWrapper.append(excerpt, bottom, top);
                content.append(excerptWrapper);
            }
            link.append(content);
            item.append(link);
            return item;
        };
        const render = (query) => {
            const filter = query.trim();
            try { filter ? sessionStorage.setItem(queryKey, filter) : sessionStorage.removeItem(queryKey); } catch {}
            resetButton.disabled = filter.length === 0;
            currentResults = filter ? index.search(filter).slice(0, 16) : [];
            selectedIndex = currentResults.length ? 0 : -1;
            resultsElement.replaceChildren();
            currentResults.forEach((result, position) => resultsElement.append(buildResult(result, position)));
            if (filter && currentResults.length === 0) {
                const empty = document.createElement('li');
                empty.className = 'no-results';
                empty.append(document.createTextNode('No results for “'));
                const strong = document.createElement('strong');
                strong.textContent = filter;
                empty.append(strong, document.createTextNode('”'));
                resultsElement.append(empty);
            }
            const terms = new Set(currentResults.flatMap((result) => Object.keys(result.match || {})));
            markTerms(terms);
            updateSelection();
        };
        const focusInput = (select = true) => {
            input.focus();
            if (select) input.select();
        };
        const closeModal = () => window.dispatchEvent(new CustomEvent('close-modal', { detail: { id: modalId } }));
        form.addEventListener('submit', (event) => event.preventDefault());
        input.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(() => render(input.value), 200);
        });
        modal?.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
                if (!currentResults.length) return;
                event.preventDefault();
                selectedIndex = (selectedIndex + (event.key === 'ArrowDown' ? 1 : -1) + currentResults.length) % currentResults.length;
                updateSelection();
            } else if (event.key === 'Enter' && !event.isComposing) {
                if (event.target instanceof HTMLButtonElement && event.target.type !== 'submit') return;
                if (event.target instanceof HTMLInputElement && !currentResults[selectedIndex]) {
                    event.preventDefault();
                    return;
                }
                if (currentResults[selectedIndex]) {
                    event.preventDefault();
                    window.location.assign(currentResults[selectedIndex].id);
                }
            }
        });
        resultsElement.addEventListener('mousemove', (event) => {
            const result = event.target instanceof HTMLElement ? event.target.closest('[data-index]') : null;
            if (!result) return;
            selectedIndex = Number(result.dataset.index);
            updateSelection();
        });
        resultsElement.addEventListener('click', (event) => {
            if (event.target instanceof HTMLElement && event.target.closest('[data-index]')) closeModal();
        });
        resultsElement.addEventListener('focusin', (event) => {
            const result = event.target instanceof HTMLElement ? event.target.closest('[data-index]') : null;
            if (!result) return;
            selectedIndex = Number(result.dataset.index);
            updateSelection();
        });
        resetButton.addEventListener('click', () => { input.value = ''; render(''); focusInput(false); });
        detailsButton.addEventListener('click', () => {
            if (selectedIndex < 0) return;
            detailed = !detailed;
            detailsButton.classList.toggle('detailed-list', detailed);
            detailsButton.setAttribute('aria-pressed', String(detailed));
            try { localStorage.setItem(detailsKey, String(detailed)); } catch {}
            render(input.value);
        });
        component.querySelector('[data-search-close]')?.addEventListener('click', closeModal);
        modal?.addEventListener('keydown', (event) => {
            if (event.key !== 'Tab' || !modal?.classList.contains('fi-modal-open')) return;
            const focusable = [...modal.querySelectorAll('a[href],button:not(:disabled),input:not(:disabled),[tabindex]:not([tabindex="-1"])')].filter((node) => node.getClientRects().length);
            if (!focusable.length) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        });
        window.addEventListener('open-modal', (event) => {
            if (event.detail?.id === modalId) window.setTimeout(() => focusInput(), 50);
        });
        if (input.value) render(input.value);
        window.setTimeout(() => focusInput(), 50);
    };
    const isEditingContent = (event) => {
        const target = event.target;
        return target instanceof HTMLElement && (target.isContentEditable || /^(INPUT|SELECT|TEXTAREA)$/.test(target.tagName));
    };
    const setSiteChromeBehindSearch = (isOpen) => document.documentElement.classList.toggle('wk-local-search-open', isOpen);
    window.addEventListener('open-modal', (event) => {
        if (document.getElementById(event.detail?.id)?.classList.contains('wk-local-search-modal')) setSiteChromeBehindSearch(true);
    });
    window.addEventListener('close-modal', (event) => {
        if (document.getElementById(event.detail?.id)?.classList.contains('wk-local-search-modal')) setSiteChromeBehindSearch(false);
    });
    window.addEventListener('close-modal-quietly', (event) => {
        if (document.getElementById(event.detail?.id)?.classList.contains('wk-local-search-modal')) setSiteChromeBehindSearch(false);
    });
    document.addEventListener('modal-closed', (event) => {
        if (document.getElementById(event.detail?.id)?.classList.contains('wk-local-search-modal')) setSiteChromeBehindSearch(false);
    });
    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element ? event.target.closest('[data-local-search-open]') : null;
        if (!trigger) return;
        event.preventDefault();
        window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: trigger.dataset.localSearchOpen } }));
    });
    window.addEventListener('keydown', (event) => {
        const component = document.querySelector('[data-local-search][data-hotkey="true"]');
        if (!component) return;
        const modalId = modalIdFor(component);
        const shortcut = (event.key.toLowerCase() === 'k' && (event.metaKey || event.ctrlKey)) || (!isEditingContent(event) && event.key === '/');
        if (!shortcut) return;
        event.preventDefault();
        const modal = document.getElementById(modalId);
        if (modal?.classList.contains('fi-modal-open')) {
            modal.querySelector('[data-search-input]')?.focus();
            return;
        }
        window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: modalId } }));
    });
    document.addEventListener('x-modal-opened', (event) => {
        const modalId = event.detail?.id;
        if (typeof modalId !== 'string' || modalId === '') return;
        const component = document.querySelector(`[data-local-search="${CSS.escape(modalId)}"]`);
        if (component) {
            setSiteChromeBehindSearch(true);
            initialize(component);
        }
    });
    document.querySelectorAll('[data-local-search]').forEach(initialize);
})();
</script>
@endonce
