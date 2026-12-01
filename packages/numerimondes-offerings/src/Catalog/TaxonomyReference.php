<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Catalog;

final readonly class TaxonomyReference
{
    public function __construct(public TaxonomyKind $kind, public string $id)
    {
        if (!preg_match('/^[a-z0-9][a-z0-9-]*$/', $id)) throw new \InvalidArgumentException('Taxonomy references require stable kebab-case IDs.');
    }
}
