<?php

return [
    'navigation' => [
        'label' => 'Country access',
    ],
    'page' => [
        'title' => 'Access by country',
    ],
    'status' => [
        'ip' => 'Your IP address: :ip',
        'country' => 'detected country: :country',
        'unknown' => 'unknown',
        'database' => 'GeoIP database: :date',
        'database_missing' => 'GeoIP database: not downloaded yet',
    ],
    'sections' => [
        'general' => 'Restriction',
        'countries' => 'Allowed countries',
        'countries_description' => 'Visitors from the ticked countries can reach the site; everyone else is turned away.',
        'exceptions' => 'Exceptions',
        'response' => 'What blocked visitors see',
    ],
    'presets' => [
        'eu' => 'EU member states',
        'eea' => 'EEA (EU + IS, LI, NO)',
    ],
    'fields' => [
        'enabled' => [
            'label' => 'Restrict access by country',
            'help' => 'While this is off, nobody is blocked.',
        ],
        'allow_unknown' => [
            'label' => 'Let visitors in when their country cannot be determined',
            'help' => 'For example local or private addresses, or when the GeoIP database is missing. Turning this off is stricter but can block real visitors.',
        ],
        'allowed_ips' => [
            'label' => 'Always allowed IP addresses',
            'help' => 'Single addresses or CIDR ranges (e.g. 203.0.113.0/24). These get in from any country. Add your own address here to be safe.',
        ],
        'blocked_message' => [
            'label' => 'Message',
        ],
        'redirect_url' => [
            'label' => 'Redirect to this address instead',
            'help' => 'Optional. Leave empty to show the message above.',
        ],
    ],
    'actions' => [
        'save' => 'Save',
        'update_database' => 'Download / update GeoIP database',
        'update_database_description' => 'Downloads the current free country database from db-ip.com (a few MB). This can take up to a minute.',
    ],
    'notifications' => [
        'saved' => 'Settings saved',
        'no_countries' => 'Tick at least one country before switching the restriction on.',
        'invalid_ips' => 'Not a valid IP address or range: :ips',
        'lockout_warning' => 'Careful: your own current address is not among the allowed countries or IP addresses.',
        'lockout_refused' => 'Not saved: this panel is protected too, and with these settings you would lock yourself out. Allow your country or add your IP address to the exceptions.',
        'database_needed' => 'The GeoIP database has not been downloaded yet. Until it is, countries cannot be recognised. Use the download button at the top of the page.',
        'database_updated' => 'GeoIP database updated',
        'database_failed' => 'The GeoIP database could not be downloaded',
    ],
    'blocked' => [
        'title' => 'Not available in your country',
        'message' => 'This service is not available in your country.',
    ],
];
