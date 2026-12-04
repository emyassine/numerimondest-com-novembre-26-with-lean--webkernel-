<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Console;

use InvalidArgumentException;
use Webkernel\Console\Attribute\ConsoleCommand;
use Webkernel\Console\ExitCode;
use Webkernel\SimpleSite\Fragments\FragmentStore;
use Webkernel\SimpleSite\Site\SiteRegistry;

/** Removes reusable public fragment bytes for a site, optionally narrowed by name prefix. */
final class FragmentCacheClearCommand
{
    #[ConsoleCommand(name: 'cache:clear', description: 'Clear public fragment cache entries')]
    public function __invoke(?string $site = null, ?string $prefix = null): ExitCode
    {
        if ($prefix !== null && (strlen($prefix) > 96 || preg_match('/\A[a-z][a-z0-9-]*\.[a-z0-9_.-]*\z/', $prefix) !== 1)) {
            throw new InvalidArgumentException('Fragment prefix must be an owner-qualified name prefix.');
        }
        $sites = SiteRegistry::all();
        if ($site !== null) {
            if (!isset($sites[$site])) throw new InvalidArgumentException('Unknown simple-site registration: '.$site);
            $sites = [$site => $sites[$site]];
        }
        $store = new FragmentStore(base_path('runtime/cache/public-fragments'));
        $removed = 0;
        foreach ($sites as $siteId => $_settings) {
            if (is_string($siteId)) $removed += $store->clear($siteId, $prefix);
        }
        console()->info('Cleared '.$removed.' public fragment cache entr'.($removed === 1 ? 'y' : 'ies').'.');

        return ExitCode::SUCCESS;
    }
}
