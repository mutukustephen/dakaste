<?php

$localDbConfig = [];
$localDbConfigPath = getenv('SPEEDPARTS_DB_CONFIG') ?: '';
if ($localDbConfigPath === '') {
    $home = getenv('HOME') ?: '';
    $localDbConfigPath = $home !== '' ? $home . '/.config/speedparts/database.php' : '';
}
if ($localDbConfigPath !== '' && is_file($localDbConfigPath)) {
    $loadedDbConfig = require $localDbConfigPath;
    if (!is_array($loadedDbConfig)) {
        throw new RuntimeException('The local database configuration must return an array.');
    }
    $localDbConfig = $loadedDbConfig;
}

define('DB_HOST', getenv('SPEEDPARTS_DB_HOST') ?: ($localDbConfig['host'] ?? 'localhost'));
define('DB_NAME', getenv('SPEEDPARTS_DB_NAME') ?: ($localDbConfig['name'] ?? 'speedparts_db'));
define('DB_USER', getenv('SPEEDPARTS_DB_USER') ?: ($localDbConfig['user'] ?? 'speedparts_user'));
define('DB_PASS', getenv('SPEEDPARTS_DB_PASS') ?: ($localDbConfig['pass'] ?? ''));
define('DB_CHARSET', 'utf8mb4');

function startPortalSession(string $name): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (session_name() === $name) {
            return;
        }
        session_write_close();
    }

    session_name($name);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function startCustomerSession(): void {
    startPortalSession('speedparts_customer');
}

function startOwnerSession(): void {
    startPortalSession('speedparts_owner');
}

function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, 
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            
            error_log('DB connection failed: ' . $e->getMessage());
            die(json_encode(['success' => false, 'message' => 'Database unavailable. Please try again later.']));
        }
    }

    return $pdo;
}

function audit_log(PDO $db, string $action, string $entityType, string $entityId, $old, $new): void {
    try {
        $db->prepare(
            'INSERT INTO admin_audit_log
             (actor_id, actor_name, action, entity_type, entity_id, old_value, new_value, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $_SESSION['admin_id']   ?? null,
            $_SESSION['admin_name'] ?? ($_SESSION['user_name'] ?? 'system'),
            $action,
            $entityType,
            $entityId,
            $old !== null ? json_encode($old) : null,
            $new !== null ? json_encode($new) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable) {
        
    }
}

function get_settings(PDO $db): array {
    $defaults = [
        'store_name'               => 'Dakaste Autoparts',
        'store_phone'              => '+254 748609729',
        'store_email'              => 'mutukustephen@proton.me',
        'delivery_fee'             => '500',
        'free_delivery_threshold'  => '10000',
        'payment_methods_enabled'  => '["mpesa","bank_transfer","cash_on_delivery"]',
    ];
    try {
        $rows = $db->query('SELECT setting_key, setting_value FROM store_settings')->fetchAll();
        foreach ($rows as $r) {
            $defaults[$r['setting_key']] = $r['setting_value'];
        }
    } catch (Throwable) {}
    return $defaults;
}
