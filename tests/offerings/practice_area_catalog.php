<?php declare(strict_types=1);

require dirname(__DIR__, 2).'/internal/dependencies/autoload.php';

use Numerimondes\Offerings\Content\PracticeArea;
use Numerimondes\Offerings\Content\PracticeAreaCatalog;

$records = [
    ['id' => 'operations-advisory', 'name' => ['en' => 'Operations Advisory'], 'description' => ['en' => 'Research and execution.']],
];
PracticeAreaCatalog::validate($records);
$area = PracticeArea::fromArray($records[0]);
if ($area->id !== 'operations-advisory' || $area->name['en'] !== 'Operations Advisory') {
    throw new RuntimeException('Practice-area catalogue did not hydrate the typed core model.');
}
foreach ([[], [['id' => 'not valid', 'name' => ['en' => 'Name'], 'description' => ['en' => 'Description']]]] as $invalid) {
    try {
        PracticeAreaCatalog::validate($invalid);
        throw new RuntimeException('Invalid practice-area data was accepted.');
    } catch (InvalidArgumentException|RuntimeException $error) {
        if ($error->getMessage() === 'Invalid practice-area data was accepted.') throw $error;
    }
}
$controller = file_get_contents(dirname(__DIR__, 2).'/account/modules/nm_offerings/controllers/Nm_offerings.php');
if (!is_string($controller) || !str_contains($controller, 'function save_practice_areas')) {
    throw new RuntimeException('Perfex does not expose practice-area editing through the catalogue draft.');
}
$deploy = file_get_contents(dirname(__DIR__, 2).'/deploy.sh');
if (!is_string($deploy) || str_contains($deploy, 'migrate-practice-areas')) {
    throw new RuntimeException('Deployment still depends on a practice-area-specific content migration.');
}
echo "Practice-area core model and Perfex draft editing passed.\n";
