<?php

namespace Tests\Support;

use App\Flights\Fare;
use App\Flights\FareProvider;
use Carbon\CarbonImmutable;

class FakeFareProvider implements FareProvider
{
    /** @var list<Fare> */
    public array $fares = [];

    public ?float $roundTrip = null;

    public function add(string $from, string $to, string $departAt, float $price, int $minutes = 120): self
    {
        $this->fares[] = new Fare($from, $to, CarbonImmutable::parse($departAt), $minutes, $price, 'EUR', 'XX', '1', "https://book.test/$from$to");

        return $this;
    }

    public function dailyCheapest(array $routes): array
    {
        $out = [];
        foreach ($routes as [$from, $to, $month]) {
            $out["$from-$to-$month"] = array_values(array_filter($this->fares, fn (Fare $f) => $f->from === $from && $f->to === $to && $f->departAt->format('Y-m') === $month));
        }

        return $out;
    }

    public function anywhere(array $queries): array
    {
        $out = [];
        foreach ($queries as [$from, $month]) {
            $out["$from-$month"] = array_values(array_filter($this->fares, fn (Fare $f) => $f->from === $from && $f->departAt->format('Y-m') === $month));
        }

        return $out;
    }

    public function roundTripPrice(string $from, string $to, string $departMonth, string $returnMonth): ?float
    {
        return $this->roundTrip;
    }
}
