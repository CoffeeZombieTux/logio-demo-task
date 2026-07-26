<?php

declare(strict_types=1);

namespace App\Tests\Doubles;

use App\Counter\CounterInterface;

final class InMemoryCounter implements CounterInterface
{
    /** @var array<string, int> */
    private array $counts = [];

    /** @inheritDoc */
    public function increment(string $productId): void
    {
        $this->counts[$productId] = ($this->counts[$productId] ?? 0) + 1;
    }

    public function countFor(string $productId): int
    {
        return $this->counts[$productId] ?? 0;
    }
}
