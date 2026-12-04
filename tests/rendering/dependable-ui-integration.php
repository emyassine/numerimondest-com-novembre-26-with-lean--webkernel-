<?php declare(strict_types=1);

require dirname(__DIR__, 2).'/internal/fast-boot.php';

use DependableUI\Webkernel\DependableUIServiceProvider;
use Webkernel\Console\CommandsDiscovery;
use Webkernel\Http;
use Webkernel\ServiceProvider\InstalledProviders;
use Webkernel\SimpleSite\Site\SiteFragments;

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
$assetBuilders = config('site.asset_builders', []);
$assert(in_array([DependableUI\Webkernel\Commands\CompileThemesCommand::class, 'compile'], $assetBuilders, true), 'Theme compilation is not integrated into the standard asset synchronization workflow.');
$fragmentContext = SiteFragments::context(['id' => 'studio', 'fragment_cache' => ['enabled' => true]], 'en');
$assert($fragmentContext->lookup($fragmentContext->key('studio.development-check')) === null, 'Development fragment rendering reused persistent output instead of reflecting current source.');
$assert(is_file(DependableUIServiceProvider::declaration('PUBLIC_ASSETS')[0].'/dependable-ui.css'), 'Distributed package CSS is missing.');
$assert(is_file(DependableUIServiceProvider::declaration('PUBLIC_ASSETS')[0].'/dependable-ui.js'), 'Distributed package JavaScript is missing.');
$platformCss = base_path('webkernel/packages/platform-support/dist/index.css');
$assert(is_file($platformCss), 'Compiled Webkernel Platform Support CSS is missing.');
$platformCssContents = (string) file_get_contents($platformCss);
$assert(str_contains($platformCssContents, '.fi-btn'), 'Compiled Webkernel button styles are missing.');
$assert(!str_contains($platformCssContents, '@apply') && !str_contains($platformCssContents, '@variant'), 'Platform CSS still contains uncompiled Tailwind directives.');
$websiteLayout = (string) file_get_contents(base_path('app/resources/components-site/website/website.view.php'));
$assert(str_contains($websiteLayout, "GetAsset::url('webkernel/platform-support', 'dist/index.css')"), 'The website layout does not load the package-owned compiled CSS.');
$assert(!is_file(base_path('app/resources/assets/dependable-ui/dependable-ui.css')), 'Obsolete application CSS copy remains.');
$assert(!is_file(base_path('app/resources/assets/dependable-ui/dependable-ui.js')), 'Obsolete application JavaScript copy remains.');

fwrite(STDOUT, "Dependable UI Composer integration passed.\n");
