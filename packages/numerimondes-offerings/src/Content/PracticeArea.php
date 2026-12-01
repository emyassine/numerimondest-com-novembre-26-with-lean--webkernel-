<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Content;

/** Translated editorial description of one public business practice. */
final readonly class PracticeArea
{
    /** @param array<string,string> $name @param array<string,string> $description */
    public function __construct(
        public string $id,
        public array $name,
        public array $description,
    ) {
        if (!preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $id)) {
            throw new \InvalidArgumentException('Practice area IDs must be kebab-case.');
        }
        foreach ([$name, $description] as $translations) {
            if ($translations === []) throw new \InvalidArgumentException('Practice area translations cannot be empty.');
            foreach ($translations as $locale => $text) {
                if (!is_string($locale) || !preg_match('/\A[a-z]{2}(?:-[A-Z]{2})?\z/', $locale)
                    || !is_string($text) || trim($text) === '') {
                    throw new \InvalidArgumentException('Practice area translations must map locale codes to text.');
                }
            }
        }
    }

    /** @param array<string,mixed> $row */
    public static function fromArray(array $row): self
    {
        if (!is_string($row['id'] ?? null) || !is_array($row['name'] ?? null) || !is_array($row['description'] ?? null)) {
            throw new \InvalidArgumentException('Practice areas need an ID, translated name, and translated description.');
        }
        return new self($row['id'], $row['name'], $row['description']);
    }
}
