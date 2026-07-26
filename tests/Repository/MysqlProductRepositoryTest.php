<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Driver\IMySQLDriver;
use App\Repository\MysqlProductRepository;
use PHPUnit\Framework\TestCase;

final class MysqlProductRepositoryTest extends TestCase
{
    public function testDelegatesToTheDriverAndForwardsTheRequestedId(): void
    {
        $driver = new class implements IMySQLDriver {
            public ?string $receivedId = null;

            /** @inheritDoc */
            public function findProduct(string $id): array
            {
                $this->receivedId = $id;

                return ['id' => $id, 'name' => 'MySQL Duck'];
            }
        };

        $repository = new MysqlProductRepository($driver);

        self::assertSame(['id' => '42', 'name' => 'MySQL Duck'], $repository->findProductById('42'));
        self::assertSame('42', $driver->receivedId);
    }
}
