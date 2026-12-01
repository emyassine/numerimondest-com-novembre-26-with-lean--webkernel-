<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Catalog;

enum OfferingVisibility: string
{
    case Catalog = 'catalog';
    case DetailOnly = 'detail_only';
    case Hidden = 'hidden';
}
