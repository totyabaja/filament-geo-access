<?php

/**
 * Framework-free smoke test of the decision logic.
 *
 *   php tests/smoke.php [path/to/country.mmdb]
 *
 * Run it from a project where the package is installed (it looks for
 * vendor/autoload.php), or set GEO_TEST_BOOTSTRAP to a PHP file that
 * registers the autoloaders.
 */

use Illuminate\Http\Request;
use Totyadev\FilamentGeoAccess\Decision;
use Totyadev\FilamentGeoAccess\GeoAccess;
use Totyadev\FilamentGeoAccess\Resolvers\ChainResolver;
use Totyadev\FilamentGeoAccess\Resolvers\CountryResolver;
use Totyadev\FilamentGeoAccess\Resolvers\HeaderResolver;
use Totyadev\FilamentGeoAccess\Resolvers\MmdbResolver;
use Totyadev\FilamentGeoAccess\Settings\SettingsStore;
use Totyadev\FilamentGeoAccess\Support\Countries;
use Totyadev\FilamentGeoAccess\Support\DatabaseUpdater;
use Totyadev\FilamentGeoAccess\Support\IpMatcher;

$bootstrap = getenv('GEO_TEST_BOOTSTRAP') ?: null;
foreach (array_filter([$bootstrap, __DIR__ . '/../vendor/autoload.php', __DIR__ . '/../../../autoload.php']) as $file) {
    if (is_file($file)) {
        require $file;
        break;
    }
}

$failures = 0;
$check = function (string $label, bool $ok) use (&$failures): void {
    echo ($ok ? '  ok   ' : '  FAIL ') . $label . PHP_EOL;
    $failures += $ok ? 0 : 1;
};

// --- countries -------------------------------------------------------------
$check('27 EU member states', count(Countries::EU) === 27 && count(array_unique(Countries::EU)) === 27);
$check('EEA = EU + 3', count(Countries::EEA) === 30);
$check('every EU/EEA code is in the European list', array_diff(Countries::EEA, array_keys(Countries::EUROPE)) === []);
$check('normalize() cleans input', Countries::normalize(['hu', ' at ', 'HU', 'xyz', 5, 'D3']) === ['HU', 'AT']);
$check('options are labelled', str_contains(Countries::options('en')['HU'], 'HU'));
$check('extra / hidden countries', in_array('US', Countries::codes(['us'], ['ru']), true) && ! in_array('RU', Countries::codes(['us'], ['ru']), true));

// --- IP rules --------------------------------------------------------------
$check('exact IPv4', IpMatcher::matches('203.0.113.7', '203.0.113.7') && ! IpMatcher::matches('203.0.113.8', '203.0.113.7'));
$check('IPv4 CIDR /24', IpMatcher::matches('203.0.113.200', '203.0.113.0/24') && ! IpMatcher::matches('203.0.114.1', '203.0.113.0/24'));
$check('IPv4 CIDR /20 (partial byte)', IpMatcher::matches('10.1.15.255', '10.1.0.0/20') && ! IpMatcher::matches('10.1.16.0', '10.1.0.0/20'));
$check('IPv6 CIDR', IpMatcher::matches('2001:db8::1', '2001:db8::/32') && ! IpMatcher::matches('2001:db9::1', '2001:db8::/32'));
$check('/0 matches everything of that family', IpMatcher::matches('8.8.8.8', '0.0.0.0/0') && ! IpMatcher::matches('2001:db8::1', '0.0.0.0/0'));
$check('invalid rules rejected', ! IpMatcher::isValidRule('1.2.3') && ! IpMatcher::isValidRule('1.2.3.4/33') && ! IpMatcher::isValidRule('hello') && ! IpMatcher::isValidRule('1.2.3.4/-1'));
$check('private addresses are not public', ! IpMatcher::isPublic('192.168.1.5') && ! IpMatcher::isPublic('127.0.0.1') && IpMatcher::isPublic('8.8.8.8'));

// --- settings file ---------------------------------------------------------
$dir = sys_get_temp_dir() . '/geo-access-test-' . bin2hex(random_bytes(4));
$store = new SettingsStore($dir . '/nested/settings.json');
$check('defaults when no file exists', $store->all() === SettingsStore::DEFAULTS);
$store->save(['enabled' => 1, 'allowed_countries' => ['hu', 'AT', 'bogus'], 'allowed_ips' => ['203.0.113.7', 'nonsense'], 'blocked_message' => '  ', 'evil' => 'x']);
$fresh = new SettingsStore($dir . '/nested/settings.json');
$check('saved and re-read', $fresh->get('enabled') === true && $fresh->get('allowed_countries') === ['HU', 'AT']);
$check('invalid IPs / unknown keys / blank text dropped', $fresh->get('allowed_ips') === ['203.0.113.7'] && ! array_key_exists('evil', $fresh->all()) && $fresh->get('blocked_message') === null);
$check('no temporary files left behind', count(glob($dir . '/nested/*')) === 1);
file_put_contents($dir . '/nested/settings.json', '{broken json');
$check('corrupt file falls back to defaults (fails open)', (new SettingsStore($dir . '/nested/settings.json'))->all() === SettingsStore::DEFAULTS);

// --- decisions -------------------------------------------------------------
$fixed = new class implements CountryResolver
{
    public function resolve(string $ip, ?Request $request = null): ?string
    {
        return ['198.51.100.1' => 'HU', '198.51.100.2' => 'US'][$ip] ?? null;
    }
};
$make = function (array $settings, bool $master = true) use ($dir, $fixed): GeoAccess {
    $store = new SettingsStore($dir . '/d-' . bin2hex(random_bytes(3)) . '.json');
    $store->save($settings);

    return new GeoAccess($store, $fixed, $master);
};

$geo = $make(['enabled' => true, 'allowed_countries' => ['HU'], 'allowed_ips' => ['198.51.100.0/30'], 'allow_unknown' => true]);
$check('whitelisted IP wins over country', $geo->decide('198.51.100.2')->reason === Decision::IP_ALLOWED);

$geo = $make(['enabled' => true, 'allowed_countries' => ['HU'], 'allow_unknown' => true]);
$check('allowed country gets in', $geo->decide('198.51.100.1')->allowed && $geo->decide('198.51.100.1')->country === 'HU');
$check('other country is blocked', ! $geo->decide('198.51.100.2')->allowed && $geo->decide('198.51.100.2')->reason === Decision::COUNTRY_BLOCKED);
$check('unknown country allowed when configured', $geo->decide('192.0.2.9')->reason === Decision::UNKNOWN_ALLOWED);

$geo = $make(['enabled' => true, 'allowed_countries' => ['HU'], 'allow_unknown' => false]);
$check('unknown country blocked when configured', $geo->decide('192.0.2.9')->reason === Decision::UNKNOWN_BLOCKED);
$check('missing IP handled', $geo->decide(null)->reason === Decision::UNKNOWN_BLOCKED);

$check('switched off = nobody blocked', $make(['enabled' => false, 'allowed_countries' => ['HU']])->decide('198.51.100.2')->reason === Decision::DISABLED);
$check('empty country list = nobody blocked', $make(['enabled' => true, 'allowed_countries' => []])->decide('198.51.100.2')->reason === Decision::DISABLED);
$check('.env master switch = nobody blocked', $make(['enabled' => true, 'allowed_countries' => ['HU']], false)->decide('198.51.100.2')->reason === Decision::DISABLED);
$check('candidate settings + force (lock-out preview)', ! $make(['enabled' => false])->decide('198.51.100.2', null, ['allowed_countries' => ['HU'], 'allowed_ips' => [], 'allow_unknown' => true], true)->allowed);

// --- header resolver -------------------------------------------------------
if (class_exists(Request::class)) {
    $request = fn (array $headers) => method_exists(Request::class, 'create')
        ? tap(Request::create('/'), fn ($r) => $r->headers->add($headers))
        : new Request($headers);
    $header = new HeaderResolver(['CF-IPCountry']);
    $check('header resolver reads CF-IPCountry', $header->resolve('198.51.100.1', $request(['CF-IPCountry' => 'hu'])) === 'HU');
    $check('header resolver ignores XX / junk / missing', $header->resolve('1.1.1.1', $request(['CF-IPCountry' => 'XX'])) === null
        && $header->resolve('1.1.1.1', $request(['CF-IPCountry' => '<b>'])) === null
        && $header->resolve('1.1.1.1', $request([])) === null
        && $header->resolve('1.1.1.1', null) === null);
    $check('chain falls through to next resolver', (new ChainResolver($header, $fixed))->resolve('198.51.100.2', $request([])) === 'US');
}

// --- download URLs ---------------------------------------------------------
$updater = new DatabaseUpdater($dir . '/country.mmdb', 'https://example.test/db-{year}-{month}.mmdb.gz');
$check('download URLs: this month, then last month (year rollover)', $updater->candidateUrls(new DateTimeImmutable('2027-01-31')) === [
    'https://example.test/db-2027-01.mmdb.gz',
    'https://example.test/db-2026-12.mmdb.gz',
]);
$check('no database yet -> lastUpdated() is null', $updater->lastUpdated() === null);

// --- real MMDB lookups (optional) ------------------------------------------
$mmdb = $argv[1] ?? getenv('GEO_TEST_MMDB') ?: null;
if ($mmdb && is_file($mmdb)) {
    $resolver = new MmdbResolver($mmdb);
    $check('mmdb file is usable', $resolver->isAvailable());
    foreach (array_slice($argv, 2) as $pair) {
        [$ip, $expected] = explode('=', $pair);
        $got = $resolver->resolve($ip);
        $check("mmdb {$ip} -> " . ($got ?? 'null') . " (expected {$expected})", ($got ?? 'null') === $expected);
    }
    $check('mmdb: private address -> null', $resolver->resolve('192.168.0.1') === null);
    $check('mmdb: garbage input -> null', $resolver->resolve('not-an-ip') === null);
    $check('missing mmdb file -> null, no exception', (new MmdbResolver($dir . '/nope.mmdb'))->resolve('8.8.8.8') === null);
    file_put_contents($dir . '/bad.mmdb', 'this is not a database');
    $check('corrupt mmdb file -> null, no exception', (new MmdbResolver($dir . '/bad.mmdb'))->resolve('8.8.8.8') === null);
} else {
    echo '  skip real MMDB lookups (pass a .mmdb path as first argument)' . PHP_EOL;
}

array_map('unlink', array_merge(glob($dir . '/nested/*') ?: [], glob($dir . '/*.*') ?: []));
@rmdir($dir . '/nested');
@rmdir($dir);

echo PHP_EOL . ($failures === 0 ? 'All checks passed.' : "{$failures} check(s) FAILED.") . PHP_EOL;
exit($failures === 0 ? 0 : 1);
