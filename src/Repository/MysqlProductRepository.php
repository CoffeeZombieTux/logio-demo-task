<?php

declare(strict_types=1);

namespace App\Repository;

use App\Driver\IMySQLDriver;

/**
 * Adapter: exposes the MySQL driver through ProductRepositoryInterface.
 */
final readonly class MysqlProductRepository implements ProductRepositoryInterface
{
    public function __construct(private IMySQLDriver $mysqlDriver)
    {
    }

    /** @inheritDoc */
    public function findProductById(string $id): array
    {
        return $this->mysqlDriver->findProduct($id);
    }
}
