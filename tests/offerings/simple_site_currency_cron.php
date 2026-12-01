<?php declare(strict_types=1);

$root = dirname(__DIR__, 2);
require $root.'/internal/dependencies/autoload.php';
$configuration = require $root.'/config/simple-site.php';
$studio = $configuration['sites']['studio'] ?? null;
$refresh = is_array($studio) ? ($studio['currency_refresh'] ?? null) : null;
if (!is_array($refresh) || ($refresh['enabled'] ?? false) !== true || ($refresh['minimum_interval_seconds'] ?? null) !== 14400) {
    throw new RuntimeException('The studio site must opt into a four-hour Simple Site currency refresh window.');
}

$run = static function (string $command) use ($root): string {
    $process = proc_open([PHP_BINARY, $root.'/platform', $command], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start '.$command.'.');
    }
    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $status = proc_close($process);
    if ($status !== 0) {
        throw new RuntimeException($command.' failed: '.trim((string) $stdout.' '.(string) $stderr));
    }

    return (string) $stdout;
};

if (!str_contains($run('--help'), 'simple-site:currencies-refresh')) {
    throw new RuntimeException('Simple Site did not register its generic currency refresh command.');
}
$routes = $run('route:list');
if (!str_contains($routes, 'GET|HEAD  /cron')
    || !str_contains($routes, 'POST      /cron')
    || !str_contains($routes, 'Webkernel\\SimpleSite\\Http\\CurrencyRatesCronController@run')
) {
    throw new RuntimeException('Simple Site did not register the opted-in GET and POST cron routes.');
}

echo "Simple Site currency refresh command, opt-in and cron route passed.\n";
