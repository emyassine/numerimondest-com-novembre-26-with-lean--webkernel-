<?php declare(strict_types=1);
namespace Webkernel\SimpleSite\Collections\Deployment;

use Webkernel\Config\Config;
use Webkernel\ServiceProvider\Deployment\ArtifactBuildContext;
use Webkernel\ServiceProvider\Deployment\ArtifactBuilder;
use Webkernel\SimpleSite\Collections\Collections;
use Webkernel\SimpleSite\Site\SiteRegistry;

final class DocumentsArtifactBuilder implements ArtifactBuilder
{
    public function artifactKey(): string { return 'documents'; }
    public function dependencies(): array { return ['config', 'site-routes']; }

    public function build(ArtifactBuildContext $context): void
    {
        $directory = $context->artifactPath('documents');
        foreach (SiteRegistry::all() as $siteId => $site) {
            $collections = $site['collections'] ?? [];
            if (!is_array($collections)) throw new \RuntimeException(sprintf('Collections for site "%s" must be an array.', $siteId));
            foreach ($collections as $id => $settings) {
                if (!is_string($id) || !is_array($settings)) throw new \RuntimeException(sprintf('Document collections for site "%s" require string IDs and array settings.', $siteId));
                $collection = Collections::get($siteId, $id, $directory);
                $manifest = json_encode($collection->manifest(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
                $siteDirectory = $directory.'/'.hash('sha256', $siteId);
                if (!is_dir($siteDirectory) && !mkdir($siteDirectory, 0700, true) && !is_dir($siteDirectory)) {
                    throw new \RuntimeException(sprintf('Unable to create document artifacts for site "%s".', $siteId));
                }
                $manifestPath = $siteDirectory.'/'.hash('sha256', $id).'.manifest.json';
                if (file_put_contents($manifestPath, $manifest, LOCK_EX) !== strlen($manifest)) throw new \RuntimeException('Unable to publish document source manifest.');
                foreach ($settings['locales'] as $locale) {
                    foreach (Config::get($settings['documents_config'], []) as $documentId => $document) {
                        if (!is_string($documentId) || !is_array($document) || $collection->renderArticle($documentId, $locale) === null) {
                            throw new \RuntimeException(sprintf('Missing document source: %s/%s/%s.', $siteId, $id, (string) $documentId));
                        }
                    }
                    $collection->searchIndex($locale, $settings['prefix'] ?? '');
                }
            }
            if ($collections !== []) {
                $budget = (int) ($site['fragment_cache']['storage_budget_bytes'] ?? 67108864);
                $siteDirectory = $directory.'/'.hash('sha256', $siteId);
                $bytes = 0;
                $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($siteDirectory, \FilesystemIterator::SKIP_DOTS));
                foreach ($iterator as $file) if ($file->isFile()) $bytes += (int) $file->getSize();
                if ($bytes > $budget) throw new \RuntimeException(sprintf('Document artifacts for site "%s" exceed its configured storage budget.', $siteId));
            }
        }
    }
}
