<?php declare(strict_types=1);
require dirname(__DIR__, 2).'/webkernel/packages/service-provider/src/Deployment/DeploymentLock.php';
use Webkernel\ServiceProvider\Deployment\DeploymentLock as Release;
function check(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
$root = sys_get_temp_dir().'/webkernel-release-'.bin2hex(random_bytes(6));
mkdir($root, 0700);
$publish = static function (string $generation) use ($root): void {
    mkdir($root.'/runtime/cache/deploy/'.$generation.'/views', 0700, true);
    Release::publish($root, $generation, ['views'=>'runtime/cache/deploy/'.$generation.'/views']);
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
    check(str_contains(Release::artifactDirectory($root,'views'),str_repeat('a',32)), 'Artifact stays pinned');
    Release::endRequest(); Release::beginRequest();
    check(Release::read($root)['generation'] === str_repeat('b',32), 'New activation visible');
    Release::publish($root,str_repeat('a',32),['views'=>'runtime/cache/deploy/'.str_repeat('a',32).'/views']);
    check(Release::read($root)['generation'] === str_repeat('b',32), 'Rollback does not affect in-flight request');
    Release::endRequest(); Release::beginRequest();
    check(Release::read($root)['generation'] === str_repeat('a',32), 'Rollback visible next request');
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
    echo "PASS release snapshot: activation, rollback, dynamic fallback, invalid or missing artifacts, worker reset, build bypass\n";
} finally {
    Release::endRequest();
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $file) { $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname()); }
    rmdir($root);
}
