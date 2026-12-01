<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Providers;

use Webkernel\ServiceProvider;

final class SimpleSiteProvider extends ServiceProvider
{
    public const array CONFIG = [dirname(__DIR__, 2).'/config/simple-site.php'];
    public const array ROUTES = [__DIR__.'/../../routes.php'];
}
