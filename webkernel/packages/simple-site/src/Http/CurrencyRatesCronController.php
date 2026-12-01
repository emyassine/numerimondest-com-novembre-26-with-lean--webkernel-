<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Http;

use Throwable;
use Webkernel\HttpFoundation\RedirectResponse;
use Webkernel\SimpleSite\Console\CurrencyRatesRefreshCommand;
use Webkernel\SimpleSite\Site\SiteRegistry;

final class CurrencyRatesCronController
{
    public static function run(): RedirectResponse
    {
        $siteId = SiteRegistry::currentId();
        $site = SiteRegistry::byId($siteId);
        $prefix = rtrim((string) ($site['prefix'] ?? ''), '/');
        $home = ($prefix === '' ? '' : $prefix).'/';

        try {
            $result = app()->make(CurrencyRatesRefreshCommand::class)->refreshSite($siteId);
            $target = $home.'?currency_refresh='.rawurlencode($result);
        } catch (Throwable) {
            $target = $home.'?currency_refresh=failed';
        }

        return new RedirectResponse($target, 303);
    }
}
