<?php declare(strict_types=1);

return [
    'routes' => [__DIR__.'/../routes.php'],
    'configs' => [__DIR__.'/simple-site.php'],
    'commands' => [
        Webkernel\SimpleSite\Console\CurrencyRatesRefreshCommand::class,
        Webkernel\SimpleSite\Console\FragmentCacheClearCommand::class,
        Webkernel\SimpleSite\Console\FragmentCacheWarmCommand::class,
    ],
];
