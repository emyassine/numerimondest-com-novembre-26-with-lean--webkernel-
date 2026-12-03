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

        $searchDocuments = [];
        $plainText = static function (string $source): string {
            $source = preg_replace('/!\[([^\]]*)\]\([^)]+\)/', '$1', $source) ?? $source;
            $source = preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $source) ?? $source;
            $source = strip_tags($source);
            $source = preg_replace('/[`*_>#~]/', ' ', $source) ?? $source;
            return trim(preg_replace('/\s+/', ' ', html_entity_decode($source, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? $source);
        };
        foreach (config('legal-documents.documents', []) as $searchPath => $searchDocument) {
            $searchContentPath = is_array($searchDocument) ? ($searchDocument['content'] ?? null) : null;
            if (! is_string($searchPath) || ! is_string($searchContentPath)
                || preg_match('/\A[a-z0-9_\/-]+\.en\.md\z/i', $searchContentPath) !== 1
            ) {
                continue;
            }
            $absoluteSearchPath = base_path('app/resources/views/content/'.$searchContentPath);
            $searchSource = is_file($absoluteSearchPath) ? file_get_contents($absoluteSearchPath) : false;
            if (! is_string($searchSource)) {
                continue;
            }
            if (($searchDocument['company_tokens'] ?? false) === true) {
                $studioConfig = config('nm-studio', []);
                $company = $studioConfig['company'] ?? [];
                $phone = $studioConfig['contact']['phone'] ?? [];
                $searchSource = strtr($searchSource, [
                    '[[company_name]]' => (string) ($company['name'] ?? 'Numerimondes'),
                    '[[company_location]]' => (string) ($company['location'] ?? 'Casablanca, Morocco'),
                    '[[company_phone]]' => (string) ($phone['display'] ?? ''),
                ]);
            }
            $searchLabel = (string) ($searchDocument['label'] ?? $searchPath);
            $searchHref = simple_site('studio', $searchPath);
            $sectionTitle = null;
            $sectionId = null;
            $sectionNumber = 0;
            $sectionLines = [];
            $usedSectionIds = [];
            $flushSearchSection = static function () use (&$searchDocuments, &$sectionLines, &$sectionTitle, &$sectionId, $searchLabel, $searchHref, $plainText): void {
                $text = $plainText(implode("\n", $sectionLines));
                if ($text !== '') {
                    $id = $sectionId !== null ? $searchHref.'#'.$sectionId : $searchHref;
                    $searchDocuments[] = [
                        'id' => $id,
                        'title' => $sectionTitle ?? $searchLabel,
                        'titles' => [$searchLabel],
                        'text' => $text,
                    ];
                }
                $sectionLines = [];
            };
            foreach (preg_split('/\R/', $searchSource) ?: [] as $searchLine) {
                if (preg_match('/^##\s+(.+)$/', $searchLine, $searchHeading) === 1) {
                    $flushSearchSection();
                    $sectionNumber++;
                    $sectionTitle = trim(strip_tags(str_replace(['**', '__', '`', '*', '_'], '', $searchHeading[1])));
                    $asciiHeading = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $sectionTitle) : false;
                    $slugSource = is_string($asciiHeading) ? $asciiHeading : $sectionTitle;
                    $baseId = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $slugSource) ?? '', '-'));
                    $baseId = $baseId !== '' ? $baseId : 'section-'.$sectionNumber;
                    $sectionId = $baseId;
                    for ($suffix = 2; isset($usedSectionIds[$sectionId]); $suffix++) {
                        $sectionId = $baseId.'-'.$suffix;
                    }
                    $usedSectionIds[$sectionId] = true;
                    continue;
                }
                $sectionLines[] = $searchLine;
            }
            $flushSearchSection();
        }

        return ['props' => [
            'document' => $document,
            'documentContent' => $content,
            'documentPath' => $path,
            'documentNavigation' => $documentNavigation,
            'searchDocuments' => $searchDocuments,
        ]];
    }
}
