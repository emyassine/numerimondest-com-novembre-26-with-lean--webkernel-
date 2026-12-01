<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Catalog;

/** Complete typed offering record hydrated once from a published catalogue row. */
final readonly class Offering
{
    /**
     * @param array<string,string> $name
     * @param array<string,string> $description
     * @param array<string,string> $summary
     * @param list<TaxonomyReference> $taxonomies
     * @param list<PriceComponent> $prices
     * @param list<OfferingRelation> $relations
     */
    public function __construct(
        public string $id,
        public OfferingType $type,
        public array $name,
        public array $description,
        public array $taxonomies,
        public array $prices = [],
        public bool $active = true,
        public array $summary = [],
        public string $category = '',
        public string $practice = '',
        public string $format = '',
        public string $engagement = '',
        public string $status = '',
        public OfferingVisibility $visibility = OfferingVisibility::Catalog,
        public array $relations = [],
        public string $deliverables = '',
        public string $terms = '',
        public ?string $image = null,
        public ?string $imageSource = null,
        public array $imageAlt = [],
        public int $imageWidth = 1200,
        public int $imageHeight = 800,
        public bool $flagship = false,
        public ?string $target = null,
        public ?string $recruitmentCategory = null,
        public ?float $creditPercent = null,
        public ?int $creditWindowDays = null,
    ) {
        if ($id === '' || !preg_match('/^[a-z0-9][a-z0-9-]*$/', $id)) throw new \InvalidArgumentException('Offering IDs must be stable kebab-case identifiers.');
        foreach ($taxonomies as $taxonomy) if (!$taxonomy instanceof TaxonomyReference) throw new \InvalidArgumentException('Offering taxonomy references must be typed values.');
        foreach ($prices as $price) if (!$price instanceof PriceComponent) throw new \InvalidArgumentException('Offering prices must be typed components.');
        foreach ($relations as $relation) if (!$relation instanceof OfferingRelation) throw new \InvalidArgumentException('Offering relations must be typed values.');
    }

    /** @param array<string,mixed> $row */
    public static function fromArray(array $row): self
    {
        $type = OfferingType::tryFrom((string) ($row['type'] ?? ''));
        if ($type === null) throw new \InvalidArgumentException('Offering type is missing or invalid.');
        $prices = [];
        foreach (($row['prices'] ?? []) as $price) {
            if (!is_array($price)) throw new \InvalidArgumentException('Offering price components must be objects.');
            $prices[] = new PriceComponent(
                (string) ($price['id'] ?? ''),
                is_numeric($price['amount_mad'] ?? null) ? (float) $price['amount_mad'] : null,
                (string) ($price['billing'] ?? 'one_time'),
                is_numeric($price['minimum_mad'] ?? null) ? (int) $price['minimum_mad'] : null,
                is_numeric($price['maximum_mad'] ?? null) ? (int) $price['maximum_mad'] : null,
                is_numeric($price['percentage'] ?? null) ? (float) $price['percentage'] : null,
                is_array($price['basis'] ?? null) ? $price['basis'] : null,
                is_array($price['label'] ?? null) ? $price['label'] : null,
                is_string($price['unit'] ?? null) ? $price['unit'] : null,
            );
        }
        $id = (string) ($row['id'] ?? '');
        $taxonomies = [];
        foreach (($row['business_profiles'] ?? []) as $reference) $taxonomies[] = new TaxonomyReference(TaxonomyKind::BusinessProfile, (string) $reference);
        foreach (($row['industries'] ?? []) as $reference) $taxonomies[] = new TaxonomyReference(TaxonomyKind::Industry, (string) $reference);
        foreach (($row['business_needs'] ?? []) as $reference) $taxonomies[] = new TaxonomyReference(TaxonomyKind::BusinessNeed, (string) $reference);
        $relations = [];
        foreach (($row['relations'] ?? []) as $relation) {
            if (!is_array($relation)) throw new \InvalidArgumentException('Offering relations must be objects.');
            $relationType = OfferingRelationType::tryFrom((string) ($relation['type'] ?? ''));
            if ($relationType === null) throw new \InvalidArgumentException('Offering relation type is invalid.');
            $relations[] = new OfferingRelation($id, (string) ($relation['offering_id'] ?? ''), $relationType, (bool) ($relation['optional'] ?? true), (string) ($relation['visibility'] ?? 'detail_only'));
        }
        $visibility = OfferingVisibility::tryFrom((string) ($row['visibility'] ?? 'catalog'));
        if ($visibility === null) throw new \InvalidArgumentException('Offering visibility is invalid.');
        return new self(
            id: $id,
            type: $type,
            name: is_array($row['name'] ?? null) ? $row['name'] : [],
            description: is_array($row['description'] ?? null) ? $row['description'] : [],
            taxonomies: $taxonomies,
            prices: $prices,
            active: ($row['active'] ?? false) === true,
            summary: is_array($row['summary'] ?? null) ? $row['summary'] : [],
            category: (string) ($row['category'] ?? ''),
            practice: (string) ($row['practice'] ?? ''),
            format: (string) ($row['format'] ?? ''),
            engagement: (string) ($row['engagement'] ?? ''),
            status: (string) ($row['status'] ?? ''),
            visibility: $visibility,
            relations: $relations,
            deliverables: (string) ($row['deliverables'] ?? ''),
            terms: (string) ($row['terms'] ?? ''),
            image: is_string($row['image'] ?? null) ? $row['image'] : null,
            imageSource: is_string($row['image_source'] ?? null) ? $row['image_source'] : null,
            imageAlt: is_array($row['image_alt'] ?? null) ? $row['image_alt'] : [],
            imageWidth: is_numeric($row['image_width'] ?? null) ? (int) $row['image_width'] : 1200,
            imageHeight: is_numeric($row['image_height'] ?? null) ? (int) $row['image_height'] : 800,
            flagship: ($row['flagship'] ?? false) === true,
            target: is_string($row['target'] ?? null) ? $row['target'] : null,
            recruitmentCategory: is_string($row['recruitment_category'] ?? null) ? $row['recruitment_category'] : null,
            creditPercent: is_numeric($row['credit_percent'] ?? null) ? (float) $row['credit_percent'] : null,
            creditWindowDays: is_numeric($row['credit_window_days'] ?? null) ? (int) $row['credit_window_days'] : null,
        );
    }
}
