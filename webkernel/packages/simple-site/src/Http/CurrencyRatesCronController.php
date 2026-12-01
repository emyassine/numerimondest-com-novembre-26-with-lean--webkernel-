<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Http;

use Throwable;
use Webkernel\HttpFoundation\JsonResponse;
use Webkernel\SimpleSite\Console\CurrencyRatesRefreshCommand;
use Webkernel\SimpleSite\Site\SiteRegistry;

final class CurrencyRatesCronController
{
    public static function run(): JsonResponse
    {
        try {
            $siteId = SiteRegistry::currentId();
            $result = app()->make(CurrencyRatesRefreshCommand::class)->refreshSite($siteId);

            return new JsonResponse(['success' => true, 'result' => $result]);
        } catch (Throwable) {
            return new JsonResponse(['success' => false], 503);
        }
    }
}
