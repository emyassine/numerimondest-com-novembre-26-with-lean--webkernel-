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
        foreach (Config::get('document-collections',[]) as $id=>$settings) {
            $collection=Collections::get($id,$directory);
            file_put_contents($directory.'/'.hash('sha256',$id).'.manifest.json',json_encode($collection->manifest(),JSON_THROW_ON_ERROR));
            foreach ($settings['locales'] as $locale) {
                foreach (Config::get($settings['documents_config'],[]) as $documentId=>$document) {
                    if ($collection->renderArticle($documentId,$locale)===null) throw new \RuntimeException('Missing document source: '.$id.'/'.$documentId);
                }
                $collection->searchIndex($locale,$settings['prefix']??'');
            }
        }
    }
}
