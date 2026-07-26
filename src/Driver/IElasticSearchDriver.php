<?php

declare(strict_types=1);

namespace App\Driver;

/**
 * Driver interface as given in the assignment; the real implementation
 * is supplied by the framework in production.
 */
interface IElasticSearchDriver
{
    /**
     * @param string $id
     * @return array
     */
    public function findById(string $id): array;
}
