<?php declare(strict_types=1);

namespace App\Studio\Site;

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
        foreach (config('legal-documents.documents', []) as $path => $document) {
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
        $document = config('legal-documents.documents', [])[$path] ?? null;
        $contentPath = is_array($document) ? ($document['content'] ?? null) : null;
        if (! is_array($document) || ! is_string($contentPath)
            || preg_match('/\A[a-z0-9_\/-]+\.en\.md\z/i', $contentPath) !== 1
        ) {
            return null;
        }

        $absolutePath = base_path('app/resources/views/content/'.$contentPath);
        $content = is_file($absolutePath) ? file_get_contents($absolutePath) : false;
        if (! is_string($content)) {
            return null;
        }

        if (($document['company_tokens'] ?? false) === true) {
            $studioConfig = config('nm-studio', []);
            $company = $studioConfig['company'] ?? [];
            $phone = $studioConfig['contact']['phone'] ?? [];
            $content = strtr($content, [
                '[[company_name]]' => (string) ($company['name'] ?? 'Numerimondes'),
                '[[company_location]]' => (string) ($company['location'] ?? 'Casablanca, Morocco'),
                '[[company_phone]]' => (string) ($phone['display'] ?? ''),
            ]);
        }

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

        return ['props' => [
            'document' => $document,
            'documentContent' => $content,
            'documentPath' => $path,
            'documentNavigation' => $documentNavigation,
        ]];
    }
}
