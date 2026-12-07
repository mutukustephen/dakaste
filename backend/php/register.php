<?php
require_once 'db.php';
startCustomerSession();

header('Content-Type: application/json');
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'forgot_password') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success'=>false,'message'=>'POST required']); exit; }
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { echo json_encode(['success'=>false,'message'=>'Enter a valid email address.']); exit; }
    $baseUrl = rtrim((string)getenv('STOREFRONT_BASE_URL'), '/');
    $mailFrom = (string)getenv('STOREFRONT_MAIL_FROM');
    $baseParts = $baseUrl !== '' ? parse_url($baseUrl) : false;
    if (!filter_var($baseUrl, FILTER_VALIDATE_URL) || !filter_var($mailFrom, FILTER_VALIDATE_EMAIL)
        || !$baseParts || !in_array($baseParts['scheme'] ?? '', ['https', 'http'], true)
        || (($baseParts['scheme'] ?? '') !== 'https' && !in_array($baseParts['host'] ?? '', ['localhost', '127.0.0.1'], true))) {
        http_response_code(503);
        echo json_encode(['success'=>false,'message'=>'Password reset email is not configured. Please contact the store for help.']);
        exit;
    }
    $db = getDB();
    $stmt = $db->prepare('SELECT user_id FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user) {
        $token = bin2hex(random_bytes(32));
        $resetUrl = $baseUrl . '/frontend/reset-password.html?token=' . rawurlencode($token);
        $subject = 'Reset your Dakaste Autoparts password';
        $message = "A password reset was requested for your account.\n\nUse this link within one hour:\n$resetUrl\n\nIf you did not request this, you can ignore this email.";
        $headers = "From: Dakaste Autoparts <$mailFrom>\r\nContent-Type: text/plain; charset=UTF-8";
        try {
            $db->beginTransaction();
            $db->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$user['user_id']]);
            $db->prepare('INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')->execute([$user['user_id'], $token]);
            $db->commit();
            if (!mail($email, $subject, $message, $headers)) {
                $db->prepare('UPDATE password_resets SET used = 1 WHERE token = ?')->execute([$token]);
                throw new RuntimeException('Password reset email could not be handed to the configured mail transport.');
            }
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Password reset email delivery failed: ' . $e->getMessage());
        }
    }
    echo json_encode(['success'=>true,'message'=>'If that email is registered, a reset link will be sent.']);
    exit;
}

if ($action === 'reset_password') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success'=>false,'message'=>'POST required']); exit; }
    $token    = trim($_POST['token'] ?? '');
    $password = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    if (!$token || strlen($token) !== 64) { echo json_encode(['success'=>false,'message'=>'Invalid or missing reset token.']); exit; }
    if (strlen($password) < 8) { echo json_encode(['success'=>false,'message'=>'Password must be at least 8 characters.']); exit; }
    if (!preg_match('/[A-Z]/', $password)) { echo json_encode(['success'=>false,'message'=>'Password must include at least one uppercase letter.']); exit; }
    if (!preg_match('/\d/', $password)) { echo json_encode(['success'=>false,'message'=>'Password must include at least one number.']); exit; }
    if ($password !== $confirm) { echo json_encode(['success'=>false,'message'=>'Passwords do not match.']); exit; }
    $db = getDB();
    $stmt = $db->prepare('SELECT reset_id, user_id FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW() LIMIT 1');
    $stmt->execute([$token]);
    $reset = $stmt->fetch();
    if (!$reset) { echo json_encode(['success'=>false,'message'=>'This reset link has expired or already been used. Please request a new one.']); exit; }
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $db->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')->execute([$hash, $reset['user_id']]);
    $db->prepare('UPDATE password_resets SET used = 1 WHERE reset_id = ?')->execute([$reset['reset_id']]);
    echo json_encode(['success'=>true,'message'=>'Password updated successfully. You can now sign in.','redirect'=>'/frontend/login.html']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$full_name    = trim($_POST['full_name']    ?? '');
$email        = trim($_POST['email']        ?? '');
$phone        = trim($_POST['phone']        ?? '');
$password     = $_POST['password']           ?? '';
$confirm_pass = $_POST['confirm_password']   ?? '';
$account_type = 'B2C';
$company_name = '';
$errors = [];
if (empty($full_name) || strlen($full_name) < 2 || strlen($full_name) > 100) {
    $errors[] = 'Full name is required (min 2 characters).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    $errors[] = 'A valid email address is required.';
}

if (!preg_match('/^(\+254|0)[17]\d{8}$/', $phone)) {
    $errors[] = 'Enter a valid Kenyan phone number (e.g. 0712345678).';
}
if (strlen($password) < 8 || strlen($password) > 72) {
    $errors[] = 'Password must be at least 8 characters.';
}
if ($password !== $confirm_pass) {
    $errors[] = 'Passwords do not match.';
}
if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

$db = getDB();
$stmt = $db->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'An account with this email already exists.']);
    exit;
}

$password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

$insert = $db->prepare(
    'INSERT INTO users (full_name, email, phone, password_hash, account_type, role, is_active, company_name)
     VALUES (?, ?, ?, ?, ?, "customer", 1, ?)'
);
$insert->execute([
    $full_name,
    $email,
    $phone,
    $password_hash,
    $account_type,
    ($account_type === 'B2B' ? $company_name : null)
]);
$new_user_id = $db->lastInsertId();

$_SESSION['user_id']      = $new_user_id;
$_SESSION['user_name']    = $full_name;
$_SESSION['account_type'] = $account_type;
$_SESSION['trade_approved'] = false;
$_SESSION['logged_in']    = true;
echo json_encode([
    'success'  => true,
    'message'  => 'Account created successfully! Welcome, ' . htmlspecialchars($full_name) . '.',
    'redirect' => '/index.html'
]);
