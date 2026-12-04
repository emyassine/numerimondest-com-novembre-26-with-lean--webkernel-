@props(['surface' => 'page'])

@php
    $settingsPageUrl = simple_site('studio', 'settings');
    $privacyPageUrl = simple_site('studio', 'legal/privacy');
@endphp

@once
<style>
.nm-privacy-settings { display:grid; gap:1rem; color:var(--nm-ink,#18181b); }
.nm-settings-page { box-sizing:border-box; width:min(100%,820px); min-width:0; margin:0 auto; padding:9rem 0px 6rem; }
.nm-privacy-settings > .fi-section { min-width:0; width:100%; }
.nm-privacy-settings .fi-section-header-content,.nm-privacy-settings .fi-section-header-text-ctn { min-width:0; }
.nm-privacy-settings .fi-section-header-heading,.nm-privacy-settings .fi-section-header-description { overflow-wrap:anywhere; }
.nm-privacy-settings__intro { display:grid; gap:.5rem; margin-bottom:.5rem; }
.nm-privacy-settings__eyebrow { margin:0; color:var(--text-secondary,#71717a); font-size:.75rem; font-weight:600; letter-spacing:.08em; text-transform:uppercase; }
.nm-privacy-settings__intro h1 { margin:0; }
.nm-privacy-settings__intro-copy { margin:0; color:var(--text-secondary,#71717a); font-size:.9rem; }
.nm-privacy-settings__preference { display:flex; justify-content:flex-end; }
.nm-privacy-settings__trigger { width:min(12rem,100%); justify-content:space-between; }
.nm-privacy-settings__trigger-content,.nm-privacy-settings__option { display:flex; align-items:center; gap:.55rem; }
.nm-privacy-settings__option-icon,.nm-privacy-settings__trigger-icon { display:inline-flex; flex:0 0 auto; }
.nm-privacy-settings__notice,.nm-privacy-settings__status { margin:.5rem 0; color:var(--text-secondary,#71717a); font-size:.85rem; }
.nm-privacy-settings__inventory,.nm-privacy-settings__storage-list { display:grid; }
@media(max-width:600px) {
    .nm-settings-page { padding:7rem 0px 4rem; }
    .nm-privacy-settings { gap:.75rem; }
    .nm-privacy-settings__preference { width:100%; justify-content:stretch; margin-bottom:0.5rem;}
    .nm-privacy-settings__trigger { width:100%; }
}
</style>
@endonce

<section class="nm-privacy-settings" data-nm-privacy-settings data-surface="{{ $surface }}" aria-label="Privacy and accessibility settings">
    @if ($surface === 'page')
        <header class="nm-privacy-settings__intro">
            <x-text tag="eyebrow" class="nm-privacy-settings__eyebrow">Your browser, your choices</x-text>
            <x-text tag="h1-silky">Cookie and accessibility settings</x-text>
            <x-text tag="p" class="nm-privacy-settings__intro-copy">Review storage this page can access and adjust how the site appears on this device.</x-text>
        </header>
    @endif
    @php
        $accessibilityPreferences = [
        [
            'key' => 'textScale',
            'label' => 'Text size',
            'help' => 'Changes the site text size. You can change it at any time.',
            'options' => [
                ['value' => '1', 'label' => 'Default', 'icon' => 'type'],
                ['value' => '1.15', 'label' => 'Large', 'icon' => 'text-cursor'],
                ['value' => '1.3', 'label' => 'Extra large', 'icon' => 'case-sensitive'],
                ['value' => '1.5', 'label' => 'Largest', 'icon' => 'text'],
            ],
        ],
        [
            'key' => 'contrast',
            'label' => 'Contrast',
            'options' => [
                ['value' => 'system', 'label' => 'Use device setting', 'icon' => 'monitor'],
                ['value' => 'normal', 'label' => 'Standard contrast', 'icon' => 'sun'],
                ['value' => 'more', 'label' => 'Higher contrast', 'icon' => 'contrast'],
            ],
        ],
        [
            'key' => 'motion',
            'label' => 'Motion',
            'options' => [
                ['value' => 'system', 'label' => 'Use device setting', 'icon' => 'monitor'],
                ['value' => 'reduce', 'label' => 'Reduce motion', 'icon' => 'accessibility'],
                ['value' => 'full', 'label' => 'Allow motion', 'icon' => 'move'],
            ],
        ],
      ];
    @endphp
    @foreach ($accessibilityPreferences as $preference)
        @php $preferenceOptions = $preference['options']; @endphp
        <x-webkernel-platform::section
            :compact="true"
            :heading="$preference['label']"
            :description="$preference['help'] ?? 'Choose how this site appears on your device.'"
            icon="heroicon-o-eye"
        >
            <x-slot name="afterHeader">
                <div class="nm-privacy-settings__preference">
                <x-webkernel-platform::dropdown placement="bottom-start" size offset="4" shift>
                    <x-slot name="trigger">
                        <x-webkernel-platform::button color="gray" outlined size="sm" class="nm-privacy-settings__trigger" aria-label="{{ $preference['label'] }}: {{ $preferenceOptions[0]['label'] }}" :data-preference-trigger-label="$preference['label']">
                            <span class="nm-privacy-settings__trigger-content">
                                <span class="nm-privacy-settings__trigger-icon" data-preference-icon="{{ $preference['key'] }}">{!! icon($preferenceOptions[0]['icon'], set: 'lucide', width: 16, height: 16, attributes: ['aria-hidden' => true]) !!}</span>
                                <span class="nm-privacy-settings__trigger-label" data-preference-label="{{ $preference['key'] }}">{{ $preferenceOptions[0]['label'] }}</span>
                            </span>
                            <x-webkernel::icon icon="chevron-down" set="lucide" width="14" height="14" aria-hidden="true" />
                        </x-webkernel-platform::button>
                    </x-slot>
                    <x-webkernel-platform::dropdown.list>
                        @foreach ($preferenceOptions as $option)
                            <x-webkernel-platform::dropdown.list.item
                                :data-preference-option="$preference['key']"
                                :data-value="$option['value']"
                                :data-label="$option['label']"
                                :data-icon="$option['icon']"
                            >
                                <span class="nm-privacy-settings__option">
                                    <span class="nm-privacy-settings__option-icon" data-preference-option-icon>{!! icon($option['icon'], set: 'lucide', width: 16, height: 16, attributes: ['aria-hidden' => true]) !!}</span>
                                    <span>{{ $option['label'] }}</span>
                                </span>
                            </x-webkernel-platform::dropdown.list.item>
                        @endforeach
                    </x-webkernel-platform::dropdown.list>
                </x-webkernel-platform::dropdown>
                </div>
            </x-slot>
        </x-webkernel-platform::section>
    @endforeach
    <x-webkernel-platform::section :compact="false" heading="Cookies and browser storage" description="This inventory is limited to the current site in this browser." icon="heroicon-o-circle-stack">
        <x-text tag="p" class="nm-privacy-settings__notice" data-storage-note>Storage stays in your browser unless you submit a form or choose to send information to another service. Removing an item may reset a preference or feature. Page scripts cannot read HttpOnly cookies, storage belonging to other websites, or data blocked by your browser.</x-text>
        <div class="nm-privacy-settings__inventory" data-storage-inventory aria-live="polite">
            <x-text tag="p" class="nm-privacy-settings__status" data-storage-status>Checking storage available to this page…</x-text>
            <div class="nm-privacy-settings__storage-list" data-storage-list hidden></div>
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
        const preferences = globalThis.DependableUI?.preferences;
        if (!preferences?.get || !preferences?.set) continue;
        root.dataset.ready = 'true';
        const syncPreferences = () => {
            const current = preferences?.get?.();
            if (!current) return;
            for (const trigger of root.querySelectorAll('[data-preference-label]')) {
                const key = trigger.dataset.preferenceLabel;
                const value = String(current[key]);
                const option = [...document.querySelectorAll('[data-preference-option]')].find(item => item.dataset.preferenceOption === key && item.dataset.value === value);
                if (option) {
                    trigger.textContent = option.dataset.label;
                    const button = trigger.closest('button');
                    if (button) button.setAttribute('aria-label', `${button.dataset.preferenceTriggerLabel}: ${option.dataset.label}`);
                }
                const triggerIcon = root.querySelector(`[data-preference-icon="${key}"]`);
                const optionIcon = option?.querySelector('[data-preference-option-icon]');
                if (triggerIcon && optionIcon) triggerIcon.replaceChildren(...[...optionIcon.childNodes].map(node => node.cloneNode(true)));
                for (const item of document.querySelectorAll(`[data-preference-option="${key}"]`)) {
                    if (item.dataset.value === value) item.setAttribute('aria-current', 'true');
                    else item.removeAttribute('aria-current');
                }
            }
        };
        syncPreferences();
        document.addEventListener('click', event => {
            const option = event.target.closest('[data-preference-option]');
            if (!option || !preferences?.set) return;
            const panel = option.closest('.fi-dropdown-panel');
            const triggerId = panel?.getAttribute('aria-labelledby');
            const trigger = triggerId ? document.getElementById(triggerId) : null;
            if (!trigger || !root.contains(trigger)) return;
            const key = option.dataset.preferenceOption;
            const value = key === 'textScale' ? Number(option.dataset.value) : option.dataset.value;
            preferences.set({ [key]: value });
            syncPreferences();
        });

        const list = root.querySelector('[data-storage-list]');
        const status = root.querySelector('[data-storage-status]');
        const storageTypes = { cookie:'Cookie', localStorage:'Local storage', sessionStorage:'Session storage', indexedDB:'Database', cache:'Cached files', serviceWorker:'Background worker' };
        const appendItem = item => {
            const row = root.querySelector('[data-storage-template]')?.content.firstElementChild?.cloneNode(true);
            if (!row) return;
            row.querySelector('[data-card-item-title]').textContent = item.title;
            row.querySelector('[data-card-item-description]').textContent = storageTypes[item.type];
            row.setAttribute('aria-label', `${item.title} ${storageTypes[item.type]}; remove from browser storage`);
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
