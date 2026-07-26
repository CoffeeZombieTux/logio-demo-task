<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\ProductController;
use App\Tests\Doubles\InMemoryCache;
use App\Tests\Doubles\InMemoryCounter;
use App\Tests\Doubles\StubProductRepository;
use PHPUnit\Framework\TestCase;

final class ProductControllerTest extends TestCase
{
    private const PRODUCT = ['id' => '42', 'name' => 'Duck Norris', 'price' => 99.99];

    public function testCacheMissFallsBackToRepositoryAndPopulatesCache(): void
    {
        $repository = new StubProductRepository(self::PRODUCT);
        $cache = new InMemoryCache();
        $controller = new ProductController($repository, $cache, new InMemoryCounter());

        $json = $controller->detail('42');

        self::assertSame(self::PRODUCT, json_decode($json, true));
        self::assertSame(1, $repository->calls());
        self::assertSame('42', $repository->lastId(), 'the requested id must reach the repository');
        self::assertSame(self::PRODUCT, $cache->get('42'), 'a miss must populate the cache');
    }

    public function testCacheHitDoesNotTouchRepository(): void
    {
        $cached = ['id' => '42', 'name' => 'Cached Duck'];
        $cache = new InMemoryCache();
        $cache->set('42', $cached);
        $repository = new StubProductRepository(self::PRODUCT);
        $controller = new ProductController($repository, $cache, new InMemoryCounter());

        $json = $controller->detail('42');

        self::assertSame($cached, json_decode($json, true));
        self::assertSame(0, $repository->calls(), 'a hit must not query the repository');
    }

    public function testCounterGrowsOnBothMissAndHit(): void
    {
        $counter = new InMemoryCounter();
        $controller = new ProductController(
            new StubProductRepository(self::PRODUCT),
            new InMemoryCache(),
            $counter,
        );

        $controller->detail('42'); // miss
        $controller->detail('42'); // hit

        self::assertSame(2, $counter->countFor('42'));
    }

    public function testDetailReturnsTheExactJsonEncoding(): void
    {
        $controller = new ProductController(
            new StubProductRepository(self::PRODUCT),
            new InMemoryCache(),
            new InMemoryCounter(),
        );

        self::assertSame(json_encode(self::PRODUCT), $controller->detail('42'));
    }
}
