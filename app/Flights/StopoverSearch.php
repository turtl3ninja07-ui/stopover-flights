<?php

namespace App\Flights;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/**
 * Builds round trips from Greece where each direction flies via a hub city:
 * price(origin -> hub) + price(hub -> destination), with the stopover length
 * the user picked. The return goes the same way in reverse.
 */
class StopoverSearch
{
    private const OUT_DAYS = [CarbonImmutable::THURSDAY, CarbonImmutable::FRIDAY, CarbonImmutable::SATURDAY];

    private const BACK_DAYS = [CarbonImmutable::SUNDAY, CarbonImmutable::MONDAY];

    public function __construct(private readonly FareProvider $provider) {}

    /** @return list<Itinerary> */
    public function search(SearchRequest $req): array
    {
        $minNights = $req->minNights;
        $maxNights = $req->weekendOnly ? min($req->maxNights, 4) : $req->maxNights;

        $outbound = $this->legs($req->origin, $req->destination, $req->departFrom, $req->departTo, $req);
        if ($req->weekendOnly) {
            $outbound = array_values(array_filter($outbound, fn (Leg $l) => in_array($l->departAt()->dayOfWeek, self::OUT_DAYS, true)));
        }

        $byDestination = [];
        foreach ($outbound as $leg) {
            $byDestination[$leg->destination()][] = $leg;
        }
        uasort($byDestination, fn ($a, $b) => $a[0]->price() <=> $b[0]->price());
        if ($req->isAnywhere()) {
            $byDestination = array_slice($byDestination, 0, (int) config('flights.anywhere_top_destinations', 6), true);
        }

        $keep = (int) config('flights.keep_per_direction', 40);
        $itineraries = [];

        foreach ($byDestination as $destination => $outLegs) {
            $destination = (string) $destination;
            $outLegs = array_slice($outLegs, 0, $keep);
            $arrivals = array_map(fn (Leg $l) => $l->arriveAt()->format('Y-m-d'), $outLegs);
            $backFrom = CarbonImmutable::parse(min($arrivals))->addDays($minNights);
            $backTo = CarbonImmutable::parse(max($arrivals))->addDays($maxNights);

            $inLegs = $this->legs($destination, $req->origin, $backFrom, $backTo, $req);
            if ($req->weekendOnly) {
                $inLegs = array_values(array_filter($inLegs, fn (Leg $l) => in_array($l->departAt()->dayOfWeek, self::BACK_DAYS, true)));
            }
            $inLegs = array_slice($inLegs, 0, $keep * 3);
            if ($inLegs === []) {
                continue;
            }

            $directPrice = $this->provider->roundTripPrice($req->origin, $destination, $req->departFrom->format('Y-m'), $backFrom->format('Y-m'));

            $found = [];
            foreach ($outLegs as $out) {
                foreach ($inLegs as $in) {
                    if ($in->departAt()->lessThanOrEqualTo($out->arriveAt())) {
                        continue;
                    }
                    $trip = new Itinerary($out, $in, $directPrice);
                    $nights = $trip->nights();
                    if ($req->weekendOnly && ! $this->homeByMonday($trip)) {
                        continue; // a weekend trip is home by Monday, stopovers included
                    }
                    if ($nights >= $minNights && $nights <= $maxNights) {
                        $found[] = $trip;
                    }
                }
            }
            usort($found, fn (Itinerary $a, Itinerary $b) => $a->price() <=> $b->price());
            array_push($itineraries, ...array_slice($found, 0, $req->isAnywhere() ? 3 : $keep));
        }

        usort($itineraries, fn (Itinerary $a, Itinerary $b) => $a->price() <=> $b->price());

        return array_slice($itineraries, 0, (int) config('flights.max_results', 25));
    }

    /**
     * All one-direction options from $from to $to (null = anywhere) leaving
     * between the two dates, via every hub, cheapest first.
     *
     * @return list<Leg>
     */
    public function legs(string $from, ?string $to, CarbonImmutable $dateFrom, CarbonImmutable $dateTo, SearchRequest $req): array
    {
        [$minGap, $maxGap] = $req->stopoverWindow();
        $hubs = array_values(array_diff(array_keys(config('flights.hubs')), [$from, $to]));

        $firstMonths = $this->months($dateFrom, $dateTo);
        $secondMonths = $this->months($dateFrom, $dateTo->addMinutes($maxGap + 24 * 60));

        $routes = [];
        foreach ($hubs as $hub) {
            foreach ($firstMonths as $m) {
                $routes[] = [$from, $hub, $m];
            }
            if ($to !== null) {
                foreach ($secondMonths as $m) {
                    $routes[] = [$hub, $to, $m];
                }
            }
        }
        if ($req->includeDirect && $to !== null) {
            foreach ($firstMonths as $m) {
                $routes[] = [$from, $to, $m];
            }
        }
        $daily = $this->provider->dailyCheapest($routes);

        $anywhere = [];
        if ($to === null) {
            $queries = [];
            foreach ($hubs as $hub) {
                foreach ($secondMonths as $m) {
                    $queries[] = [$hub, $m];
                }
            }
            if ($req->includeDirect) {
                foreach ($firstMonths as $m) {
                    $queries[] = [$from, $m];
                }
            }
            $anywhere = $this->provider->anywhere($queries);
        }

        // Compare local calendar dates, not instants: flights carry their own timezone.
        $firstDay = $dateFrom->format('Y-m-d');
        $lastDay = $dateTo->format('Y-m-d');
        $inWindow = fn (Fare $f) => $f->departAt->format('Y-m-d') >= $firstDay && $f->departAt->format('Y-m-d') <= $lastDay;
        $legs = [];

        foreach ($hubs as $hub) {
            $first = array_filter($this->collect($daily, $from, $hub, $firstMonths), $inWindow);
            if ($first === []) {
                continue;
            }
            $second = $to !== null
                ? $this->collect($daily, $hub, $to, $secondMonths)
                : array_filter($this->collectAnywhere($anywhere, $hub, $secondMonths), fn (Fare $f) => $f->to !== $from && ! array_key_exists($f->to, config('flights.origins')));

            foreach ($first as $a) {
                foreach ($second as $b) {
                    if ($b->to === $hub) {
                        continue;
                    }
                    $gap = ($b->departAt->getTimestamp() - $a->arriveAt()->getTimestamp()) / 60;
                    if ($gap >= $minGap && $gap <= $maxGap) {
                        $legs[] = new Leg([$a, $b]);
                    }
                }
            }
        }

        if ($req->includeDirect) {
            $direct = $to !== null
                ? $this->collect($daily, $from, $to, $firstMonths)
                : $this->collectAnywhere($anywhere, $from, $firstMonths);
            foreach (array_filter($direct, $inWindow) as $f) {
                $legs[] = new Leg([$f]);
            }
        }

        usort($legs, fn (Leg $a, Leg $b) => $a->price() <=> $b->price());

        return $legs;
    }

    private function homeByMonday(Itinerary $trip): bool
    {
        $monday = CarbonImmutable::parse($trip->outbound->departAt()->format('Y-m-d'))->next(CarbonImmutable::MONDAY);

        return $trip->inbound->arriveAt()->format('Y-m-d') <= $monday->format('Y-m-d');
    }

    /** @return list<Fare> */
    private function collect(array $daily, string $from, string $to, array $months): array
    {
        $out = [];
        foreach ($months as $m) {
            array_push($out, ...($daily["$from-$to-$m"] ?? []));
        }

        return $out;
    }

    /** @return list<Fare> */
    private function collectAnywhere(array $anywhere, string $from, array $months): array
    {
        $out = [];
        foreach ($months as $m) {
            array_push($out, ...($anywhere["$from-$m"] ?? []));
        }

        return $out;
    }

    /** @return list<string> */
    private function months(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $months = [];
        foreach (CarbonPeriod::create($from->startOfMonth(), '1 month', $to->startOfMonth()) as $d) {
            $months[] = $d->format('Y-m');
        }

        return $months;
    }
}
