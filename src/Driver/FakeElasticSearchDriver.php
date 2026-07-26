<?php

declare(strict_types=1);

namespace App\Driver;

/**
 * Local stand-in for the real ElasticSearch driver supplied by the
 * framework in production. Serves data from the shared in-memory dataset.
 */
final class FakeElasticSearchDriver implements IElasticSearchDriver
{
    /** @inheritDoc */
    public function findById(string $id): array
    {
        return FakeProductDatabase::find($id);
    }
}
