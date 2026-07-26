<?php

declare(strict_types=1);

namespace App\Cache;

use JsonException;
use RuntimeException;

final readonly class FileCache implements CacheInterface
{
    public function __construct(
        private string $directory,
    ) {
    }

    /** @inheritDoc */
    public function get(string $key): ?array
    {
        $contents = @file_get_contents($this->pathFor($key));
        if ($contents === false) {
            return null;
        }

        try {
            $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            // A corrupted entry is just a cache miss: the next set() heals it.
            return null;
        }

        return is_array($data) ? $data : null;
    }

    /** @inheritDoc */
    public function set(string $key, array $data): void
    {
        if (!is_dir($this->directory)
            && !mkdir($this->directory, 0775, true)
            && !is_dir($this->directory)
        ) {
            throw new RuntimeException(sprintf('Cannot create cache directory "%s".', $this->directory));
        }

        try {
            $json = json_encode($data, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Cannot serialize data for caching.', 0, $e);
        }

        $tmpPath = tempnam($this->directory, 'tmp_');
        // tempnam() silently falls back to the system temp dir when the target
        // directory is not writable; rename() from another filesystem is not
        // atomic, so the fallback must be treated as an error.
        if ($tmpPath === false || realpath(dirname($tmpPath)) !== realpath($this->directory)) {
            if ($tmpPath !== false) {
                @unlink($tmpPath);
            }
            throw new RuntimeException(sprintf('Cannot create a temp file in "%s".', $this->directory));
        }

        // file_put_contents() can report a partial write without returning
        // false — only a full write may be renamed into place.
        if (file_put_contents($tmpPath, $json) !== strlen($json)) {
            @unlink($tmpPath);
            throw new RuntimeException(sprintf('Cannot write cache entry for key "%s".', $key));
        }

        // tempnam() creates the file as 0600 (owner-only): relax it so the
        // cache entry is readable outside the writing process.
        chmod($tmpPath, 0644);

        if (!rename($tmpPath, $this->pathFor($key))) {
            @unlink($tmpPath);
            throw new RuntimeException(sprintf('Cannot store cache entry for key "%s".', $key));
        }
    }

    /**
     * @param string $key
     * @return string
     */
    private function pathFor(string $key): string
    {
        // rawurlencode() makes the key filesystem-safe (no "/", "..", "\0")
        return $this->directory . '/' . rawurlencode($key) . '.json';
    }
}
