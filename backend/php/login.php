<?php

require_once 'db.php';
startCustomerSession();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'check') {
    header('Content-Type: application/json');
    if (!empty($_SESSION['logged_in']) && !empty($_SESSION['user_id'])) {
        echo json_encode([
            'success'      => true,
            'user_id'      => $_SESSION['user_id'],
            'name'         => $_SESSION['user_name']  ?? '',
            'email'        => $_SESSION['user_email'] ?? '',
            'phone'        => $_SESSION['user_phone'] ?? '',
            'account_type' => $_SESSION['account_type'] ?? 'B2C',
            'trade_approved' => !empty($_SESSION['trade_approved']),
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

header('Content-Type: application/json');

$email    = trim($_POST['email']    ?? '');
$password = $_POST['password']       ?? '';

if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
    exit;
}

$db   = getDB();
$stmt = $db->prepare(
    'SELECT user_id, full_name, email, phone, password_hash, account_type, is_trade_approved
     FROM users WHERE email = ? AND role = "customer" AND is_active = 1 LIMIT 1'
);
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id']      = $user['user_id'];
$_SESSION['user_name']    = $user['full_name'];
$_SESSION['user_email']   = $user['email'];
$_SESSION['user_phone']   = $user['phone'];
$_SESSION['account_type'] = $user['account_type'];
$_SESSION['trade_approved'] = $user['account_type'] === 'B2B' && (bool)$user['is_trade_approved'];
$_SESSION['logged_in']    = true;

echo json_encode([
    'success'  => true,
    'message'  => 'Welcome back, ' . htmlspecialchars($user['full_name']) . '!',
    'redirect' => '/index.html'
]);
