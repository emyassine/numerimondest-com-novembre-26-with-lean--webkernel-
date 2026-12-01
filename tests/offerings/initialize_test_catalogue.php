<?php declare(strict_types=1);

use Numerimondes\Offerings\Persistence\OfferingStore;
use Numerimondes\Offerings\Persistence\QuoteStore;

/** Initializes an isolated test database explicitly, as deployment initialization does. */
function initializeTestCatalogue(string $projectRoot): void
{
    require_once $projectRoot.'/internal/dependencies/autoload.php';
    OfferingStore::initialize();
    QuoteStore::initialize();
    $store = new OfferingStore();
    if ($store->current('published') !== null) return;
    $published = (new OfferingStore($projectRoot.'/storage/databases/offerings.sqlite'))->current('published');
    if (!is_array($published['catalogue'] ?? null)) throw new RuntimeException('The SQLite catalogue fixture has no publication.');
    $store->saveDraft($published['catalogue'], 'test-initialization');
    $store->publish('test-initialization');
}
