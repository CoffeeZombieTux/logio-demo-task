<?php

declare(strict_types=1);

namespace App\Driver;

/**
 * Local stand-in for the real MySQL driver supplied by the framework
 * in production. Serves data from the shared in-memory dataset.
 */
final class FakeMysqlDriver implements IMySQLDriver
{
    /** @inheritDoc */
    public function findProduct(string $id): array
    {
        return FakeProductDatabase::find($id);
    }
}
