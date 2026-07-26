<?php

declare(strict_types=1);

namespace App\Cache;

/**
 * Key-value cache for product data.
 *
 * Semantics deliberately mirror Redis: get() returns null on a miss
 * (like GET -> nil), set() stores the value forever (like SET without
 * expiration — the assignment defines the cache as infinite).
 */
interface CacheInterface
{
    /**
     * Returns the cached value, or null when the key is not cached.
     * A single call answers both "is it cached?" and "what is it?" —
     * one round-trip once a networked backend (Redis) arrives.
     *
     * @param string $key
     * @return array<string, mixed>|null
     */
    public function get(string $key): ?array;

    /**
     * Stores the value forever: the cache is infinite by design,
     * entries are never invalidated.
     *
     * @param string $key
     * @param array<string, mixed> $data
     * @return void
     */
    public function set(string $key, array $data): void;
}
