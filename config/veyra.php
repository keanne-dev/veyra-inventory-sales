<?php

return [
    /*
     * Currencies offered when a business is created.
     *
     * Deliberately a short, curated list: each entry has a symbol that
     * App\Support\Money knows how to render. Adding a currency here is the
     * only change needed for it to be usable end to end.
     */
    'currencies' => [
        'PHP' => 'Philippine peso (₱)',
        'USD' => 'US dollar ($)',
        'EUR' => 'Euro (€)',
        'GBP' => 'British pound (£)',
        'JPY' => 'Japanese yen (¥)',
    ],

    /*
     * Timezones offered when a business is created.
     *
     * A curated list beats a 400-entry <select>. Where a business operates in
     * a timezone not listed here, the array can grow — validation reads from
     * this same array, so the form and the rule cannot disagree.
     */
    'timezones' => [
        'Asia/Manila' => 'Manila (UTC+8)',
        'Asia/Singapore' => 'Singapore (UTC+8)',
        'Asia/Tokyo' => 'Tokyo (UTC+9)',
        'Australia/Sydney' => 'Sydney (UTC+10)',
        'Europe/London' => 'London (UTC+0)',
        'Europe/Paris' => 'Paris (UTC+1)',
        'America/New_York' => 'New York (UTC−5)',
        'America/Chicago' => 'Chicago (UTC−6)',
        'America/Denver' => 'Denver (UTC−7)',
        'America/Los_Angeles' => 'Los Angeles (UTC−8)',
        'UTC' => 'UTC',
    ],
];
