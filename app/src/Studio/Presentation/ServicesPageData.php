<?php declare(strict_types=1);

namespace App\Studio\Presentation;

use App\Studio\Presentation\ServiceFitFlow;
use Numerimondes\Offerings\Catalog\OfferingCatalog;
use Webkernel\SimpleSite\Pricing\CurrencyRates;

/** Builds the complete public services page view model from the published catalogue. */
final class ServicesPageData
{
    /** @return array<string,mixed> */
    public static function build(array $query, array $cookies): array
    {
        $profile = (getenv('WEBKERNEL_PROFILE_REQUEST') ?: '') === '1';
        $startedAt = $profile ? hrtime(true) : 0;
        $phaseStartedAt = $startedAt;
        $records = OfferingCatalog::all();
        $currencyConfig = config('nm-studio.currencies', []);
        $currencyOptions = is_array($currencyConfig['options'] ?? null) ? $currencyConfig['options'] : [];
        $cookieName = (string) ($currencyConfig['cookie'] ?? 'numerimondes_currency');
        $selectedCurrency = is_string($cookies[$cookieName] ?? null) && isset($currencyOptions[$cookies[$cookieName]])
            ? $cookies[$cookieName]
            : (string) ($currencyConfig['default'] ?? 'MAD');
        $ratesPerMad = CurrencyRates::forPricing()['rates'];
        $industryOptions = ServiceFitFlow::industryOptions();
        $businessNeedOptions = ServiceFitFlow::businessNeedOptions();
        if ($profile) {
            $GLOBALS['webkernel_request_phase_timings']['services_catalog_lookup'] = (hrtime(true) - $phaseStartedAt) / 1e6;
            $phaseStartedAt = hrtime(true);
        }

        $all = [];
        foreach ($records as $id => $record) {
            if (($record['active'] ?? false) !== true) continue;
            $type = $record['type'] ?? '';
            if ($type !== 'mandate' || ($record['visibility'] ?? 'catalog') !== 'catalog') continue;

            $practice = (string) ($record['practice'] ?? 'digital');
            $mandate = $record;
            $mandate['name'] = __t($record['name'] ?? []);
            $mandate['scope'] = __t($record['description'] ?? []);
            $mandate['slug'] = $id;
            $mandate['engagement'] = (string) ($record['engagement'] ?? 'Project');
            $mandate['format'] = (string) ($record['format'] ?? 'Mandate');
            $mandate['summary'] = __t($record['summary'] ?? $record['description'] ?? []);
            $mandate['price_mad'] = $record['prices'][0]['amount_mad'] ?? $record['prices'][0]['minimum_mad'] ?? null;
            $mandate['price_display'] = offering_price_display($record, $selectedCurrency, $ratesPerMad);
            $mandate['status'] = $record['status'] ?? 'Taking enquiries';
            $mandate['extensions'] = [];
            foreach (($record['relations'] ?? []) as $relation) {
                if (!is_array($relation) || ($relation['type'] ?? '') !== 'extension' || ($relation['visibility'] ?? '') !== 'detail_only') continue;
                $extensionId = $relation['offering_id'] ?? null;
                $extension = is_string($extensionId) ? ($records[$extensionId] ?? null) : null;
                if (!is_array($extension) || ($extension['visibility'] ?? '') !== 'detail_only' || ($extension['active'] ?? false) !== true) continue;
                $extension['name'] = __t($extension['name'] ?? []);
                $extension['description'] = __t($extension['description'] ?? []);
                $extension['slug'] = $extension['id'];
                $extension['href'] = simple_site('studio', 'services/'.$id);
                $extension['price_display'] = offering_price_display($extension, $selectedCurrency, $ratesPerMad);
                $extension['price_mad'] = $extension['prices'][0]['amount_mad'] ?? $extension['prices'][0]['minimum_mad'] ?? null;
                $extension['monthly'] = ($extension['prices'][0]['billing'] ?? '') === 'monthly';
                $mandate['extensions'][] = $extension;
            }
            $mandate['image_source'] = $record['image_source'] ?? '';
            $mandate['image'] = $record['image'] ?? '';
            $mandate['image_alt'] = __t($record['image_alt'] ?? []) ?: $mandate['name'];
            $mandate['image_width'] = $record['image_width'] ?? 1200;
            $mandate['image_height'] = $record['image_height'] ?? 800;
            $mandate['href'] = simple_site('studio', 'services/'.$id);
            $mandate['class'] = 'marketplace-service--'.$id;
            $mandate['catalog_mandate'] = true;
            $mandate['practice'] = $practice;
            $mandate['practice_name'] = [
                'brand' => 'Brand', 'digital' => 'Digital', 'systems' => 'Systems',
                'intel' => 'Advisory and research', 'recruit' => 'Talent', 'sales' => 'Sales',
            ][$practice] ?? ucfirst($practice);
            $all[$id] = $mandate;
        }
        if ($profile) {
            $GLOBALS['webkernel_request_phase_timings']['services_offer_preparation'] = (hrtime(true) - $phaseStartedAt) / 1e6;
            $phaseStartedAt = hrtime(true);
        }

        // The page only displays published catalog mandates. Keep the legacy
        // count contribution without preparing unused software/playbook cards.
        $mandateCount = count($all) + (($records['sales-force'] ?? []) !== [] ? 1 : 0);

        $slugify = static fn (string $value): string => strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $value), '-'));
        $practiceMap = $engagementMap = [];
        foreach ($all as $service) {
            $practiceMap[$slugify((string) $service['practice_name'])] = $service['practice_name'];
            $engagementName = $service['engagement'] ?? 'Project';
            $engagementMap[$slugify((string) $engagementName)] = $engagementName;
        }
        asort($practiceMap, SORT_NATURAL | SORT_FLAG_CASE);
        asort($engagementMap, SORT_NATURAL | SORT_FLAG_CASE);
        $requestedPractice = is_string($query['practice'] ?? null) ? $query['practice'] : '';
        $requestedEngagement = is_string($query['engagement'] ?? null) ? $query['engagement'] : '';
        $industryAnswer = is_string($query['industry'] ?? null) ? $query['industry'] : '';
        $needAnswer = is_string($query['business_need'] ?? null) ? $query['business_need'] : '';
        $businessStructureAnswer = is_string($query['business_structure'] ?? null) ? $query['business_structure'] : '';
        $businessStructures = array_keys(ServiceFitFlow::businessStructures());
        $survey = OfferingCatalog::survey();
        $journeyOptions = $survey->answerOptions();
        $initialAnswers = [];
        if (isset($industryOptions[$industryAnswer])) $initialAnswers['industry'] = $industryAnswer;
        if (isset($businessNeedOptions[$needAnswer])) $initialAnswers['business_need'] = $needAnswer;
        if (in_array($businessStructureAnswer, $businessStructures, true)) $initialAnswers['business_structure'] = $businessStructureAnswer;
        foreach ($journeyOptions as $field => $allowedAnswers) {
            $answer = $query[$field] ?? '';
            if (!is_string($answer) || !in_array($answer, $allowedAnswers, true)) continue;
            $initialAnswers[$field] = $answer;
        }
        $fitCategoryCount = $survey->categoryCount($initialAnswers);
        if ($profile) {
            $GLOBALS['webkernel_request_phase_timings']['services_questionnaire'] = (hrtime(true) - $phaseStartedAt) / 1e6;
            $phaseStartedAt = hrtime(true);
        }
        $fitAttempted = array_intersect(array_keys($query), array_merge(['industry', 'business_need', 'business_structure'], array_keys($journeyOptions))) !== [];
        $searchQuery = is_string($query['q'] ?? null) ? trim($query['q']) : '';
        $ownerOnly = ($query['owner'] ?? null) === '1';
        $selectedPractice = array_key_exists($requestedPractice, $practiceMap) ? $requestedPractice : '';
        $selectedEngagement = array_key_exists($requestedEngagement, $engagementMap) ? $requestedEngagement : '';
        $fitQualified = $fitCategoryCount >= 1;

        $data = [
            'mandateCount' => $mandateCount,
            'selector' => [
            'industries' => $industryOptions,
            'business_needs' => $businessNeedOptions,
                'action' => simple_site('studio', 'services'),
                'recommendationsAction' => simple_site('studio', 'services/recommendations'),
                'method' => 'get',
                'minCategories' => 1,
                'initialAnswers' => $initialAnswers,
                'showMinError' => $fitAttempted && ! $fitQualified,
                'qualified' => $fitQualified,
                'services' => $all,
                'practiceMap' => $practiceMap,
                'engagementMap' => $engagementMap,
                'searchQuery' => $searchQuery,
                'selectedPractice' => $selectedPractice,
                'selectedEngagement' => $selectedEngagement,
                'ownerOnly' => $ownerOnly,
            ],
        ];
        if ($profile) {
            $GLOBALS['webkernel_request_phase_timings']['services_page_data'] =
                ($GLOBALS['webkernel_request_phase_timings']['services_page_data'] ?? 0)
                + (hrtime(true) - $startedAt) / 1e6;
        }

        return $data;
    }
}
