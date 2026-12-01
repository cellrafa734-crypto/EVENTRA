<?php

/**
 * Guard for local setup entry points. This script intentionally avoids booting
 * Laravel so it can run before Composer dependencies are installed.
 */
$environments = [];

foreach ([getenv('APP_ENV'), $_ENV['APP_ENV'] ?? null, $_SERVER['APP_ENV'] ?? null] as $value) {
    if (is_string($value) && trim($value) !== '') {
        $environments[] = trim($value, " \t\n\r\0\x0B\"'");
    }
}

$projectRoot = dirname(__DIR__);
$dotenvPath = $projectRoot.'/.env';
if (is_file($dotenvPath)) {
    foreach (file($dotenvPath, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (preg_match('/^\s*APP_ENV\s*=\s*(.*?)\s*(?:#.*)?$/i', $line, $matches) === 1) {
            $environments[] = trim($matches[1], " \t\n\r\0\x0B\"'");
            break;
        }
    }
}

// A stale cached production config must also block a local script that could rotate APP_KEY.
$configCache = $projectRoot.'/bootstrap/cache/config.php';
if (is_file($configCache)) {
    $cachedConfig = file_get_contents($configCache);
    if (is_string($cachedConfig) && preg_match('/[\'\"]env[\'\"]\s*=>\s*[\'\"]production[\'\"]/i', $cachedConfig) === 1) {
        $environments[] = 'production';
    }
}

if (in_array('production', array_map('strtolower', $environments), true)) {
    fwrite(STDERR, "Local setup blocked: APP_ENV is production. No install, migration, seeding, or key generation was run. Use the production deployment guide.\n");
    exit(1);
}

echo "Local setup environment check passed.\n";