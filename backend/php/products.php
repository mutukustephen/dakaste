<?php

require_once 'db.php';
require_once 'product_flags.php';
startCustomerSession();
header('Content-Type: application/json');

$db = getDB();

if (!empty($_GET['action']) && $_GET['action'] === 'get') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid product ID']); exit; }
    $stmt = $db->prepare('SELECT * FROM products WHERE product_id = ? AND is_active = 1');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'Product not found']); exit; }
    $is_b2b = !empty($_SESSION['logged_in']) && !empty($_SESSION['trade_approved']) && $_SESSION['account_type'] === 'B2B';
    $product = array_merge($product, getProductFlags($product, $is_b2b));
    $product['display_price'] = $is_b2b ? $product['price_wholesale'] : $product['price_retail'];
    $product['price_label']   = $product['is_estimate']
        ? 'Estimated price — confirm before ordering'
        : ($is_b2b ? 'Trade Price' : 'Retail Price');
    unset($product['price_retail'], $product['price_wholesale']);
    echo json_encode(['success'=>true,'product'=>$product,'is_b2b'=>$is_b2b]);
    exit;
}

if (!empty($_GET['action']) && $_GET['action'] === 'settings') {
    $s = get_settings($db);
    $categories = $db->query(
        'SELECT category, COUNT(*) AS product_count
         FROM products WHERE is_active = 1 GROUP BY category ORDER BY product_count DESC, category ASC'
    )->fetchAll();
    echo json_encode([
        'success'                 => true,
        'delivery_fee'            => (float)$s['delivery_fee'],
        'free_delivery_threshold' => (float)$s['free_delivery_threshold'],
        'categories'              => $categories,
    ]);
    exit;
}

$category   = trim($_GET['category']   ?? '');
$search     = trim($_GET['search']     ?? '');
$make       = trim($_GET['make']       ?? '');
$vehicleType = trim($_GET['vehicle_type'] ?? '');
$model      = trim($_GET['model'] ?? '');
$engine     = trim($_GET['engine'] ?? '');

$sql    = 'SELECT * FROM products WHERE is_active = 1';
$params = [];

if (!empty($category)) {
    $sql     .= ' AND category = ?';
    $params[] = $category;
}

if (!empty($search)) {
    $sql     .= ' AND (name LIKE ? OR description LIKE ? OR sku LIKE ? OR vehicle_types LIKE ?
                  OR compatible_makes LIKE ? OR compatible_models LIKE ? OR compatible_engines LIKE ?
                  OR compatible_years LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (!empty($make)) {
    
    $sql     .= ' AND FIND_IN_SET(?, compatible_makes) > 0';
    $params[] = $make;
}

if (!empty($vehicleType)) {
    $sql .= ' AND FIND_IN_SET(?, REPLACE(vehicle_types, ", ", ",")) > 0';
    $params[] = $vehicleType;
}
if (!empty($model)) {
    $sql .= ' AND (FIND_IN_SET(?, REPLACE(compatible_models, ", ", ",")) > 0 OR compatible_models = "Universal")';
    $params[] = $model;
}
if (!empty($engine)) {
    $sql .= ' AND (FIND_IN_SET(?, REPLACE(compatible_engines, ", ", ",")) > 0 OR compatible_engines = "Universal")';
    $params[] = $engine;
}

$sql .= ' ORDER BY name ASC';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$is_b2b = !empty($_SESSION['logged_in']) && !empty($_SESSION['trade_approved']) && $_SESSION['account_type'] === 'B2B';

foreach ($products as &$p) {
    
    $p['display_price'] = $is_b2b ? $p['price_wholesale'] : $p['price_retail'];
    $p = array_merge($p, getProductFlags($p, $is_b2b));
    $p['price_label']   = $p['is_estimate']
        ? 'Estimated price — confirm before ordering'
        : ($is_b2b ? 'Trade Price' : 'Retail Price');
    
    unset($p['price_retail'], $p['price_wholesale']);
}
unset($p);

echo json_encode([
    'success'  => true,
    'count'    => count($products),
    'is_b2b'   => $is_b2b,
    'products' => $products
]);
