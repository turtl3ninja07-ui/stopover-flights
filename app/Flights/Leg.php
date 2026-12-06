<?php

namespace App\Flights;

use Carbon\CarbonImmutable;

/**
 * One direction of the trip: a direct flight, or two flights via a hub.
 */
final readonly class Leg
{
    /** @param list<Fare> $fares */
    public function __construct(public array $fares) {}

    public function price(): float
    {
        return array_sum(array_map(fn (Fare $f) => $f->price, $this->fares));
    }

    public function first(): Fare
    {
        return $this->fares[0];
    }

    public function last(): Fare
    {
        return $this->fares[count($this->fares) - 1];
    }

    public function departAt(): CarbonImmutable
    {
        return $this->first()->departAt;
    }

    public function arriveAt(): CarbonImmutable
    {
        return $this->last()->arriveAt();
    }

    public function hub(): ?string
    {
        return count($this->fares) > 1 ? $this->fares[0]->to : null;
    }

    public function stopoverMinutes(): ?int
    {
        if (count($this->fares) < 2) {
            return null;
        }

        return (int) $this->fares[0]->arriveAt()->diffInMinutes($this->fares[1]->departAt);
    }

    public function destination(): string
    {
        return $this->last()->to;
    }
}
