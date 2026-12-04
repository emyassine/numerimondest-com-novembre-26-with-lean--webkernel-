<?php declare(strict_types=1);

namespace Webkernel\ServiceProvider;

use Composer\InstalledVersions;
use RuntimeException;
use Webkernel\ServiceProvider as BaseServiceProvider;

/** Resolves declarative providers exposed by installed Composer packages. */
final class InstalledProviders
{
    /** @return list<class-string<ServiceProvider>> */
    public static function classes(): array
    {
        $classes = [];
        foreach (InstalledVersions::getInstalledPackages() as $name) {
            $path = InstalledVersions::getInstallPath($name);
            $manifest = is_string($path) ? rtrim($path, '/\\').'/composer.json' : '';
            if ($manifest === '' || ! is_file($manifest)) {
                continue;
            }
            $metadata = json_decode((string) file_get_contents($manifest), true);
            $class = is_array($metadata) ? ($metadata['extra']['webkernel']['provider'] ?? null) : null;
            if (! is_string($class) || $class === '') {
                    continue;
                }
            if (! class_exists($class) || ! is_subclass_of($class, BaseServiceProvider::class)) {
                throw new RuntimeException(sprintf('Composer package declares an invalid Webkernel provider: %s', $class));
                }
            $classes[] = $class;
        }

        return array_values(array_unique($classes));
    }
}
