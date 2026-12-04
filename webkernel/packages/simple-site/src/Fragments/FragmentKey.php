<?php declare(strict_types=1);
namespace Webkernel\SimpleSite\Fragments;

final readonly class FragmentKey
{
    public array $variants;
    public function __construct(public string $site, public string $generation, public string $locale, public string $name, array $variants = [])
    {
        foreach ([$site, $generation, $locale] as $value) {
            if ($value === '') throw new \InvalidArgumentException('Fragment context cannot be empty.');
        }
        if (strlen($name) > 96 || !preg_match('/\A[a-z][a-z0-9-]*\.[a-z][a-z0-9_.-]*\z/', $name)) throw new \InvalidArgumentException('Fragment names require an owner and may not exceed 96 bytes.');
        foreach ($variants as $key => $value) {
            if (!is_string($key) || !(is_int($value) || is_string($value) || is_bool($value))) throw new \InvalidArgumentException('Variants must have string names and scalar typed values.');
        }
        ksort($variants);
        $this->variants = $variants;
    }
    public function hash(): string { return hash('sha256', json_encode([1, $this->site, $this->generation, $this->locale, $this->name, $this->variants], JSON_THROW_ON_ERROR)); }
}
