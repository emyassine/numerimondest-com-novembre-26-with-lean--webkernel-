<?php declare(strict_types=1);
namespace Webkernel\Config {
    final class Config {
        public static array $values = [];
        public static function get(string $key, mixed $default = null): mixed { return self::$values[$key] ?? $default; }
        public static function configurePaths(mixed ...$paths): void {}
    }
}
namespace {
    use Webkernel\Config\Config;
    use Webkernel\ServiceProvider\Deployment\ArtifactBuildContext;
    use Webkernel\ServiceProvider\Deployment\DeploymentLock;
    use Webkernel\SimpleSite\Collections\Collections;
    use Webkernel\SimpleSite\Collections\Deployment\DocumentsArtifactBuilder;

    $root = sys_get_temp_dir().'/simple-site-doc-build-'.bin2hex(random_bytes(6));
    function base_path(string $path = ''): string { return $GLOBALS['root'].($path === '' ? '' : '/'.$path); }
    require dirname(__DIR__, 2).'/internal/dependencies/autoload.php';
    $content = $root.'/content';
    mkdir($content, 0700, true);
    file_put_contents($content.'/policy.en.md', "## Terms\nTerms content\n");
    $document = ['policy' => ['content' => 'policy.en.md', 'label' => 'Policy']];
    Config::$values = [
        'document-collections' => ['legal' => ['site'=>'test','root'=>$content,'documents_config'=>'legal-documents.documents','locales'=>['en'],'fallback'=>'en','prefix'=>'']],
        'document-collections.legal' => ['site'=>'test','root'=>$content,'documents_config'=>'legal-documents.documents','locales'=>['en'],'fallback'=>'en','prefix'=>''],
        'legal-documents.documents' => $document,
        'simple-site.sites.test' => ['fragment_cache'=>['enabled'=>true]],
    ];
    try {
        $generation = str_repeat('c', 32);
        $generationPath = $root.'/runtime/cache/deploy/'.$generation;
        DeploymentLock::beginBuild();
        (new DocumentsArtifactBuilder())->build(new ArtifactBuildContext($root, $generationPath));
        DeploymentLock::endBuild();
        $documentDirectory = $generationPath.'/documents';
        if (!is_file($documentDirectory.'/'.hash('sha256','legal').'.manifest.json')) throw new RuntimeException('Document manifest was not published.');
        DeploymentLock::publish($root, $generation, ['documents'=>'runtime/cache/deploy/'.$generation.'/documents']);
        DeploymentLock::beginRequest();
        $collection = Collections::get('legal');
        $article = $collection->renderArticle('policy','en');
        $index = $collection->searchIndex('en');
        if ($article?->sections[0]['id'] !== 'terms' || !in_array('/policy#terms', array_column($index,'id'),true)) throw new RuntimeException('Published document artifacts are not consumed.');
        if ($collection->metrics['article_builds'] !== 0 || $collection->metrics['index_builds'] !== 0) throw new RuntimeException('A deployed artifact was rebuilt on request.');
        DeploymentLock::endRequest();
        echo "PASS document artifact builder: deploy output is consumed without request rebuild\n";
    } finally {
        DeploymentLock::endRequest();
        DeploymentLock::endBuild();
        if (is_dir($root)) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($files as $file) $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            rmdir($root);
        }
    }
}
