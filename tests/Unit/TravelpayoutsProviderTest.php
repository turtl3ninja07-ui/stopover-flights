<?php

namespace Tests\Unit;

use App\Flights\TravelpayoutsProvider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TravelpayoutsProviderTest extends TestCase
{
    public function test_it_parses_daily_prices_and_builds_booking_links(): void
    {
        Http::fake([
            'api.travelpayouts.com/aviasales/v3/grouped_prices*' => Http::response([
                'success' => true,
                'data' => [
                    '2027-03-05' => [
                        'origin' => 'ATH', 'destination' => 'BUD', 'price' => 29, 'airline' => 'W6', 'flight_number' => 4372,
                        'departure_at' => '2027-03-05T06:15:00+02:00', 'duration_to' => 105, 'link' => '/search/ATH0503BUD1?t=abc',
                    ],
                ],
            ]),
        ]);

        $provider = new TravelpayoutsProvider('token123', 'mymarker');
        $result = $provider->dailyCheapest([['ATH', 'BUD', '2027-03']]);

        $fare = $result['ATH-BUD-2027-03'][0];
        $this->assertSame(29.0, $fare->price);
        $this->assertSame('W6', $fare->airline);
        $this->assertSame('2027-03-05 08:00', $fare->arriveAt()->format('Y-m-d H:i'));
        $this->assertSame('https://www.aviasales.com/search/ATH0503BUD1?t=abc&marker=mymarker', $fare->bookingUrl);

        Http::assertSent(fn ($r) => $r->hasHeader('X-Access-Token', 'token123')
            && $r['direct'] === 'true' && $r['currency'] === 'eur' && $r['departure_at'] === '2027-03');
    }

    public function test_responses_are_cached(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'data' => []])]);

        $provider = new TravelpayoutsProvider('t');
        $provider->dailyCheapest([['ATH', 'VIE', '2027-04']]);
        $provider->dailyCheapest([['ATH', 'VIE', '2027-04']]);

        Http::assertSentCount(1);
    }

    public function test_missing_token_is_reported(): void
    {
        $this->expectExceptionMessage('TRAVELPAYOUTS_TOKEN');
        (new TravelpayoutsProvider(null))->dailyCheapest([['ATH', 'SOF', '2027-05']]);
    }
}
