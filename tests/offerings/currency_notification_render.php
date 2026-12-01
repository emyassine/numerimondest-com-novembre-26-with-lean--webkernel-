<?php declare(strict_types=1);

ini_set('session.save_path', sys_get_temp_dir());
$database = sys_get_temp_dir().'/nm-currency-notification-'.bin2hex(random_bytes(6)).'.sqlite';
putenv('NM_OFFERINGS_DATABASE='.$database);
require __DIR__.'/initialize_test_catalogue.php';
initializeTestCatalogue(dirname(__DIR__, 2));
$_GET['currency_refresh'] = 'refreshed';
$_SERVER['REQUEST_URI'] = '/?currency_refresh=refreshed';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTPS'] = 'off';
ob_start();
require dirname(__DIR__, 2).'/public/index.php';
$html = (string) ob_get_clean();
if (http_response_code() !== 200
    || !str_contains($html, 'Reference currency rates refreshed')
    || !str_contains($html, 'fi-no fi-align-end fi-vertical-align-start')
    || !str_contains($html, 'webkernel/platform-notifications/dist/index.js')
    || !str_contains($html, "searchParams.delete('currency_refresh')")
) {
    throw new RuntimeException('The website layout did not turn the cron result into a one-time Webkernel notification.');
}
$headerPosition = strpos($html, 'class="nm-header');
$notificationPosition = strpos($html, 'class="fi-no fi-align-end fi-vertical-align-start');
if (!is_int($headerPosition) || !is_int($notificationPosition) || $notificationPosition < $headerPosition) {
    throw new RuntimeException('The native notification stack must render after the fixed website header so it remains visible above it.');
}
if (preg_match('/Fatal error|Warning:|Undefined variable|ParseError/', $html)) {
    throw new RuntimeException('The currency notification rendered an application error.');
}

echo "Currency refresh result rendered as a Webkernel notification.\n";
putenv('NM_OFFERINGS_DATABASE');
foreach ([$database, $database.'-wal', $database.'-shm'] as $file) if (is_file($file)) @unlink($file);
