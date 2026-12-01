<?php declare(strict_types=1);

$root = dirname(__DIR__, 2);
require $root.'/internal/dependencies/autoload.php';

use Numerimondes\Offerings\Catalog\OfferingCatalogValidator;
use Numerimondes\Offerings\Catalog\OfferingRelationType;
use Numerimondes\Offerings\Persistence\OfferingStore;

$published = (new OfferingStore($root.'/storage/databases/offerings.sqlite'))->current('published');
$catalogue = $published['catalogue'] ?? [];
$offerings = $catalogue['offerings'] ?? [];
$projects = $catalogue['projects'] ?? [];
if (count($offerings) !== 58 || count($projects) !== 4) throw new RuntimeException('The published SQLite snapshot must contain all 58 offerings and four projects.');
$byId = array_column($offerings, null, 'id');
$mandates = array_filter($byId, static fn(array $offer): bool => ($offer['type'] ?? '') === 'mandate');
$extensions = array_filter($byId, static fn(array $offer): bool => str_starts_with((string)($offer['id'] ?? ''), 'x-'));
if (count($mandates) !== 16 || count($extensions) !== 20) throw new RuntimeException('The published SQLite snapshot has an unexpected offering set.');
foreach ($byId as $id => $offer) {
    foreach (['name', 'description', 'type', 'prices', 'relations', 'industries', 'business_needs', 'visibility'] as $field) {
        if (!array_key_exists($field, $offer)) throw new RuntimeException("{$id} is missing canonical field {$field}.");
    }
    if (!is_array($offer['name']) || !isset($offer['name']['en'])) throw new RuntimeException("{$id} is missing its English name translation.");
    foreach ($offer['relations'] as $relation) {
        if (OfferingRelationType::tryFrom((string)($relation['type'] ?? '')) === null || !isset($byId[$relation['offering_id'] ?? ''])) {
            throw new RuntimeException("{$id} has an invalid relation or relation target.");
        }
    }
}
OfferingCatalogValidator::validate(array_values($byId));
foreach (['caldezza', 'feluqa', 'the-best-recruit', 'virtual-assistant-asia'] as $slug) {
    if (($projects[$slug]['slug'] ?? null) !== $slug) throw new RuntimeException("Project {$slug} is absent from the published SQLite snapshot.");
}
foreach (glob($root.'/app/resources/data/studio/*') ?: [] as $path) throw new RuntimeException('Legacy studio data directory still contains '.$path);
echo "Published SQLite catalogue passed: 58 offerings and 4 projects.\n";
