<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use DomainException;

/**
 * BR-63: a service needs a name, a category, a price greater than or equal to zero and a positive
 * duration in minutes. Each factory carries a stable reason so the UI can pick its own Spanish copy.
 */
final class InvalidServiceException extends DomainException
{
    public const RULE = 'BR-63';

    public const NEGATIVE_PRICE = 'negative_price';

    public const MALFORMED_PRICE = 'malformed_price';

    public const NON_POSITIVE_DURATION = 'non_positive_duration';

    public const DUPLICATE_NAME = 'duplicate_name';

    private function __construct(string $message, private readonly string $reason)
    {
        parent::__construct($message);
    }

    public static function negativePrice(string $price): self
    {
        return new self("The service price must be greater than or equal to zero: \"{$price}\".", self::NEGATIVE_PRICE);
    }

    public static function malformedPrice(string $price): self
    {
        return new self("The service price must be a decimal with at most 12 integer digits and 2 decimals: \"{$price}\".", self::MALFORMED_PRICE);
    }

    public static function nonPositiveDuration(int $minutes): self
    {
        return new self("The service duration must be greater than zero minutes: {$minutes}.", self::NON_POSITIVE_DURATION);
    }

    public static function duplicateName(string $name): self
    {
        return new self("Another active service already uses the name \"{$name}\".", self::DUPLICATE_NAME);
    }

    public function reason(): string
    {
        return $this->reason;
    }
}
