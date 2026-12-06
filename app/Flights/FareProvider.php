<?php

namespace App\Flights;

interface FareProvider
{
    /**
     * Cheapest direct flight per day, for each requested route and month.
     *
     * @param  list<array{0: string, 1: string, 2: string}>  $routes  [from, to, 'YYYY-MM']
     * @return array<string, list<Fare>> keyed by "FROM-TO-YYYY-MM"
     */
    public function dailyCheapest(array $routes): array;

    /**
     * Cheapest direct flights from each origin to anywhere, for each month.
     *
     * @param  list<array{0: string, 1: string}>  $queries  [from, 'YYYY-MM']
     * @return array<string, list<Fare>> keyed by "FROM-YYYY-MM"
     */
    public function anywhere(array $queries): array;

    /** Cheapest round trip price with any number of stops, for comparison. */
    public function roundTripPrice(string $from, string $to, string $departMonth, string $returnMonth): ?float;
}
