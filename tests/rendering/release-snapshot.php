<?php declare(strict_types=1);
require dirname(__DIR__, 2).'/webkernel/packages/service-provider/src/Deployment/DeploymentLock.php';
use Webkernel\ServiceProvider\Deployment\DeploymentLock as Release;
function check(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
$root = sys_get_temp_dir().'/webkernel-release-'.bin2hex(random_bytes(6));
mkdir($root, 0700);
$artifactKeys = ['config', 'routes', 'site-routes', 'documents', 'views'];
$publish = static function (string $generation) use ($root, $artifactKeys): void {
    $artifacts = [];
    foreach ($artifactKeys as $key) {
        $relative = 'runtime/cache/deploy/'.$generation.'/'.$key;
        if (! is_dir($root.'/'.$relative) && ! mkdir($root.'/'.$relative, 0700, true) && ! is_dir($root.'/'.$relative)) {
            throw new RuntimeException('Unable to create test release artifact directory.');
        }
        file_put_contents($root.'/'.$relative.'/generation', $generation);
        $artifacts[$key] = $relative;
    }
    Release::publish($root, $generation, $artifacts);
};
$assertGeneration = static function (string $generation) use ($root, $artifactKeys): void {
    foreach ($artifactKeys as $key) {
        $directory = Release::artifactDirectory($root, $key);
        check(is_string($directory) && str_contains($directory, $generation.'/'.$key), $key.' remains in one coherent generation');
        check(file_get_contents($directory.'/generation') === $generation, $key.' content matches the active generation');
    }
};
try {
    Release::beginRequest();
    check(Release::read($root) === null, 'Dynamic snapshot');
    $publish(str_repeat('a',32));
    check(Release::read($root) === null, 'Null snapshot must remain pinned');
    Release::endRequest();
    Release::beginRequest();
    check(Release::read($root)['generation'] === str_repeat('a',32), 'Next worker request sees activation');
    $publish(str_repeat('b',32));
    check(Release::read($root)['generation'] === str_repeat('a',32), 'In-flight request stays on old release');
    $assertGeneration(str_repeat('a',32));
    Release::endRequest(); Release::beginRequest();
    check(Release::read($root)['generation'] === str_repeat('b',32), 'New activation visible');
    $publish(str_repeat('a',32));
    check(Release::read($root)['generation'] === str_repeat('b',32), 'Rollback does not affect in-flight request');
    $assertGeneration(str_repeat('b',32));
    Release::endRequest(); Release::beginRequest();
    check(Release::read($root)['generation'] === str_repeat('a',32), 'Rollback visible next request');
    $assertGeneration(str_repeat('a',32));
    putenv('WEBKERNEL_DISABLE_DEPLOYMENT_ARTIFACTS=1');
    Release::beginRequest();
    check(Release::read($root) === null, 'Development server bypasses a leftover deployment receipt');
    Release::endRequest();
    putenv('WEBKERNEL_DISABLE_DEPLOYMENT_ARTIFACTS');
    file_put_contents($root.'/platform-cache.lock', '{corrupt');
    Release::beginRequest();
    check(Release::read($root) === null, 'Corrupt disposable receipt falls back to dynamic rendering');
    Release::endRequest();
    $missingGeneration = str_repeat('c', 32);
    file_put_contents($root.'/platform-cache.lock', json_encode([
        'format' => 1,
        'generation' => $missingGeneration,
        'artifacts' => ['views' => 'runtime/cache/deploy/'.$missingGeneration.'/views'],
    ], JSON_THROW_ON_ERROR));
    Release::beginRequest();
    check(Release::read($root) === null, 'Missing disposable generation artifact falls back to dynamic rendering');
    Release::endRequest();
    file_put_contents($root.'/platform-cache.lock', json_encode([
        'format' => 1,
        'generation' => str_repeat('d', 32),
        'artifacts' => ['views' => 'runtime/cache/deploy/'.str_repeat('d', 32).'/../outside'],
    ], JSON_THROW_ON_ERROR));
    Release::beginRequest();
    check(Release::read($root) === null, 'Unsafe disposable artifact path falls back to dynamic rendering');
    Release::endRequest();
    Release::beginBuild(); check(Release::read($root) === null, 'Build bypass'); Release::endBuild();
    echo "PASS release snapshot: coherent config/route/site-route/document/view generations, rollback, dynamic fallback, worker reset, build bypass\n";
} finally {
    Release::endRequest();
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $file) { $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname()); }
    rmdir($root);
}
