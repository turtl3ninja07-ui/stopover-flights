<?php

namespace App\Flights;

use Carbon\CarbonImmutable;

final readonly class Itinerary
{
    public function __construct(
        public Leg $outbound,
        public Leg $inbound,
        public ?float $directPrice = null,
    ) {}

    public function price(): float
    {
        return $this->outbound->price() + $this->inbound->price();
    }

    public function nights(): int
    {
        // Local calendar dates on each side, so timezones don't shift the count.
        $arrived = CarbonImmutable::parse($this->outbound->arriveAt()->format('Y-m-d'), 'UTC');
        $leaves = CarbonImmutable::parse($this->inbound->departAt()->format('Y-m-d'), 'UTC');

        return (int) $arrived->diffInDays($leaves);
    }

    public function savings(): ?float
    {
        return $this->directPrice === null ? null : $this->directPrice - $this->price();
    }
}
