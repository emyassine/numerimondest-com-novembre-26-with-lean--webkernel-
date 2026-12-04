<?php declare(strict_types=1);

namespace App\Studio\Site;

use Webkernel\SimpleSite\Providers\DocumentCollectionPageProvider;

/** Numerimondes view skin for the reusable legal document collection. */
final class LegalDocumentPageProvider extends DocumentCollectionPageProvider
{
    protected static function collectionId(): string
    {
        return 'legal';
    }

    protected static function viewName(array $site): string
    {
        $namespace = trim((string) ($site['view_namespace'] ?? ''), ':');
        $prefix = trim((string) ($site['view_prefix'] ?? 'pages'), '.');

        return ($namespace !== '' ? $namespace.'::' : '')
            .($prefix !== '' ? $prefix.'.' : '')
            .'legal.document.inc';
    }
}
