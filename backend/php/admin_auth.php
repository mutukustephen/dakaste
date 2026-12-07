<?php

require_once 'db.php';
startOwnerSession();

function admin_guard(): void {
    if (empty($_SESSION['admin_logged_in']) || empty($_SESSION['admin_id'])) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.', 'redirect' => '/admin/index.html']);
        exit;
    }
}

function superadmin_guard(): void {
    admin_guard(); 
    if (($_SESSION['admin_role'] ?? '') !== 'superadmin') {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Superadmin access required.',
        ]);
        exit;
    }
}

if (basename($_SERVER['PHP_SELF']) !== 'admin_auth.php') return;

header('Content-Type: application/json');
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'login') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405); echo json_encode(['success'=>false,'message'=>'POST required']); exit;
    }

    $email    = trim($_POST['email']    ?? '');
    $password =      $_POST['password'] ?? '';

    if (!$email || !$password) {
        echo json_encode(['success'=>false,'message'=>'Email and password are required.']); exit;
    }

    $db   = getDB();
    $stmt = $db->prepare(
        'SELECT user_id, full_name, email, password_hash, role
         FROM users WHERE email = ? AND is_active = 1 LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        echo json_encode(['success'=>false,'message'=>'Invalid email or password.']); exit;
    }

    if (!in_array($user['role'], ['admin','superadmin'], true)) {
        echo json_encode(['success'=>false,'message'=>'Access denied. Admin accounts only.']); exit;
    }

    session_regenerate_id(true);
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id']        = $user['user_id'];
    $_SESSION['admin_name']      = $user['full_name'];
    $_SESSION['admin_role']      = $user['role'];

    echo json_encode([
        'success'  => true,
        'message'  => 'Welcome, ' . htmlspecialchars($user['full_name']) . '!',
        'name'     => $user['full_name'],
        'role'     => $user['role'],
        'redirect' => '/admin/dashboard.html'
    ]);
    exit;
}

if ($action === 'logout') {
    session_unset();
    session_destroy();
    setcookie(session_name(), '', time() - 3600, '/');
    echo json_encode(['success'=>true,'redirect'=>'/admin/index.html']);
    exit;
}

if ($action === 'check') {
    if (!empty($_SESSION['admin_logged_in'])) {
        echo json_encode([
            'success' => true,
            'name'    => $_SESSION['admin_name'] ?? 'Admin',
            'role'    => $_SESSION['admin_role'] ?? 'admin',
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['success'=>false,'message'=>'Not logged in.']);
    }
    exit;
}

http_response_code(400);
echo json_encode(['success'=>false,'message'=>'Unknown action.']);
