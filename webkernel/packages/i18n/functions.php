<?php declare(strict_types=1);
//> This file is part of Webkernel.
//> (c) 2025 - 2027 Numerimondes, El Moumen Yassine
//> Yassine El Moumen <yassine@numerimondes.com> | <platform@webkernelphp.com>
//> For the full copyright and license information, please view the LICENSE
//> file that was distributed with this source code.

use Composer\InstalledVersions;
use Webkernel\Filesystem\Filesystem;
use Webkernel\I18n\Catalog;
use Webkernel\I18n\FileLoader;
use Webkernel\I18n\I18nContext;
use Webkernel\I18n\Support\LocaleDirection;
use Webkernel\I18n\Support\TranslatedValue;
use Webkernel\I18n\Translator;

if (! \function_exists('webkernel_translator')) {
    /** Resolve namespaced package translations through the package language directories. */
    function webkernel_translator(?string $locale = null): Translator
    {
        static $translators = [];
        $locale ??= I18nContext::get_locale();
        $locale = $locale !== '' ? $locale : 'en';
        if (isset($translators[$locale])) {
            return $translators[$locale];
        }

        $loader = new FileLoader(new Filesystem(), []);
        foreach (InstalledVersions::getInstalledPackages() as $package) {
            if (! \str_starts_with($package, 'webkernel/')) {
                continue;
            }

            try {
                $package_path = InstalledVersions::getInstallPath($package);
            } catch (\OutOfBoundsException) {
                continue;
            }

            $language_path = \is_string($package_path) ? $package_path.'/resources/lang' : '';
            if ($language_path !== '' && \is_dir($language_path)) {
                $namespace = $package === 'webkernel/platform-support'
                    ? 'webkernel'
                    : 'webkernel-'.\substr($package, \strlen('webkernel/'));
                $loader->addNamespace($namespace, $language_path);
            }
        }

        return $translators[$locale] = new Translator($loader, $locale);
    }
}

if (! \function_exists('__')) {
    /** Translate a package key or a key from the active file catalog. */
    function __(string|\Stringable $key, array $replace = [], ?string $locale = null): string
    {
        $key = (string) $key;
        if (\str_contains($key, '::')) {
            return webkernel_translator($locale)->string($key, $replace, $locale);
        }

        return \function_exists('lang') ? lang($key, $replace, $locale) : $key;
    }
}

if (! \function_exists('__t')) {
    /**
     * Resolves inline translations in the active page locale.
     *
     * @param $translations string|array<string, string>|null
     * @param $replace array<string, string|int|float>
     * @param $locale string|null
     *
     * @return string
     */
    function __t(string|array|null $translations, array $replace = [], ?string $locale = null): string
    {
        if ($translations === null) {
            return '';
        }

        $text = is_string($translations)
            ? $translations
            : (string) ($translations[$locale ?? I18nContext::get_locale()]
                ?? $translations[Catalog::default_locale()]
                ?? (reset($translations) ?: ''));
        foreach ($replace as $name => $replacement) {
            $text = str_replace(':'.$name, (string) $replacement, $text);
        }

        return $text;
    }
}

if (! \function_exists('fast_i18n')) {
    /**
     * Inline locale map. Pass $locale on hot paths (no context lookup).
     *
     * @param $map array<string, string>
     * @param $locale string|null
     * @param $key string
     * @param $default string
     *
     * @return string
     */
    function fast_i18n(
        array $map,
        ?string $locale = null,
        string $key = '',
        string $default = 'en',
    ): string {
        $active = $locale
            ?? (\class_exists(I18nContext::class, false)
                ? I18nContext::get_locale()
                : null)
            ?? $default;

        if (isset($map[$active]) && $map[$active] !== '') {
            return $map[$active];
        }
        if (isset($map[$default]) && $map[$default] !== '') {
            return $map[$default];
        }

        return $key;
    }
}

if (! \function_exists('lang')) {
    /**
     * File catalog: LANG_PATH / {locale}/translations.php.
     *
     * @param $key string
     * @param $replace array<string, string|int|float>
     * @param $locale string|null
     *
     * @return string
     */
    function lang(string $key, array $replace = [], ?string $locale = null): string
    {
        return Catalog::translate($key, $replace, $locale);
    }
}

if (! \function_exists('translated_value')) {
    /**
     * Model column envelope: { translations: { en: …, fr: … } }.
     *
     * @param $map array<string, mixed>
     *
     * @return array{translations: array<string, mixed>}
     */
    function translated_value(array $map): array
    {
        return TranslatedValue::make($map);
    }
}

if (! \function_exists('fast_i18n_model')) {
    /**
     * Resolve fast_i18n from a translated_value() column (or a bare string).
     *
     * @param $column array<string, mixed>|string|null
     * @param $locale string|null
     * @param $key string
     * @param $default string|null
     *
     * @return string
     */
    function fast_i18n_model(
        mixed $column,
        ?string $locale = null,
        string $key = 'model_column',
        ?string $default = null,
    ): string {
        $default ??= TranslatedValue::default_locale();
        $map = TranslatedValue::map($column);
        $string_map = [];
        foreach ($map as $code => $value) {
            if (\is_string($value) || \is_numeric($value)) {
                $string_map[(string) $code] = (string) $value;
            }
        }
        if ($string_map === []) {
            return \is_string($column) ? $column : '';
        }

        return fast_i18n($string_map, $locale, $key, $default);
    }
}

if (! \function_exists('i18n_current_lang')) {
    /**
     * Request locale (I18nContext), else app.locale.
     *
     * @return string
     */
    function i18n_current_lang(): string
    {
        $locale = I18nContext::get_locale();

        return $locale !== '' ? $locale : Catalog::default_locale();
    }
}

if (! \function_exists('i18n_default_lang')) {
    /**
     * @return string
     */
    function i18n_default_lang(): string
    {
        return Catalog::default_locale();
    }
}

if (! \function_exists('i18n_direction')) {
    /**
     * @param $locale string|null
     *
     * @return 'ltr'|'rtl'
     */
    function i18n_direction(?string $locale = null): string
    {
        $code = $locale !== null && $locale !== '' ? $locale : i18n_current_lang();

        return LocaleDirection::for($code);
    }
}

if (! \function_exists('i18n_is_rtl')) {
    /**
     * @param $locale string|null
     *
     * @return bool
     */
    function i18n_is_rtl(?string $locale = null): bool
    {
        return i18n_direction($locale) === 'rtl';
    }
}

if (! \function_exists('i18n_catalog_languages')) {
    /**
     * ICU primary languages (ext-intl). Any code still works in i18n_catalog_language_label().
     *
     * @return list<string>
     */
    function i18n_catalog_languages(): array
    {
        return Catalog::codes();
    }
}

if (! \function_exists('i18n_catalog_language_label')) {
    /**
     * Locale::getDisplayLanguage / getDisplayName. $prefer_native = name in that language.
     *
     * @param $code string
     * @param $prefer_native bool
     *
     * @return string
     */
    function i18n_catalog_language_label(string $code, bool $prefer_native = true): string
    {
        return Catalog::label($code, $prefer_native);
    }
}

if (! \function_exists('flag_markup')) {
    /**
     * Inline SVG for a language or country mark. Intrinsic 512px size is stripped.
     *
     * @param $code string
     * @param $class string
     *
     * @return string
     */
    function flag_markup(string $code, string $class = ''): string
    {
        static $rendered = [];
        $code = \strtolower(\trim($code));
        if ($code === '' || \preg_match('/^[a-z0-9][a-z0-9_-]{0,15}$/', $code) !== 1) {
            return '';
        }
        $cacheKey = $code."\0".$class;
        if (\array_key_exists($cacheKey, $rendered)) {
            return $rendered[$cacheKey];
        }
        $candidates = [$code, \explode('-', $code, 2)[0]];
        $svg = '';
        $used = $code;
        foreach (\array_unique($candidates) as $name) {
            foreach (['language', 'countries'] as $set) {
                $paths = [];
                if (\function_exists('base_path')) {
                    $paths[] = \base_path('public/flags/'.$set.'/'.$name.'.svg');
                }
                $paths[] = __DIR__.'/res/flags/'.$set.'/'.$name.'.svg';
                $raw = false;
                foreach ($paths as $path) {
                    if (\is_file($path)) {
                        $raw = \file_get_contents($path);
                        if (\is_string($raw) && $raw !== '') {
                            break;
                        }
                    }
                }
                if (\is_string($raw) && $raw !== '') {
                    $svg = \trim($raw);
                    $used = $name;
                    break 2;
                }
            }
        }
        if ($svg === '') {
            return $rendered[$cacheKey] = '';
        }
        $svg = \preg_replace('/\s(?:width|height)="[^"]*"/i', '', $svg) ?? $svg;
        $uid = 'w-flag-'.\preg_replace('/[^a-z0-9]+/', '-', $used);
        $svg = \preg_replace('/\bid="([^"]+)"/', 'id="'.$uid.'-$1"', $svg) ?? $svg;
        $svg = \preg_replace('/url\(#([^)]+)\)/', 'url(#'.$uid.'-$1)', $svg) ?? $svg;
        $svg = \preg_replace(
            '/<svg\b/i',
            '<svg class="w-lang-flag-svg" width="16" height="16"',
            $svg,
            1,
        ) ?? $svg;
        if ($class === '') {
            return $rendered[$cacheKey] = $svg;
        }

        return $rendered[$cacheKey] = '<span class="'.\htmlspecialchars($class, \ENT_QUOTES, 'UTF-8').'">'.$svg.'</span>';
    }
}

\class_exists(I18nContext::class, true);
