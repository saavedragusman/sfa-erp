<?php

declare(strict_types=1);

namespace App\DTOs\Directory;

/**
 * Validated owner form state. BR-06.
 *
 * The values arrive as typed by the operator: the normalizers of `App\Support\Directory` turn them
 * into `V-12345678` and `+584141234567` inside the Actions, so the DTO never guesses.
 */
final readonly class OwnerData
{
    public function __construct(
        public string $documentId,
        public string $fullName,
        public string $whatsapp,
        public ?string $email = null,
        public ?string $address = null,
        public ?string $notes = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Validated owner form state.
     */
    public static function fromForm(array $data): self
    {
        $email = $data['email'] ?? null;
        $address = $data['address'] ?? null;
        $notes = $data['notes'] ?? null;

        return new self(
            documentId: (string) ($data['document_id'] ?? ''),
            fullName: (string) ($data['full_name'] ?? ''),
            whatsapp: (string) ($data['whatsapp'] ?? ''),
            email: $email === null || $email === '' ? null : (string) $email,
            address: $address === null || $address === '' ? null : (string) $address,
            notes: $notes === null || $notes === '' ? null : (string) $notes,
        );
    }
}
