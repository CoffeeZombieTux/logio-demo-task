<?php

declare(strict_types=1);

namespace App\Tests\Doubles;

use App\Repository\ProductRepositoryInterface;

/**
 * Returns a fixed product and records how many times it was queried,
 * so tests can assert whether the repository was hit at all.
 */
final class StubProductRepository implements ProductRepositoryInterface
{
    private int $calls = 0;
    private ?string $lastId = null;

    /**
     * @param array<string, mixed> $product
     */
    public function __construct(
        private readonly array $product,
    ) {
    }

    /** @inheritDoc */
    public function findProductById(string $id): array
    {
        $this->calls++;
        $this->lastId = $id;

        return $this->product;
    }

    public function calls(): int
    {
        return $this->calls;
    }

    public function lastId(): ?string
    {
        return $this->lastId;
    }
}
