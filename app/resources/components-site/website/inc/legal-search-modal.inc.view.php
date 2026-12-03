@props(['search_documents' => []])

@php
    $legalSearchDocuments = is_array($search_documents) ? $search_documents : [];
@endphp

@once
<script src="{{ \Webkernel\Getters\GetAsset::url('numerimondes/website', 'app/resources/assets/vendor/minisearch/minisearch-7.2.0.js') }}"></script>
<script src="{{ \Webkernel\Getters\GetAsset::url('numerimondes/website', 'app/resources/assets/vendor/markjs/mark-8.11.1.min.js') }}"></script>
<style>
/* VitePress VPLocalSearchBox.vue styles, mapped to the Numerimondes/Webkernel theme tokens. */
.nm-legal-search-modal {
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
.nm-legal-search-modal > .fi-modal-close-overlay { background:rgb(0 0 0 / .6); }
.nm-legal-search-modal > .fi-modal-window-ctn { display:flex; align-items:flex-start; justify-content:center; overflow-y:auto; padding:0; }
.nm-legal-search-modal > .fi-modal-window-ctn > .fi-modal-window { position:relative; inset:auto; display:block; width:100%; max-width:none; height:auto; min-height:0; max-height:none; margin:0; padding:0; overflow:visible; border:0; border-radius:0; background:transparent; box-shadow:none; outline:none; }
.nm-legal-search-modal .fi-modal-content { display:contents; padding:0; }
.VPLocalSearchBox { position:relative; z-index:100; display:flex; justify-content:center; width:100%; pointer-events:none; color:var(--vp-c-text-1); font:400 14px/1.5 var(--nm-body,inherit); }
.VPLocalSearchBox .backdrop { display:none; }
.VPLocalSearchBox .shell { position:relative; display:flex; flex-direction:column; gap:16px; width:min(calc(100vw - 60px),900px); height:min-content; max-height:min(calc(100vh - 128px),900px); margin:64px auto; padding:12px; overflow:hidden; border-radius:6px; background:var(--vp-local-search-bg); pointer-events:auto; }
@media(max-width:767px) { .VPLocalSearchBox .shell { width:100vw; height:100dvh; max-height:none; margin:0; border-radius:0; } }
.VPLocalSearchBox .search-bar { display:flex; align-items:center; padding:0 12px; border:1px solid var(--vp-c-divider); border-radius:4px; cursor:text; }
@media(max-width:767px) { .VPLocalSearchBox .search-bar { padding:0 8px; } }
.VPLocalSearchBox .search-bar:focus-within { border-color:var(--vp-c-brand-1); }
.VPLocalSearchBox .local-search-icon { display:block; width:18px; height:18px; }
.VPLocalSearchBox .navigate-icon { width:14px; height:14px; }
.VPLocalSearchBox .search-icon { margin:8px; }
@media(max-width:767px) { .VPLocalSearchBox .search-icon { display:none; } }
.VPLocalSearchBox .search-input { width:100%; min-width:0; padding:6px 12px; border:0; outline:0; background:transparent; box-shadow:none; color:inherit; font:inherit; }
.VPLocalSearchBox .search-input:focus-visible { outline:0; box-shadow:none; }
@media(max-width:767px) { .VPLocalSearchBox .search-input { padding:6px 4px; } }
.VPLocalSearchBox .search-actions { display:flex; gap:4px; }
.VPLocalSearchBox .search-actions .fi-icon-btn { width:32px; height:32px; margin:0; padding:7px; border:0; border-radius:4px; background:transparent; box-shadow:none; color:var(--vp-c-text-2); }
.VPLocalSearchBox .search-actions .fi-icon-btn:hover { background:var(--vp-local-search-result-selected-bg); color:var(--vp-c-brand-1); }
.VPLocalSearchBox .search-actions .fi-icon-btn .fi-icon { width:18px; height:18px; }
@media(any-pointer:coarse) { .VPLocalSearchBox .search-actions { gap:8px; } }
@media(min-width:769px) { .VPLocalSearchBox .search-actions.before { display:none; } }
.VPLocalSearchBox .search-actions button { display:grid; place-items:center; padding:8px; border:0; background:transparent; color:var(--vp-c-text-2); cursor:pointer; }
.VPLocalSearchBox .search-actions button:not(:disabled):hover,.VPLocalSearchBox .toggle-layout-button.detailed-list { color:var(--vp-c-brand-1); }
.VPLocalSearchBox .search-actions button.clear-button:disabled { opacity:.37; cursor:default; }
.VPLocalSearchBox .search-keyboard-shortcuts { display:flex; flex-wrap:wrap; gap:16px; font-size:.8rem; line-height:14px; opacity:.75; }
.VPLocalSearchBox .search-keyboard-shortcuts span { display:flex; align-items:center; gap:4px; }
@media(max-width:767px) { .VPLocalSearchBox .search-keyboard-shortcuts { display:none; } }
.VPLocalSearchBox .search-keyboard-shortcuts kbd { display:inline-block; min-width:24px; padding:3px 6px; border:1px solid rgb(128 128 128 / .15); border-radius:4px; background:rgb(128 128 128 / .1); box-shadow:0 2px 2px rgb(0 0 0 / .1); text-align:center; vertical-align:middle; font:inherit; }
.VPLocalSearchBox .results { display:flex; flex-direction:column; gap:6px; overflow-x:hidden; overflow-y:auto; overscroll-behavior:contain; margin:0; padding:0; list-style:none; }
.VPLocalSearchBox .results:empty { display:none; }
.VPLocalSearchBox .result { display:flex; align-items:center; gap:8px; border:2px solid var(--vp-local-search-result-border); border-radius:4px; outline:none; line-height:1rem; text-decoration:none; transition:none; }
.VPLocalSearchBox .result>div { width:100%; margin:12px; overflow:hidden; }
@media(max-width:767px) { .VPLocalSearchBox .result>div { margin:8px; } }
.VPLocalSearchBox .titles { position:relative; z-index:1; display:flex; flex-wrap:wrap; gap:4px; padding:2px 0; }
.VPLocalSearchBox .title { display:flex; align-items:center; gap:4px; }
.VPLocalSearchBox .title.main { font-weight:500; }
.VPLocalSearchBox .title-icon { color:var(--vp-c-brand-1); font-weight:500; opacity:.5; }
.VPLocalSearchBox .title svg { opacity:.5; }
.VPLocalSearchBox .result.selected { --vp-local-search-result-bg:var(--vp-local-search-result-selected-bg); border-color:var(--vp-local-search-result-selected-border); }
.VPLocalSearchBox .excerpt-wrapper { position:relative; }
.VPLocalSearchBox .excerpt { position:relative; max-height:140px; margin-top:4px; overflow:hidden; opacity:.5; pointer-events:none; }
.VPLocalSearchBox .result.selected .excerpt { opacity:1; }
.VPLocalSearchBox .excerpt,.VPLocalSearchBox .excerpt * { font-size:.8rem !important; line-height:130% !important; }
.VPLocalSearchBox .titles mark,.VPLocalSearchBox .excerpt mark { padding:0 2px; border-radius:2px; background:var(--vp-local-search-highlight-bg); color:var(--vp-local-search-highlight-text); }
.VPLocalSearchBox .excerpt-gradient-bottom,.VPLocalSearchBox .excerpt-gradient-top { position:absolute; z-index:2; left:0; width:100%; height:8px; }
.VPLocalSearchBox .excerpt-gradient-bottom { bottom:-1px; background:linear-gradient(transparent,var(--vp-local-search-result-bg)); }
.VPLocalSearchBox .excerpt-gradient-top { top:-1px; background:linear-gradient(var(--vp-local-search-result-bg),transparent); }
.VPLocalSearchBox .result.selected .titles,.VPLocalSearchBox .result.selected .title-icon { color:var(--vp-c-brand-1); }
.VPLocalSearchBox .no-results { padding:12px; text-align:center; font-size:.9rem; }
.VPLocalSearchBox svg { flex:none; }
</style>
@endonce

<x-webkernel-platform::modal id="nm-legal-search-modal" width="screen" class="nm-legal-search-modal" aria-label="Search legal documents" :autofocus="false" :close-button="false">
    <section class="VPLocalSearchBox" data-legal-local-search aria-label="Search legal documents">
        <div class="backdrop" data-search-backdrop></div>
        <div class="shell">
            <form class="search-bar" data-search-form>
                <label title="Search" id="nm-legal-search-label" for="nm-legal-search-input">
                    <x-webkernel::icon icon="magnifying-glass" set="heroicons" class="search-icon local-search-icon" aria-hidden="true" />
                </label>
                <div class="search-actions before">
                    <x-webkernel-platform::icon-button color="gray" icon="heroicon-o-arrow-left" label="Close search" class="back-button" data-search-close />
                </div>
                <x-webkernel-platform::input id="nm-legal-search-input" class="search-input" data-search-input type="search" placeholder="Search" maxlength="64" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="go" aria-labelledby="nm-legal-search-label" aria-autocomplete="both" aria-controls="nm-legal-search-results" />
                <div class="search-actions">
                    <x-webkernel-platform::icon-button color="gray" icon="heroicon-o-list-bullet" label="Display detailed list" class="toggle-layout-button" data-search-details aria-pressed="false" />
                    <x-webkernel-platform::icon-button color="gray" icon="heroicon-o-x-mark" label="Reset search" class="clear-button" data-search-reset :disabled="true" />
                </div>
            </form>
            <ul id="nm-legal-search-results" class="results" data-search-results role="listbox" aria-labelledby="nm-legal-search-label" aria-live="polite"></ul>
            <div class="search-keyboard-shortcuts" aria-label="Search keyboard shortcuts">
                <span><kbd><x-webkernel::icon icon="arrow-up" set="heroicons" class="navigate-icon" aria-hidden="true" /></kbd><kbd><x-webkernel::icon icon="arrow-down" set="heroicons" class="navigate-icon" aria-hidden="true" /></kbd> to navigate</span>
                <span><kbd><x-webkernel::icon icon="corner-down-left" set="lucide" class="navigate-icon" aria-hidden="true" /></kbd> to select</span>
                <span><kbd>esc</kbd> to close</span>
            </div>
            <script type="application/json" data-search-index>{!! json_encode($legalSearchDocuments, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
        </div>
    </section>
</x-webkernel-platform::modal>

<script>
(() => {
    const modalId = 'nm-legal-search-modal';
    const initialize = (component) => {
        if (component.dataset.ready) return;
        component.dataset.ready = 'true';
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

        const queryKey = 'vitepress:local-search-filter';
        const detailsKey = 'vitepress:local-search-detailed-list';
        const resultsMark = new window.Mark(resultsElement);
        let detailed = false;
        let currentResults = [];
        let selectedIndex = -1;
        let debounceTimer;
        let hasSearchHistoryEntry = false;
        try { input.value = sessionStorage.getItem(queryKey) || ''; } catch {}
        try { detailed = localStorage.getItem(detailsKey) === 'true'; } catch {}
        detailsButton?.classList.toggle('detailed-list', detailed);
        detailsButton?.setAttribute('aria-pressed', String(detailed));

        const updateSelection = () => {
            resultsElement.querySelectorAll('[data-index]').forEach((link, position) => {
                link.classList.toggle('selected', position === selectedIndex);
                link.parentElement?.setAttribute('aria-selected', String(position === selectedIndex));
            });
            const active = selectedIndex >= 0 ? `nm-legal-search-result-${selectedIndex}` : '';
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
            item.id = `nm-legal-search-result-${position}`;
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
        const openModal = () => {
            if (isOpen()) { focusInput(); return; }
            try {
                history.pushState({ localSearch: true }, '', location.href);
                hasSearchHistoryEntry = true;
            } catch {}
            window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: modalId } }));
            window.setTimeout(() => focusInput(), 50);
        };
        const isEditingContent = (event) => {
            const target = event.target;
            return target instanceof HTMLElement && (target.isContentEditable || /^(INPUT|SELECT|TEXTAREA)$/.test(target.tagName));
        };
        const isOpen = () => modal?.classList.contains('fi-modal-open');
        const hotkey = (event) => {
            if ((event.key.toLowerCase() === 'k' && (event.metaKey || event.ctrlKey)) || (!isEditingContent(event) && event.key === '/')) {
                event.preventDefault();
                if (!isOpen()) openModal();
                else focusInput();
            }
        };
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
            if (event.key !== 'Tab' || !isOpen()) return;
            const focusable = [...modal.querySelectorAll('a[href],button:not(:disabled),input:not(:disabled),[tabindex]:not([tabindex="-1"])')].filter((node) => node.getClientRects().length);
            if (!focusable.length) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        });
        window.addEventListener('keydown', hotkey);
        window.addEventListener('open-modal', (event) => {
            if (event.detail?.id === modalId) window.setTimeout(() => focusInput(), 50);
        });
        window.addEventListener('close-modal', (event) => {
            if (event.detail?.id !== modalId || !hasSearchHistoryEntry) return;
            hasSearchHistoryEntry = false;
            history.back();
        });
        window.addEventListener('popstate', () => {
            if (!hasSearchHistoryEntry) return;
            hasSearchHistoryEntry = false;
            if (isOpen()) closeModal();
        });
        if (input.value) render(input.value);
    };
    document.querySelectorAll('[data-legal-local-search]').forEach(initialize);
})();
</script>
