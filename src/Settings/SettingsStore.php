<?php

namespace Totyadev\FilamentGeoAccess\Settings;

use RuntimeException;
use Totyadev\FilamentGeoAccess\Support\Countries;
use Totyadev\FilamentGeoAccess\Support\IpMatcher;

/**
 * Keeps the plugin settings in one small JSON file, so the package needs
 * no migration and the middleware never touches the database.
 */
class SettingsStore
{
    public const DEFAULTS = [
        'enabled' => false,
        'allowed_countries' => [],
        'allow_unknown' => true,
        'allowed_ips' => [],
        'blocked_message' => null,
        'redirect_url' => null,
    ];

    /** @var array<string, mixed>|null */
    protected ?array $loaded = null;

    public function __construct(protected string $path)
    {
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $data = [];

        if (is_file($this->path)) {
            $decoded = json_decode((string) @file_get_contents($this->path), true);
            $data = is_array($decoded) ? $decoded : [];
        }

        return $this->loaded = $this->normalize($data);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(array $data): void
    {
        $data = $this->normalize(array_merge($this->all(), $data));
        $directory = dirname($this->path);

        if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException("Cannot create directory [{$directory}].");
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $temporary = $this->path . '.' . bin2hex(random_bytes(4)) . '.tmp';

        // write to a temporary file first, then swap: a request never sees a half-written file
        if (@file_put_contents($temporary, $json, LOCK_EX) === false || ! @rename($temporary, $this->path)) {
            @unlink($temporary);

            throw new RuntimeException("Cannot write settings file [{$this->path}].");
        }

        $this->loaded = $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalize(array $data): array
    {
        $data = array_merge(self::DEFAULTS, array_intersect_key($data, self::DEFAULTS));

        $ips = [];
        foreach ((array) $data['allowed_ips'] as $rule) {
            if (is_string($rule) && IpMatcher::isValidRule($rule)) {
                $ips[] = trim($rule);
            }
        }

        return [
            'enabled' => (bool) $data['enabled'],
            'allowed_countries' => Countries::normalize((array) $data['allowed_countries']),
            'allow_unknown' => (bool) $data['allow_unknown'],
            'allowed_ips' => array_values(array_unique($ips)),
            'blocked_message' => self::text($data['blocked_message']),
            'redirect_url' => self::text($data['redirect_url']),
        ];
    }

    protected static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
