<?php declare(strict_types=1);

ini_set('session.save_path', sys_get_temp_dir());
$database = sys_get_temp_dir().'/nm-home-render-'.bin2hex(random_bytes(6)).'.sqlite';
putenv('NM_OFFERINGS_DATABASE='.$database);
require __DIR__.'/initialize_test_catalogue.php';
initializeTestCatalogue(dirname(__DIR__, 2));
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTPS'] = 'off';
ob_start();
require dirname(__DIR__, 2).'/public/index.php';
$html = (string) ob_get_clean();

if (http_response_code() !== 200) throw new RuntimeException('The home route did not return HTTP 200.');
foreach (['Practice Areas', 'Operations Advisory', 'Business Systems', 'Remote Recruitment', 'Brand Identity', 'Digital Presence', 'Sales Development', 'Internal Projects // Ventures'] as $content) {
    if (!str_contains($html, $content)) throw new RuntimeException('Home page is missing published practice-area content: '.$content);
}
if (preg_match('/Fatal error|Warning:|Undefined variable|ParseError/', $html)) throw new RuntimeException('The home route rendered an application error.');

echo 'Home practice areas route render passed: '.strlen($html).' bytes.'.PHP_EOL;
putenv('NM_OFFERINGS_DATABASE');
foreach ([$database, $database.'-wal', $database.'-shm'] as $file) if (is_file($file)) @unlink($file);
