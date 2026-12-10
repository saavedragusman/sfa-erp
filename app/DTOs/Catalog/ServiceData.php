<?php

declare(strict_types=1);

namespace App\DTOs\Catalog;

use App\Enums\ServiceCategory;

final readonly class ServiceData
{
    /**
     * @param  string  $priceUsd  Exact decimal string in USD; never a float.
     */
    public function __construct(
        public string $name,
        public ServiceCategory $category,
        public string $priceUsd,
        public int $durationMinutes,
        public ?string $description = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Validated service form state.
     */
    public static function fromForm(array $data): self
    {
        $category = $data['category'] ?? null;
        $description = $data['description'] ?? null;

        return new self(
            name: (string) ($data['name'] ?? ''),
            category: $category instanceof ServiceCategory ? $category : ServiceCategory::from((string) $category),
            priceUsd: (string) ($data['price_usd'] ?? ''),
            durationMinutes: (int) ($data['duration_minutes'] ?? 0),
            description: $description === null || $description === '' ? null : (string) $description,
        );
    }
}
