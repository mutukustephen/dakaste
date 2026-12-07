<?php

header('Content-Type: application/json');
require_once 'db.php';
startOwnerSession();
require_once 'admin_auth.php';
admin_guard();

$db     = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'list') {
    $search  = trim($_GET['search'] ?? '');
    $role    = trim($_GET['role']   ?? '');
    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = (int)($_GET['per_page'] ?? 20);
    $offset  = ($page - 1) * $perPage;

    $where  = '1=1';
    $params = [];

    if ($search !== '') {
        $where   .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
        $like     = "%$search%";
        $params[] = $like; $params[] = $like; $params[] = $like;
    }
    if ($role !== '') {
        $where   .= ' AND u.role = ?';
        $params[] = $role;
    }

    $countStmt = $db->prepare("SELECT COUNT(*) FROM users u WHERE $where");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $params[] = $perPage;
    $params[] = $offset;
    $stmt = $db->prepare(
        "SELECT user_id, full_name, email, phone, account_type, is_trade_approved, role, is_active,
                company_name, created_at
         FROM users u WHERE $where
         ORDER BY created_at DESC
         LIMIT ? OFFSET ?"
    );
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    echo json_encode([
        'success'    => true,
        'users'      => $users,
        'total'      => $total,
        'page'       => $page,
        'per_page'   => $perPage,
        'total_pages'=> (int)ceil($total / $perPage),
    ]);
    exit;
}

if ($action === 'get') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'message'=>'ID required']); exit; }

    $stmt = $db->prepare(
        'SELECT user_id, full_name, email, phone, account_type, is_trade_approved, role, is_active,
                company_name, created_at, updated_at FROM users WHERE user_id = ?'
    );
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'User not found']); exit; }

    
    $os = $db->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
    $os->execute([$id]);
    $user['order_count'] = (int)$os->fetchColumn();

    echo json_encode(['success'=>true,'user'=>$user]);
    exit;
}

if ($action === 'create') {
    $full_name    = trim($_POST['full_name']    ?? '');
    $email        = trim($_POST['email']        ?? '');
    $phone        = trim($_POST['phone']        ?? '');
    $password     =      $_POST['password']     ?? '';
    $account_type =      $_POST['account_type'] ?? 'B2C';
    $role         =      $_POST['role']         ?? 'customer';
    $company_name = trim($_POST['company_name'] ?? '');
    $is_trade_approved = ($_POST['is_trade_approved'] ?? '') === '1' && $account_type === 'B2B' ? 1 : 0;

    $errors = [];
    if (strlen($full_name) < 2)                          $errors[] = 'Full name required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))       $errors[] = 'Valid email required.';
    if (!preg_match('/^(\+254|0)[17]\d{8}$/', $phone))   $errors[] = 'Valid Kenyan phone required.';
    if (strlen($password) < 8)                            $errors[] = 'Password min 8 characters.';
    if (!in_array($role,['customer','admin','superadmin']))$role = 'customer';
    if (!in_array($account_type, ['B2C', 'B2B'], true)) $account_type = 'B2C';
    if ($is_trade_approved && $role === 'customer') superadmin_guard();

    
    $dup = $db->prepare('SELECT user_id FROM users WHERE email = ?');
    $dup->execute([$email]);
    if ($dup->fetch()) $errors[] = 'Email already registered.';

    if ($errors) { echo json_encode(['success'=>false,'message'=>implode(' ',$errors)]); exit; }

    
    if (in_array($role, ['admin', 'superadmin'], true)) {
        superadmin_guard();
    }

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost'=>12]);
    $ins  = $db->prepare(
        'INSERT INTO users (full_name,email,phone,password_hash,account_type,is_trade_approved,role,company_name,is_active)
         VALUES (?,?,?,?,?,?,?,?,1)'
    );
    $ins->execute([$full_name,$email,$phone,$hash,$account_type,$is_trade_approved,$role,$company_name]);

    audit_log($db, 'user_create', 'user', (string)$db->lastInsertId(),
        null, ['email' => $email, 'role' => $role, 'account_type' => $account_type, 'is_trade_approved' => $is_trade_approved]
    );
    echo json_encode(['success'=>true,'message'=>'User created.','user_id'=>(int)$db->lastInsertId()]);
    exit;
}

if ($action === 'update') {
    $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'message'=>'ID required']); exit; }

    
    $existing = $db->prepare('SELECT full_name, email, phone, account_type, is_trade_approved, role, company_name, is_active FROM users WHERE user_id = ?');
    $existing->execute([$id]);
    $existingUser = $existing->fetch();
    if (!$existingUser) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'User not found']); exit; }

    $newRole = isset($_POST['role']) && in_array($_POST['role'], ['customer','admin','superadmin']) ? $_POST['role'] : null;
    $newAccountType = $_POST['account_type'] ?? $existingUser['account_type'];
    if (!in_array($newAccountType, ['B2C', 'B2B'], true)) $newAccountType = $existingUser['account_type'];
    $tradeApproved = $newAccountType === 'B2B'
        && (isset($_POST['is_trade_approved']) ? $_POST['is_trade_approved'] === '1' : (bool)$existingUser['is_trade_approved']);

    
    if (in_array($existingUser['role'], ['admin', 'superadmin'], true)
        || ($newRole !== null && in_array($newRole, ['admin', 'superadmin'], true))) {
        superadmin_guard();
    }

    $fields = [];
    $params = [];

    if (isset($_POST['full_name'])) {
        $fields[] = 'full_name = ?'; $params[] = trim($_POST['full_name']);
    }
    if (isset($_POST['phone'])) {
        $fields[] = 'phone = ?'; $params[] = trim($_POST['phone']);
    }
    if (isset($_POST['account_type'])) {
        $fields[] = 'account_type = ?'; $params[] = $newAccountType;
    }
    if (isset($_POST['account_type']) || isset($_POST['is_trade_approved'])) {
        if ($tradeApproved && empty($existingUser['is_trade_approved'])) superadmin_guard();
        $fields[] = 'is_trade_approved = ?'; $params[] = $tradeApproved ? 1 : 0;
    }
    if ($newRole !== null) {
        $fields[] = 'role = ?'; $params[] = $newRole;
    }
    if (isset($_POST['company_name'])) {
        $fields[] = 'company_name = ?'; $params[] = trim($_POST['company_name']);
    }
    if (isset($_POST['is_active'])) {
        $fields[] = 'is_active = ?'; $params[] = $_POST['is_active'] ? 1 : 0;
    }

    if (!$fields) { echo json_encode(['success'=>false,'message'=>'Nothing to update']); exit; }

    
    $fieldMap = [];
    $fieldNames = array_map(fn($f) => explode(' =', $f)[0], $fields);
    foreach ($fieldNames as $i => $fname) {
        $fieldMap[$fname] = $params[$i];
    }

    $params[] = $id;
    $db->prepare('UPDATE users SET '.implode(',',$fields).' WHERE user_id = ?')->execute($params);
    audit_log($db, 'user_update', 'user', (string)$id,
        array_intersect_key($existingUser, array_flip($fieldNames)),
        $fieldMap
    );
    echo json_encode(['success'=>true,'message'=>'User updated.']);
    exit;
}

if ($action === 'toggle_active') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'message'=>'ID required']); exit; }
    $cur = $db->prepare('SELECT is_active FROM users WHERE user_id = ?');
    $cur->execute([$id]);
    $oldActive = $cur->fetchColumn();
    if ($oldActive === false) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'User not found']); exit; }
    $newActive = 1 - (int)$oldActive;
    $db->prepare('UPDATE users SET is_active = ? WHERE user_id = ?')->execute([$newActive, $id]);
    audit_log($db, 'user_toggle_active', 'user', (string)$id,
        ['is_active' => (int)$oldActive],
        ['is_active' => $newActive]
    );
    echo json_encode(['success'=>true,'message'=>'User status toggled.']);
    exit;
}

if ($action === 'reset_password') {
    $id       = (int)($_POST['id'] ?? 0);
    $password =      $_POST['password'] ?? '';
    if (!$id || strlen($password) < 8) {
        echo json_encode(['success'=>false,'message'=>'ID and password (min 8 chars) required']); exit;
    }
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost'=>12]);
    $db->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')->execute([$hash,$id]);
    audit_log($db, 'user_password_reset', 'user', (string)$id, null, ['password_reset' => true]);
    echo json_encode(['success'=>true,'message'=>'Password reset successfully.']);
    exit;
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'message'=>'ID required']); exit; }
    
    if ($id === (int)$_SESSION['admin_id']) {
        echo json_encode(['success'=>false,'message'=>'Cannot delete your own account.']); exit;
    }
    $cur = $db->prepare('SELECT role, is_active FROM users WHERE user_id = ?');
    $cur->execute([$id]);
    $oldUser = $cur->fetch();
    $db->prepare('UPDATE users SET is_active = 0, role = "customer" WHERE user_id = ?')->execute([$id]);
    audit_log($db, 'user_delete', 'user', (string)$id,
        $oldUser ? ['role' => $oldUser['role'], 'is_active' => (int)$oldUser['is_active']] : null,
        ['is_active' => 0, 'role' => 'customer']
    );
    echo json_encode(['success'=>true,'message'=>'User deactivated.']);
    exit;
}

http_response_code(400);
echo json_encode(['success'=>false,'message'=>'Unknown action.']);
