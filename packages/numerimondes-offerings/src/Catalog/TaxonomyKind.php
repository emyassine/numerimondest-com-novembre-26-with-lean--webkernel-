<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Catalog;

enum TaxonomyKind: string
{
    case BusinessProfile = 'business_profile';
    case Industry = 'industry';
    case BusinessNeed = 'business_need';
}
