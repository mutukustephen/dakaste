<?php

require_once 'db.php';
startCustomerSession();
session_unset();
session_destroy();
setcookie(session_name(), '', time() - 3600, '/');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'redirect' => '/index.html']);
    exit;
}

header('Location: /index.html');
exit;
