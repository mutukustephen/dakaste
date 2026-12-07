<?php

header('Content-Type: application/json');
require_once 'db.php';
startOwnerSession();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'validate') {
    $db          = getDB();
    $code        = trim($_GET['code'] ?? '');
    $orderTotal  = (float)($_GET['order_total'] ?? 0);

    if ($code === '') {
        echo json_encode(['success' => false, 'message' => 'Promo code is required.']);
        exit;
    }

    $stmt = $db->prepare('SELECT * FROM promo_codes WHERE UPPER(code) = UPPER(?) LIMIT 1');
    $stmt->execute([$code]);
    $row = $stmt->fetch();

    if (!$row) {
        echo json_encode(['success' => false, 'message' => 'Invalid promo code.']);
        exit;
    }

    if (!$row['is_active']) {
        echo json_encode(['success' => false, 'message' => 'This promo code is no longer active.']);
        exit;
    }

    if ($row['expiry_date'] !== null) {
        $expiry = $db->query("SELECT CURDATE()")->fetchColumn();
        if ($row['expiry_date'] < $expiry) {
            echo json_encode(['success' => false, 'message' => 'This promo code has expired.']);
            exit;
        }
    }

    if ($orderTotal < (float)$row['min_order_amount']) {
        $min = number_format((float)$row['min_order_amount'], 2);
        echo json_encode([
            'success' => false,
            'message' => "A minimum order of KES $min is required for this promo code.",
        ]);
        exit;
    }

    if ((int)$row['usage_limit'] > 0 && (int)$row['times_used'] >= (int)$row['usage_limit']) {
        echo json_encode(['success' => false, 'message' => 'This promo code has reached its usage limit.']);
        exit;
    }

    
    if ($row['type'] === 'percent') {
        $discount = round($orderTotal * (float)$row['value'] / 100, 2);
        $message  = 'Promo code applied: ' . rtrim(rtrim(number_format((float)$row['value'], 2, '.', ''), '0'), '.') . '% off';
    } else {
        
        $discount = min((float)$row['value'], $orderTotal);
        $message  = 'Promo code applied: KES ' . number_format((float)$row['value'], 2) . ' off';
    }

    echo json_encode([
        'success'         => true,
        'code_id'         => (int)$row['code_id'],
        'discount_amount' => $discount,
        'type'            => $row['type'],
        'message'         => $message,
    ]);
    exit;
}

require_once 'admin_auth.php';
admin_guard();

$db = getDB();

if ($action === 'list') {
    $page    = max(1, (int)($_GET['page']     ?? 1));
    $perPage = max(1, (int)($_GET['per_page'] ?? 20));
    $offset  = ($page - 1) * $perPage;

    $total = (int)$db->query('SELECT COUNT(*) FROM promo_codes')->fetchColumn();

    $stmt = $db->prepare(
        'SELECT code_id, code, type, value, min_order_amount, usage_limit,
                times_used, expiry_date, is_active, created_at
         FROM promo_codes
         ORDER BY created_at DESC
         LIMIT ? OFFSET ?'
    );
    $stmt->execute([$perPage, $offset]);

    echo json_encode([
        'success'     => true,
        'codes'       => $stmt->fetchAll(),
        'total'       => $total,
        'page'        => $page,
        'total_pages' => (int)ceil($total / $perPage),
    ]);
    exit;
}

if ($action === 'create') {
    
    $code = trim($_POST['code'] ?? '');
    if ($code === '') {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Promo code is required.']);
        exit;
    }

    $type = trim($_POST['type'] ?? '');
    if (!in_array($type, ['percent', 'fixed_kes'], true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => "Type must be 'percent' or 'fixed_kes'."]);
        exit;
    }

    if (!isset($_POST['value']) || !is_numeric($_POST['value']) || (float)$_POST['value'] <= 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Value must be a number greater than 0.']);
        exit;
    }
    $value = (float)$_POST['value'];

    
    if ($type === 'percent' && $value > 100) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Percent discount cannot exceed 100.']);
        exit;
    }

    
    $minOrderAmount = isset($_POST['min_order_amount']) && is_numeric($_POST['min_order_amount'])
        ? (float)$_POST['min_order_amount']
        : 0.0;
    if ($minOrderAmount < 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Minimum order amount must be 0 or greater.']);
        exit;
    }

    $usageLimit = isset($_POST['usage_limit']) && ctype_digit((string)(int)$_POST['usage_limit'])
        ? (int)$_POST['usage_limit']
        : 0;
    if ($usageLimit < 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Usage limit must be 0 or greater.']);
        exit;
    }

    $expiryDate = null;
    if (!empty($_POST['expiry_date'])) {
        $d = $_POST['expiry_date'];
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || !checkdate(
            (int)substr($d, 5, 2),
            (int)substr($d, 8, 2),
            (int)substr($d, 0, 4)
        )) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Expiry date must be a valid date in YYYY-MM-DD format.']);
            exit;
        }
        $expiryDate = $d;
    }

    $isActive = isset($_POST['is_active']) ? (int)(bool)$_POST['is_active'] : 1;

    
    $dup = $db->prepare('SELECT code_id FROM promo_codes WHERE UPPER(code) = UPPER(?)');
    $dup->execute([$code]);
    if ($dup->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'A promo code with that name already exists.']);
        exit;
    }

    
    $ins = $db->prepare(
        'INSERT INTO promo_codes
         (code, type, value, min_order_amount, usage_limit, expiry_date, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );

    try {
        $ins->execute([$code, $type, $value, $minOrderAmount, $usageLimit, $expiryDate, $isActive]);
        $newId = (int)$db->lastInsertId();
    } catch (Throwable $e) {
        error_log('Promo code creation failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not create promo code.']);
        exit;
    }

    audit_log($db, 'promo_create', 'promo_code', (string)$newId, null, [
        'code'  => $code,
        'type'  => $type,
        'value' => $value,
    ]);

    echo json_encode([
        'success' => true,
        'message' => "Promo code '$code' created.",
        'code_id' => $newId,
    ]);
    exit;
}

if ($action === 'toggle_active') {
    $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
    if (!$id) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Promo code ID is required.']);
        exit;
    }

    $stmt = $db->prepare('SELECT code_id, code, is_active FROM promo_codes WHERE code_id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Promo code not found.']);
        exit;
    }

    $newState = $row['is_active'] ? 0 : 1;
    $db->prepare('UPDATE promo_codes SET is_active = ? WHERE code_id = ?')->execute([$newState, $id]);

    $label = $newState ? 'activated' : 'deactivated';
    echo json_encode([
        'success'   => true,
        'message'   => "Promo code '{$row['code']}' $label.",
        'is_active' => $newState,
    ]);
    exit;
}

if ($action === 'delete') {
    $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
    if (!$id) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Promo code ID is required.']);
        exit;
    }

    $stmt = $db->prepare('SELECT * FROM promo_codes WHERE code_id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Promo code not found.']);
        exit;
    }

    if ((int)$row['times_used'] > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete a promo code that has been used.']);
        exit;
    }

    $db->prepare('DELETE FROM promo_codes WHERE code_id = ?')->execute([$id]);

    audit_log($db, 'promo_delete', 'promo_code', (string)$id, ['code' => $row['code']], null);

    echo json_encode(['success' => true, 'message' => "Promo code '{$row['code']}' deleted."]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Unknown action.']);
