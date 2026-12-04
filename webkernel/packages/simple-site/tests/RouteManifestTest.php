<?php declare(strict_types=1);

namespace Webkernel\Config {
    final class Config {
        public static array $sites = [];
        public static function get(string $key, mixed $default = null): mixed {
            return $key === 'simple-site.sites' ? self::$sites : $default;
        }
    }
}
namespace {
    use Webkernel\Config\Config;
    use Webkernel\I18n\I18nContext;
    use Webkernel\ServiceProvider\Deployment\DeploymentLock;
    use Webkernel\ServiceProvider\Deployment\ArtifactBuildContext;
    use Webkernel\SimpleSite\Deployment\SiteRouteArtifactBuilder;
    use Webkernel\SimpleSite\Deployment\SiteRouteManifest;
    use Webkernel\SimpleSite\Site\PageDiscovery;
    use Webkernel\SimpleSite\Site\SiteRegistry;
    use Webkernel\SimpleSite\Site\PageProvider;

    $root = sys_get_temp_dir().'/site-routes-'.bin2hex(random_bytes(6));
    function base_path(string $path = ''): string { return $GLOBALS['root'].($path === '' ? '' : '/'.$path); }
    spl_autoload_register(static function (string $class): void {
        foreach (['Webkernel\\SimpleSite\\' => __DIR__.'/../src/',
            'Webkernel\\ServiceProvider\\' => __DIR__.'/../../service-provider/src/',
            'Webkernel\\I18n\\' => __DIR__.'/../../i18n/src/'] as $prefix => $directory) {
            if (str_starts_with($class, $prefix)) {
                $file = $directory.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
                if (is_file($file)) require $file;
            }
        }
    });
    function check(bool $value, string $message): void { if (!$value) throw new RuntimeException($message); }
    final class ExampleProvider implements PageProvider {
        public static int $enumerations = 0;
        public static int $resolutions = 0;
        public static function pages(array $site): array {
            self::$enumerations++;
            return [['path' => 'articles/example', 'view' => 'article', 'props' => ['title' => I18nContext::get_locale()]]];
        }
        public static function resolve(array $site, string $path): ?array {
            self::$resolutions++;
            return ['props' => ['private' => $_COOKIE['test-session'] ?? 'anonymous']];
        }
    }
    try {
        mkdir($root.'/pages/01-editorial', 0775, true);
        file_put_contents($root.'/pages/index.view.php', 'Home');
        file_put_contents($root.'/pages/01-editorial/story.view.php', 'Story');
        file_put_contents($root.'/pages/hidden.inc.view.php', 'Private partial');
        file_put_contents($root.'/pages/image.svg', '<svg/>');
        Config::$sites = ['example' => ['pages' => $root.'/pages', 'prefix' => '/', 'canonical_url' => 'https://example.test', 'locales' => ['en', 'fr', 'ar'],
            'fallback_locale' => 'en', 'page_providers' => [ExampleProvider::class]]];
        $site = SiteRegistry::byId('example');
        check($site['id'] === 'example', 'Registered identity was lost');
        I18nContext::set_locale('en');
        $dynamic = PageDiscovery::find($site, 'articles/example');
        check($dynamic['props']['title'] === 'en', 'Dynamic provider failed');
        $generation = str_repeat('a', 32);
        $generationPath = $root.'/runtime/cache/deploy/'.$generation;
        DeploymentLock::beginBuild();
        (new SiteRouteArtifactBuilder())->build(new ArtifactBuildContext($root, $generationPath));
        DeploymentLock::endBuild();
        file_put_contents($root.'/platform-cache.lock', json_encode(['format' => 1, 'generation' => $generation,
            'artifacts' => ['site-routes' => 'runtime/cache/deploy/'.$generation.'/site-routes']]));
        $enumerations = ExampleProvider::$enumerations;
        foreach (['fr', 'ar', 'en', 'fr'] as $locale) {
            I18nContext::set_locale($locale);
            $_COOKIE['test-session'] = $locale;
            $page = PageDiscovery::find($site, 'articles/example');
            check($page['props']['title'] === $locale, 'Locale variant crossed');
            check($page['props']['private'] === $locale, 'Private provider work skipped');
        }
        check(ExampleProvider::$enumerations === $enumerations, 'Deployed lookup enumerated providers');
        check(PageDiscovery::find($site, 'editorial/story')['path'] === 'editorial/story', 'Ordered path failed');
        check(PageDiscovery::find($site, 'hidden.inc') === null, 'Partial exposed');
        check(PageDiscovery::find($site, '../index') === null, 'Traversal accepted');
        check(PageDiscovery::find($site, 'missing') === null, 'Missing route resolved');
        check(PageDiscovery::publicAssetPaths($site) === ['image.svg'], 'Asset inventory differs');
        file_put_contents($generationPath.'/site-routes/'.SiteRouteManifest::filename($site, 'fr'), '{broken');
        check(PageDiscovery::find($site, 'articles/example') !== null, 'Corrupt manifest did not fail open');
        check(ExampleProvider::$enumerations > $enumerations, 'Corrupt manifest did not restore dynamic lookup');
        unlink($root.'/platform-cache.lock');
        file_put_contents($root.'/pages/01-editorial/new.view.php', 'New');
        check(PageDiscovery::find($site, 'editorial/new') !== null, 'Dynamic file changes invisible');
        file_put_contents($root.'/pages/editorial.view.php', 'Duplicate');
        mkdir($root.'/pages/editorial');
        file_put_contents($root.'/pages/editorial/index.view.php', 'Duplicate');
        try {
            PageDiscovery::pages($site);
            throw new RuntimeException('Duplicate URLs accepted');
        } catch (RuntimeException $exception) {
            check(str_contains($exception->getMessage(), 'Duplicate simple-site URL'), 'Unexpected duplicate error');
        }
        echo "Route manifests: 17 assertions passed\n";
    } finally {
        if (is_dir($root)) {
            $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($entries as $entry) { $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname()); }
            rmdir($root);
        }
    }
}
