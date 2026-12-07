<?php
header('Content-Type: application/json');
require_once 'db.php';
startOwnerSession();
require_once 'admin_auth.php';
admin_guard();

$uploadDir = __DIR__ . '/../../frontend/images/products/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(422);
    echo json_encode(['success'=>false,'message'=>'No file uploaded or upload error.']);
    exit;
}

$file    = $_FILES['image'];
$ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['jpg','jpeg','png','webp','gif'];
if (!in_array($ext, $allowed, true)) {
    http_response_code(422);
    echo json_encode(['success'=>false,'message'=>'Only JPG, PNG, WebP and GIF images are allowed.']);
    exit;
}
if ($file['size'] > 3 * 1024 * 1024) {
    http_response_code(422);
    echo json_encode(['success'=>false,'message'=>'Image must be under 3 MB.']);
    exit;
}
$filename = 'product-' . bin2hex(random_bytes(8)) . '.' . $ext;
$dest     = $uploadDir . $filename;
if (!move_uploaded_file($file['tmp_name'], $dest)) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Failed to save file.']);
    exit;
}
echo json_encode(['success'=>true,'url'=>'frontend/images/products/' . $filename]);
