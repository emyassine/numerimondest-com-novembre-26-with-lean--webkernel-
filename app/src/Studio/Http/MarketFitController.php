<?php declare(strict_types=1);

namespace App\Studio\Http;

use App\Studio\Analytics\MarketFitAnalytics;
use App\Studio\Catalog\MarketFitRecommender;
use App\Studio\Presentation\ServiceFitFlow;
use Numerimondes\Offerings\Catalog\Taxonomy\BusinessNeed;
use Numerimondes\Offerings\Catalog\Taxonomy\Industry;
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
        $allowedStructures = array_keys(ServiceFitFlow::businessStructures());
        $industry = Industry::tryFrom($industryValue);
        $need = BusinessNeed::tryFrom($needValue);
        $journeyOptions = ServiceFitFlow::journeyAnswerOptions();
        $journey = [];
        foreach ($journeyOptions as $field => $allowed) {
            $answer = $values[$field] ?? null;
            if ($answer === null || $answer === '') continue;
            if (!is_string($answer) || !in_array($answer, $allowed, true)) return new JsonResponse(['success' => false], 422);
            $journey[$field] = $answer;
        }
        if ($businessStructure !== '' && !in_array($businessStructure, $allowedStructures, true)) {
            return new JsonResponse(['success' => false], 422);
        }
        if ($businessStructure !== '') $journey['business_structure'] = $businessStructure;

        $answers = array_merge($journey, ['industry' => $industryValue, 'business_need' => $needValue]);
        $answeredCategories = ServiceFitFlow::categoryCount($answers);
        if (($industryValue !== '' && $industry === null) || ($needValue !== '' && $need === null) || $answeredCategories < 2) {
            return new JsonResponse(['success' => false], 422);
        }

        return new JsonResponse([
            'success' => MarketFitAnalytics::record($industry, $need, $journey, $telemetryDirectory),
            'recommendations' => MarketFitRecommender::recommend($industryValue, $needValue, $journey),
        ]);
    }
}
