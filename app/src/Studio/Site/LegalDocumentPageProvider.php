<?php declare(strict_types=1);

namespace App\Studio\Site;

use Webkernel\Config\Config;
use Webkernel\SimpleSite\Site\PageProvider;

final class LegalDocumentPageProvider implements PageProvider
{
    public static function pages(array $site): array
    {
        $namespace = trim((string) ($site['view_namespace'] ?? ''), ':');
        $prefix = trim((string) ($site['view_prefix'] ?? 'pages'), '.');
        $view = ($namespace !== '' ? $namespace.'::' : '')
            .($prefix !== '' ? $prefix.'.' : '')
            .'legal.document.inc';

        $pages = [];
        foreach (Config::get('legal-documents.documents', []) as $path => $document) {
            if (! is_string($path) || ! is_array($document)) {
                continue;
            }
            $pages[] = [
                'path' => $path,
                'view' => $view,
                'props' => [
                    'title' => (string) ($document['title'] ?? $document['label'] ?? 'Legal document'),
                    'description' => (string) ($document['description'] ?? ''),
                    'rss' => false,
                ],
            ];
        }

        return $pages;
    }

    public static function resolve(array $site, string $path): ?array
    {
        $document = Config::get('legal-documents.documents', [])[$path] ?? null;
        if (!is_array($document)) return null;
        $collection = \Webkernel\SimpleSite\Collections\Collections::get('legal');
        $locale = \Webkernel\I18n\I18nContext::get_locale();
        $article = $collection->renderArticle($path, $locale);
        if ($article === null) return null;

        $documentNavigation = [];
        foreach (config('legal-documents.documents', []) as $documentPath => $navigationDocument) {
            if (! is_string($documentPath) || ! is_array($navigationDocument)) {
                continue;
            }
            $documentNavigation[] = [
                'path' => $documentPath,
                'label' => (string) ($navigationDocument['label'] ?? $documentPath),
            ];
        }

        $searchDocuments = $collection->searchIndex($locale, rtrim(simple_site('studio', ''), '/'));

        return ['props' => [
            'document' => $document,
            'documentArticle' => $article,
            'documentPath' => $path,
            'documentNavigation' => $documentNavigation,
            'searchDocuments' => $searchDocuments,
        ]];
    }
}
