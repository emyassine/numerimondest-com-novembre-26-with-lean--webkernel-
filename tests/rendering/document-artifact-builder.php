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
    $GLOBALS['webkernel_request_started_at'] = hrtime(true);
    function base_path(string $path = ''): string { return $GLOBALS['root'].($path === '' ? '' : '/'.$path); }
    require dirname(__DIR__, 2).'/internal/dependencies/autoload.php';
    $content = $root.'/content';
    mkdir($content, 0700, true);
    file_put_contents($content.'/policy.en.md', "## Terms\nTerms content\n");
    $document = ['policy' => ['content' => 'policy.en.md', 'label' => 'Policy']];
    $settings = ['root'=>$content,'documents_config'=>'legal-documents.documents','locales'=>['en'],'fallback'=>'en','prefix'=>''];
    $site = ['canonical_url'=>'https://example.test','prefix'=>'/','locales'=>['en'],'fallback_locale'=>'en','fragment_cache'=>['enabled'=>true],'collections'=>['legal'=>$settings]];
    Config::$values = [
        'simple-site.sites' => ['test'=>$site],
        'simple-site.sites.test' => $site,
        'simple-site.sites.test.collections.legal' => $settings,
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
        if (!is_file($documentDirectory.'/'.hash('sha256','test').'/'.hash('sha256','legal').'.manifest.json')) throw new RuntimeException('Document manifest was not published.');
        DeploymentLock::publish($root, $generation, ['documents'=>'runtime/cache/deploy/'.$generation.'/documents']);
        DeploymentLock::beginRequest();
        putenv('WEBKERNEL_PROFILE_REQUEST=1');
        $GLOBALS['webkernel_document_metrics'] = [];
        $collection = Collections::get('test', 'legal');
        $article = $collection->renderArticle('policy','en');
        $index = $collection->searchIndex('en');
        if ($article?->sections[0]['id'] !== 'terms' || !in_array('/policy#terms', array_column($index,'id'),true)) throw new RuntimeException('Published document artifacts are not consumed.');
        if ($collection->metrics['article_builds'] !== 0 || $collection->metrics['index_builds'] !== 0) throw new RuntimeException('A deployed artifact was rebuilt on request.');
        $timing = \Webkernel\SimpleSite\Site\SiteFragments::serverTiming();
        putenv('WEBKERNEL_PROFILE_REQUEST');
        if (!str_contains($timing, 'documents;desc="article_hit=1 article_miss=0') || !str_contains($timing, 'index_hit=1 index_miss=0')) throw new RuntimeException('Document hit metrics were not attached to Server-Timing: '.$timing);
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
