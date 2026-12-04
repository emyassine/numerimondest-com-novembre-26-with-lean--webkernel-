<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Console;

use Webkernel\Console\Attribute\ConsoleCommand;
use Webkernel\Console\ExitCode;
use Webkernel\ServiceProvider\Deployment\DeploymentLock;
use Webkernel\SimpleSite\Site\SiteRegistry;

/** Primes explicitly selected anonymous public pages after a release is active. */
final class FragmentCacheWarmCommand
{
    #[ConsoleCommand(name: 'simple-site:cache-warm', description: 'Warm configured anonymous public routes')]
    public function __invoke(): ExitCode
    {
        if (getenv('WEBKERNEL_DISABLE_WARMING') === '1') {
            console()->info('Public route warming is disabled by environment.');
            return ExitCode::SUCCESS;
        }
        if (DeploymentLock::read(base_path()) === null) {
            console()->error('Public route warming requires an active deployment generation.');
            return ExitCode::ERROR;
        }

        $warmed = 0;
        $failed = 0;
        foreach (SiteRegistry::all() as $site) {
            $policy = $site['fragment_cache'] ?? [];
            $paths = is_array($policy) ? ($policy['warm_paths'] ?? []) : [];
            if (($policy['enabled'] ?? false) !== true || $paths === []) {
                continue;
            }
            $origin = rtrim((string) ($site['canonical_url'] ?? ''), '/');
            foreach ($paths as $path) {
                $target = $origin.$path;
                $context = stream_context_create(['http' => [
                    'method' => 'GET',
                    'timeout' => 6,
                    'ignore_errors' => true,
                    'follow_location' => 0,
                    'max_redirects' => 0,
                    'header' => "User-Agent: Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36\r\nAccept: text/html\r\nAccept-Language: ".($site['fallback_locale'] ?? 'en')."\r\nConnection: close\r\n",
                ]]);
                $stream = @fopen($target, 'rb', false, $context);
                if (!is_resource($stream)) {
                    ++$failed;
                    console()->warning('Warm request failed for configured public route.');
                    continue;
                }
                $body = stream_get_contents($stream, 2_097_153);
                $metadata = stream_get_meta_data($stream);
                fclose($stream);
                $status = self::status($metadata['wrapper_data'] ?? []);
                if ($status !== 200 || !is_string($body) || strlen($body) > 2_097_152) {
                    ++$failed;
                    console()->warning('Warm request returned an unusable response (HTTP '.($status ?? 'unknown').').');
                    continue;
                }
                ++$warmed;
            }
        }
        console()->info(sprintf('Warmed %d configured public route(s); %d failed.', $warmed, $failed));

        return $failed === 0 ? ExitCode::SUCCESS : ExitCode::ERROR;
    }

    /** @param array<int, string> $headers */
    private static function status(array $headers): ?int
    {
        foreach ($headers as $header) {
            if (is_string($header) && preg_match('/\AHTTP\/\S+\s+(\d{3})\b/', $header, $match) === 1) {
                return (int) $match[1];
            }
        }
        return null;
    }
}
