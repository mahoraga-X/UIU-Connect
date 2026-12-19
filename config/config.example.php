<?php
declare(strict_types=1);

$getenvAny = static function (array $keys, string $default = ''): string {
    foreach ($keys as $k) {
        $val = $_ENV[$k] ?? $_SERVER[$k] ?? getenv($k);
        if (is_string($val) && trim($val) !== '') {
            return trim($val);
        }
    }
    return $default;
};

$isVercel = $getenvAny(['VERCEL', 'VERCEL_ENV']) !== '';
$dbHost = $getenvAny(['DB_HOST', 'PGHOST'], 'localhost');
$dbPort = (int)$getenvAny(['DB_PORT', 'PGPORT'], '5432');
$dbName = $getenvAny(['DB_NAME', 'PGDATABASE'], 'university_network');
$dbUser = $getenvAny(['DB_USER', 'PGUSER'], '');
$dbPass = $getenvAny(['DB_PASSWORD', 'PGPASSWORD'], '');
$dbSsl = $getenvAny(['DB_SSLMODE'], 'require');
$dbChannel = $getenvAny(['DB_CHANNEL_BINDING'], '');

$dbUrl = $getenvAny(['NEON_DATABASE_URL', 'DATABASE_URL', 'POSTGRES_URL', 'POSTGRES_PRISMA_URL']);
if ($dbUrl !== '') {
    $parts = parse_url($dbUrl);
    if (is_array($parts)) {
        $dbHost = $parts['host'] ?? $dbHost;
        $dbPort = isset($parts['port']) ? (int)$parts['port'] : $dbPort;
        $dbName = isset($parts['path']) ? ltrim($parts['path'], '/') : $dbName;
        $dbUser = isset($parts['user']) ? rawurldecode($parts['user']) : $dbUser;
        $dbPass = isset($parts['pass']) ? rawurldecode($parts['pass']) : $dbPass;
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $q);
            if (!empty($q['sslmode'])) {
                $dbSsl = (string)$q['sslmode'];
            }
            if (!empty($q['channel_binding'])) {
                $dbChannel = (string)$q['channel_binding'];
            }
        }
    }
}

$defaultUploadDir = $isVercel
    ? sys_get_temp_dir() . '/uiu_connect_uploads'
    : dirname(__DIR__, 2) . '/university_network_private_uploads';

$dbCfg = [
    'driver' => 'pgsql',
    'host' => $dbHost,
    'port' => $dbPort,
    'name' => $dbName,
    'user' => $dbUser,
    'pass' => $dbPass,
    'sslmode' => $dbSsl,
];
if ($dbChannel !== '') {
    $dbCfg['channel_binding'] = $dbChannel;
}

return [
    'app_name' => 'UIU Connect',
    'timezone' => 'UTC',
    'db' => $dbCfg,
    'upload_dir' => $getenvAny(['UPLOAD_DIR'], $defaultUploadDir),
    'max_upload_bytes' => 5242880,
];
