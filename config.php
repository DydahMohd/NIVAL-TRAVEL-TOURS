<?php
declare(strict_types=1);

function nival_config(string $key, bool $required = true): string
{
    static $localConfig = null;

    if ($localConfig === null) {
        $configPath = __DIR__ . '/config.local.php';
        $localConfig = is_file($configPath) ? require $configPath : [];
        if (!is_array($localConfig)) {
            throw new RuntimeException('Local configuration must return an array.');
        }
    }

    $environmentValue = getenv('NIVAL_' . strtoupper($key));
    if ($environmentValue !== false) {
        if ($required && trim($environmentValue) === '') {
            throw new RuntimeException('Missing required NIVAL configuration: ' . $key);
        }
        return $environmentValue;
    }

    $value = $localConfig[$key] ?? null;
    if (!$required) {
        return is_string($value) ? $value : '';
    }

    if (!is_string($value) || trim($value) === '') {
        throw new RuntimeException('Missing required NIVAL configuration: ' . $key);
    }

    return $value;
}

function nival_database(): PDO
{
    static $database = null;
    if ($database instanceof PDO) {
        return $database;
    }

    $host = nival_config('db_host');
    $port = nival_config('db_port');
    $name = nival_config('db_name');
    $user = nival_config('db_user');
    $password = nival_config('db_password', false);
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $name
    );

    $database = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $database;
}

function nival_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function nival_csrf_token(): string
{
    nival_start_session();
    if (!isset($_SESSION['nival_csrf_token'])) {
        $_SESSION['nival_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['nival_csrf_token'];
}

function nival_csrf_is_valid($token): bool
{
    return is_string($token)
        && isset($_SESSION['nival_csrf_token'])
        && hash_equals($_SESSION['nival_csrf_token'], $token);
}
