# Filament Geo Access

Egy beállítóoldalon kiválasztható, hogy **Európa mely országaiból** legyen elérhető a Laravel-alkalmazás. A többi országból érkező látogató „az Ön országában nem érhető el” oldalt kap.

- **Filament 4 és Filament 5** alatt is működik (egy kódbázis)
- **Sima webtárhelyre** készült: nem kell cron, parancssor, queue, adatbázistábla vagy PHP-bővítmény
- Az országot helyi GeoIP-fájlból, tiszta PHP-val olvassa ki – látogatónként nincs külső API-hívás
- A GeoIP-fájl a panelből egy gombbal letölthető (vagy FTP-n feltölthető)
- Kizárás elleni védelem: az admin panelt alapból nem korlátozza
- Magyar és angol fordítás (az országnevek az alkalmazás nyelvét követik)

## Követelmények

PHP 8.2+, Laravel 11.28+, Filament 4.x vagy 5.x.

## Telepítés

```bash
composer require totyadev/filament-geo-access
```

A panel providerben:

```php
use Totyadev\FilamentGeoAccess\GeoAccessPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugin(GeoAccessPlugin::make());
}
```

Ezután a panelben:

1. Nyissa meg az **Országok szerinti elérés** oldalt.
2. Nyomja meg a **GeoIP-adatbázis letöltése / frissítése** gombot (egyszer; utána egy-két havonta).
3. Jelölje be az engedélyezett országokat (van *EU* és *EGT* gyorsgomb), kapcsolja be a korlátozást, és mentsen.

Migráció és `vendor:publish` nem kell.

### Webtárhely SSH nélkül

A `composer require` parancsot a saját gépén futtassa, majd a projektet (a `vendor` mappával együtt) töltse fel a szokott módon. A bővítménynek csak az kell, hogy a `storage/app` mappa írható legyen – ezt a Laravel amúgy is megköveteli. Két fájlt hoz létre:

| Fájl | Tartalom |
| --- | --- |
| `storage/app/geo-access/settings.json` | az elmentett beállítások |
| `storage/app/geo-access/country.mmdb` | a GeoIP-adatbázis |

Ha a tárhely tiltja a kimenő HTTP-kéréseket, töltse le az *IP to Country Lite (MMDB)* fájlt a [db-ip.com](https://db-ip.com/db/download/ip-to-country-lite) oldalról, csomagolja ki, és töltse fel `storage/app/geo-access/country.mmdb` néven. A MaxMind GeoLite2-Country fájl is megfelel.

## Mit korlátoz

Alapból a Laravel `web` middleware-csoportjába kerül az ellenőrzés, vagyis a nyilvános oldalt védi. A Filament-panelek saját middleware-láncot használnak, ezért azokat **nem** korlátozza – így nem tudja kizárni önmagát.

Ha a panelt (a bejelentkezőoldallal együtt) is korlátozni szeretné:

```php
->plugin(GeoAccessPlugin::make()->protectPanel())
```

Ilyenkor a beállítóoldal nem enged olyan beállítást menteni, amely a mentést végző személyt kizárná.

Ha csak egyes útvonalakat védene, a configban állítsa be: `'groups' => []`, és használja a `geo.access` middleware-t:

```php
Route::middleware('geo.access')->group(function () {
    // ...
});
```

## A plugin beállításai

```php
GeoAccessPlugin::make()
    ->protectPanel()                                   // a panel is korlátozott legyen
    ->authorize(fn () => auth()->user()->is_admin)     // ki nyithatja meg a beállítóoldalt
    ->navigationGroup('Beállítások')
    ->navigationIcon('heroicon-o-globe-europe-africa')
    ->navigationLabel('Országok')
    ->navigationSort(90)
    ->registerNavigation(true);
```

`authorize()` nélkül a panel minden felhasználója megnyithatja a beállítóoldalt.

## Konfiguráció

Nem kötelező: `php artisan vendor:publish --tag=geo-access-config`

| Kulcs | Alapérték | Jelentés |
| --- | --- | --- |
| `enabled` (`GEO_ACCESS_ENABLED`) | `true` | Vészkapcsoló, lásd lent |
| `driver` (`GEO_ACCESS_DRIVER`) | `mmdb` | `mmdb`, `header`, `auto` vagy saját osztály |
| `headers` | `['CF-IPCountry']` | Országfejlécek a `header` / `auto` módhoz |
| `mmdb.path` | `storage/app/geo-access/country.mmdb` | GeoIP-fájl |
| `middleware.groups` | `['web']` | Mely csoportokba kerüljön az ellenőrzés |
| `middleware.except` | `['up', 'livewire*']` | Soha nem ellenőrzött útvonalak |
| `response.status` | `403` | Állapotkód a letiltott látogatónak (gyakori még a `451`) |
| `response.view` | `geo-access::blocked` | A tiltóoldal Blade-nézete |
| `extra_countries` / `hidden_countries` | `[]` | Országkódok hozzáadása vagy elrejtése a listán |

**Cloudflare mögött** beállítható a `GEO_ACCESS_DRIVER=auto`: ha van `CF-IPCountry` fejléc, azt használja, különben a helyi fájlt. Csak akkor tegye, ha minden forgalom a Cloudflare-en megy át, mert a közvetlenül elért szervernek bárki elküldheti ezt a fejlécet.

**Bármilyen proxy mögött** a Laravelnek ismernie kell a proxyt, különben minden látogató a proxy címéről látszik érkezni. A beállítóoldal kiírja „Az Ön IP-címe” értéket; ha ez nem a valódi nyilvános címe, állítsa be a [megbízható proxykat](https://laravel.com/docs/requests#configuring-trusted-proxies).

A tiltóoldal és a szövegek testreszabhatók: `--tag=geo-access-views`, `--tag=geo-access-translations`.

## Ha kizárta magát

Bármelyik újra mindenkit beenged:

- a `.env` fájlba: `GEO_ACCESS_ENABLED=false`
- törölje a `storage/app/geo-access/settings.json` fájlt

Megelőzés: vegye fel a saját címét a **Mindig engedélyezett IP-címek** közé.

## Hogyan dönt egy látogatóról

1. A korlátozás ki van kapcsolva, nincs bejelölt ország, vagy `GEO_ACCESS_ENABLED=false` → beengedi.
2. A cím szerepel a mindig engedélyezettek között → beengedi.
3. Az ország ismert → csak akkor engedi be, ha be van jelölve.
4. Az ország ismeretlen (privát cím, hiányzó adatbázis) → a „ha az ország nem állapítható meg” kapcsoló szerint (alapból beengedi).

## Jó tudni

- Az IP-alapú helymeghatározás nem pontos, a VPN-t használók pedig ott látszanak, ahol a VPN kilép. Gyakorlati szűrőnek jó, biztonsági határnak nem.
- Az ingyenes DB-IP Lite adatbázis havonta jelenik meg. A beállítóoldal kiírja a dátumát; egy-két havonta frissítse. Ahol van cron: `php artisan geo-access:update-database`.
- A DB-IP Lite licence (CC BY 4.0) visszamutató linket kér; ez a tiltóoldalon és a beállítóoldalon szerepel. Más adatbázis esetén a `response.attribution` legyen `false`.

## Licenc

MIT – lásd [LICENSE](LICENSE).
