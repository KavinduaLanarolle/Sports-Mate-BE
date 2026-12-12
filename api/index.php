<?php

/*
 * Vercel entry point. Vercel's filesystem is read-only except /tmp and there is
 * no long-running process, so set safe defaults before Laravel boots. Anything
 * set in the Vercel project's Environment Variables wins over these.
 * Only DB_URL has to be set in Vercel; none of these defaults are secrets.
 */
$defaults = [
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'LOG_CHANNEL' => 'stderr',
    'DB_CONNECTION' => 'pgsql',
    'SESSION_DRIVER' => 'cookie',
    'CACHE_STORE' => 'database',
    'QUEUE_CONNECTION' => 'sync',
    'APP_CONFIG_CACHE' => '/tmp/config.php',
    'APP_EVENTS_CACHE' => '/tmp/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
    'VIEW_COMPILED_PATH' => '/tmp/views',
    'APP_TIMEZONE' => 'Asia/Colombo',
    'PAYMENT_DRIVER' => 'fake',
    // Test mode: SMS codes are shown on screen because no SMS gateway is connected yet. Set false before launch.
    'OTP_DEBUG' => 'true',
    'HOLD_RELEASE_ON_REQUEST' => 'true',
];

// The app key is derived from the database URL so it stays stable without another secret to paste.
// Set APP_KEY in Vercel to override.
if (getenv('APP_KEY') === false && getenv('DB_URL') !== false) {
    $defaults['APP_KEY'] = 'base64:'.base64_encode(hash('sha256', 'sports-mate-app-key|'.getenv('DB_URL'), true));
}
if (getenv('APP_URL') === false && getenv('VERCEL_PROJECT_PRODUCTION_URL') !== false) {
    $defaults['APP_URL'] = 'https://'.getenv('VERCEL_PROJECT_PRODUCTION_URL');
}

// Neon routes connections by SNI, which the runtime's older libpq doesn't send. Neon also accepts the
// endpoint ID inside the password ("endpoint=<id>$<password>"), so add it there for neon.tech hosts.
$dbUrl = getenv('DB_URL');
if ($dbUrl !== false && preg_match('#^(postgres(?:ql)?://)([^:/@]+):([^@]*)@((ep-[a-z0-9-]+?)(?:-pooler)?\.[^/?]*neon\.tech(?::\d+)?)(.*)$#i', $dbUrl, $m)
    && ! str_starts_with(rawurldecode($m[3]), 'endpoint=')) {
    $neonUrl = $m[1].$m[2].':'.rawurlencode('endpoint='.$m[5].'$'.rawurldecode($m[3])).'@'.$m[4].$m[6];
    putenv("DB_URL={$neonUrl}");
    $_ENV['DB_URL'] = $_SERVER['DB_URL'] = $neonUrl;
}

foreach ($defaults as $key => $value) {
    if (getenv($key) === false) {
        putenv("{$key}={$value}");
        $_ENV[$key] = $_SERVER[$key] = $value;
    }
}

if (! is_dir('/tmp/views')) {
    @mkdir('/tmp/views', 0755, true);
}

// Make Laravel see the app at the site root, not under /api (otherwise /api/v1/... loses its /api prefix).
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';

// Vercel has no shell, so once per cold start: apply pending migrations (one query when there are none),
// and on an empty database seed sports, sample venues and the admin. The seeder only runs once
// ADMIN_PASSWORD is set in Vercel, so the admin never gets a default password.
define('LARAVEL_START', microtime(true));
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';

if (! file_exists('/tmp/sports-mate-migrated')) {
    try {
        $console = $app->make(Illuminate\Contracts\Console\Kernel::class);
        $console->call('migrate', ['--force' => true]);
        if (getenv('ADMIN_PASSWORD') !== false && App\Models\User::query()->doesntExist()) {
            $console->call('db:seed', ['--force' => true]);
        }
        @touch('/tmp/sports-mate-migrated');
    } catch (Throwable $e) {
        error_log('Migration on boot failed: '.$e->getMessage());
    }
}

$app->handleRequest(Illuminate\Http\Request::capture());
