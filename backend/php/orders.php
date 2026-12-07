<?php
require_once 'db.php';
require_once 'product_flags.php';
startCustomerSession();
header('Content-Type: application/json; charset=utf-8');
function respond(array $body, int $status = 200): void {
    http_response_code($status);
    echo json_encode($body);
    exit;
}
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'track') {
    $ref = trim($_GET['ref'] ?? '');
    if (!$ref || strlen($ref) > 30 || !preg_match('/^[A-Z0-9\-]+$/i', $ref)) {
        respond(['success'=>false,'message'=>'Invalid order reference format.'], 400);
    }
    $dbPub = getDB();
    $stmt  = $dbPub->prepare(
        'SELECT order_ref, status, payment_status, payment_method, delivery_type,
                tracking_code, created_at, updated_at
         FROM orders WHERE order_ref = ? LIMIT 1'
    );
    $stmt->execute([$ref]);
    $order = $stmt->fetch();
    if (!$order) {
        respond(['success'=>false,'message'=>'Order not found. Please check the reference and try again.'], 404);
    }
    $hist = $dbPub->prepare(
        'SELECT status, note, created_at FROM order_status_history WHERE order_id =
         (SELECT order_id FROM orders WHERE order_ref = ? LIMIT 1) ORDER BY created_at ASC'
    );
    $hist->execute([$ref]);
    $order['history'] = $hist->fetchAll();
    respond(['success'=>true,'order'=>$order]);
}

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
    respond(['success' => false, 'message' => 'Sign in to place and track orders.', 'redirect' => '/frontend/login.html'], 401);
}
$db = getDB();
$userId = (int)$_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'list') {
    $stmt = $db->prepare(
        'SELECT order_id, order_ref, total, status, payment_method, payment_status,
                tracking_code, created_at, updated_at
         FROM orders WHERE user_id = ? ORDER BY created_at DESC'
    );
    $stmt->execute([$userId]);
    respond(['success' => true, 'orders' => $stmt->fetchAll()]);
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $stmt = $db->prepare('SELECT * FROM orders WHERE order_id = ? AND user_id = ?');
    $stmt->execute([$id ?: 0, $userId]);
    $order = $stmt->fetch();
    if (!$order) {
        respond(['success' => false, 'message' => 'Order not found.'], 404);
    }
    $items = $db->prepare(
        'SELECT sku, product_name, unit_price, qty, line_total FROM order_items WHERE order_id = ?'
    );
    $items->execute([$order['order_id']]);
    $order['items'] = $items->fetchAll();
    $history = $db->prepare(
        'SELECT status, note, created_at FROM order_status_history WHERE order_id = ? ORDER BY created_at'
    );
    $history->execute([$order['order_id']]);
    $order['history'] = $history->fetchAll();
    respond(['success' => true, 'order' => $order]);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
    $items = json_decode($_POST['items'] ?? '', true);
    $deliveryType = $_POST['delivery_type'] ?? '';
    $paymentMethod = $_POST['payment_method'] ?? '';
    $name = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['customer_email'] ?? '');
    $phone = trim($_POST['customer_phone'] ?? '');
    
    $settings = get_settings($db);
    $settingDeliveryFee          = max(0, (float)$settings['delivery_fee']);
    $settingFreeDeliveryThreshold = max(0, (float)$settings['free_delivery_threshold']);
    $paymentMethodsEnabled = json_decode($settings['payment_methods_enabled'] ?? '[]', true);
    if (!is_array($paymentMethodsEnabled)) {
        $paymentMethodsEnabled = ['mpesa', 'bank_transfer', 'cash_on_delivery'];
    }
    if (!is_array($items) || !$items || count($items) > 50) {
        respond(['success' => false, 'message' => 'Your cart is empty or contains too many different items.'], 422);
    }
    if (!in_array($deliveryType, ['delivery', 'courier', 'pickup'], true)) {
        respond(['success' => false, 'message' => 'Choose a valid delivery method.'], 422);
    }
    if (!in_array($paymentMethod, $paymentMethodsEnabled, true)) {
        respond(['success' => false, 'message' => 'That payment method is not currently available.'], 422);
    }
    if ($name === '' || strlen($name) > 120 || strlen($email) > 150
        || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))
        || !preg_match('/^(\+254|0)[17]\d{8}$/', $phone)) {
        respond(['success' => false, 'message' => 'Enter valid name and Kenyan phone details. Email, if provided, must be valid.'], 422);
    }
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $county = trim($_POST['county'] ?? '');
    $landmark = trim($_POST['landmark'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $lat = strlen(trim($_POST['lat'] ?? '')) ? (float)trim($_POST['lat']) : null;
    $lng = strlen(trim($_POST['lng'] ?? '')) ? (float)trim($_POST['lng']) : null;
    if ($lat !== null && ($lat < -90 || $lat > 90)) $lat = null;
    if ($lng !== null && ($lng < -180 || $lng > 180)) $lng = null;
    if (in_array($deliveryType, ['delivery', 'courier'], true) && ($address === '' || $city === '' || $county === '')) {
        respond(['success' => false, 'message' => 'Address, city, and county are required for delivery.'], 422);
    }
    $quantities = [];
    foreach ($items as $item) {
        $id = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
        $qty = filter_var($item['qty'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$qty || $qty < 1 || $qty > 99) {
            respond(['success' => false, 'message' => 'One or more cart quantities are invalid.'], 422);
        }
        $quantities[$id] = ($quantities[$id] ?? 0) + $qty;
        if ($quantities[$id] > 99) {
            respond(['success' => false, 'message' => 'A cart item quantity exceeds the limit.'], 422);
        }
    }
    try {
        $db->beginTransaction();
        $ids = array_keys($quantities);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $db->prepare(
            "SELECT product_id, sku, name, description, price_retail, price_wholesale, stock_qty
             FROM products WHERE is_active = 1 AND product_id IN ($placeholders)
             ORDER BY product_id FOR UPDATE"
        );
        $stmt->execute($ids);
        $products = $stmt->fetchAll();
        if (count($products) !== count($ids)) {
            throw new DomainException('One or more selected parts are no longer available.');
        }
        $isB2B = ($_SESSION['account_type'] ?? 'B2C') === 'B2B' && !empty($_SESSION['trade_approved']);
        $subtotal = 0.0;
        $lines = [];
        foreach ($products as $product) {
            $id = (int)$product['product_id'];
            $qty = $quantities[$id];
            $flags = getProductFlags($product, $isB2B);
            if ($flags['is_estimate'] || $flags['stock_is_estimate']) {
                throw new DomainException($product['name'] . ' has price or availability that must be confirmed before ordering. Please contact the store.');
            }
            if ((int)$product['stock_qty'] < $qty) {
                throw new DomainException($product['name'] . ' does not have enough stock. Please update your cart.');
            }
            $price = (float)($isB2B ? $product['price_wholesale'] : $product['price_retail']);
            $lineTotal = round($price * $qty, 2);
            $subtotal += $lineTotal;
            $lines[] = ['product' => $product, 'qty' => $qty, 'price' => $price, 'total' => $lineTotal];
        }
        $subtotal = round($subtotal, 2);
        $deliveryFee = $deliveryType === 'pickup' || $subtotal >= $settingFreeDeliveryThreshold ? 0 : $settingDeliveryFee;
        $total = round($subtotal + $deliveryFee, 2);
        $reference = 'SPK-' . strtoupper(bin2hex(random_bytes(5)));
        $paymentRef = trim($_POST['payment_ref'] ?? '');
        if (strlen($paymentRef) > 100) {
            throw new DomainException('Payment reference is too long.');
        }
        
        $discount = 0.0;
        $promoCodeId = null;
        $promoCodeRaw = trim($_POST['promo_code'] ?? '');
        if ($promoCodeRaw !== '') {
            $pStmt = $db->prepare('SELECT * FROM promo_codes WHERE UPPER(code) = UPPER(?) LIMIT 1');
            $pStmt->execute([$promoCodeRaw]);
            $promo = $pStmt->fetch();
            if (!$promo) {
                throw new DomainException('Invalid promo code.');
            }
            if (!$promo['is_active']) {
                throw new DomainException('This promo code is no longer active.');
            }
            if ($promo['expiry_date'] !== null) {
                $today = $db->query('SELECT CURDATE()')->fetchColumn();
                if ($promo['expiry_date'] < $today) {
                    throw new DomainException('This promo code has expired.');
                }
            }
            if ($subtotal < (float)$promo['min_order_amount']) {
                $min = number_format((float)$promo['min_order_amount'], 2);
                throw new DomainException("A minimum order of KES $min is required for this promo code.");
            }
            if ((int)$promo['usage_limit'] > 0 && (int)$promo['times_used'] >= (int)$promo['usage_limit']) {
                throw new DomainException('This promo code has reached its usage limit.');
            }
            
            if ($promo['type'] === 'percent') {
                $discount = round($subtotal * (float)$promo['value'] / 100, 2);
            } else {
                $discount = min((float)$promo['value'], $subtotal);
            }
            $promoCodeId = (int)$promo['code_id'];
            $total = round(max(0, $subtotal + $deliveryFee - $discount), 2);
        }
        $insertOrder = $db->prepare(
            'INSERT INTO orders
             (order_ref,user_id,customer_name,customer_email,customer_phone,delivery_type,address,city,county,
              lat,lng,landmark,notes,payment_method,payment_status,payment_ref,subtotal,delivery_fee,discount,total,status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $isPhysicalDelivery = in_array($deliveryType, ['delivery', 'courier'], true);
        $insertOrder->execute([
            $reference, $userId, $name, $email, $phone, $deliveryType,
            $isPhysicalDelivery ? $address : null,
            $isPhysicalDelivery ? $city : null,
            $isPhysicalDelivery ? $county : null,
            $lat, $lng,
            $landmark ?: null, $notes ?: null, $paymentMethod, 'pending', $paymentRef ?: null,
            $subtotal, $deliveryFee, $discount, $total, 'pending',
        ]);
        $orderId = (int)$db->lastInsertId();
        $insertLine = $db->prepare(
            'INSERT INTO order_items (order_id,product_id,sku,product_name,unit_price,qty,line_total)
             VALUES (?,?,?,?,?,?,?)'
        );
        $decrement = $db->prepare(
            'UPDATE products SET stock_qty = stock_qty - ? WHERE product_id = ? AND stock_qty >= ?'
        );
        $movement = $db->prepare(
            'INSERT INTO stock_movements (product_id,order_id,changed_by,quantity_change,reason) VALUES (?,?,?,?,"order placed")'
        );
        foreach ($lines as $line) {
            $product = $line['product'];
            $id = (int)$product['product_id'];
            $qty = $line['qty'];
            $insertLine->execute([$orderId, $id, $product['sku'], $product['name'], $line['price'], $qty, $line['total']]);
            $decrement->execute([$qty, $id, $qty]);
            if ($decrement->rowCount() !== 1) {
                throw new DomainException('Stock changed while placing your order. Please try again.');
            }
            $movement->execute([$id, $orderId, $userId, -$qty]);
        }
        $db->prepare(
            'INSERT INTO order_status_history (order_id,status,note,changed_by) VALUES (?,"pending","Order placed by customer",?)'
        )->execute([$orderId, $userId]);
        
        if ($promoCodeId !== null) {
            $db->prepare('UPDATE promo_codes SET times_used = times_used + 1 WHERE code_id = ?')
               ->execute([$promoCodeId]);
        }
        $db->commit();
        respond([
            'success' => true,
            'message' => 'Your order has been placed. Payment is pending verification.',
            'order' => ['order_id' => $orderId, 'order_ref' => $reference, 'total' => $total, 'payment_status' => 'pending'],
        ], 201);
    } catch (DomainException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        respond(['success' => false, 'message' => $e->getMessage()], 409);
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Order creation failed: ' . $e->getMessage());
        respond(['success' => false, 'message' => 'We could not place your order. Please try again.'], 500);
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'cancel') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    try {
        $db->beginTransaction();
        $stmt = $db->prepare('SELECT order_id,status,payment_status FROM orders WHERE order_id=? AND user_id=? FOR UPDATE');
        $stmt->execute([$id ?: 0, $userId]);
        $order = $stmt->fetch();
        if (!$order || $order['status'] !== 'pending' || $order['payment_status'] === 'paid') {
            throw new DomainException('Only unpaid, pending orders can be cancelled online.');
        }
        $lines = $db->prepare('SELECT product_id,qty FROM order_items WHERE order_id=? AND product_id IS NOT NULL');
        $lines->execute([$order['order_id']]);
        $restore = $db->prepare('UPDATE products SET stock_qty=stock_qty+? WHERE product_id=?');
        $movement = $db->prepare(
            'INSERT INTO stock_movements (product_id,order_id,changed_by,quantity_change,reason) VALUES (?,?,?,?,"order cancelled")'
        );
        foreach ($lines->fetchAll() as $line) {
            $restore->execute([$line['qty'], $line['product_id']]);
            $movement->execute([$line['product_id'], $order['order_id'], $userId, $line['qty']]);
        }
        $db->prepare('UPDATE orders SET status="cancelled" WHERE order_id=?')->execute([$order['order_id']]);
        $db->prepare(
            'INSERT INTO order_status_history (order_id,status,note,changed_by) VALUES (?,"cancelled","Cancelled by customer",?)'
        )->execute([$order['order_id'], $userId]);
        $db->commit();
        respond(['success' => true, 'message' => 'Order cancelled.']);
    } catch (DomainException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        respond(['success' => false, 'message' => $e->getMessage()], 409);
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Order cancellation failed: ' . $e->getMessage());
        respond(['success' => false, 'message' => 'Could not cancel this order. Please contact the store.'], 500);
    }
}
respond(['success' => false, 'message' => 'Unknown action.'], 400);
