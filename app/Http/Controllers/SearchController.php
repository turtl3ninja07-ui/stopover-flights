<?php

namespace App\Http\Controllers;

use App\Flights\SearchRequest;
use App\Flights\StopoverSearch;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SearchController extends Controller
{
    public function index(Request $request, StopoverSearch $search)
    {
        $cities = config('flights.origins') + config('flights.hubs') + config('flights.destinations');
        $view = ['cities' => $cities, 'input' => $request->query(), 'results' => null, 'error' => null];

        if (! $request->has('mode')) {
            return view('search', $view);
        }

        $data = $request->validate([
            'mode' => ['required', Rule::in(['destination', 'anywhere', 'flexible'])],
            'origin' => ['required', Rule::in(array_keys(config('flights.origins')))],
            'destination' => ['nullable', 'required_if:mode,destination', Rule::in(array_keys(config('flights.destinations') + config('flights.hubs')))],
            'depart_from' => ['exclude_if:mode,flexible', 'required', 'date', 'after_or_equal:today'],
            'depart_to' => ['exclude_if:mode,flexible', 'required', 'date', 'after_or_equal:depart_from'],
            'month' => ['exclude_unless:mode,flexible', 'required', 'date_format:Y-m'],
            'min_nights' => ['required', 'integer', 'min:1', 'max:30'],
            'max_nights' => ['required', 'integer', 'gte:min_nights', 'max:30'],
            'stopover' => ['required', Rule::in(array_keys(config('flights.stopovers')))],
            'stopover_days' => ['nullable', 'integer', 'min:2', 'max:7'],
            'include_direct' => ['nullable', 'boolean'],
        ], [
            'destination.required_if' => 'Διάλεξε προορισμό.',
            'depart_to.after_or_equal' => 'Η τελευταία μέρα αναχώρησης πρέπει να είναι μετά την πρώτη.',
            'max_nights.gte' => 'Οι μέγιστες νύχτες πρέπει να είναι τουλάχιστον όσες οι ελάχιστες.',
        ]);

        if ($data['mode'] === 'flexible') {
            $from = CarbonImmutable::createFromFormat('Y-m-d', $data['month'].'-01')->startOfDay();
            $to = $from->endOfMonth()->startOfDay();
            $from = $from->max(CarbonImmutable::today());
        } else {
            $from = CarbonImmutable::parse($data['depart_from'])->startOfDay();
            $to = CarbonImmutable::parse($data['depart_to'])->startOfDay();
            if ($from->diffInDays($to) > 31) {
                return back()->withErrors(['depart_to' => 'Το εύρος αναχώρησης μπορεί να είναι έως 31 μέρες.'])->withInput();
            }
        }

        $req = new SearchRequest(
            origin: $data['origin'],
            destination: $data['mode'] === 'anywhere' ? null : ($data['destination'] ?? null),
            departFrom: $from,
            departTo: $to,
            minNights: (int) $data['min_nights'],
            maxNights: (int) $data['max_nights'],
            stopoverType: $data['stopover'],
            maxStopoverDays: (int) ($data['stopover_days'] ?? 3),
            weekendOnly: $data['mode'] === 'flexible',
            includeDirect: (bool) ($data['include_direct'] ?? false),
        );

        try {
            $view['results'] = $search->search($req);
        } catch (\RuntimeException $e) {
            $view['error'] = $e->getMessage();
        }
        $view['request'] = $req;

        return view('search', $view);
    }
}
