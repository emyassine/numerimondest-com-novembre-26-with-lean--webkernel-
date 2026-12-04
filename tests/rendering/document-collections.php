<?php declare(strict_types=1);
require dirname(__DIR__, 2).'/internal/dependencies/autoload.php';

use Webkernel\SimpleSite\Collections\DocumentCollection;

function assertDocument(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$root = sys_get_temp_dir().'/simple-site-docs-'.bin2hex(random_bytes(6));
$cache = $root.'/cache';
mkdir($root.'/content/legal', 0700, true);
file_put_contents($root.'/content/legal/privacy.en.md', "Intro\n\n~~~php\n## Hidden\n~~~\n\n## **Same**\nfirst section\n\n## Same\nsecond section\n\n## [Linked heading](https://example.test)\nlinked body\n\n## 日本語\ntranslated body\n");
file_put_contents($root.'/content/legal/terms.en.md', "Terms for [[company]]\n\n## Scope\nPublished terms\n");
file_put_contents($root.'/content/legal/privacy.ar.md', "مقدمة\n\n## الخصوصية\nمحتوى عربي\n");
$documents = [
    'legal/privacy' => ['content' => 'legal/privacy.en.md', 'label' => 'Privacy', 'company_tokens' => true],
    'legal/terms' => ['content' => 'legal/terms.en.md', 'label' => 'Terms', 'company_tokens' => true],
];
$make = static fn (array $tokens = [], ?array $manifest = null): DocumentCollection => new DocumentCollection(
    $root.'/content', $cache, $documents, ['en', 'fr', 'ar'], 'en', $tokens, 'test/legal', null, $manifest,
);
try {
    $collection = $make(['[[company]]' => 'Studio']);
    $french = $collection->renderArticle('legal/privacy', 'fr');
    assertDocument($french?->sourceLocale === 'en', 'Missing French source did not fall back to English.');
    assertDocument($french?->direction === 'ltr', 'Fallback source direction is not attached to the article.');
    assertDocument(array_column($french->sections, 'id') === ['same', 'same-2', 'linked-heading', 'section-4'], 'Fences, inline markup, duplicate and non-Latin headings are not handled consistently.');
    assertDocument($french->sections[2]['label'] === 'Linked heading', 'Inline Markdown did not produce the visible section label.');
    $index = $collection->searchIndex('fr', '/');
    assertDocument(in_array('/legal/privacy#same-2', array_column($index, 'id'), true), 'Search result does not target the second duplicate heading.');
    assertDocument(in_array('/legal/terms#scope', array_column($index, 'id'), true), 'Search corpus omitted the second public document.');
    assertDocument($collection->metrics['article_builds'] === 2 && $collection->metrics['index_builds'] === 1, 'First corpus build counts are incorrect.');
    $english = $collection->renderArticle('legal/privacy', 'en');
    $arabic = $collection->renderArticle('legal/privacy', 'ar');
    assertDocument($english?->sourceLocale === 'en' && $arabic?->sourceLocale === 'ar' && $arabic->direction === 'rtl', 'English/Arabic order or RTL source metadata crossed locales.');

    $repeat = $make(['[[company]]' => 'Studio']);
    $repeat->renderArticle('legal/privacy', 'fr');
    $repeat->searchIndex('fr', '/');
    assertDocument($repeat->metrics['article_builds'] === 0 && $repeat->metrics['index_builds'] === 0, 'Repeated French views rebuilt the published article or corpus.');

    $englishFile = $root.'/content/legal/privacy.en.md';
    file_put_contents($englishFile, str_replace('first section', 'updated section', (string) file_get_contents($englishFile)));
    $edited = $make()->renderArticle('legal/privacy', 'fr');
    assertDocument(str_contains($edited?->html ?? '', 'updated section'), 'A dynamic content edit did not invalidate its article.');

    $frenchFile = $root.'/content/legal/privacy.fr.md';
    file_put_contents($frenchFile, "Introduction\n\n## Confidentialité\nContenu français\n");
    $translated = $make()->renderArticle('legal/privacy', 'fr');
    assertDocument($translated?->sourceLocale === 'fr' && str_contains($translated->html, 'Contenu français'), 'A newly supplied translation did not replace its fallback.');

    $tokenA = $make(['[[company]]' => 'Studio A'])->renderArticle('legal/terms', 'en');
    $tokenB = $make(['[[company]]' => 'Studio B'])->renderArticle('legal/terms', 'en');
    assertDocument($tokenA?->html !== $tokenB?->html && str_contains($tokenB?->html ?? '', 'Studio B'), 'Company token changes did not invalidate rendered content.');

    $outside = $root.'/outside.md';
    file_put_contents($outside, "## Unsafe\nprivate\n");
    $badManifest = ['fr' => ['legal/privacy' => ['path' => $outside, 'locale' => 'fr', 'revision' => hash_file('sha256', $outside)]]];
    $safe = new DocumentCollection($root.'/content', $cache, $documents, ['en', 'fr'], 'en', [], 'test/legal', null, $badManifest);
    $safeArticle = $safe->renderArticle('legal/privacy', 'fr');
    assertDocument($safeArticle?->sourceLocale === 'fr' && str_contains($safeArticle->html, 'Contenu français') && !str_contains($safeArticle->html, 'private'), 'An invalid manifest escaped the registered content directory.');

    $releaseCache = $root.'/immutable-release';
    mkdir($releaseCache, 0700, true);
    $readOnly = new DocumentCollection($root.'/content', $releaseCache, $documents, ['en', 'fr'], 'en', [], 'test/legal', 'release-a', null, true, false, 1048576, 3600, true);
    assertDocument($readOnly->renderArticle('legal/privacy', 'fr') !== null, 'Read-only release cache did not fail open to rendering.');
    assertDocument(count(glob($releaseCache.'/'.hash('sha256', 'test/legal').'/*.json') ?: []) === 0, 'A request mutated its immutable release artifact directory.');

    echo "PASS document collections: fallback, edits, index reuse, unique anchors, manifest safety\n";
} finally {
    if (is_dir($root)) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        rmdir($root);
    }
}
