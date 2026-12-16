<?php

/*
 * The Community/Form/CategorySearch "Live Data (Estonian registers)" story.
 *
 * Its Livewire component (resources/views/livewire/category-search-live-data)
 * queries two public Estonian registers server-side through
 * App\LiveData\RegisterSearch. Both need no key. Every value can be overridden
 * from the environment; point a URL at an unreachable host to see the
 * fallback (committed sample results).
 */
return [
    // Maa- ja Ruumiamet's In-ADS gazetteer (address search).
    'inads' => [
        'url' => env('LIVE_DATA_INADS_URL', 'https://inaadress.maaamet.ee/inaadress/gazetteer'),
        'results' => 8,
    ],

    // Äriregister's public autocomplete (company search).
    'ariregister' => [
        'url' => env('LIVE_DATA_ARIREGISTER_URL', 'https://ariregister.rik.ee/est/api/autocomplete'),
        'results' => 8,
    ],

    // Seconds. A demo should fail fast to its samples rather than hang.
    'timeout' => (float) env('LIVE_DATA_TIMEOUT', 3),
    'connect_timeout' => (float) env('LIVE_DATA_CONNECT_TIMEOUT', 2),

    // Identical queries are answered from the cache for this many seconds.
    'cache_ttl' => (int) env('LIVE_DATA_CACHE_TTL', 300),

    // Shorter queries are not sent; longer ones are refused as not a search.
    'min_query_length' => 3,
    'max_query_length' => 100,

    // Searches per minute. The public Storybook must not be usable as an open
    // proxy to the registers: each browser session, each IP and the whole app
    // have their own budget. Cached answers count too.
    'rate_limits' => [
        'session' => (int) env('LIVE_DATA_RATE_SESSION', 20),
        'ip' => (int) env('LIVE_DATA_RATE_IP', 40),
        'global' => (int) env('LIVE_DATA_RATE_GLOBAL', 300),
    ],

    // Generic: names the demo, never a person or an address to write to.
    'user_agent' => 'TEDI-Livewire-Storybook-Demo/1.0',
];
