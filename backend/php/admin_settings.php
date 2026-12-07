<?php

header('Content-Type: application/json');
require_once 'db.php';
startOwnerSession();
require_once 'admin_auth.php';
superadmin_guard();

$db     = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'get') {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'GET required']);
        exit;
    }

    echo json_encode(['success' => true, 'settings' => get_settings($db)]);
    exit;
}

if ($action === 'update') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'POST required']);
        exit;
    }

        $storeName             = trim($_POST['store_name']             ?? '');
    $storePhone            = trim($_POST['store_phone']            ?? '');
    $storeEmail            = trim($_POST['store_email']            ?? '');
    $deliveryFeeRaw        =      $_POST['delivery_fee']           ?? '';
    $freeThresholdRaw      =      $_POST['free_delivery_threshold'] ?? '';
    $paymentMethodsRaw     = trim($_POST['payment_methods_enabled'] ?? '');

    $errors = [];

    if ($storeName === '') {
        $errors[] = 'store_name is required.';
    }

    if ($storePhone === '') {
        $errors[] = 'store_phone is required.';
    }

    if ($storeEmail === '' || filter_var($storeEmail, FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'store_email must be a valid email address.';
    }

    if (!is_numeric($deliveryFeeRaw) || (float)$deliveryFeeRaw < 0) {
        $errors[] = 'delivery_fee must be a numeric value >= 0.';
    }

    if (!is_numeric($freeThresholdRaw) || (float)$freeThresholdRaw < 0) {
        $errors[] = 'free_delivery_threshold must be a numeric value >= 0.';
    }

        $allowedMethods = ['mpesa', 'bank_transfer', 'cash_on_delivery'];
    $paymentMethods = [];

    if ($paymentMethodsRaw !== '') {
        
        $decoded = json_decode($paymentMethodsRaw, true);
        if (is_array($decoded)) {
            $paymentMethods = array_values($decoded);
        } else {
            
            $paymentMethods = array_map('trim', explode(',', $paymentMethodsRaw));
        }

        
        $invalid = array_diff($paymentMethods, $allowedMethods);
        if (!empty($invalid)) {
            $errors[] = 'payment_methods_enabled contains invalid values: '
                . implode(', ', $invalid)
                . '. Allowed: ' . implode(', ', $allowedMethods) . '.';
        }
    } else {
        $errors[] = 'payment_methods_enabled is required.';
    }

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
        exit;
    }

        $oldSettings = get_settings($db);

        $newSettings = [
        'store_name'              => $storeName,
        'store_phone'             => $storePhone,
        'store_email'             => $storeEmail,
        'delivery_fee'            => (string)(float)$deliveryFeeRaw,
        'free_delivery_threshold' => (string)(float)$freeThresholdRaw,
        'payment_methods_enabled' => json_encode(array_values($paymentMethods)),
    ];

        $stmt = $db->prepare(
        'INSERT INTO store_settings (setting_key, setting_value)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );

    try {
        $db->beginTransaction();

        foreach ($newSettings as $key => $value) {
            $stmt->execute([$key, $value]);
        }

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Settings update failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not save settings. Please try again.']);
        exit;
    }

        audit_log($db, 'update', 'store_settings', 'store_settings', $oldSettings, $newSettings);

    echo json_encode(['success' => true, 'message' => 'Settings saved.']);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Unknown action.']);
