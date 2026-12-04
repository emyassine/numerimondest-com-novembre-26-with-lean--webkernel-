<?php declare(strict_types=1);
$root = dirname(__DIR__, 2);
$navigation = file_get_contents($root.'/app/resources/components-site/website/navigation.view.php');
$view = file_get_contents($root.'/app/resources/components-site/website/footer.view.php');
if (!is_string($navigation) || !is_string($view)) throw new RuntimeException('Site footer views are unavailable.');
$checks = [
    'footer is an independently replaceable site component' => str_contains($navigation, '<x-studio::website.footer')
        && !str_contains($navigation, '<footer'),
    'site owns its customizable footer fragment and design' => str_contains($view, "@fragment('studio.footer')")
        && str_contains($view, '@endfragment') && str_contains($view, '.nm-footer')
        && !str_contains($view, '<x-simple-site::footer'),
    'no duplicate document fetch' => !str_contains($view, 'fetchWithTiming') && !preg_match('/fetch\s*\(\s*window\.location\.href/', $view),
    'nonce remains request scoped' => str_contains($view, '<script nonce="{{ $csp_nonce }}">'),
    'navigation timing used' => str_contains($view, "getEntriesByType('navigation')") && str_contains($view, 'navigation.responseEnd - navigation.startTime'),
    'server timing consumed' => str_contains($view, 'navigation.serverTiming') && str_contains($view, "entry.name === 'app'"),
    'footer span markup balanced' => preg_match('/<footer\b.*?<\/footer>/s', $view, $markup) === 1
        && substr_count($markup[0], '<span') === substr_count($markup[0], '</span>'),
];
foreach ($checks as $label => $pass) {
    if (!$pass) throw new RuntimeException('Footer contract failed: '.$label);
}
echo "PASS footer contract: site-owned replaceable design, static capture, request timings, nonce, markup\n";
