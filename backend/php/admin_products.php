<?php

header('Content-Type: application/json');
require_once 'db.php';
startOwnerSession();
require_once 'admin_auth.php';
admin_guard();

$db     = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'list') {
    $search   = trim($_GET['search']   ?? '');
    $category = trim($_GET['category'] ?? '');
    $active   = $_GET['active'] ?? 'all'; 
    $page     = max(1,(int)($_GET['page'] ?? 1));
    $perPage  = (int)($_GET['per_page'] ?? 25);
    $offset   = ($page-1)*$perPage;

    $where  = '1=1';
    $params = [];

    if ($search !== '') {
        $where   .= ' AND (name LIKE ? OR sku LIKE ? OR description LIKE ?)';
        $like     = "%$search%";
        $params[] = $like; $params[] = $like; $params[] = $like;
    }
    if ($category !== '') { $where .= ' AND category = ?'; $params[] = $category; }
    if ($active !== 'all') { $where .= ' AND is_active = ?'; $params[] = (int)$active; }

    $countStmt = $db->prepare("SELECT COUNT(*) FROM products WHERE $where");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $params[] = $perPage; $params[] = $offset;
    $stmt = $db->prepare(
        "SELECT product_id,sku,name,category,vehicle_types,compatible_makes,compatible_models,
                compatible_engines,compatible_years,price_retail,price_wholesale,
                stock_qty,is_active,image_url,created_at
         FROM products WHERE $where ORDER BY category,name LIMIT ? OFFSET ?"
    );
    $stmt->execute($params);

    echo json_encode([
        'success'     => true,
        'products'    => $stmt->fetchAll(),
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => (int)ceil($total/$perPage),
    ]);
    exit;
}

if ($action === 'get') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare('SELECT * FROM products WHERE product_id = ?');
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if (!$p) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'Not found']); exit; }
    echo json_encode(['success'=>true,'product'=>$p]);
    exit;
}

if ($action === 'categories') {
    $stmt = $db->query('SELECT DISTINCT category FROM products ORDER BY category');
    echo json_encode(['success'=>true,'categories'=>$stmt->fetchAll(PDO::FETCH_COLUMN)]);
    exit;
}

if ($action === 'low_stock') {
    $threshold = max(1,(int)($_GET['threshold'] ?? 20));
    $stmt = $db->prepare(
        'SELECT product_id,sku,name,category,stock_qty FROM products
         WHERE is_active=1 AND stock_qty <= ? ORDER BY stock_qty ASC'
    );
    $stmt->execute([$threshold]);
    echo json_encode(['success'=>true,'products'=>$stmt->fetchAll(),'threshold'=>$threshold]);
    exit;
}

if ($action === 'create') {
    $required = ['sku','name','description','category','price_retail','price_wholesale'];
    foreach ($required as $f) {
        if (empty($_POST[$f])) {
            http_response_code(422);
            echo json_encode(['success'=>false,'message'=>"Field '$f' is required"]); exit;
        }
    }
    if (!is_numeric($_POST['price_retail']) || !is_numeric($_POST['price_wholesale'])
        || (float)$_POST['price_retail'] < 0 || (float)$_POST['price_wholesale'] < 0
        || !ctype_digit((string)($_POST['stock_qty'] ?? '0'))) {
        http_response_code(422);
        echo json_encode(['success'=>false,'message'=>'Prices and stock quantity must be valid non-negative numbers.']);
        exit;
    }

    
    $dup = $db->prepare('SELECT product_id FROM products WHERE sku = ?');
    $dup->execute([trim($_POST['sku'])]);
    if ($dup->fetch()) { echo json_encode(['success'=>false,'message'=>'SKU already exists']); exit; }

    $ins = $db->prepare(
        'INSERT INTO products
         (sku,name,description,category,vehicle_types,compatible_makes,compatible_models,compatible_engines,compatible_years,
          price_retail,price_wholesale,stock_qty,image_url,is_active)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,1)'
    );
    try {
        $db->beginTransaction();
        $stockQty = (int)($_POST['stock_qty'] ?? 0);
        $ins->execute([
            trim($_POST['sku']),
            trim($_POST['name']),
            trim($_POST['description']),
            trim($_POST['category']),
            trim($_POST['vehicle_types'] ?? ''),
            trim($_POST['compatible_makes']  ?? ''),
            trim($_POST['compatible_models'] ?? ''),
            trim($_POST['compatible_engines'] ?? ''),
            trim($_POST['compatible_years'] ?? ''),
            (float)$_POST['price_retail'],
            (float)$_POST['price_wholesale'],
            $stockQty,
            trim($_POST['image_url'] ?? 'frontend/images/placeholder.svg'),
        ]);
        $productId = (int)$db->lastInsertId();
        if ($stockQty > 0) {
            $db->prepare(
                'INSERT INTO stock_movements (product_id,changed_by,quantity_change,reason) VALUES (?,?,?,?)'
            )->execute([$productId, $_SESSION['admin_id'], $stockQty, 'initial stock']);
        }
        $db->commit();
        audit_log($db, 'product_create', 'product', (string)$productId,
            null,
            ['sku' => trim($_POST['sku']), 'name' => trim($_POST['name'])]
        );
        echo json_encode(['success'=>true,'message'=>'Product created.','product_id'=>$productId]);
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('Product creation failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Could not create product. Check that the SKU is unique and the details are valid.']);
    }
    exit;
}

if ($action === 'update') {
    $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'message'=>'ID required']); exit; }

    $allowed = ['name','description','category','vehicle_types','compatible_makes','compatible_models',
                'compatible_engines','compatible_years','price_retail','price_wholesale',
                'image_url','is_active'];
    $fields  = []; $params = [];

    foreach ($allowed as $f) {
        if (array_key_exists($f, $_POST)) {
            if (in_array($f, ['price_retail', 'price_wholesale'], true)
                && (!is_numeric($_POST[$f]) || (float)$_POST[$f] < 0)) {
                http_response_code(422);
                echo json_encode(['success'=>false,'message'=>'Prices must be valid non-negative numbers.']);
                exit;
            }
            $fields[]   = "$f = ?";
            $params[]   = $_POST[$f];
        }
    }
    if (!$fields) { echo json_encode(['success'=>false,'message'=>'Nothing to update']); exit; }

    $params[] = $id;
    $db->prepare('UPDATE products SET '.implode(',',$fields).' WHERE product_id = ?')->execute($params);
    audit_log($db, 'product_update', 'product', (string)$id, null, ['updated_fields' => array_map(fn($f) => explode(' =', $f)[0], $fields)]);
    echo json_encode(['success'=>true,'message'=>'Product updated.']);
    exit;
}

if ($action === 'update_stock') {
    $id  = (int)($_POST['id'] ?? 0);
    $qty = (int)($_POST['stock_qty'] ?? 0);
    $adj = $_POST['adjustment'] ?? 'set'; 

    if (!$id || $qty < 0 || !in_array($adj, ['set', 'add', 'subtract'], true)) {
        http_response_code(422);
        echo json_encode(['success'=>false,'message'=>'Product, non-negative quantity, and valid adjustment are required.']);
        exit;
    }

    $db->beginTransaction();
    try {
        $stmt = $db->prepare('SELECT stock_qty FROM products WHERE product_id=? FOR UPDATE');
        $stmt->execute([$id]);
        $old = $stmt->fetchColumn();
        if ($old === false) {
            throw new DomainException('Product not found.');
        }
        if ($adj === 'add') {
            $new = (int)$old + $qty;
        } elseif ($adj === 'subtract') {
            if ($qty > (int)$old) {
                throw new DomainException('Cannot remove more stock than is available.');
            }
            $new = (int)$old - $qty;
        } else {
            $new = $qty;
        }
        $db->prepare('UPDATE products SET stock_qty=? WHERE product_id=?')->execute([$new, $id]);
        $change = $new - (int)$old;
        if ($change !== 0) {
            $db->prepare(
                'INSERT INTO stock_movements (product_id,changed_by,quantity_change,reason) VALUES (?,?,?,"manual stock adjustment")'
            )->execute([$id, $_SESSION['admin_id'], $change]);
        }
        $db->commit();
        audit_log($db, 'product_stock_change', 'product_stock', (string)$id,
            ['qty' => (int)$old],
            ['qty' => $new, 'adjustment' => $adj]
        );
        echo json_encode(['success'=>true,'message'=>"Stock updated to $new units.",'stock_qty'=>$new]);
    } catch (DomainException $e) {
        if ($db->inTransaction()) $db->rollBack();
        http_response_code(422);
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('Stock update failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Could not update stock.']);
    }
    exit;
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'message'=>'ID required']); exit; }
    $db->prepare('UPDATE products SET is_active = 0 WHERE product_id = ?')->execute([$id]);
    audit_log($db, 'product_delete', 'product', (string)$id, null, ['is_active' => 0]);
    echo json_encode(['success'=>true,'message'=>'Product deactivated.']);
    exit;
}

if ($action === 'restore') {
    $id = (int)($_POST['id'] ?? 0);
    $db->prepare('UPDATE products SET is_active = 1 WHERE product_id = ?')->execute([$id]);
    audit_log($db, 'product_restore', 'product', (string)$id, null, ['is_active' => 1]);
    echo json_encode(['success'=>true,'message'=>'Product restored.']);
    exit;
}

http_response_code(400);
echo json_encode(['success'=>false,'message'=>'Unknown action.']);
