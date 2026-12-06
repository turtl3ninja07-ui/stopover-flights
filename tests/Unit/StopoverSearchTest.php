<?php

namespace Tests\Unit;

use App\Flights\SearchRequest;
use App\Flights\StopoverSearch;
use Carbon\CarbonImmutable;
use Tests\Support\FakeFareProvider;
use Tests\TestCase;

class StopoverSearchTest extends TestCase
{
    private function request(array $overrides = []): SearchRequest
    {
        return new SearchRequest(...array_merge([
            'origin' => 'ATH',
            'destination' => 'LIS',
            'departFrom' => CarbonImmutable::parse('2027-03-05'),
            'departTo' => CarbonImmutable::parse('2027-03-07'),
            'minNights' => 2,
            'maxNights' => 5,
            'stopoverType' => 'short',
        ], $overrides));
    }

    private function provider(): FakeFareProvider
    {
        return (new FakeFareProvider)
            // Out via Budapest: lands 09:00 Budapest time, next flight 15:00 (6h stop).
            ->add('ATH', 'BUD', '2027-03-05T08:00:00+02:00', 30)
            ->add('BUD', 'LIS', '2027-03-05T15:00:00+01:00', 40, 240)
            // Out via Milan: only 1h between flights, too short.
            ->add('ATH', 'MIL', '2027-03-05T08:00:00+02:00', 10)
            ->add('MIL', 'LIS', '2027-03-05T09:00:00+01:00', 10)
            // Back via Vienna, 3 nights later.
            ->add('LIS', 'VIE', '2027-03-09T06:00:00+00:00', 35, 210)
            ->add('VIE', 'ATH', '2027-03-09T17:00:00+01:00', 25);
    }

    public function test_it_combines_two_flights_via_a_hub_in_each_direction(): void
    {
        $fake = $this->provider();
        $fake->roundTrip = 200;

        $results = (new StopoverSearch($fake))->search($this->request());

        $this->assertCount(1, $results);
        $trip = $results[0];
        $this->assertSame('BUD', $trip->outbound->hub());
        $this->assertSame('VIE', $trip->inbound->hub());
        $this->assertSame(130.0, $trip->price());
        $this->assertSame(360, $trip->outbound->stopoverMinutes());
        $this->assertSame(4, $trip->nights());
        $this->assertSame(70.0, $trip->savings());
    }

    public function test_short_stopover_window_is_respected(): void
    {
        $legs = (new StopoverSearch($this->provider()))->legs('ATH', 'LIS', CarbonImmutable::parse('2027-03-05'), CarbonImmutable::parse('2027-03-05'), $this->request());

        $this->assertSame(['BUD'], array_map(fn ($l) => $l->hub(), $legs));
    }

    public function test_multi_day_stopover(): void
    {
        $fake = (new FakeFareProvider)
            ->add('ATH', 'BUD', '2027-03-05T08:00:00+02:00', 30)
            ->add('BUD', 'LIS', '2027-03-05T15:00:00+01:00', 40)   // same day: not a multi-day stop
            ->add('BUD', 'LIS', '2027-03-07T15:00:00+01:00', 45)   // two days later
            ->add('BUD', 'LIS', '2027-03-12T15:00:00+01:00', 20);  // a week later: too long

        $req = $this->request(['stopoverType' => 'days', 'maxStopoverDays' => 3]);
        $legs = (new StopoverSearch($fake))->legs('ATH', 'LIS', CarbonImmutable::parse('2027-03-05'), CarbonImmutable::parse('2027-03-05'), $req);

        $this->assertCount(1, $legs);
        $this->assertSame('2027-03-07', $legs[0]->last()->departAt->format('Y-m-d'));
    }

    public function test_anywhere_mode_finds_destinations_from_hubs(): void
    {
        $fake = (new FakeFareProvider)
            ->add('ATH', 'BUD', '2027-03-05T08:00:00+02:00', 30)
            ->add('BUD', 'PRG', '2027-03-05T15:00:00+01:00', 20)
            ->add('PRG', 'BUD', '2027-03-08T09:00:00+01:00', 20)
            ->add('BUD', 'ATH', '2027-03-08T16:00:00+01:00', 30);

        $results = (new StopoverSearch($fake))->search($this->request(['destination' => null]));

        $this->assertCount(1, $results);
        $this->assertSame('PRG', $results[0]->outbound->destination());
        $this->assertSame(100.0, $results[0]->price());
    }

    public function test_weekend_mode_keeps_only_weekend_trips(): void
    {
        $fake = (new FakeFareProvider)
            // Friday out, Sunday back.
            ->add('ATH', 'BUD', '2027-03-05T08:00:00+02:00', 30)
            ->add('BUD', 'PRG', '2027-03-05T15:00:00+01:00', 20)
            ->add('PRG', 'BUD', '2027-03-07T09:00:00+01:00', 20)
            ->add('BUD', 'ATH', '2027-03-07T16:00:00+01:00', 30)
            // Tuesday out: dropped.
            ->add('ATH', 'BUD', '2027-03-09T08:00:00+02:00', 5)
            ->add('BUD', 'PRG', '2027-03-09T15:00:00+01:00', 5);

        $req = $this->request([
            'destination' => 'PRG',
            'departFrom' => CarbonImmutable::parse('2027-03-01'),
            'departTo' => CarbonImmutable::parse('2027-03-31'),
            'minNights' => 1,
            'weekendOnly' => true,
        ]);
        $results = (new StopoverSearch($fake))->search($req);

        $this->assertCount(1, $results);
        $this->assertSame(CarbonImmutable::FRIDAY, $results[0]->outbound->departAt()->dayOfWeek);
    }

    public function test_weekend_trip_must_be_home_by_monday(): void
    {
        $fake = (new FakeFareProvider)
            // Thursday out with an overnight stop, back Monday with another: home Tuesday.
            ->add('ATH', 'BUD', '2027-03-04T08:00:00+02:00', 30)
            ->add('BUD', 'PRG', '2027-03-05T15:00:00+01:00', 20)
            ->add('PRG', 'VIE', '2027-03-08T09:00:00+01:00', 20)
            ->add('VIE', 'ATH', '2027-03-09T10:00:00+01:00', 30);

        $req = $this->request([
            'destination' => 'PRG',
            'departFrom' => CarbonImmutable::parse('2027-03-01'),
            'departTo' => CarbonImmutable::parse('2027-03-31'),
            'minNights' => 1,
            'stopoverType' => 'overnight',
            'weekendOnly' => true,
        ]);

        $this->assertSame([], (new StopoverSearch($fake))->search($req));
        $this->assertCount(1, (new StopoverSearch($fake))->search(new SearchRequest(...array_merge((array) $req, ['weekendOnly' => false]))));
    }
}
