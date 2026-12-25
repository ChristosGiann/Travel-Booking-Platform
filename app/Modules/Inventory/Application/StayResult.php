<?php

namespace App\Modules\Inventory\Application;

final readonly class StayResult
{
    private function __construct(public ?StayFailure $failure, public ?int $availableQuantity, public ?string $failedDate) {}

    public static function denied(StayFailure $reason, ?string $date = null): self
    {
        return new self($reason, null, $date);
    }

    public static function available(int $quantity): self
    {
        return new self(null, $quantity, null);
    }

    public function passed(): bool
    {
        return $this->failure === null;
    }
}
