@props(['surface' => 'page'])

@php
    $settingsPageUrl = simple_site('studio', 'cookie-settings');
    $privacyPageUrl = simple_site('studio', 'privacy');
@endphp

<section class="grid gap-4 text-[15px] text-gray-900" data-nm-privacy-settings data-surface="{{ $surface }}" aria-label="Privacy and accessibility settings">
    @if ($surface === 'page')
        <header class="grid gap-2 mb-2">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Your browser, your choices</p>
            <h1 class="h1-silky">Cookie and accessibility settings</h1>
            <p class="text-sm text-gray-500">Review storage this page can access and adjust how the site appears on this device.</p>
        </header>
    @endif

    <x-webkernel-platform::section class="nm-privacy-settings__section" :compact="false" heading="Accessibility" description="These preferences are saved in this browser and apply to this site." icon="heroicon-o-eye">
        <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_12rem] items-center gap-2 sm:gap-3 border-t border-gray-200 py-2">
            <label for="nm-preference-text-scale-{{ $surface }}">Text size</label>
            <x-webkernel-platform::input.wrapper>
                <x-webkernel-platform::input.select :id="'nm-preference-text-scale-' . $surface" data-preference="textScale" aria-label="Text size">
                    <option value="1">Default</option><option value="1.15">Large</option><option value="1.3">Extra large</option><option value="1.5">Largest</option>
                </x-webkernel-platform::input.select>
            </x-webkernel-platform::input.wrapper>
            <small class="sm:col-span-2 text-xs text-gray-500" id="nm-preference-text-scale-help-{{ $surface }}">Changes the site text size. You can change it at any time.</small>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_12rem] items-center gap-2 sm:gap-3 border-t border-gray-200 py-2">
            <label for="nm-preference-contrast-{{ $surface }}">Contrast</label>
            <x-webkernel-platform::input.wrapper>
                <x-webkernel-platform::input.select :id="'nm-preference-contrast-' . $surface" data-preference="contrast" aria-label="Contrast">
                    <option value="system">Use device setting</option><option value="normal">Standard contrast</option><option value="more">Higher contrast</option>
                </x-webkernel-platform::input.select>
            </x-webkernel-platform::input.wrapper>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_12rem] items-center gap-2 sm:gap-3 border-t border-gray-200 py-2">
            <label for="nm-preference-motion-{{ $surface }}">Motion</label>
            <x-webkernel-platform::input.wrapper>
                <x-webkernel-platform::input.select :id="'nm-preference-motion-' . $surface" data-preference="motion" aria-label="Motion">
                    <option value="system">Use device setting</option><option value="reduce">Reduce motion</option><option value="full">Allow motion</option>
                </x-webkernel-platform::input.select>
            </x-webkernel-platform::input.wrapper>
        </div>
    </x-webkernel-platform::section>
    <x-webkernel-platform::section :compact="false" heading="Cookies and browser storage" description="This inventory is limited to the current site in this browser." icon="heroicon-o-circle-stack">
        <p class="my-2 text-sm text-gray-500" data-storage-note>Storage stays in your browser unless you submit a form or choose to send information to another service. Removing an item may reset a preference or feature. Page scripts cannot read HttpOnly cookies, storage belonging to other websites, or data blocked by your browser.</p>
        <div class="grid" data-storage-inventory aria-live="polite">
            <p class="my-2 text-sm text-gray-500" data-storage-status>Checking storage available to this page…</p>
            <div class="grid" data-storage-list hidden></div>
        </div>
        <x-studio::card-item :href="$privacyPageUrl" icon="shield-check" title="Read the privacy policy" description="Learn what the site stores and what happens when you contact us." icon-color="gray" />
        @if ($surface === 'modal')
            <x-studio::card-item :href="$settingsPageUrl" icon="settings-2" title="Open the full settings page" description="Review browser storage and accessibility preferences on a dedicated page." icon-color="gray" />
        @endif
        <template data-storage-template><x-studio::card-item tag="button" icon="database" title="Browser storage" description="Storage details" trailing_icon="trash-2" /></template>
    </x-webkernel-platform::section>
</section>

@once
<script>
const initPrivacySettings = () => {
    const roots = document.querySelectorAll('[data-nm-privacy-settings]:not([data-ready])');
    for (const root of roots) {
        root.dataset.ready = 'true';
        const selects = root.querySelectorAll('[data-preference]');
        const preferences = globalThis.DependableUI?.preferences;
        const syncPreferences = () => {
            const current = preferences?.get?.();
            if (!current) return;
            for (const select of selects) select.value = String(current[select.dataset.preference]);
        };
        syncPreferences();
        for (const select of selects) select.addEventListener('change', () => {
            if (!preferences?.set) return;
            const value = select.dataset.preference === 'textScale' ? Number(select.value) : select.value;
            preferences.set({ [select.dataset.preference]: value });
        });

        const list = root.querySelector('[data-storage-list]');
        const status = root.querySelector('[data-storage-status]');
        const storageTypes = { cookie:'Cookie', localStorage:'Local storage', sessionStorage:'Session storage', indexedDB:'Database', cache:'Cached files', serviceWorker:'Background worker' };
        const appendItem = item => {
            const row = root.querySelector('[data-storage-template]')?.content.firstElementChild?.cloneNode(true);
            if (!row) return;
            row.querySelector('[data-card-item-title]').textContent = item.title;
            row.querySelector('[data-card-item-description]').textContent = storageTypes[item.type];
            row.setAttribute('aria-label', `Remove ${storageTypes[item.type]} ${item.title}`);
            row.addEventListener('click', async () => {
                try {
                    if (item.type === 'cookie') document.cookie = `${encodeURIComponent(item.name)}=; Max-Age=0; Path=/; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
                    else if (item.type === 'localStorage') localStorage.removeItem(item.name);
                    else if (item.type === 'sessionStorage') sessionStorage.removeItem(item.name);
                    else if (item.type === 'indexedDB') await new Promise(resolve => { const request = indexedDB.deleteDatabase(item.name); request.onsuccess = request.onerror = request.onblocked = resolve; });
                    else if (item.type === 'cache') await caches.delete(item.name);
                    else if (item.type === 'serviceWorker') for (const registration of await navigator.serviceWorker.getRegistrations()) if (registration.scope === item.name) await registration.unregister();
                    await refresh();
                } catch { status.textContent = 'This item could not be removed by the browser.'; }
            });
            list.append(row);
        };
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
            } catch { /* Storage APIs can be denied by browser settings. */ }
            items.forEach(appendItem);
            status.textContent = items.length ? 'Storage this page can currently access:' : 'No readable cookies or browser storage found yet.';
            list.hidden = items.length === 0;
            const extras = await Promise.allSettled([
                window.indexedDB?.databases ? indexedDB.databases() : Promise.resolve([]),
                window.caches ? caches.keys() : Promise.resolve([]),
                navigator.serviceWorker ? navigator.serviceWorker.getRegistrations() : Promise.resolve([]),
            ]);
            const extraItems = [];
            for (const database of extras[0].status === 'fulfilled' ? extras[0].value : []) if (database.name) extraItems.push({ type:'indexedDB', name:database.name, title:database.name });
            for (const name of extras[1].status === 'fulfilled' ? extras[1].value : []) extraItems.push({ type:'cache', name, title:name });
            for (const registration of extras[2].status === 'fulfilled' ? extras[2].value : []) extraItems.push({ type:'serviceWorker', name:registration.scope, title:new URL(registration.scope).pathname });
            extraItems.forEach(appendItem);
            if (extraItems.length) {
                status.textContent = 'Storage this page can currently access:';
                list.hidden = false;
            }
        };
        void refresh();
        window.addEventListener('storage', syncPreferences);
    }
};
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPrivacySettings, { once:true });
    setTimeout(initPrivacySettings, 0);
}
else initPrivacySettings();
</script>
@endonce
