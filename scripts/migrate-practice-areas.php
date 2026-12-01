<?php declare(strict_types=1);

require dirname(__DIR__).'/internal/dependencies/autoload.php';

use Numerimondes\Offerings\Catalog\OfferingCatalogValidator;
use Numerimondes\Offerings\Catalog\QuestionnaireValidator;
use Numerimondes\Offerings\Content\PracticeAreaCatalog;
use Numerimondes\Offerings\Persistence\OfferingStore;

$path = OfferingStore::defaultPath();
$store = new OfferingStore($path);
$published = $store->current('published');
if ($published === null) throw new RuntimeException('Cannot add practice areas: there is no published offerings catalogue.');

if (isset($published['catalogue']['practice_areas'])) {
    if (!is_array($published['catalogue']['practice_areas'])) {
        throw new RuntimeException('The published practice-area document is invalid.');
    }
    PracticeAreaCatalog::validate($published['catalogue']['practice_areas']);
    fwrite(STDOUT, 'Published catalogue already contains practice areas; no migration needed.'.PHP_EOL);
    exit(0);
}
if ($store->current('draft') !== null) {
    throw new RuntimeException('Cannot publish practice areas while a catalogue draft exists. Publish or discard that draft before deployment.');
}

$practiceAreas = [
    ['id' => 'operations-advisory', 'name' => ['en' => 'Operations Advisory'], 'description' => ['en' => 'Research, market intelligence, and structural execution.']],
    ['id' => 'business-systems', 'name' => ['en' => 'Business Systems'], 'description' => ['en' => 'Bespoke software architecture and internal operational tooling.']],
    ['id' => 'remote-recruitment', 'name' => ['en' => 'Remote Recruitment'], 'description' => ['en' => 'Hand-vetted specialists aligned to exact operational briefs.']],
    ['id' => 'brand-identity', 'name' => ['en' => 'Brand Identity'], 'description' => ['en' => 'Institutional positioning, narrative, and visual systems.']],
    ['id' => 'digital-presence', 'name' => ['en' => 'Digital Presence'], 'description' => ['en' => 'High-craft web platforms built for clarity and permanence.']],
    ['id' => 'sales-development', 'name' => ['en' => 'Sales Development'], 'description' => ['en' => 'Structured market entry and qualified commercial pipelines.']],
];
$catalogue = $published['catalogue'];
$catalogue['practice_areas'] = $practiceAreas;
OfferingCatalogValidator::validate(
    $catalogue['offerings'] ?? [],
    isset($catalogue['questionnaire']) ? QuestionnaireValidator::taxonomyOptions($catalogue['questionnaire']) : null,
);
if (isset($catalogue['questionnaire'])) QuestionnaireValidator::validate($catalogue['questionnaire']);

$pdo = new PDO('sqlite:'.$path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('PRAGMA wal_checkpoint(FULL)');
$backupDirectory = base_path('storage/backups');
if (!is_dir($backupDirectory) && !mkdir($backupDirectory, 0770, true) && !is_dir($backupDirectory)) {
    throw new RuntimeException('Cannot create the catalogue backup directory.');
}
$backupPath = $backupDirectory.'/offerings-before-practice-areas-'.gmdate('Ymd\THis\Z').'.sqlite';
if (!copy($path, $backupPath)) throw new RuntimeException('Could not back up the offerings database before migration.');

$store->saveDraft($catalogue, 'migration:practice-areas');
$revision = $store->publish('migration:practice-areas');
fwrite(STDOUT, 'Published practice-area catalogue revision '.$revision.'; backup: '.$backupPath.PHP_EOL);
