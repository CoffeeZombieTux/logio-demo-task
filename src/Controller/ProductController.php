<?php

declare(strict_types=1);

namespace App\Controller;

use App\Cache\CacheInterface;
use App\Counter\CounterInterface;
use App\Repository\ProductRepositoryInterface;
use JsonException;

/**
 * Returns product details as JSON.
 *
 * Workflow per request: cache-aside product lookup (cache hit, or
 * database + cache population), then the request counter is increased.
 */
final readonly class ProductController
{
    public function __construct(
        private ProductRepositoryInterface $repository,
        private CacheInterface $cache,
        private CounterInterface $counter,
    ) {
    }

    /**
     * @param string $id
     * @return string
     * @throws JsonException
     */
    public function detail(string $id): string
    {
        $product = $this->loadProduct($id);
        $this->counter->increment($id);
        return $this->toJson($product);
    }

    /**
     * Cache-aside lookup: a hit returns the cached product, a miss
     * falls back to the repository and populates the cache.
     *
     * @param string $id
     * @return array<string, mixed>
     */
    private function loadProduct(string $id): array
    {
        $product = $this->cache->get($id);
        if ($product !== null) {
            return $product;
        }

        $product = $this->repository->findProductById($id);
        $this->cache->set($id, $product);

        return $product;
    }

    /**
     * @param array<string, mixed> $data
     * @return string
     * @throws JsonException
     */
    private function toJson(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR);
    }
}
