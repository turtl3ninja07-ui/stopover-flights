<?php

namespace App\Flights;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/**
 * Made-up but stable prices, to see the site without an API token.
 * Turn on with FLIGHTS_DEMO=true in .env.
 */
class DemoFareProvider implements FareProvider
{
    public function dailyCheapest(array $routes): array
    {
        $out = [];
        foreach ($routes as [$from, $to, $month]) {
            $out["$from-$to-$month"] = $this->month($from, $to, $month);
        }

        return $out;
    }

    public function anywhere(array $queries): array
    {
        $out = [];
        $cities = array_keys(config('flights.destinations'));
        foreach ($queries as [$from, $month]) {
            $fares = [];
            foreach ($cities as $to) {
                if ($to !== $from && $this->n("$from$to", 3) === 0) {
                    array_push($fares, ...$this->month($from, $to, $month));
                }
            }
            $out["$from-$month"] = $fares;
        }

        return $out;
    }

    public function roundTripPrice(string $from, string $to, string $departMonth, string $returnMonth): ?float
    {
        return (float) (180 + $this->n("rt$from$to", 160));
    }

    /** @return list<Fare> */
    private function month(string $from, string $to, string $month): array
    {
        $fares = [];
        $start = CarbonImmutable::parse("$month-01");
        foreach (CarbonPeriod::create($start, $start->endOfMonth()) as $day) {
            $key = $from.$to.$day->format('Ymd');
            if ($this->n($key.'fly', 4) === 0) {
                continue; // no flight that day
            }
            $depart = CarbonImmutable::parse($day->format('Y-m-d'), 'Europe/Athens')
                ->setTime(6 + $this->n($key.'h', 15), 5 * $this->n($key.'m', 12));
            $fares[] = new Fare(
                from: $from,
                to: $to,
                departAt: $depart,
                durationMinutes: 85 + $this->n("$from$to-dur", 140),
                price: (float) (15 + $this->n($key.'p', 75)),
                currency: 'EUR',
                airline: ['W6', 'FR', 'U2', 'A3', 'VY'][$this->n("$from$to-al", 5)],
                flightNumber: (string) (1000 + $this->n("$from$to-fn", 8999)),
                bookingUrl: 'https://www.aviasales.com/',
            );
        }

        return $fares;
    }

    private function n(string $seed, int $mod): int
    {
        return crc32($seed) % $mod;
    }
}
