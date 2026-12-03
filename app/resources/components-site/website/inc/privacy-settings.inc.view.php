@props(['surface' => 'page'])

@php
    $settingsPageUrl = simple_site('studio', 'cookie-settings');
    $privacyPageUrl = simple_site('studio', 'privacy');
    $preferenceOptions = [
        'textScale' => ['1' => 'Default', '1.15' => 'Large', '1.3' => 'Extra large', '1.5' => 'Largest'],
        'contrast' => ['system' => 'Use device setting', 'normal' => 'Standard contrast', 'more' => 'Higher contrast'],
        'motion' => ['system' => 'Use device setting', 'reduce' => 'Reduce motion', 'full' => 'Allow motion'],
    ];
    $preferenceOptionStyles = array_fill_keys(array_keys($preferenceOptions['textScale']), ['color' => '#53616f', 'icon' => 'type']);
@endphp

<section class="nm-privacy-settings" data-nm-privacy-settings data-surface="{{ $surface }}" aria-label="Privacy and accessibility settings">
    @if ($surface === 'page')
        <header class="nm-privacy-settings__intro">
            <p class="nm-privacy-settings__eyebrow">Your browser, your choices</p>
            <h1 class="h1-silky">Cookie and accessibility settings</h1>
            <p>Review storage this page can access and adjust how the site appears on this device.</p>
        </header>
    @endif

    <x-webkernel-platform::section :compact="false" heading="Accessibility" description="These preferences are saved in this browser and apply to this site." icon="heroicon-o-eye">
        <div class="nm-privacy-settings__preference">
            <label for="nm-preference-text-scale-{{ $surface }}">Text size</label>
            @include('studio::styled-select.styled-select', ['id' => 'nm-preference-text-scale-' . $surface, 'name' => 'textScale', 'ariaLabel' => 'Text size', 'className' => 'nm-privacy-settings__select', 'options' => $preferenceOptions['textScale'], 'optionStyles' => $preferenceOptionStyles, 'selected' => '1'])
            <small id="nm-preference-text-scale-help-{{ $surface }}">Changes the site text size. You can change it at any time.</small>
        </div>
        <div class="nm-privacy-settings__preference">
            <label for="nm-preference-contrast-{{ $surface }}">Contrast</label>
            @include('studio::styled-select.styled-select', ['id' => 'nm-preference-contrast-' . $surface, 'name' => 'contrast', 'ariaLabel' => 'Contrast', 'className' => 'nm-privacy-settings__select', 'options' => $preferenceOptions['contrast'], 'optionStyles' => array_fill_keys(array_keys($preferenceOptions['contrast']), ['color' => '#53616f', 'icon' => 'circle-half']), 'selected' => 'system'])
        </div>
        <div class="nm-privacy-settings__preference">
            <label for="nm-preference-motion-{{ $surface }}">Motion</label>
            @include('studio::styled-select.styled-select', ['id' => 'nm-preference-motion-' . $surface, 'name' => 'motion', 'ariaLabel' => 'Motion', 'className' => 'nm-privacy-settings__select', 'options' => $preferenceOptions['motion'], 'optionStyles' => array_fill_keys(array_keys($preferenceOptions['motion']), ['color' => '#53616f', 'icon' => 'activity']), 'selected' => 'system'])
        </div>
    </x-webkernel-platform::section>
    @php
       $server_http_host  =  $_SERVER['HTTP_HOST'];
    @endphp

    <x-webkernel-platform::section :compact="false" heading="Cookies and browser storage" description="This inventory is limited to the current site in this browser." icon="heroicon-o-circle-stack">
        <p class="nm-privacy-settings__notice">Storage stays in your browser unless you submit a form or choose to send information to another service. Removing an item may reset a preference or feature. Page scripts cannot read HttpOnly cookies, storage belonging to other websites, or data blocked by your browser.</p>
        <div class="nm-privacy-settings__inventory" data-storage-inventory aria-live="polite">
            <p data-storage-status>Checking storage available to this page…</p>
            <div data-storage-list hidden></div>
        </div>
        <template data-storage-template><x-studio::card-item tag="button" icon="database" title="Browser storage" description="Storage details" trailing_icon="trash-2" /></template>
        <x-studio::card-item :href="$privacyPageUrl" icon="shield-check" title="Read the privacy policy" description="Learn what the site stores and what happens when you contact us." icon-color="gray" />
        @if ($surface === 'modal')
            <x-studio::card-item :href="$settingsPageUrl" icon="settings-2" title="Open the full settings page" description="Review browser storage and accessibility preferences on a dedicated page." icon-color="gray" />
        @endif
    </x-webkernel-platform::section>
</section>

@once
<style>
.nm-privacy-settings { display:grid; gap:1rem; color:var(--nm-ink,#18181b); font-family:var(--nm-body, sans-serif); font-size:15px; }
.nm-privacy-settings .fi-section-header-heading { color:var(--nm-ink,#18181b); font-family:var(--nm-title, sans-serif); font-size:12px; font-weight:500; letter-spacing:.16em; }
.nm-privacy-settings .fi-section-header-description { color:var(--text-secondary,#71717a); font-family:var(--nm-body,sans-serif); font-size:13px; }
.nm-privacy-settings__intro { display:grid; gap:.5rem; margin-bottom:.5rem; }
.nm-privacy-settings__intro h1 { margin:0; font-size:clamp(1.5rem,4vw,2rem); line-height:1.2; }
.nm-privacy-settings__intro p { margin:0; color:var(--text-secondary,#71717a); line-height:1.5; }
.nm-privacy-settings__intro .nm-privacy-settings__eyebrow { font-size:.75rem; font-weight:600; letter-spacing:.08em; text-transform:uppercase; }
.nm-privacy-settings__preference { display:grid; grid-template-columns:minmax(8rem,1fr) minmax(9rem,12rem); align-items:center; gap:.25rem .75rem; padding:.55rem 0; border-top:1px solid var(--border-default,#e4e4e7); }
.nm-privacy-settings__preference label { color:var(--nm-ink,#18181b); font-family:var(--nm-body,sans-serif); font-size:13px; font-weight:400; }
.nm-privacy-settings__select { display:block; width:min(12rem,100%); justify-self:end; }
.nm-privacy-settings__select .nm-color-select__native { width:100%; }
.nm-privacy-settings__select .nm-color-select__trigger:not([hidden]) { width:100%; min-height:34px; justify-content:space-between; gap:.35rem; padding:.15rem .45rem; border-color:var(--nm-line,#d8dbe0); border-radius:4px; color:var(--nm-ink,#18181b); background:transparent; font:400 12px/1.3 var(--nm-body,sans-serif); }
.nm-privacy-settings__select .nm-color-select__menu { border-color:var(--nm-line,#d8dbe0); border-radius:6px; }
.nm-privacy-settings__preference small { grid-column:1/-1; color:var(--text-secondary,#71717a); font-size:.8rem; line-height:1.45; }
.nm-privacy-settings__notice,.nm-privacy-settings__inventory>p { margin:.5rem 0; color:var(--text-secondary,#71717a); font-family:var(--nm-body,sans-serif); font-size:13px; line-height:1.5; }
.nm-privacy-settings__inventory [data-storage-list] { display:grid; margin:.5rem 0; }
.nm-privacy-settings__inventory [data-storage-list] .nm-card-item { border-top:1px solid var(--border-default,#e4e4e7); }
@media(max-width:520px) { .nm-privacy-settings__preference { grid-template-columns:1fr; } .nm-privacy-settings__preference small { grid-column:auto; } }
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const roots = document.querySelectorAll('[data-nm-privacy-settings]:not([data-ready])');
    for (const root of roots) {
        root.dataset.ready = 'true';
        const selects = root.querySelectorAll('.nm-privacy-settings__select select[name]');
        const preferences = globalThis.DependableUI?.preferences;
        const syncPreferences = () => {
            const current = preferences?.get?.();
            if (!current) return;
            for (const select of selects) {
                select.value = String(current[select.name]);
                window.NMStyledSelect?.sync?.(select);
            }
        };
        syncPreferences();
        for (const select of selects) select.addEventListener('change', () => {
            if (!preferences?.set) return;
            const value = select.name === 'textScale' ? Number(select.value) : select.value;
            preferences.set({ [select.name]: value });
        });

        const list = root.querySelector('[data-storage-list]');
        const status = root.querySelector('[data-storage-status]');
        const storageTypes = { cookie:'Cookie', localStorage:'Local storage', sessionStorage:'Session storage', indexedDB:'Database', cache:'Cached files', serviceWorker:'Background worker' };
        const refresh = async () => {
            if (!list || !status) return;
            list.replaceChildren();
            const items = [];
            try {
                for (const cookie of document.cookie.split(';')) {
                    const name = cookie.trim().split('=', 1)[0];
                    if (name) items.push({ type:'cookie', name, title:name });
                }
                for (const type of ['localStorage','sessionStorage']) {
                    const storage = window[type];
                    for (let index = 0; index < storage.length; index += 1) {
                        const name = storage.key(index);
                        if (name) items.push({ type, name, title:name });
                    }
                }
                if (window.indexedDB?.databases) for (const database of await indexedDB.databases()) if (database.name) items.push({ type:'indexedDB', name:database.name, title:database.name });
                if (window.caches) for (const name of await caches.keys()) items.push({ type:'cache', name, title:name });
                if (navigator.serviceWorker) for (const registration of await navigator.serviceWorker.getRegistrations()) items.push({ type:'serviceWorker', name:registration.scope, title:new URL(registration.scope).pathname });
            } catch { /* Storage APIs can be denied by browser settings. */ }
            for (const item of items) {
                const row = root.querySelector('[data-storage-template]')?.content.firstElementChild?.cloneNode(true);
                if (!row) continue;
                row.querySelector('[data-card-item-title]').textContent = item.title;
                row.querySelector('[data-card-item-description]').textContent = storageTypes[item.type];
                row.setAttribute('aria-label', `Remove ${storageTypes[item.type]} ${item.title}`);
                row.addEventListener('click', async () => {
                        if (item.type === 'cookie') document.cookie = `${encodeURIComponent(item.name)}=; Max-Age=0; Path=/; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
                        else if (item.type === 'localStorage') localStorage.removeItem(item.name);
                        else if (item.type === 'sessionStorage') sessionStorage.removeItem(item.name);
                        else if (item.type === 'indexedDB') await new Promise(resolve => { const request = indexedDB.deleteDatabase(item.name); request.onsuccess = request.onerror = request.onblocked = resolve; });
                        else if (item.type === 'cache') await caches.delete(item.name);
                        else if (item.type === 'serviceWorker') for (const registration of await navigator.serviceWorker.getRegistrations()) if (registration.scope === item.name) await registration.unregister();
                        await refresh();
                });
                list.append(row);
            }
            status.textContent = items.length ? 'Storage this page can currently access:' : 'No browser storage is currently visible to this page.';
            list.hidden = !items.length;
        };
        void refresh();
        window.addEventListener('storage', syncPreferences);
    }
}, { once:true });
</script>
@endonce
