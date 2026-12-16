<?php

// Only the default store differs from Laravel's: the framework falls back to
// `database`, and this app has none. The rate limiter and the live-data story's
// cache (config/live-data.php) use this store, so an environment without
// CACHE_STORE gets files rather than failing every search. Laravel merges the
// rest of its own config/cache.php under this file.
return [
    'default' => env('CACHE_STORE', 'file'),
];
