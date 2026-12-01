<?php declare(strict_types=1);

ini_set('session.save_path', sys_get_temp_dir());
$database = sys_get_temp_dir().'/nm-services-render-'.bin2hex(random_bytes(6)).'.sqlite';
putenv('NM_OFFERINGS_DATABASE='.$database);
require __DIR__.'/initialize_test_catalogue.php';
initializeTestCatalogue(dirname(__DIR__, 2));
$_SERVER['REQUEST_URI'] = '/services';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTPS'] = 'off';
ob_start();
require dirname(__DIR__, 2).'/public/index.php';
$html = (string) ob_get_clean();
if (is_string(getenv('NM_SAVE_RENDER')) && getenv('NM_SAVE_RENDER') !== '') file_put_contents((string) getenv('NM_SAVE_RENDER'), $html);

if (http_response_code() !== 200) throw new RuntimeException('The services route did not return HTTP 200.');
if (!str_contains($html, 'Digital assets, systems and teams, built to compound.')) throw new RuntimeException('Services page hero was not rendered.');
if (!str_contains($html, 'Commissioned work · 17 mandates')) throw new RuntimeException('The services hero count does not include all 17 commissioned offers.');
if (!str_contains($html, 'Education and Training')) throw new RuntimeException('Education and Training is absent from the industry selector.');
if (str_contains($html, 'Private Schools and Training Centres Module')) throw new RuntimeException('A detail-only software module leaked into the services index.');
foreach (['aria-label="Search offers"', 'aria-label="Filter by practice"', 'aria-label="Filter by engagement type"', 'aria-live="polite"', 'id="nm-welcome-dialog"', 'data-intent="revenue"', 'nm_visited', 'app/resources/js/services.js'] as $accessibleControl) {
    if (!str_contains($html, $accessibleControl)) throw new RuntimeException('An accessible service-discovery control is missing: '.$accessibleControl);
}
$normalizedHtml = str_replace(["\u{202F}", "\u{00A0}"], ' ', $html);
if (str_contains($html, 'Weekly commercial supervision') || str_contains($normalizedHtml, '7 500 MAD')) throw new RuntimeException('A commercial detail section absent from the current services index was rendered.');
if (!str_contains($html, 'Show tailored offers') || !str_contains($html, 'data-nm-reset')
    || !str_contains($html, "form.dispatchEvent(new Event('reset', { bubbles: true }))") || !str_contains($html, "resetResult.addEventListener('click'")) {
    throw new RuntimeException('The recommendation selector reset control is not wired to clear its state.');
}
if (!str_contains($html, 'All practices') || !str_contains($html, 'data-nm-marketplace-groups')) throw new RuntimeException('The client-side catalogue is missing its practice grouping and filter targets.');
if (str_contains($html, 'Leads to: Institutional Brand Doctrine')) throw new RuntimeException('A playbook detail section absent from the current services index was rendered.');
if (preg_match('/Fatal error|Warning:|Undefined variable|ParseError/', $html)) throw new RuntimeException('The services route rendered an application error.');
$document = new DOMDocument();
@$document->loadHTML('<?xml encoding="UTF-8">'.$html);
$xpath = new DOMXPath($document);
$cards = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' nm-marketplace-card ')]");
if ($cards === false || $cards->length !== 0) throw new RuntimeException('The services index eagerly rendered its deferred catalogue cards.');
$catalogueNode = $xpath->query('//*[@id="nm-services-offerings"]')?->item(0);
$catalogueData = $catalogueNode instanceof DOMElement ? json_decode($catalogueNode->textContent, true, 512, JSON_THROW_ON_ERROR) : null;
if (!is_array($catalogueData) || count($catalogueData) !== 16) throw new RuntimeException('The deferred catalogue payload does not contain all 16 canonical mandate cards.');

echo 'Services route render passed: '.strlen($html).' bytes. '.PHP_EOL;
if (getenv('NM_PROFILE_RENDER') === '1' && function_exists('request_time')) {
    fwrite(STDERR, 'services_render request_time: '.number_format(request_time(), 3, '.', '')." ms\n");
    fwrite(STDERR, 'services_render phase timings: '.json_encode($GLOBALS['webkernel_request_phase_timings'] ?? [], JSON_UNESCAPED_SLASHES)."\n");
    fwrite(STDERR, 'services_render runtime phases: '.json_encode($GLOBALS['webkernel_http_phase_timings'] ?? [], JSON_UNESCAPED_SLASHES)."\n");
    $views = $GLOBALS['webkernel_view_exclusive_metrics'] ?? [];
    if (is_array($views)) {
        arsort($views, SORT_NUMERIC);
        fwrite(STDERR, 'services_render slow views: '.json_encode(array_slice($views, 0, 12, true), JSON_UNESCAPED_SLASHES)."\n");
    }
}
putenv('NM_OFFERINGS_DATABASE');
foreach ([$database, $database.'-wal', $database.'-shm'] as $file) if (is_file($file)) @unlink($file);
