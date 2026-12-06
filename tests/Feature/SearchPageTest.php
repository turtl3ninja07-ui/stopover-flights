<?php

namespace Tests\Feature;

use App\Flights\FareProvider;
use Tests\Support\FakeFareProvider;
use Tests\TestCase;

class SearchPageTest extends TestCase
{
    public function test_the_form_loads(): void
    {
        $this->get('/')->assertOk()->assertSee('Φθηνές πτήσεις με στάση')->assertSee('Όπου είναι φθηνά');
    }

    public function test_a_search_shows_results_with_booking_links(): void
    {
        $start = now()->addMonth()->next('Friday')->setTime(8, 0);
        $fake = (new FakeFareProvider)
            ->add('ATH', 'BUD', $start->toIso8601String(), 30)
            ->add('BUD', 'LIS', $start->copy()->addHours(6)->toIso8601String(), 40, 240)
            ->add('LIS', 'BUD', $start->copy()->addDays(3)->toIso8601String(), 40, 240)
            ->add('BUD', 'ATH', $start->copy()->addDays(3)->addHours(8)->toIso8601String(), 30);
        $this->app->instance(FareProvider::class, $fake);

        $this->get('/?'.http_build_query([
            'mode' => 'destination', 'origin' => 'ATH', 'destination' => 'LIS',
            'depart_from' => $start->format('Y-m-d'), 'depart_to' => $start->format('Y-m-d'),
            'min_nights' => 1, 'max_nights' => 5, 'stopover' => 'short',
        ]))
            ->assertOk()
            ->assertSee('140 €')
            ->assertSee('ενδιάμεση στάση: Βουδαπέστη')
            ->assertSee('https://book.test/ATHBUD', false);
    }

    public function test_destination_is_required_in_destination_mode(): void
    {
        $this->get('/?mode=destination&origin=ATH&depart_from='.now()->addDay()->format('Y-m-d').'&depart_to='.now()->addDays(3)->format('Y-m-d').'&min_nights=1&max_nights=3&stopover=short')
            ->assertSessionHasErrors('destination');
    }
}
