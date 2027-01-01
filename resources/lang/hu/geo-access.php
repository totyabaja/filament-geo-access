<?php

return [
    'navigation' => [
        'label' => 'Országok szerinti elérés',
    ],
    'page' => [
        'title' => 'Elérés országok szerint',
    ],
    'status' => [
        'ip' => 'Az Ön IP-címe: :ip',
        'country' => 'észlelt ország: :country',
        'unknown' => 'ismeretlen',
        'database' => 'GeoIP-adatbázis: :date',
        'database_missing' => 'GeoIP-adatbázis: még nincs letöltve',
    ],
    'sections' => [
        'general' => 'Korlátozás',
        'countries' => 'Engedélyezett országok',
        'countries_description' => 'A bejelölt országokból érkező látogatók elérik az oldalt, mindenki más elutasítást kap.',
        'exceptions' => 'Kivételek',
        'response' => 'Amit a letiltott látogató lát',
    ],
    'presets' => [
        'eu' => 'EU-tagállamok',
        'eea' => 'EGT (EU + IS, LI, NO)',
    ],
    'fields' => [
        'enabled' => [
            'label' => 'Elérés korlátozása országok szerint',
            'help' => 'Amíg ki van kapcsolva, senkit sem tilt le.',
        ],
        'allow_unknown' => [
            'label' => 'Beengedés, ha az ország nem állapítható meg',
            'help' => 'Például helyi vagy privát címek, vagy ha hiányzik a GeoIP-adatbázis. Kikapcsolva szigorúbb, de valódi látogatókat is kizárhat.',
        ],
        'allowed_ips' => [
            'label' => 'Mindig engedélyezett IP-címek',
            'help' => 'Egyedi címek vagy CIDR-tartományok (pl. 203.0.113.0/24). Ezek bármely országból bejutnak. Biztonság kedvéért vegye fel a saját címét.',
        ],
        'blocked_message' => [
            'label' => 'Üzenet',
        ],
        'redirect_url' => [
            'label' => 'Átirányítás erre a címre az üzenet helyett',
            'help' => 'Nem kötelező. Üresen hagyva a fenti üzenet jelenik meg.',
        ],
    ],
    'actions' => [
        'save' => 'Mentés',
        'update_database' => 'GeoIP-adatbázis letöltése / frissítése',
        'update_database_description' => 'Letölti a db-ip.com aktuális, ingyenes országadatbázisát (néhány MB). Ez akár egy percig is tarthat.',
    ],
    'notifications' => [
        'saved' => 'Beállítások elmentve',
        'no_countries' => 'A korlátozás bekapcsolása előtt jelöljön be legalább egy országot.',
        'invalid_ips' => 'Nem érvényes IP-cím vagy tartomány: :ips',
        'lockout_warning' => 'Figyelem: az Ön jelenlegi címe nincs az engedélyezett országok vagy IP-címek között.',
        'lockout_refused' => 'Nem mentettem el: ez a panel is védett, és ezekkel a beállításokkal kizárná önmagát. Engedélyezze az országát, vagy vegye fel az IP-címét a kivételek közé.',
        'database_needed' => 'A GeoIP-adatbázis még nincs letöltve, addig az országok nem ismerhetők fel. Használja az oldal tetején lévő letöltés gombot.',
        'database_updated' => 'GeoIP-adatbázis frissítve',
        'database_failed' => 'A GeoIP-adatbázist nem sikerült letölteni',
    ],
    'blocked' => [
        'title' => 'Az Ön országában nem érhető el',
        'message' => 'Ez a szolgáltatás az Ön országában nem érhető el.',
    ],
];
