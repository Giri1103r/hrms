<?php

/*
 * Vercel entry point (community PHP runtime: https://github.com/vercel-community/php).
 *
 * vercel.json sends every request that isn't a static file in public/ here.
 *
 * Vercel's file system is read-only except /tmp, so Laravel's writable folders
 * (storage/ and the bootstrap/cache files) are moved there before the app boots.
 * Everything in /tmp is temporary: it can disappear between requests.
 */

$tmp = '/tmp/hrms';

$defaults = [
    // storage/ → /tmp (sessions, cache, compiled views, logs).
    'LARAVEL_STORAGE_PATH' => "{$tmp}/storage",
    'VIEW_COMPILED_PATH' => "{$tmp}/storage/framework/views",

    // bootstrap/cache/*.php → /tmp
    'APP_CONFIG_CACHE' => "{$tmp}/cache/config.php",
    'APP_EVENTS_CACHE' => "{$tmp}/cache/events.php",
    'APP_PACKAGES_CACHE' => "{$tmp}/cache/packages.php",
    'APP_ROUTES_CACHE' => "{$tmp}/cache/routes.php",
    'APP_SERVICES_CACHE' => "{$tmp}/cache/services.php",

    // Logs go to Vercel's log viewer instead of storage/logs/laravel.log.
    'LOG_CHANNEL' => 'stderr',

    // Safe production defaults. Anything set in the Vercel dashboard wins.
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
];

foreach ($defaults as $name => $value) {
    if (getenv($name) === false && !isset($_ENV[$name]) && !isset($_SERVER[$name])) {
        putenv("{$name}={$value}");
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}

foreach ([
    "{$tmp}/cache",
    "{$tmp}/storage/app/public",
    "{$tmp}/storage/framework/cache/data",
    "{$tmp}/storage/framework/sessions",
    "{$tmp}/storage/framework/views",
    "{$tmp}/storage/logs",
] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// The app's real front controller lives at the project root.
require __DIR__ . '/../index.php';
