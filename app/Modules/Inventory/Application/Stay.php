<?php

namespace App\Modules\Inventory\Application;

use DateTimeImmutable;
use DateTimeZone;

final readonly class Stay
{
    public function __construct(
        public int $roomTypeId,
        public string $checkIn,
        public string $checkOut,
        public int $quantity,
        public int $adultsPerRoom,
        public int $childrenPerRoom = 0,
    ) {}

    public function nights(): int
    {
        $start = $this->date($this->checkIn);
        $end = $this->date($this->checkOut);
        if (! $start || ! $end || $end <= $start) {
            return 0;
        }

        return (int) $start->diff($end)->days;
    }

    private function date(string $value): ?DateTimeImmutable
    {
        if (! preg_match('/\A(?!0000)[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));

        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }
}
