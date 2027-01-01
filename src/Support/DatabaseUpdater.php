<?php

namespace Totyadev\FilamentGeoAccess\Support;

use DateTimeImmutable;
use Illuminate\Support\Facades\Http;
use MaxMind\Db\Reader;
use RuntimeException;
use Throwable;

/**
 * Downloads the free DB-IP "IP to Country Lite" database over plain HTTPS.
 * Needs no shell, cron or account, so it can be started from the panel.
 */
class DatabaseUpdater
{
    public function __construct(
        protected string $path,
        protected string $urlTemplate,
        protected int $timeout = 120,
    ) {
    }

    public function path(): string
    {
        return $this->path;
    }

    public function lastUpdated(): ?DateTimeImmutable
    {
        if (! is_file($this->path)) {
            return null;
        }

        return (new DateTimeImmutable())->setTimestamp((int) filemtime($this->path));
    }

    /**
     * URLs to try: this month's release, then last month's (the new file
     * is not always published on the first day of the month).
     *
     * @return array<string>
     */
    public function candidateUrls(?DateTimeImmutable $now = null): array
    {
        $first = ($now ?? new DateTimeImmutable())->modify('first day of this month');
        $urls = [];

        foreach ([$first, $first->modify('-1 month')] as $date) {
            $urls[] = str_replace(['{year}', '{month}'], [$date->format('Y'), $date->format('m')], $this->urlTemplate);
        }

        return array_values(array_unique($urls));
    }

    /**
     * @return string the URL the database was downloaded from
     */
    public function update(): string
    {
        $directory = dirname($this->path);

        if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException("Cannot create directory [{$directory}].");
        }

        $download = $this->path . '.download';
        $unpacked = $this->path . '.new';
        $lastError = 'no download URL configured';

        try {
            foreach ($this->candidateUrls() as $url) {
                try {
                    $response = Http::timeout($this->timeout)->sink($download)->get($url);
                } catch (Throwable $exception) {
                    $lastError = $exception->getMessage();

                    continue;
                }

                if (! $response->successful()) {
                    $lastError = "HTTP {$response->status()} for {$url}";

                    continue;
                }

                $this->unpack($download, $unpacked, str_ends_with(strtolower($url), '.gz'));
                $this->verify($unpacked);

                if (! @rename($unpacked, $this->path)) {
                    throw new RuntimeException("Cannot write [{$this->path}].");
                }

                return $url;
            }
        } finally {
            @unlink($download);
            @unlink($unpacked);
        }

        throw new RuntimeException("GeoIP database download failed: {$lastError}");
    }

    protected function unpack(string $source, string $target, bool $gzipped): void
    {
        if (! $gzipped) {
            if (! @copy($source, $target)) {
                throw new RuntimeException('Cannot copy the downloaded file.');
            }

            return;
        }

        if (! function_exists('gzopen')) {
            throw new RuntimeException('The zlib PHP extension is needed to unpack the database.');
        }

        $in = @gzopen($source, 'rb');
        $out = @fopen($target, 'wb');

        if (! $in || ! $out) {
            throw new RuntimeException('Cannot unpack the downloaded file.');
        }

        // stream in small chunks: stays far below shared-hosting memory limits
        while (! gzeof($in)) {
            $chunk = gzread($in, 1024 * 256);

            if ($chunk === false || fwrite($out, $chunk) === false) {
                gzclose($in);
                fclose($out);

                throw new RuntimeException('Cannot unpack the downloaded file.');
            }
        }

        gzclose($in);
        fclose($out);
    }

    /** Make sure the new file is a readable MMDB before it replaces the old one. */
    protected function verify(string $file): void
    {
        try {
            $reader = new Reader($file);
            $reader->metadata();
            $reader->close();
        } catch (Throwable $exception) {
            throw new RuntimeException('The downloaded file is not a valid MMDB database: ' . $exception->getMessage());
        }
    }
}
