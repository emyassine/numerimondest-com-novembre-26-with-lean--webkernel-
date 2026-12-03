@php
    $studioConfig = config('nm-studio', []);
    $company = $studioConfig['company'] ?? [];
    $contact = $studioConfig['contact'] ?? [];
    $policyPath = base_path('app/resources/views/content/legal/privacy.en.md');
    $policyContent = file_get_contents($policyPath);

    if (! is_string($policyContent)) {
        throw new RuntimeException('Privacy page content could not be read.');
    }

    $policyContent = strtr($policyContent, [
        '[[company_name]]' => (string) ($company['name'] ?? 'Numerimondes'),
        '[[company_location]]' => (string) ($company['location'] ?? 'Casablanca, Morocco'),
        '[[company_phone]]' => (string) ($contact['phone']['display'] ?? ''),
    ]);

    $policySections = [];
    $policyHtml = \Webkernel\View\Markdown::render($policyContent);
    $policyHtml = preg_replace_callback(
        '/<h2 class="markdown-heading">(.*?)<\/h2>/s',
        static function (array $heading) use (&$policySections): string {
            $label = trim(html_entity_decode(strip_tags($heading[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $asciiLabel = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $label) : false;
            $slugSource = is_string($asciiLabel) ? $asciiLabel : $label;
            $id = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $slugSource) ?? '', '-'));
            if ($id === '') {
                $id = 'section-'.(count($policySections) + 1);
            }
            $policySections[] = ['id' => $id, 'label' => $label];

            return '<h2 class="markdown-heading" id="'.htmlspecialchars($id, ENT_QUOTES, 'UTF-8').'">'.$heading[1].'</h2>';
        },
        $policyHtml,
    ) ?? $policyHtml;
@endphp

<x-studio::page
    title="Privacy Policy — Numerimondes"
    description="Privacy and data handling on the public Numerimondes website."
>
    <style>
        .nm-legal-document { max-width:1120px; margin-inline:auto; padding:0 28px 100px; }
        .nm-legal-document .nm-hero { gap:0; padding-block:clamp(7rem, 13vh, 9rem) 2.5rem; }
        .nm-legal-document .nm-hero__header { gap:1rem; }
        .nm-legal-document .nm-hero__copy { gap:.65rem; }
        .nm-legal-document__layout { display:grid; grid-template-columns:minmax(190px, 240px) minmax(0, 1fr); gap:clamp(2rem, 6vw, 5.5rem); align-items:start; }
        .nm-legal-document__contents { position:sticky; top:7rem; display:grid; gap:.45rem; padding-block:.4rem; }
        .nm-legal-document__contents-title { margin:0 0 .35rem; color:var(--text-secondary,#64748b); font-size:.75rem; font-weight:600; letter-spacing:.08em; text-transform:uppercase; }
        .nm-legal-document__contents a { padding:.32rem 0; color:var(--text-secondary,#64748b); font-size:.84rem; line-height:1.4; text-decoration:none; }
        .nm-legal-document__contents a:hover { color:var(--text-primary,#18181b); }
        .nm-legal-document__article { min-width:0; max-width:52rem; }
        .nm-legal-document__article .markdown-heading { margin:2.5rem 0 .85rem; color:var(--text-primary,#18181b); font:500 1.25rem/1.3 var(--nm-text-font,"Timeless Sans",ui-sans-serif,system-ui,sans-serif); letter-spacing:-.025em; text-transform:none; scroll-margin-top:7rem; }
        .nm-legal-document__article .markdown-heading:first-child { margin-top:0; }
        .nm-legal-document__article p,.nm-legal-document__article li { color:var(--text-primary,#242424); font:400 1rem/1.7 var(--nm-text-font,"Timeless Sans",ui-sans-serif,system-ui,sans-serif); letter-spacing:0; }
        .nm-legal-document__article p { margin:0 0 1rem; }
        .nm-legal-document__article ul,.nm-legal-document__article ol { display:grid; gap:.45rem; margin:0 0 1rem; padding-inline-start:1.35rem; }
        .nm-legal-document__article a { text-decoration:underline; text-underline-offset:.18em; }
        @media (max-width:760px) {
            .nm-legal-document { padding:0 20px 64px; }
            .nm-legal-document .nm-hero { padding-block:6.5rem 2rem; }
            .nm-legal-document__layout { grid-template-columns:minmax(0,1fr); gap:1.5rem; }
            .nm-legal-document__contents { position:static; display:flex; flex-wrap:wrap; gap:.25rem .9rem; padding:0 0 1rem; border-bottom:1px solid var(--border-default,#e4e4e7); }
            .nm-legal-document__contents-title { flex-basis:100%; }
        }
    </style>
    <main class="nm-page nm-legal-document">
        <x-studio::hero>
            <x-slot name="eyebrow"><x-text tag="eyebrow">Legal notice</x-text></x-slot>
            <x-slot name="header"><x-text tag="h1-display">Privacy Policy</x-text></x-slot>
            <x-slot name="description"><x-text tag="p-muted">How the public Numerimondes website handles information and browser storage.</x-text></x-slot>
        </x-studio::hero>

        <div class="nm-legal-document__layout">
            @php $contentsSections = $policySections; @endphp
            <nav class="nm-legal-document__contents" aria-label="On this page">
                <x-text tag="p-small" class="nm-legal-document__contents-title">On this page</x-text>
                @foreach ($contentsSections as $section)
                    <x-text tag="a-quiet" :href="'#'.$section['id']">{{ $section['label'] }}</x-text>
                @endforeach
            </nav>
            <article class="nm-legal-document__article">
                {!! $policyHtml !!}
            </article>
        </div>
    </main>
</x-studio::page>
