<?php declare(strict_types=1);

use Webkernel\Config\Config;
use Webkernel\Route\Route;
use Webkernel\SimpleSite\Http\SiteController;
use Webkernel\SimpleSite\Http\CurrencyRatesCronController;
use Webkernel\SimpleSite\Site\PageDiscovery;

$sites = Config::get('simple-site.sites', []);
if (! is_array($sites)) {
    return;
}

Route::get('/robots.txt', [SiteController::class, 'robots']);
Route::get('/sitemap.xml', [SiteController::class, 'rootSitemap']);
Route::get('/rss.xml', [SiteController::class, 'rootRss']);
Route::get('/.well-known/tdmrep.json', [SiteController::class, 'tdmrep']);

$hasTermsPage = false;
foreach ($sites as $site) {
    if (is_array($site) && is_string($site['terms_page'] ?? null) && trim($site['terms_page'], '/') !== '') {
        $hasTermsPage = true;
        break;
    }
}
if ($hasTermsPage) {
    Route::get('/legal/terms/', [SiteController::class, 'terms']);
}

foreach ($sites as $siteKey => $site) {
    if (! is_string($siteKey) || ! preg_match('/\A[a-zA-Z0-9_-]+\z/', $siteKey) || ! is_array($site)) {
        continue;
    }
    $site['id'] = $siteKey;
    $prefix = $site['prefix'] ?? null;
    if (! is_string($prefix) || ! str_starts_with($prefix, '/') || str_contains($prefix, '{')) {
        continue;
    }
    $prefix = rtrim($prefix, '/');
    if ($prefix === '') {
        $prefix = '/';
    }

    $routeBase = $prefix === '/' ? '' : $prefix;
    $routePath = static fn (string $path): string => $routeBase.'/'.ltrim($path, '/');

    Route::get($routePath(''), [SiteController::class, 'home']);
    Route::get($routePath('language'), [SiteController::class, 'languageLanding']);
    Route::post($routePath('language'), [SiteController::class, 'setLocale']);
    Route::get($routePath('currency'), [SiteController::class, 'currencyLanding']);
    Route::post($routePath('currency'), [SiteController::class, 'setCurrency']);
    $currencyRefresh = $site['currency_refresh'] ?? null;
    if (is_array($currencyRefresh) && ($currencyRefresh['enabled'] ?? false) === true) {
        Route::get($routePath('cron'), [CurrencyRatesCronController::class, 'run']);
        Route::post($routePath('cron'), [CurrencyRatesCronController::class, 'run'])->withoutCsrf();
    }
    if ($routeBase !== '') {
        Route::get($routePath('sitemap.xml'), [SiteController::class, 'sitemap']);
        Route::get($routePath('rss.xml'), [SiteController::class, 'rss']);
    }
    Route::get($routePath('llms.txt'), [SiteController::class, 'llms']);
    foreach (PageDiscovery::publicAssetPaths($site) as $assetPath) {
        if (in_array($assetPath, ['robots.txt', 'sitemap.xml', 'rss.xml', 'llms.txt'], true)) {
            continue;
        }

        Route::get($routePath($assetPath), [SiteController::class, 'asset']);
    }
    Route::get($routePath('{path:.*}'), [SiteController::class, 'page']);
}
