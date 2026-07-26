<?php

declare(strict_types=1);

namespace App\Repository;

use App\Driver\IElasticSearchDriver;

/**
 * Adapter: exposes the ElasticSearch driver through ProductRepositoryInterface.
 */
final readonly class ElasticSearchProductRepository implements ProductRepositoryInterface
{
    public function __construct(private IElasticSearchDriver $elasticSearchDriver)
    {
    }

    /** @inheritDoc */
    public function findProductById(string $id): array
    {
        return $this->elasticSearchDriver->findById($id);
    }
}
