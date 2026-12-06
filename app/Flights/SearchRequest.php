<?php

namespace App\Flights;

use Carbon\CarbonImmutable;

final readonly class SearchRequest
{
    public function __construct(
        public string $origin,
        public ?string $destination,
        public CarbonImmutable $departFrom,
        public CarbonImmutable $departTo,
        public int $minNights,
        public int $maxNights,
        public string $stopoverType = 'short',
        public int $maxStopoverDays = 3,
        public bool $weekendOnly = false,
        public bool $includeDirect = false,
    ) {}

    public function isAnywhere(): bool
    {
        return $this->destination === null;
    }

    /** @return array{0: int, 1: int} allowed minutes between the two flights */
    public function stopoverWindow(): array
    {
        $type = config("flights.stopovers.{$this->stopoverType}") ?? config('flights.stopovers.short');
        $min = (int) ($type['min_hours'] * 60);
        $max = $type['max_hours'] === null ? $this->maxStopoverDays * 24 * 60 : (int) ($type['max_hours'] * 60);

        return [$min, max($min, $max)];
    }
}
