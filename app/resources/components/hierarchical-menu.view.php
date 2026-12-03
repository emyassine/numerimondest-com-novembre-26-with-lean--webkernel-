@props([
    'items' => [],
    'search_documents' => [],
    'active' => '',
    'title' => null,
    'collapsible' => false,
    'collapsible_children' => true,
    'collapsed' => false,
    'default_open' => null,
    'width' => 248,
    'row_height' => 34,
    'indent' => 32,
    'color' => 'var(--text-primary, #303036)',
    'accent_color' => 'var(--text-accent, #3451b2)',
    'line_color' => 'var(--border-default, #d4d4d8)',
])

@php
    $menuItems = is_array($items) ? $items : [];
    $activeValue = is_string($active) ? $active : '';
    $activeGroup = null;
    foreach ($menuItems as $menuIndex => $menuItem) {
        foreach (($menuItem['children'] ?? []) as $menuChild) {
            if (($menuChild['value'] ?? null) === $activeValue) {
                $activeGroup = $menuIndex;
                break 2;
            }
        }
    }
    $openGroups = is_array($default_open)
        ? $default_open
        : (is_int($default_open) ? [$default_open] : ($activeGroup !== null ? [$activeGroup] : []));
    $menuId = 'nm-hierarchical-menu-'.bin2hex(random_bytes(4));
    $menuPad = 6;
    $menuRadius = min(10, ($row_height / 2) - 2);
    $menuEndX = $indent - 8;
    $menuRowY = static fn (int $index): float => $menuPad + ($index * $row_height) + ($row_height / 2);
@endphp

@once
<style>
.branched-menu-component { min-width:0; }
.branched-menu-component__toggle { display:flex; align-items:center; justify-content:space-between; gap:.5rem; width:100%; margin:0 0 .45rem; padding:0; border:0; background:none; color:var(--text-primary,#18181b); font:600 .82rem/1.4 var(--nm-body,inherit); text-align:start; cursor:pointer; }
.branched-menu-component__toggle[aria-expanded]::after { width:7px; height:7px; flex:0 0 7px; border-inline-end:1.5px solid currentColor; border-block-end:1.5px solid currentColor; content:''; transform:rotate(45deg); transition:transform 180ms ease; }
.branched-menu-component__toggle[aria-expanded="false"]::after { transform:rotate(225deg); }
.branched-menu-component__content[hidden] { display:none; }
.branched-menu-search { display:grid; gap:.45rem; margin:0 0 .8rem; }
.branched-menu-search .fi-input-wrp { min-width:0; }
.branched-menu-search-results { display:grid; gap:.2rem; margin-block-end:.75rem; }
.branched-menu-search-results[hidden] { display:none; }
.branched-menu-search-result { display:grid; gap:.2rem; border-radius:5px; padding:.5rem .55rem; color:var(--text-primary,#303036); text-decoration:none; }
.branched-menu-search-result:hover,.branched-menu-search-result:focus-visible { background:var(--surface-muted,#f4f4f5); color:var(--text-accent,#3451b2); }
.branched-menu-search-result strong { font-size:.8rem; font-weight:500; }
.branched-menu-search-result small,.branched-menu-search-empty { color:var(--text-secondary,#71717a); font-size:.72rem; line-height:1.45; }
.branched-menu-search-empty { margin:0; padding:.45rem .55rem; }
.branched-menu { position:relative; display:flex; flex-direction:column; width:100%; max-width:min(var(--bm-w),100%); padding-inline-start:14px; color:var(--bm-ink); font-family:inherit; font-size:var(--bm-font); line-height:1.2; }
.branched-menu::before { position:absolute; inset-block:8px 0; inset-inline-start:0; width:1.5px; border-radius:1px; background:linear-gradient(to bottom,var(--bm-line),var(--bm-line) 55%,transparent); content:''; }
.branched-menu-marker { position:absolute; inset-block-start:-1px; inset-inline-start:0; z-index:1; width:2px; height:16px; border-radius:1px; background:var(--bm-accent); opacity:0; transition:inset-block-start 220ms cubic-bezier(.23,1,.32,1),opacity 150ms ease; }
.branched-menu-marker[data-on] { opacity:1; }
.branched-menu-section { display:flex; flex-direction:column; }
.branched-menu-heading,.branched-menu-child { display:flex; align-items:center; gap:8px; width:100%; min-width:0; margin:0; border:0; background:transparent; color:color-mix(in srgb,var(--bm-ink) 55%,transparent); font:inherit; text-align:start; text-decoration:none; cursor:pointer; transition:color 180ms ease; }
.branched-menu-heading { min-height:var(--bm-row); padding:7px 0; font-size:calc(var(--bm-font) + 1px); font-weight:500; }
.branched-menu-heading-leaf { font-size:var(--bm-font); font-weight:400; }
.branched-menu-heading:hover,.branched-menu-heading[aria-current],.branched-menu-heading[aria-expanded="true"] { color:var(--bm-ink); }
.branched-menu-children { overflow:hidden; transition:grid-template-rows var(--bm-fold) cubic-bezier(.23,1,.32,1), opacity var(--bm-fold) ease; }
.branched-menu-children[hidden] { display:none; }
.branched-menu-branch-list { position:relative; box-sizing:border-box; padding:6px 0; }
.branched-menu-lines { position:absolute; inset-block-start:0; inset-inline-start:0; overflow:visible; pointer-events:none; }
.branched-menu-trunk,.branched-menu-branch,.branched-menu-reach { fill:none; stroke-linecap:round; stroke-linejoin:round; stroke-width:var(--bm-line-w); }
.branched-menu-trunk,.branched-menu-branch { stroke:var(--bm-line); }
.branched-menu-reach { stroke:var(--bm-accent); transition:stroke-dashoffset var(--bm-draw) cubic-bezier(.23,1,.32,1); }
.branched-menu-child { position:relative; height:var(--bm-row); padding-inline-start:var(--bm-indent); font-size:calc(var(--bm-font) - 1px); line-height:1.35; }
.branched-menu-child:hover { color:var(--bm-ink); }
.branched-menu-child[data-active],.branched-menu-heading-leaf[data-active] { color:var(--bm-accent); font-weight:500; }
.branched-menu-label { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.branched-menu-icon { display:inline-block; width:16px; height:16px; flex:0 0 16px; background-color:currentColor; -webkit-mask:var(--bm-icon) center/contain no-repeat; mask:var(--bm-icon) center/contain no-repeat; }
.branched-menu-heading:focus-visible,.branched-menu-child:focus-visible { outline:2px solid var(--bm-accent); outline-offset:2px; }
.branched-menu:dir(rtl) .branched-menu-lines { transform:scaleX(-1); transform-origin:center; }
.branched-menu-chevron { width:8px; height:8px; margin-inline-start:auto; border-inline-end:1.5px solid currentColor; border-block-end:1.5px solid currentColor; transform:rotate(45deg); transition:transform 180ms ease; }
.branched-menu-heading[aria-expanded="true"] .branched-menu-chevron { transform:rotate(225deg); }
</style>
<script src="{{ \Webkernel\Getters\GetAsset::url('numerimondes/website', 'app/resources/assets/vendor/minisearch/minisearch-7.2.0.js') }}"></script>
@endonce

<div class="branched-menu-component" data-branched-menu-component>
    @if (is_string($title) && $title !== '')
        @if ($collapsible)
            <button type="button" class="branched-menu-component__toggle" data-menu-root-toggle aria-expanded="{{ $collapsed ? 'false' : 'true' }}" aria-controls="{{ $menuId }}-content">{{ $title }}</button>
        @else
            <div class="branched-menu-component__toggle" aria-hidden="true">{{ $title }}</div>
        @endif
    @endif
<div id="{{ $menuId }}-content" class="branched-menu-component__content" @if ($collapsed && $collapsible) hidden @endif>
@php $searchIndex = is_array($search_documents) ? $search_documents : []; @endphp
@if ($searchIndex !== [])
    <div class="branched-menu-search" data-menu-search-container>
        <x-webkernel-platform::input.wrapper>
            <x-webkernel-platform::input type="search" data-menu-search aria-label="Search legal documents" placeholder="Search documents" autocomplete="off" />
        </x-webkernel-platform::input.wrapper>
        <div class="branched-menu-search-results" data-menu-search-results hidden></div>
        <script type="application/json" data-menu-search-index>{!! json_encode($searchIndex, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
    </div>
@endif
<nav
    id="{{ $menuId }}"
    class="branched-menu"
    data-branched-menu
    data-active="{{ $activeValue }}"
    style="--bm-w:{{ (int) $width }}px;--bm-ink:{{ $color }};--bm-accent:{{ $accent_color }};--bm-line:{{ $line_color }};--bm-font:14px;--bm-row:{{ (int) $row_height }}px;--bm-indent:{{ (int) $indent }}px;--bm-line-w:1.5;--bm-draw:400ms;--bm-fold:240ms"
>
    <span class="branched-menu-marker" data-menu-marker aria-hidden="true"></span>
    @foreach ($menuItems as $menuIndex => $menuItem)
        @php
            $menuChildren = is_array($menuItem['children'] ?? null) ? $menuItem['children'] : [];
            $menuIsOpen = in_array($menuIndex, $openGroups, true);
            $menuIsLeaf = $menuChildren === [];
            $menuValue = (string) ($menuItem['value'] ?? '');
            $menuLabel = (string) ($menuItem['label'] ?? $menuValue);
            $menuRadius = min(10, ($row_height / 2) - 2);
            $menuTrunkPath = 'M 14 0 V '.($menuPad + (count($menuChildren) - 1) * $row_height + ($row_height / 2) - $menuRadius);
        @endphp
        <div class="branched-menu-section" data-menu-section>
            @if ($menuIsLeaf)
                <a class="branched-menu-heading branched-menu-heading-leaf" href="{{ $menuValue }}" @if ($menuValue === $activeValue) aria-current="page" data-active @endif>
                    <span>{{ $menuLabel }}</span>
                </a>
            @elseif ($collapsible_children && ($menuItem['collapsible'] ?? true) !== false)
                <button type="button" class="branched-menu-heading" data-menu-toggle aria-expanded="{{ $menuIsOpen ? 'true' : 'false' }}" aria-controls="{{ $menuId }}-group-{{ $menuIndex }}">
                    <span>{{ $menuLabel }}</span>
                    <span class="branched-menu-chevron" aria-hidden="true"></span>
                </button>
                <div class="branched-menu-children" id="{{ $menuId }}-group-{{ $menuIndex }}" data-menu-children @if (! $menuIsOpen) hidden @endif>
                    <div class="branched-menu-branch-list" style="height:{{ $menuPad * 2 + count($menuChildren) * $row_height }}px">
                        <svg class="branched-menu-lines" width="{{ (int) $indent }}" height="{{ $menuPad * 2 + count($menuChildren) * $row_height }}" aria-hidden="true">
                            <path class="branched-menu-trunk" d="{{ $menuTrunkPath }}" />
                            @foreach ($menuChildren as $childIndex => $menuChild)
                                @php
                                    $childY = $menuRowY($childIndex);
                                    $childBranchPath = 'M 14 '.($childY - $menuRadius).' A '.$menuRadius.' '.$menuRadius.' 0 0 0 '.(14 + $menuRadius).' '.$childY.' H '.$menuEndX;
                                    $childReachPath = 'M 14 0 V '.($childY - $menuRadius).' A '.$menuRadius.' '.$menuRadius.' 0 0 0 '.(14 + $menuRadius).' '.$childY.' H '.$menuEndX;
                                    $childPathLength = ($childY - $menuRadius) + (M_PI * $menuRadius / 2) + ($menuEndX - 14 - $menuRadius);
                                    $childValue = (string) ($menuChild['value'] ?? '');
                                @endphp
                                <path class="branched-menu-branch" d="{{ $childBranchPath }}" />
                                <path class="branched-menu-reach" data-menu-reach="{{ $childValue }}" d="{{ $childReachPath }}" style="stroke-dasharray:{{ $childPathLength }};stroke-dashoffset:{{ $childValue === $activeValue ? 0 : $childPathLength }}" />
                            @endforeach
                        </svg>
                        @foreach ($menuChildren as $menuChild)
                            @php $childValue = (string) ($menuChild['value'] ?? ''); @endphp
                            <a class="branched-menu-child" href="{{ $childValue }}" @if ($childValue === $activeValue) aria-current="page" data-active @endif>
                                <span class="branched-menu-label">{{ $menuChild['label'] ?? $childValue }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="branched-menu-heading" aria-hidden="true"><span>{{ $menuLabel }}</span></div>
                <div class="branched-menu-children" id="{{ $menuId }}-group-{{ $menuIndex }}" data-menu-children>
                    <div class="branched-menu-branch-list" style="height:{{ $menuPad * 2 + count($menuChildren) * $row_height }}px">
                        <svg class="branched-menu-lines" width="{{ (int) $indent }}" height="{{ $menuPad * 2 + count($menuChildren) * $row_height }}" aria-hidden="true">
                            <path class="branched-menu-trunk" d="{{ $menuTrunkPath }}" />
                            @foreach ($menuChildren as $childIndex => $menuChild)
                                @php
                                    $childY = $menuRowY($childIndex);
                                    $childBranchPath = 'M 14 '.($childY - $menuRadius).' A '.$menuRadius.' '.$menuRadius.' 0 0 0 '.(14 + $menuRadius).' '.$childY.' H '.$menuEndX;
                                    $childValue = (string) ($menuChild['value'] ?? '');
                                @endphp
                                <path class="branched-menu-branch" d="{{ $childBranchPath }}" />
                            @endforeach
                        </svg>
                        @foreach ($menuChildren as $menuChild)
                            @php $childValue = (string) ($menuChild['value'] ?? ''); @endphp
                            <a class="branched-menu-child" href="{{ $childValue }}" @if ($childValue === $activeValue) aria-current="page" data-active @endif><span class="branched-menu-label">{{ $menuChild['label'] ?? $childValue }}</span></a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endforeach
</nav>
</div>
</div>

<script>
(() => {
    const setup = (menu) => {
        if (menu.dataset.ready) return;
        menu.dataset.ready = 'true';
        const active = menu.dataset.active;
        const marker = menu.querySelector('[data-menu-marker]');
        const updateMarker = () => {
            const activeLink = [...menu.querySelectorAll('[data-active]')].find((node) => node.getAttribute('href') === active);
            const section = activeLink?.closest('[data-menu-section]');
            const heading = section?.querySelector('[data-menu-toggle]');
            if (!marker || !heading || heading.getAttribute('aria-expanded') !== 'true') {
                marker?.removeAttribute('data-on');
                return;
            }
            marker.style.top = `${heading.offsetTop + (heading.offsetHeight - 16) / 2}px`;
            marker.setAttribute('data-on', '');
        };
        menu.querySelectorAll('[data-menu-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const expanded = button.getAttribute('aria-expanded') === 'true';
                button.setAttribute('aria-expanded', String(!expanded));
                const panel = document.getElementById(button.getAttribute('aria-controls'));
                if (panel) panel.hidden = expanded;
                updateMarker();
            });
        });
        const observer = new ResizeObserver(updateMarker);
        observer.observe(menu);
        updateMarker();
    };
    document.querySelectorAll('[data-branched-menu]').forEach(setup);
    document.querySelectorAll('[data-branched-menu-component]').forEach((component) => {
        const toggle = component.querySelector('[data-menu-root-toggle]');
        if (!toggle) return;
        toggle.addEventListener('click', () => {
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!expanded));
            const content = document.getElementById(toggle.getAttribute('aria-controls'));
            if (content) content.hidden = expanded;
        });
    });
    document.querySelectorAll('[data-menu-search]').forEach((input) => {
        if (input.dataset.ready) return;
        input.dataset.ready = 'true';
        const container = input.closest('[data-menu-search-container]');
        const menu = container?.parentElement?.querySelector('[data-branched-menu]');
        const results = container?.querySelector('[data-menu-search-results]');
        const indexNode = container?.querySelector('[data-menu-search-index]');
        if (!container || !menu || !results || !indexNode || !window.MiniSearch) return;
        let documents = [];
        try { documents = JSON.parse(indexNode.textContent || '[]'); } catch { return; }
        const searchIndex = new window.MiniSearch({ fields:['title','content'], storeFields:['title','href','content'] });
        searchIndex.addAll(documents);
        input.addEventListener('input', () => {
            const query = input.value.trim();
            results.replaceChildren();
            menu.hidden = query !== '';
            results.hidden = query === '';
            if (!query) return;
            const matches = searchIndex.search(query, { prefix:true, fuzzy:0.2 }).slice(0,8);
            if (matches.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'branched-menu-search-empty';
                empty.textContent = 'No matching documents.';
                results.append(empty);
                return;
            }
            for (const match of matches) {
                const link = document.createElement('a');
                link.className = 'branched-menu-search-result';
                link.href = match.href;
                const title = document.createElement('strong');
                title.textContent = match.title;
                const excerpt = document.createElement('small');
                const content = String(match.content || '');
                const index = content.toLocaleLowerCase().indexOf(query.toLocaleLowerCase());
                excerpt.textContent = index < 0 ? content.slice(0,130) : `…${content.slice(Math.max(0,index-45),index+100)}…`;
                link.append(title,excerpt);
                results.append(link);
            }
        });
    });
})();
</script>
