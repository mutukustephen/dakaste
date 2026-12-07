<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../backend/php/db.php';

function prompt(string $label): string {
    fwrite(STDOUT, $label);
    return trim((string)fgets(STDIN));
}

function promptPassword(): string {
    fwrite(STDOUT, 'Owner password (minimum 12 characters): ');
    $isTerminal = function_exists('stream_isatty') && stream_isatty(STDIN);
    if ($isTerminal) {
        shell_exec('stty -echo');
    }
    try {
        $password = trim((string)fgets(STDIN));
    } finally {
        if ($isTerminal) {
            shell_exec('stty echo');
            fwrite(STDOUT, PHP_EOL);
        }
    }
    return $password;
}

$name = prompt('Owner full name: ');
$email = strtolower(prompt('Owner email: '));
$phone = prompt('Owner phone: ');
$password = promptPassword();

if (strlen($name) < 2 || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 150 || !preg_match('/^(\+254|0)[17]\d{8}$/', $phone)
    || strlen($password) < 12 || strlen($password) > 72) {
    fwrite(STDERR, "Invalid details. Check the name, email, Kenyan phone number, and password length.\n");
    exit(1);
}

try {
    $db = getDB();
    $check = $db->prepare('SELECT user_id FROM users WHERE email=?');
    $check->execute([$email]);
    if ($check->fetch()) {
        fwrite(STDERR, "An account with that email already exists.\n");
        exit(1);
    }
    $insert = $db->prepare(
        'INSERT INTO users (full_name,email,phone,password_hash,account_type,role,is_active)
         VALUES (?,?,?,?,"B2C","superadmin",1)'
    );
    $insert->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
    fwrite(STDOUT, "Owner account created. Sign in at /admin/index.html.\n");
} catch (Throwable $e) {
    error_log('Owner account creation failed: ' . $e->getMessage());
    fwrite(STDERR, "Could not create the owner account. Confirm the database is installed and accessible.\n");
    exit(1);
}
