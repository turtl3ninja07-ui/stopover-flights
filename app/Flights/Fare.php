<?php

namespace App\Flights;

use Carbon\CarbonImmutable;

/**
 * One direct flight with a price, as found by a provider.
 */
final readonly class Fare
{
    public function __construct(
        public string $from,
        public string $to,
        public CarbonImmutable $departAt,
        public int $durationMinutes,
        public float $price,
        public string $currency,
        public ?string $airline = null,
        public ?string $flightNumber = null,
        public ?string $bookingUrl = null,
    ) {}

    public function arriveAt(): CarbonImmutable
    {
        return $this->departAt->addMinutes($this->durationMinutes);
    }

    /** Fallback link that opens the same flight search on Google Flights. */
    public function googleFlightsUrl(): string
    {
        $q = sprintf('Flights from %s to %s on %s oneway', $this->from, $this->to, $this->departAt->format('Y-m-d'));

        return 'https://www.google.com/travel/flights?q='.rawurlencode($q);
    }
}
