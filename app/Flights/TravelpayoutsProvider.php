<?php

namespace App\Flights;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Aviasales Data API via Travelpayouts. Prices are cached from searches
 * other users made in the last days, so they are not live.
 *
 * Docs: https://support.travelpayouts.com/hc/en-us/articles/203956163
 */
class TravelpayoutsProvider implements FareProvider
{
    private const BASE = 'https://api.travelpayouts.com/aviasales/v3/';

    private const POOL_SIZE = 10;

    public function __construct(
        private readonly ?string $token,
        private readonly ?string $marker = null,
        private readonly string $currency = 'eur',
        private readonly string $market = 'gr',
        private readonly int $cacheMinutes = 360,
    ) {}

    public static function fromConfig(): self
    {
        $c = config('services.travelpayouts');

        return new self($c['token'] ?? null, $c['marker'] ?? null, $c['currency'] ?? 'eur', $c['market'] ?? 'gr', (int) ($c['cache_minutes'] ?? 360));
    }

    public function isConfigured(): bool
    {
        return filled($this->token);
    }

    public function dailyCheapest(array $routes): array
    {
        $requests = [];
        foreach ($routes as [$from, $to, $month]) {
            if ($from === $to) {
                continue;
            }
            $requests["$from-$to-$month"] = ['grouped_prices', [
                'origin' => $from,
                'destination' => $to,
                'departure_at' => $month,
                'group_by' => 'departure_at',
                'direct' => 'true',
            ]];
        }

        return array_map(
            fn (?array $json) => $this->faresFrom(array_values((array) ($json['data'] ?? []))),
            $this->fetchMany($requests),
        );
    }

    public function anywhere(array $queries): array
    {
        $requests = [];
        foreach ($queries as [$from, $month]) {
            $requests["$from-$month"] = ['prices_for_dates', [
                'origin' => $from,
                'departure_at' => $month,
                'direct' => 'true',
                'one_way' => 'true',
                'sorting' => 'price',
                'limit' => 1000,
            ]];
        }

        return array_map(
            fn (?array $json) => $this->faresFrom((array) ($json['data'] ?? [])),
            $this->fetchMany($requests),
        );
    }

    public function roundTripPrice(string $from, string $to, string $departMonth, string $returnMonth): ?float
    {
        $json = $this->fetchMany(['rt' => ['prices_for_dates', [
            'origin' => $from,
            'destination' => $to,
            'departure_at' => $departMonth,
            'return_at' => $returnMonth,
            'one_way' => 'false',
            'direct' => 'false',
            'sorting' => 'price',
            'limit' => 1,
        ]]])['rt'];

        $price = $json['data'][0]['price'] ?? null;

        return $price === null ? null : (float) $price;
    }

    /**
     * @param  array<string, array{0: string, 1: array<string, mixed>}>  $requests
     * @return array<string, array<string, mixed>|null>
     */
    private function fetchMany(array $requests): array
    {
        $results = [];
        $missing = [];

        foreach ($requests as $key => [$endpoint, $params]) {
            $params += ['currency' => $this->currency, 'market' => $this->market];
            ksort($params);
            $cacheKey = 'tp:'.$endpoint.':'.md5(http_build_query($params));
            $cached = Cache::get($cacheKey);
            if ($cached !== null) {
                $results[$key] = $cached;
            } else {
                $missing[$key] = [$endpoint, $params, $cacheKey];
            }
        }

        if ($missing !== [] && ! $this->isConfigured()) {
            throw new \RuntimeException('Λείπει το TRAVELPAYOUTS_TOKEN στο .env');
        }

        foreach (array_chunk($missing, self::POOL_SIZE, true) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk) {
                foreach ($chunk as $key => [$endpoint, $params]) {
                    $pool->as((string) $key)
                        ->withHeaders(['X-Access-Token' => $this->token])
                        ->acceptJson()
                        ->timeout(20)
                        ->get(self::BASE.$endpoint, $params);
                }
            });

            foreach ($chunk as $key => [$endpoint, $params, $cacheKey]) {
                $response = $responses[(string) $key] ?? null;
                if ($response instanceof Response && $response->successful() && ($response->json('success') ?? true)) {
                    $results[$key] = $response->json();
                    Cache::put($cacheKey, $results[$key], now()->addMinutes($this->cacheMinutes));
                } else {
                    $status = $response instanceof Response ? $response->status() : 'no response';
                    Log::warning("Travelpayouts $endpoint failed", ['params' => $params, 'status' => $status]);
                    $results[$key] = null;
                }
            }
        }

        return $results;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<Fare>
     */
    private function faresFrom(array $rows): array
    {
        $fares = [];
        foreach ($rows as $row) {
            if (! isset($row['origin'], $row['destination'], $row['departure_at'], $row['price'])) {
                continue;
            }
            $duration = (int) ($row['duration_to'] ?? $row['duration'] ?? 0);
            $fares[] = new Fare(
                from: $row['origin'],
                to: $row['destination'],
                departAt: CarbonImmutable::parse($row['departure_at']),
                durationMinutes: $duration > 0 ? $duration : 180,
                price: (float) $row['price'],
                currency: strtoupper($this->currency),
                airline: $row['airline'] ?? null,
                flightNumber: isset($row['flight_number']) ? (string) $row['flight_number'] : null,
                bookingUrl: $this->bookingUrl($row['link'] ?? null),
            );
        }

        return $fares;
    }

    private function bookingUrl(?string $link): ?string
    {
        if (! $link) {
            return null;
        }
        $url = 'https://www.aviasales.com'.(str_starts_with($link, '/') ? '' : '/').$link;
        if ($this->marker) {
            $url .= (str_contains($url, '?') ? '&' : '?').'marker='.urlencode($this->marker);
        }

        return $url;
    }
}
