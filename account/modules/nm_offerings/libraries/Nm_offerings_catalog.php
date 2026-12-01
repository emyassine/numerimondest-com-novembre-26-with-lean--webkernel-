<?php

defined('BASEPATH') or exit('No direct script access allowed');

use Numerimondes\Offerings\Catalog\OfferingCatalogValidator;
use Numerimondes\Offerings\Catalog\QuestionnaireValidator;
use Numerimondes\Offerings\Content\PracticeAreaCatalog;
use Numerimondes\Offerings\Persistence\OfferingStore;

/** Shared access to the website's canonical SQLite catalogue. */
class Nm_offerings_catalog
{
    private $databasePath;

    public function __construct($databasePath = null, $projectRoot = null)
    {
        $projectRoot = $projectRoot ?: realpath(FCPATH . '..');
        if (!is_string($projectRoot) || !is_dir($projectRoot)) throw new RuntimeException('The shared Numerimondes application root is unavailable to Perfex.');
        if (!extension_loaded('pdo_sqlite')) {
            throw new RuntimeException('Enable the PDO SQLite extension for the PHP process serving Perfex.');
        }
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (!is_file($autoload)) throw new RuntimeException('Install the Nm Offerings Composer dependencies in account/modules/nm_offerings.');
        require_once $autoload;
        $configuredPath = getenv('NM_OFFERINGS_DATABASE');
        $this->databasePath = $databasePath ?: (is_string($configuredPath) && trim($configuredPath) !== ''
            ? $configuredPath
            : $projectRoot . '/storage/databases/offerings.sqlite');
        if (!is_file($this->databasePath) || !is_readable($this->databasePath) || !is_writable($this->databasePath) || !is_writable(dirname($this->databasePath))) {
            throw new RuntimeException('The offerings SQLite database is unavailable to the Perfex PHP process.');
        }
    }

    public function store()
    {
        return new OfferingStore($this->databasePath);
    }

    public function workingCatalogue()
    {
        $store = $this->store();
        return $store->current('draft') ?: $store->current('published');
    }

    public function databasePath()
    {
        return $this->databasePath;
    }

    public function validate(array $catalogue)
    {
        if (!is_array($catalogue['offerings'] ?? null)) {
            throw new InvalidArgumentException('The catalogue must contain an offerings list.');
        }
        $taxonomyOptions = isset($catalogue['questionnaire']) ? QuestionnaireValidator::taxonomyOptions($catalogue['questionnaire']) : null;
        OfferingCatalogValidator::validate($catalogue['offerings'], $taxonomyOptions);
        if (!is_array($catalogue['practice_areas'] ?? null)) {
            throw new InvalidArgumentException('The catalogue must contain practice areas.');
        }
        PracticeAreaCatalog::validate($catalogue['practice_areas']);
    }

    public function all($includeDetailOnly = false)
    {
        $revision = $this->store()->current('published');
        $items = $revision['catalogue']['offerings'] ?? [];
        $items = array_values(array_filter($items, static function ($item) use ($includeDetailOnly) {
            $visibility = $item['visibility'] ?? 'catalog';
            return ($item['active'] ?? false) === true && $visibility !== 'hidden' && ($includeDetailOnly || $visibility === 'catalog');
        }));
        return $items;
    }

    public function find($id)
    {
        foreach ($this->all(true) as $offering) {
            if (($offering['id'] ?? null) === $id) return $offering;
        }
        return null;
    }

    public function saveDraft(array $catalogue, $staffId)
    {
        $this->validate($catalogue);
        return $this->store()->saveDraft($catalogue, 'perfex-staff:' . (int) $staffId);
    }

    public function saveOffering(array $offering, $originalId, $staffId)
    {
        if (!is_string($offering['id'] ?? null) || $offering['id'] === '') {
            throw new InvalidArgumentException('Every offering needs a stable ID.');
        }
        $source = $this->workingCatalogue();
        $catalogue = $source['catalogue'] ?? ['offerings' => []];
        $originalId = is_string($originalId) ? $originalId : '';
        $replaced = false;
        foreach ($catalogue['offerings'] as $index => $existing) {
            if (($existing['id'] ?? null) !== $originalId || $originalId === '') continue;
            if ($offering['id'] !== $originalId) throw new InvalidArgumentException('An offering ID cannot be changed after creation.');
            $catalogue['offerings'][$index] = $offering;
            $replaced = true;
            break;
        }
        if ($originalId !== '' && !$replaced) throw new InvalidArgumentException('The offering no longer exists in the current draft. Reload before editing.');
        if (!$replaced) $catalogue['offerings'][] = $offering;
        return $this->saveDraft($catalogue, $staffId);
    }

    public function publish($staffId)
    {
        $store = $this->store();
        $draft = $store->current('draft');
        if ($draft === null) throw new RuntimeException('Save a valid draft before publishing.');
        $this->validate($draft['catalogue']);
        return $store->publish('perfex-staff:' . (int) $staffId);
    }
}
