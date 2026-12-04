<?php declare(strict_types=1);

require dirname(__DIR__, 2).'/internal/fast-boot.php';

use DependableUI\Webkernel\DependableUIServiceProvider;
use Webkernel\Console\CommandsDiscovery;
use Webkernel\Http;
use Webkernel\ServiceProvider\InstalledProviders;

$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$providers = InstalledProviders::classes();
$assert(in_array(DependableUIServiceProvider::class, $providers, true), 'Composer provider was not discovered.');
$configuration = Http::siteConfiguration(base_path());
$assert(isset($configuration['components']['dependable-ui-button']), 'Package button components were not registered.');
$assert(isset($configuration['public_assets']['dependable-ui/dependable-ui']), 'Package browser assets were not registered.');
$classes = (new CommandsDiscovery())->classesFromDump();
$assert(in_array(DependableUI\Webkernel\Commands\CompileThemesCommand::class, $classes, true), 'Package console command was not discovered.');
$assert(is_file(DependableUIServiceProvider::declaration('PUBLIC_ASSETS')[0].'/dependable-ui.css'), 'Distributed package CSS is missing.');
$assert(is_file(DependableUIServiceProvider::declaration('PUBLIC_ASSETS')[0].'/dependable-ui.js'), 'Distributed package JavaScript is missing.');
$assert(!is_file(base_path('app/resources/assets/dependable-ui/dependable-ui.css')), 'Obsolete application CSS copy remains.');
$assert(!is_file(base_path('app/resources/assets/dependable-ui/dependable-ui.js')), 'Obsolete application JavaScript copy remains.');

fwrite(STDOUT, "Dependable UI Composer integration passed.\n");
