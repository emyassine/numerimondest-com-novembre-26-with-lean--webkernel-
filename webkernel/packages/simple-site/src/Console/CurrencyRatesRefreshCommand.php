<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Console;

use Throwable;
use Webkernel\Console\Attribute\ConsoleCommand;
use Webkernel\Console\ExitCode;
use Webkernel\SimpleSite\Pricing\CurrencyRatesRefresh;
use Webkernel\SimpleSite\Site\SiteRegistry;

final class CurrencyRatesRefreshCommand
{
    #[ConsoleCommand(name: 'simple-site:currencies-refresh', description: 'Refresh reference rates for sites that enable currency_refresh')]
    public function __invoke(): ExitCode
    {
        $failed = false;
        foreach (SiteRegistry::all() as $siteId => $site) {
            if (!is_string($siteId) || !is_array($site)) {
                continue;
            }
            $refresh = $site['currency_refresh'] ?? null;
            if (!is_array($refresh) || ($refresh['enabled'] ?? false) !== true) {
                continue;
            }

            try {
                $result = CurrencyRatesRefresh::run($siteId);
                console()->info('Simple Site currency refresh for '.$siteId.': '.$result.'.');
            } catch (Throwable $exception) {
                $failed = true;
                console()->error('Simple Site currency refresh failed for '.$siteId.': '.$exception->getMessage());
            }
        }

        return $failed ? ExitCode::ERROR : ExitCode::SUCCESS;
    }

    /** @return 'refreshed'|'cooldown'|'locked' */
    public function refreshSite(string $siteId): string
    {
        return CurrencyRatesRefresh::run($siteId);
    }
}
