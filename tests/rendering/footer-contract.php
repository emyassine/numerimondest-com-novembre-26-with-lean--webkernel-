<?php declare(strict_types=1);
$view = file_get_contents(dirname(__DIR__, 2).'/app/resources/components-site/website/navigation.view.php');
if (!is_string($view)) throw new RuntimeException('Footer view is unavailable.');
$checks = [
    'static footer fragment' => str_contains($view, "@fragment('site-shell.footer')") && str_contains($view, '@endfragment'),
    'no duplicate document fetch' => !str_contains($view, 'fetchWithTiming') && !preg_match('/fetch\s*\(\s*window\.location\.href/', $view),
    'nonce remains request scoped' => str_contains($view, '<script nonce="{{ $csp_nonce }}">'),
    'navigation timing used' => str_contains($view, "getEntriesByType('navigation')") && str_contains($view, 'navigation.responseEnd - navigation.startTime'),
    'server timing consumed' => str_contains($view, 'navigation.serverTiming') && str_contains($view, "entry.name === 'app'"),
    'footer span markup balanced' => preg_match('/<footer\b.*?<\/footer>/s', $view, $footer) === 1
        && substr_count($footer[0], '<span') === substr_count($footer[0], '</span>'),
];
foreach ($checks as $label => $pass) {
    if (!$pass) throw new RuntimeException('Footer contract failed: '.$label);
}
echo "PASS footer contract: static capture, single request timings, nonce, markup\n";
