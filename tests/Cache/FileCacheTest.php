<?php

declare(strict_types=1);

namespace App\Tests\Cache;

use App\Cache\FileCache;
use PHPUnit\Framework\TestCase;

final class FileCacheTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/cache_' . uniqid('', true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->directory);
    }

    public function testGetReturnsNullWhenKeyIsNotCached(): void
    {
        self::assertNull((new FileCache($this->directory))->get('42'));
    }

    public function testSetThenGetRoundTripsTheData(): void
    {
        $cache = new FileCache($this->directory);
        $product = ['id' => '42', 'name' => 'Duck Norris', 'price' => 99.99, 'size' => 'XL'];

        $cache->set('42', $product);

        self::assertSame($product, $cache->get('42'));
    }

    public function testCorruptedEntryIsTreatedAsMissAndHealedByNextSet(): void
    {
        $cache = new FileCache($this->directory);
        $product = ['id' => '42', 'name' => 'Duck Norris'];
        $cache->set('42', $product);

        file_put_contents($this->directory . '/42.json', '{broken json');

        self::assertNull($cache->get('42'), 'corrupted entry must read as a miss');

        $cache->set('42', $product);

        self::assertSame($product, $cache->get('42'), 'next set() must heal the entry');
    }

    public function testKeyCannotEscapeTheCacheDirectory(): void
    {
        $cache = new FileCache($this->directory);
        $product = ['id' => 'x'];

        $cache->set('../pwned', $product);

        self::assertFileDoesNotExist(dirname($this->directory) . '/pwned.json');
        self::assertSame($product, $cache->get('../pwned'), 'the entry still round-trips inside the directory');
    }
}
