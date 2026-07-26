<?php

declare(strict_types=1);

namespace App\Counter;

/**
 * Request counter abstraction — plain-text storage now,
 * swappable for something else via config later.
 */
interface CounterInterface
{
    /**
     * Increases the request count for the given product by one.
     * Called on every product request, cache hits included — the counter
     * tracks interest in a product, not database load.
     *
     * @param string $productId
     * @return void
     */
    public function increment(string $productId): void;
}
