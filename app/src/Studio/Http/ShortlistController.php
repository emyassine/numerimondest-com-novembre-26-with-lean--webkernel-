<?php declare(strict_types=1);

namespace App\Studio\Http;

use App\Studio\Analytics\MarketFitAnalytics;
use App\Studio\Http\ServiceInquiryController;
use App\Studio\Shortlist\ServiceShortlist;
use Numerimondes\Offerings\Catalog\OfferingCatalog;
use Webkernel\HttpFoundation\JsonResponse;
use Webkernel\HttpFoundation\RedirectResponse;
use Webkernel\Route\Request;

final class ShortlistController
{
    public static function toggle(Request $request): RedirectResponse|JsonResponse
    {
        $values = $request->all();
        $slug = is_string($values['service'] ?? null) ? $values['service'] : '';
        $action = ($values['action'] ?? null) === 'remove' ? 'remove' : 'add';
        $catalog = OfferingCatalog::all();
        $slugs = ServiceShortlist::all();

        if (isset($catalog[$slug]) && ($catalog[$slug]['active'] ?? false) === true) {
            $wasSaved = in_array($slug, $slugs, true);
            if ($action === 'remove') {
                $slugs = array_values(array_filter($slugs, static fn (string $item): bool => $item !== $slug));
            } elseif (! in_array($slug, $slugs, true)) {
                $slugs[] = $slug;
            }
            $isSaved = in_array($slug, $slugs, true);
            if ($wasSaved !== $isSaved) {
                MarketFitAnalytics::recordEvent($isSaved ? 'shortlist_add' : 'shortlist_remove');
                if ($isSaved && str_starts_with($slug, 'x-')) MarketFitAnalytics::recordEvent('extension_add');
            }
        }

        ServiceShortlist::save($slugs);
        ServiceInquiryController::syncSelection($slugs);

        $acceptsJson = str_contains(strtolower($request->header('accept', '') ?? ''), 'application/json')
            || strtolower($request->header('x-requested-with', '') ?? '') === 'xmlhttprequest';
        if ($acceptsJson) {
            return new JsonResponse([
                'success' => true,
                'saved' => in_array($slug, $slugs, true),
                'count' => count($slugs),
                'services' => $slugs,
                'service' => $slug,
                'name' => __t($catalog[$slug]['name'] ?? []),
            ]);
        }

        $returnTo = is_string($values['return_to'] ?? null) ? $values['return_to'] : '/shortlist';
        $path = parse_url($returnTo, PHP_URL_PATH);
        $safePath = is_string($path)
            && preg_match('/\A\/(?:shortlist|services(?:\/(?:inquiry|request-received|[a-z0-9-]+))?|projects(?:\/[a-z0-9-]+)?|about|contact)?\/?\z/i', $path) === 1;
        if (! $safePath) {
            $path = '/shortlist';
        }

        return new RedirectResponse($path, 303);
    }
}
