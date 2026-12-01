<?php declare(strict_types=1);

namespace App\Studio\Http;

use App\Studio\Analytics\MarketFitAnalytics;
use Numerimondes\Offerings\Recommendation\OfferingRecommender;
use Numerimondes\Offerings\Catalog\OfferingCatalog;
use Webkernel\HttpFoundation\JsonResponse;
use Webkernel\Route\Request;

final class MarketFitController
{
    public static function record(Request $request, ?string $telemetryDirectory = null): JsonResponse
    {
        $values = $request->all();
        if (is_string($values['event'] ?? null)) {
            return new JsonResponse(['success' => MarketFitAnalytics::recordEvent($values['event'], $telemetryDirectory)]);
        }
        $industryValue = is_string($values['industry'] ?? null) ? $values['industry'] : '';
        $needValue = is_string($values['business_need'] ?? null) ? $values['business_need'] : '';
        $businessStructure = is_string($values['business_structure'] ?? null) ? $values['business_structure'] : '';
        $survey = OfferingCatalog::survey();
        $industry = $industryValue !== '' && $survey->accepts('industry', $industryValue) ? $industryValue : null;
        $need = $needValue !== '' && $survey->accepts('business_need', $needValue) ? $needValue : null;
        $journeyOptions = $survey->answerOptions();
        $journey = [];
        foreach ($journeyOptions as $field => $allowed) {
            $answer = $values[$field] ?? null;
            if ($answer === null || $answer === '') continue;
            if (!is_string($answer) || !in_array($answer, $allowed, true)) return new JsonResponse(['success' => false], 422);
            $journey[$field] = $answer;
        }
        if ($businessStructure !== '' && !$survey->accepts('business_structure', $businessStructure)) {
            return new JsonResponse(['success' => false], 422);
        }
        if ($businessStructure !== '') $journey['business_structure'] = $businessStructure;

        $answers = array_merge($journey, ['industry' => $industryValue, 'business_need' => $needValue]);
        $answeredCategories = $survey->categoryCount($answers);
        if (($industryValue !== '' && $industry === null) || ($needValue !== '' && $need === null) || $answeredCategories < 1) {
            return new JsonResponse(['success' => false], 422);
        }

        $recommendations = OfferingRecommender::recommend($industryValue, $needValue, $journey);
        foreach ($recommendations as &$recommendation) {
            try { $label = function_exists('__t') ? __t($recommendation['name']) : ''; }
            catch (\Throwable) { $label = ''; }
            $recommendation['label'] = is_string($label) && $label !== '' ? $label : (string) ($recommendation['name']['en'] ?? $recommendation['id']);
            $recommendation['href'] = simple_site('studio', 'services/'.$recommendation['id']);
        }
        unset($recommendation);
        return new JsonResponse([
            'success' => MarketFitAnalytics::record($industry, $need, $journey, $telemetryDirectory),
            'recommendations' => $recommendations,
        ]);
    }
}
