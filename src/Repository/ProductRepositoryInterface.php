<?php

declare(strict_types=1);

namespace App\Repository;

/**
 * Application-level abstraction over the product data source.
 *
 * The provided driver interfaces are not compatible (findById vs
 * findProduct), so the controller depends on this interface instead and
 * one adapter per driver maps the calls. Switching the source is then
 * a configuration change only.
 */
interface ProductRepositoryInterface
{
    /**
     * Returns product data. A product always exists for any id
     * (guaranteed by the assignment), so there is no "not found" case.
     *
     * @param string $id
     * @return array<string, mixed>
     */
    public function findProductById(string $id): array;
}
