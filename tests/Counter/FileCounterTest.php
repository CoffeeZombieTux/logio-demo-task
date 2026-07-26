<?php

declare(strict_types=1);

namespace App\Tests\Counter;

use App\Counter\FileCounter;
use PHPUnit\Framework\TestCase;

final class FileCounterTest extends TestCase
{
    private string $filePath;

    protected function setUp(): void
    {
        $this->filePath = sys_get_temp_dir() . '/counter_' . uniqid('', true) . '.txt';
    }

    protected function tearDown(): void
    {
        @unlink($this->filePath);
    }

    public function testFirstIncrementCreatesFileWithCountOne(): void
    {
        (new FileCounter($this->filePath))->increment('42');

        self::assertSame("42 => 1\n", file_get_contents($this->filePath));
    }

    public function testIncrementsAccumulate(): void
    {
        $counter = new FileCounter($this->filePath);

        $counter->increment('42');
        $counter->increment('42');
        $counter->increment('42');

        self::assertSame("42 => 3\n", file_get_contents($this->filePath));
    }

    public function testProductsAreCountedIndependently(): void
    {
        $counter = new FileCounter($this->filePath);

        $counter->increment('42');
        $counter->increment('7');
        $counter->increment('42');

        self::assertSame("42 => 2\n7 => 1\n", file_get_contents($this->filePath));
    }

    public function testExistingCountsSurviveIncrementsOfOtherProducts(): void
    {
        file_put_contents($this->filePath, "7 => 5\n");

        (new FileCounter($this->filePath))->increment('42');

        self::assertSame("7 => 5\n42 => 1\n", file_get_contents($this->filePath));
    }

    public function testCreatesTheCounterDirectoryWhenMissing(): void
    {
        $directory = sys_get_temp_dir() . '/counter_dir_' . uniqid('', true);
        $filePath = $directory . '/nested/counters.txt';

        (new FileCounter($filePath))->increment('42');

        self::assertSame("42 => 1\n", file_get_contents($filePath));

        unlink($filePath);
        rmdir(dirname($filePath));
        rmdir($directory);
    }

    public function testMalformedLinesAreSkippedInsteadOfBreakingTheCounter(): void
    {
        file_put_contents($this->filePath, "garbage without separator\n42 => 2\n");

        (new FileCounter($this->filePath))->increment('42');

        self::assertSame("42 => 3\n", file_get_contents($this->filePath));
    }
}
