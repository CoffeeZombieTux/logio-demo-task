<?php

declare(strict_types=1);

namespace App\Tests\Doubles;

use App\Cache\CacheInterface;

/**
 * In-memory cache: a third implementation of CacheInterface,
 * proving the abstraction holds beyond the file backend.
 */
final class InMemoryCache implements CacheInterface
{
    /** @var array<string, array<string, mixed>> */
    private array $storage = [];

    /** @inheritDoc */
    public function get(string $key): ?array
    {
        return $this->storage[$key] ?? null;
    }

    /** @inheritDoc */
    public function set(string $key, array $data): void
    {
        $this->storage[$key] = $data;
    }
}
