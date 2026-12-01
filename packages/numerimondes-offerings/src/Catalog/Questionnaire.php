<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Catalog;

/** Typed answer rules backed by the questionnaire in the active catalogue revision. */
final readonly class Questionnaire
{
    /** @param array<string,mixed> $document */
    public function __construct(private array $document)
    {
        QuestionnaireValidator::validate($document);
    }

    /** @return array<string,string> */
    public function businessProfiles(): array { return $this->document['business_structures']; }

    /** @return list<array<string,mixed>> */
    public function journeyFields(): array { return $this->document['definition']['journeyFields']; }

    /** @return array<string,string> */
    public function taxonomyOptions(string $name): array
    {
        foreach ($this->document['definition']['steps'] as $step) {
            if (($step['name'] ?? '') !== $name) continue;
            return ($step['options'] ?? []) + ($step['more'] ?? []);
        }
        return [];
    }

    /** @return array<string,list<string>> */
    public function answerOptions(): array
    {
        $options = [];
        foreach ($this->journeyFields() as $field) $options[$field['name']] = array_values(array_filter(array_keys($field['options']), static fn (string $value): bool => $value !== ''));
        return $options;
    }

    /** @param array<string,mixed> $answers */
    public function categoryCount(array $answers): int
    {
        $count = (isset($answers['industry']) && $answers['industry'] !== '' ? 1 : 0)
            + (isset($answers['business_need']) && $answers['business_need'] !== '' ? 1 : 0);
        foreach (['business_structure', ...array_keys($this->answerOptions())] as $field) {
            if (isset($answers[$field]) && $answers[$field] !== '') return $count + 1;
        }
        return $count;
    }

    public function accepts(string $field, string $answer): bool
    {
        if ($field === 'industry') return array_key_exists($answer, $this->taxonomyOptions('industry'));
        if ($field === 'business_need') return array_key_exists($answer, $this->taxonomyOptions('business_need'));
        if ($field === 'business_structure') return array_key_exists($answer, $this->businessProfiles());
        foreach ($this->answerOptions() as $name => $allowed) if ($field === $name) return in_array($answer, $allowed, true);
        return false;
    }
}
