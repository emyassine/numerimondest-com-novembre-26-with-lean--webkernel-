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
    Release::beginBuild(); check(Release::read($root) === null, 'Build bypass'); Release::endBuild();
    echo "PASS release snapshot: activation, rollback, dynamic null, worker reset, build bypass\n";
} finally {
    Release::endRequest();
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $file) { $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname()); }
    rmdir($root);
}
