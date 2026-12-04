<?php declare(strict_types=1);
namespace Webkernel\SimpleSite\Collections\Deployment;
use Webkernel\SimpleSite\Collections\Collections;
use Webkernel\Config\Config;
use Webkernel\ServiceProvider\Deployment\ArtifactBuildContext;
use Webkernel\ServiceProvider\Deployment\ArtifactBuilder;
final class DocumentsArtifactBuilder implements ArtifactBuilder
{
    public function artifactKey(): string { return 'documents'; }
    public function dependencies(): array { return ['config', 'site-routes']; }
    public function build(ArtifactBuildContext $context): void
    {
        $directory=$context->artifactPath('documents');
        $collections = Config::get('document-collections', []);
        if (!is_array($collections)) throw new \RuntimeException('Document collection configuration must be an array.');
        foreach ($collections as $id=>$settings) {
            if (!is_string($id) || !is_array($settings)) throw new \RuntimeException('Document collection declarations must use string IDs and array settings.');
            if (!is_string($settings['site']??null) || !is_string($settings['root']??null)
                || !is_string($settings['documents_config']??null) || !is_array($settings['locales']??null)
                || !is_string($settings['fallback']??null) || !is_array(Config::get('simple-site.sites.'.$settings['site']))) {
                throw new \RuntimeException(sprintf('Document collection "%s" has an incomplete or unregistered site declaration.',$id));
            }
            $collection=Collections::get($id,$directory);
            $manifest=json_encode($collection->manifest(),JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
            $manifestPath=$directory.'/'.hash('sha256',$id).'.manifest.json';
            if (file_put_contents($manifestPath,$manifest,LOCK_EX)!==strlen($manifest)) throw new \RuntimeException('Unable to publish document source manifest.');
            foreach ($settings['locales'] as $locale) {
                foreach (Config::get($settings['documents_config'],[]) as $documentId=>$document) {
                    if ($collection->renderArticle($documentId,$locale)===null) throw new \RuntimeException('Missing document source: '.$id.'/'.$documentId);
                }
                $collection->searchIndex($locale,$settings['prefix']??'');
            }
            $siteDirectory=$directory.'/'.hash('sha256',$settings['site']);
            $budget=(int)($settings['storage_budget_bytes']??67108864);
            $bytes=0;
            if (is_dir($siteDirectory)) {
                $iterator=new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($siteDirectory,\FilesystemIterator::SKIP_DOTS));
                foreach ($iterator as $file) if ($file->isFile()) $bytes+=(int)$file->getSize();
            }
            if ($bytes>$budget) throw new \RuntimeException(sprintf('Document artifacts for site "%s" exceed its configured storage budget.',$settings['site']));
        }
    }
}
