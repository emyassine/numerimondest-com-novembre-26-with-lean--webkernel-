<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Providers;

use Webkernel\Config\Config;
use Webkernel\I18n\I18nContext;
use Webkernel\SimpleSite\Collections\Collections;
use Webkernel\SimpleSite\Site\PageProvider;

/** Supplies cheap collection route metadata and defers document work until the selected route resolves. */
abstract class DocumentCollectionPageProvider implements PageProvider
{
    abstract protected static function collectionId(): string;

    abstract protected static function viewName(array $site): string;

    final public static function pages(array $site): array
    {
        $settings = Config::get('simple-site.sites.'.($site['id'] ?? '').'.collections.'.static::collectionId());
        if (!is_array($settings)) return [];
        $documents = Config::get($settings['documents_config'] ?? '', []);
        if (!is_array($documents)) return [];
        $pages = [];
        foreach ($documents as $path => $document) {
            if (!is_string($path) || !is_array($document)) continue;
            $pages[] = [
                'path' => $path,
                'view' => static::viewName($site),
                'props' => [
                    'title' => (string) ($document['title'] ?? $document['label'] ?? 'Document'),
                    'description' => (string) ($document['description'] ?? ''),
                    'rss' => false,
                ],
            ];
        }

        return $pages;
    }

    final public static function resolve(array $site, string $path): ?array
    {
        $settings = Config::get('simple-site.sites.'.($site['id'] ?? '').'.collections.'.static::collectionId());
        if (!is_array($settings)) return null;
        $documents = Config::get($settings['documents_config'] ?? '', []);
        $document = is_array($documents) ? ($documents[$path] ?? null) : null;
        if (!is_array($document)) return null;

        $locale = I18nContext::get_locale();
        $collection = Collections::get((string) ($site['id'] ?? ''), static::collectionId());
        $article = $collection->renderArticle($path, $locale);
        if ($article === null) return null;

        $navigation = [];
        foreach ($documents as $documentPath => $navigationDocument) {
            if (!is_string($documentPath) || !is_array($navigationDocument)) continue;
            $navigation[] = [
                'path' => $documentPath,
                'label' => (string) ($navigationDocument['label'] ?? $documentPath),
            ];
        }
        $siteId = (string) ($site['id'] ?? '');
        $search = $collection->searchIndex($locale, rtrim(simple_site($siteId, ''), '/'));

        return ['props' => [
            'document' => $document,
            'documentArticle' => $article,
            'documentPath' => $path,
            'documentNavigation' => $navigation,
            'searchDocuments' => $search,
        ]];
    }
}
