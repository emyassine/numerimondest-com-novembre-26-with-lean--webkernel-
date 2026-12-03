@props([
    'title' => 'Numerimondes — Ideas, Strategy, Execution',
    'description' => '',
    'subheader' => null,
    'page_width' => [
        'desktop' => 'min(calc(100vw - 140px), 1308px)',
        'tablet' => 'calc(100vw - 140px)',
        'mobile' => 'calc(100vw - 80px)',
    ],
])

@php
  use App\Studio\Presentation\ImagenPreloads;
  use InvalidArgumentException as PageWidthException;
  use Webkernel\I18n\I18nContext;
  use Webkernel\SimpleSite\Site\SiteRegistry;
   $site = SiteRegistry::forCurrentRequest();
    $sitePrefix = rtrim((string) ($site['prefix'] ?? ''), '/');
    $requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $requestPath = is_string($requestPath) ? $requestPath : '/';
    $pagePath = $sitePrefix !== '' && str_starts_with($requestPath, $sitePrefix)
        ? substr($requestPath, strlen($sitePrefix))
        : $requestPath;
    $pagePath = trim($pagePath, '/');
    $canonicalPath = $pagePath === '' ? '/' : '/'.$pagePath.'/';
    $siteBaseUrl = $site['canonical_url'] ?? config('app.url', '');
    $siteUrl = rtrim((string) $siteBaseUrl, '/').($sitePrefix === '' ? '' : '/'.trim($sitePrefix, '/'));
    $canonical = $siteUrl.$canonicalPath;
    $locale = I18nContext::get_locale();
    $locale = $locale !== '' ? $locale : (string) ($site['fallback_locale'] ?? 'en');
    $siteUi = is_array($site['ui'] ?? null) ? $site['ui'] : [];
    $pageContent = (string) $slot;
    $preloadImages = ImagenPreloads::consume();

    $isUnboundedWidth = $page_width === null;
    $pageWidthStyle = '';

    if (! $isUnboundedWidth) {
        $normalizePageWidth = static function (mixed $value): ?string {
            if (is_numeric($value)) {
                return $value.'px';
            }

            if (is_string($value)) {
                $value = trim($value);
                $isCssLength = preg_match('/^\d+(?:\.\d+)?(?:px|rem|em|vw|%)?$/', $value) === 1;
                $isResponsiveWidth = preg_match('/^(?:calc\(100vw - \d+(?:\.\d+)?px\)|min\(calc\(100vw - \d+(?:\.\d+)?px\), \d+(?:\.\d+)?px\))$/', $value) === 1;

                if ($isCssLength || $isResponsiveWidth) {
                    return $value;
                }
            }

            return null;
        };

        if (is_array($page_width)) {
            $desktopPageWidth = $normalizePageWidth($page_width['desktop'] ?? $page_width['tablet'] ?? null);
            $tabletPageWidth = $normalizePageWidth($page_width['tablet'] ?? $desktopPageWidth);
            $mobilePageWidth = $normalizePageWidth($page_width['mobile'] ?? $tabletPageWidth);
        } else {
            $desktopPageWidth = $normalizePageWidth($page_width);
            $tabletPageWidth = $desktopPageWidth;
            $mobilePageWidth = $desktopPageWidth;
        }

        if ($desktopPageWidth === null || $tabletPageWidth === null || $mobilePageWidth === null) {
            throw new PageWidthException('The page-width prop must be null, a CSS length, or a responsive array of supported CSS widths.');
        }

        $pageWidthStyle = '--studio-page-width-desktop: '.$desktopPageWidth.'; --studio-page-width-tablet: '.$tabletPageWidth.'; --studio-page-width-mobile: '.$mobilePageWidth.';';
    }
@endphp

<x-studio::website
    :title="$title"
    :description="$description"
    :canonical="$canonical"
    :locale="$locale"
    :site-ui="$siteUi"
    :preload-images="$preloadImages"
    :page-path="$pagePath"
    :site-prefix="$sitePrefix"
    :request-path="$requestPath">
    <x-slot name="subheader">
        {{ $subheader }}
    </x-slot>
    <style>
        .studio-page-frame { --studio-page-gutter:50px; box-sizing:border-box; width:100%; margin-inline:auto; padding-inline:var(--studio-page-gutter); }
        .studio-page-frame--custom-width { max-width:calc(var(--studio-page-width-desktop) + 100px); }
        .studio-page-frame--unbounded { max-width:none; }
        .studio-page-frame .bleed-page-1 {
            display:block;
            box-sizing:border-box;
            width:calc(100% + var(--studio-page-gutter) + var(--studio-page-gutter));
            max-width:none;
            margin-block:0;
            margin-inline:calc(0px - var(--studio-page-gutter));
        }
        .studio-page-frame .bleed-page-2 {
            display:block;
            box-sizing:border-box;
            width:100vw;
            max-width:none;
            margin-block:0;
            margin-inline:calc(50% - 50vw);
        }
        .nm-page { width: 100%; margin: 0; padding: 0; }
        .nm-page [x-cloak] { display: none !important; }
        :where(.nm-page h1, .nm-page h2, .nm-page h3) {
            font-family: var(--nm-title);
            font-weight: 400;
            text-transform: uppercase;
            letter-spacing: .19em;
        }
        .nm-page-heading {
            margin: 0;
            min-height: 60vh;
            display: grid;
            place-items: center;
            text-align: center;
        }
        :where(.nm-page-heading h1) {
            margin: 0;
            font: 400 16px/1.63 var(--nm-title);
            letter-spacing: .19em;
            text-transform: uppercase;
        }
        :where(.nm-page-heading h1.silky-ri) {
            font: 400 18px/1.63 Romie, Georgia, serif;
            font-style: italic;
            letter-spacing: normal;
            text-transform: none;
        }
        @media (max-width: 700px) {
            .studio-page-frame { --studio-page-gutter:20px; width:100%; }
            .studio-page-frame--custom-width { max-width:calc(var(--studio-page-width-mobile) + 40px); }
            .nm-page-heading { min-height: 55vh; }
        }
        @media (min-width:701px) and (max-width:900px) {
            .studio-page-frame--custom-width { max-width:calc(var(--studio-page-width-tablet) + 100px); }
        }
    </style>
    <style>
        /* Keep viewport bleeds visible here; the document root clips any scrollbar-width overflow. */
        #main { min-width:0; overflow-x:visible; }
    </style>
    <div {{ $attributes->class([
        'studio-page-frame',
        'studio-page-frame--custom-width' => ! $isUnboundedWidth,
        'studio-page-frame--unbounded' => $isUnboundedWidth,
    ])->merge(['style' => $pageWidthStyle]) }}>{!! $pageContent !!}</div>
</x-studio::website>
