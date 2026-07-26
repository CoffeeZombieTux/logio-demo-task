<?php

declare(strict_types=1);

namespace App\Counter;

use RuntimeException;

/**
 * Plain-text request counter: one "{productId} => {count}" pair per line,
 * matching the assignment's "(ID) => (request count)" format.
 *
 * The whole read-modify-write cycle runs under an exclusive flock(),
 * so concurrent requests cannot lose increments.
 */
final readonly class FileCounter implements CounterInterface
{
    private const SEPARATOR = ' => ';
    private const EOL = "\n";

    public function __construct(
        private string $filePath,
    ) {
    }

    /** @inheritDoc */
    public function increment(string $productId): void
    {
        $directory = dirname($this->filePath);
        if (!is_dir($directory)
            && !mkdir($directory, 0775, true)
            && !is_dir($directory)
        ) {
            throw new RuntimeException(sprintf('Cannot create counter directory "%s".', $directory));
        }

        $handle = fopen($this->filePath, 'c+b');
        if ($handle === false) {
            throw new RuntimeException(sprintf('Cannot open counter file "%s".', $this->filePath));
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException(sprintf('Cannot lock counter file "%s".', $this->filePath));
            }

            $counts = $this->parse((string) stream_get_contents($handle));
            $counts[$productId] = ($counts[$productId] ?? 0) + 1;

            $data = $this->format($counts);

            rewind($handle);
            ftruncate($handle, 0);
            // A short write here would destroy the whole file (it is already
            // truncated), so it must be detected loudly, not ignored.
            if (fwrite($handle, $data) !== strlen($data)) {
                throw new RuntimeException(sprintf('Cannot write counter file "%s".', $this->filePath));
            }
            fflush($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @return array<string, int>
     */
    private function parse(string $contents): array
    {
        $counts = [];

        foreach (explode(self::EOL, $contents) as $line) {
            $parts = explode(self::SEPARATOR, $line, 2);

            // Skip empty and malformed lines instead of corrupting the data.
            if (count($parts) !== 2) {
                continue;
            }

            [$id, $count] = $parts;
            $counts[$id] = (int) $count;
        }

        return $counts;
    }

    /**
     * @param array<string, int> $counts
     */
    private function format(array $counts): string
    {
        $result = '';

        foreach ($counts as $id => $count) {
            $result .= $id . self::SEPARATOR . $count . self::EOL;
        }

        return $result;
    }
}
