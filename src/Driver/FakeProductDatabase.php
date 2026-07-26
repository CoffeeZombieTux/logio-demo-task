<?php

declare(strict_types=1);

namespace App\Driver;

/**
 * In-memory stand-in for the real databases used by the fake drivers.
 * Both drivers read from the same dataset, mirroring the assignment's
 * "data are identical in both databases".
 */
final class FakeProductDatabase
{
    private const PRODUCTS = [
        '1' => ['id' => '1', 'name' => 'Classic Yellow Quacker', 'price' => 4.99,   'color' => 'yellow', 'size' => 'M'],
        '2' => ['id' => '2', 'name' => 'Duck Norris',            'price' => 99.99,  'color' => 'camo',   'size' => 'XL'],
        '3' => ['id' => '3', 'name' => 'Moby Duck',              'price' => 49.90,  'color' => 'white',  'size' => 'XXL'],
        '4' => ['id' => '4', 'name' => 'The Quackfather',        'price' => 24.50,  'color' => 'grey',   'size' => 'L'],
        '5' => ['id' => '5', 'name' => 'Darth Quacker',          'price' => 66.60,  'color' => 'black',  'size' => 'S'],
    ];

    /**
     *  "Static" class
     */
    private function __construct()
    {
    }

    /**
     * @param string $id
     * @return array<string, mixed>
     */
    public static function find(string $id): array
    {
        // A driver always finds a product (per the assignment),
        // so unknown ids get a deterministic generated duck.
        return self::PRODUCTS[$id] ?? [
            'id' => $id,
            'name' => 'Generic Duck #' . $id,
            'price' => 9.99,
            'color' => 'yellow',
            'size' => 'M',
        ];
    }
}
