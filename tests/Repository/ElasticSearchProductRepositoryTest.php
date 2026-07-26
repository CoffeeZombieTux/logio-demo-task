<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Driver\IElasticSearchDriver;
use App\Repository\ElasticSearchProductRepository;
use PHPUnit\Framework\TestCase;

final class ElasticSearchProductRepositoryTest extends TestCase
{
    public function testDelegatesToTheDriverAndForwardsTheRequestedId(): void
    {
        $driver = new class implements IElasticSearchDriver {
            public ?string $receivedId = null;

            /** @inheritDoc */
            public function findById(string $id): array
            {
                $this->receivedId = $id;

                return ['id' => $id, 'name' => 'ES Duck'];
            }
        };

        $repository = new ElasticSearchProductRepository($driver);

        self::assertSame(['id' => '42', 'name' => 'ES Duck'], $repository->findProductById('42'));
        self::assertSame('42', $driver->receivedId);
    }
}
