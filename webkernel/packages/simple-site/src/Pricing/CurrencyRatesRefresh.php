<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Pricing;

use RuntimeException;
use Webkernel\SimpleSite\Site\SiteRegistry;

/** Applies each site's configured refresh window and overlap lock. */
final class CurrencyRatesRefresh
{
    public static function run(string $siteId): string
    {
        $site = SiteRegistry::byId($siteId);
        $configuration = $site['currency_refresh'] ?? null;
        if (!is_array($configuration) || ($configuration['enabled'] ?? false) !== true) {
            return 'disabled';
        }

        $minimumInterval = $configuration['minimum_interval_seconds'] ?? 14400;
        if (!is_int($minimumInterval) || $minimumInterval < 60 || $minimumInterval > 86400) {
            throw new RuntimeException('The Simple Site currency refresh interval must be between 60 and 86400 seconds.');
        }

        $snapshotPath = CurrencyRates::snapshotPath($siteId);
        $directory = dirname($snapshotPath);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the private currency-rate directory.');
        }

        $lock = fopen($snapshotPath.'.refresh.lock', 'c+');
        if ($lock === false) {
            throw new RuntimeException('Unable to open the currency-rate refresh lock.');
        }

        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) {
                return 'locked';
            }

            rewind($lock);
            $state = json_decode((string) stream_get_contents($lock), true);
            $lastAttempt = is_array($state) && is_string($state['last_attempt_utc'] ?? null)
                ? strtotime($state['last_attempt_utc'])
                : false;
            $snapshot = is_file($snapshotPath) ? json_decode((string) file_get_contents($snapshotPath), true) : null;
            $lastRefresh = is_array($snapshot) && is_string($snapshot['refreshed_at_utc'] ?? null)
                ? strtotime($snapshot['refreshed_at_utc'])
                : false;
            $now = time();

            if ((is_int($lastAttempt) && $now - $lastAttempt < $minimumInterval)
                || (is_int($lastRefresh) && $now - $lastRefresh < $minimumInterval)
            ) {
                return 'cooldown';
            }

            rewind($lock);
            $stateJson = json_encode(['last_attempt_utc' => gmdate('Y-m-d\TH:i:s\Z', $now)], JSON_THROW_ON_ERROR).PHP_EOL;
            if (!ftruncate($lock, 0) || fwrite($lock, $stateJson) !== strlen($stateJson) || !fflush($lock)) {
                throw new RuntimeException('Unable to persist the currency-rate refresh window.');
            }

            CurrencyRates::refresh($siteId);

            return 'refreshed';
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
