<?php declare(strict_types=1);

use Composer\InstalledVersions;
use Webkernel\ServiceProvider\Deployment\ArtifactBuilder;
use Webkernel\ServiceProvider\PackageMetadata;

require dirname(__DIR__).'/internal/dependencies/autoload.php';

$builders = [];
foreach (InstalledVersions::getInstalledPackages() as $package) {
    $installPath = InstalledVersions::getInstallPath($package);
    if (!is_string($installPath)) continue;
    $manifestPath = $installPath.'/composer.json';
    if (!is_file($manifestPath)) continue;
    $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
    $declaration = $manifest['extra']['webkernel']['package-declaration'] ?? null;
    if (!is_string($declaration) || !class_exists($declaration) || !is_subclass_of($declaration, PackageMetadata::class)) continue;
    foreach ($declaration::metadata()['artifacts'] ?? [] as $builder) {
        if (!is_string($builder) || !class_exists($builder) || !is_subclass_of($builder, ArtifactBuilder::class)) {
            throw new RuntimeException('Invalid Webkernel artifact builder declared by '.$package.'.');
        }
        $builders[$builder] = $builder;
    }
}

if ($builders === []) throw new RuntimeException('No Webkernel artifact builders are declared by installed Composer packages.');
$target = dirname(__DIR__).'/runtime/cache/declarations/webkernel_build_artifacts.php';
$directory = dirname($target);
if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
    throw new RuntimeException('Unable to create the Webkernel declarations cache directory.');
}
$source = "<?php declare(strict_types=1);\nreturn ".var_export(array_values($builders), true).";\n";
$temporary = $target.'.'.bin2hex(random_bytes(6)).'.tmp';
if (file_put_contents($temporary, $source, LOCK_EX) === false || !rename($temporary, $target)) {
    @unlink($temporary);
    throw new RuntimeException('Unable to publish the Webkernel artifact builder manifest.');
}
