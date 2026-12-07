<?php

header('Content-Type: application/json');
require_once 'db.php';
startOwnerSession();
require_once 'admin_auth.php';
admin_guard();

$db     = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

$STATUSES = ['pending','confirmed','processing','dispatched','delivered','cancelled'];

if ($action === 'list') {
    $status  = trim($_GET['status']  ?? '');
    $search  = trim($_GET['search']  ?? '');
    $page    = max(1,(int)($_GET['page'] ?? 1));
    $perPage = (int)($_GET['per_page'] ?? 20);
    $offset  = ($page-1)*$perPage;

    $where  = '1=1';
    $params = [];

    if ($status !== '') { $where .= ' AND o.status = ?'; $params[] = $status; }
    if ($search !== '') {
        $where   .= ' AND (o.order_ref LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?)';
        $like     = "%$search%";
        $params[] = $like; $params[] = $like; $params[] = $like;
    }

    $countStmt = $db->prepare("SELECT COUNT(*) FROM orders o WHERE $where");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $params[] = $perPage; $params[] = $offset;
    $stmt = $db->prepare(
        "SELECT o.order_id, o.order_ref, o.customer_name, o.customer_email, o.customer_phone,
                o.delivery_type, o.city, o.county, o.payment_method, o.payment_status,
                o.payment_ref, o.tracking_code,
                o.subtotal, o.delivery_fee, o.discount, o.total, o.status,
                o.created_at, o.updated_at,
                (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id=o.order_id) AS item_count
         FROM orders o
         WHERE $where
         ORDER BY o.created_at DESC
         LIMIT ? OFFSET ?"
    );
    $stmt->execute($params);

    echo json_encode([
        'success'     => true,
        'orders'      => $stmt->fetchAll(),
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => (int)ceil($total/$perPage),
    ]);
    exit;
}

if ($action === 'get') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare('SELECT * FROM orders WHERE order_id = ?');
    $stmt->execute([$id]);
    $order = $stmt->fetch();
    if (!$order) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'Order not found']); exit; }

    $items = $db->prepare('SELECT * FROM order_items WHERE order_id = ?');
    $items->execute([$id]);
    $order['items'] = $items->fetchAll();
    $history = $db->prepare(
        'SELECT status,note,created_at FROM order_status_history WHERE order_id=? ORDER BY created_at'
    );
    $history->execute([$id]);
    $order['history'] = $history->fetchAll();

    echo json_encode(['success'=>true,'order'=>$order]);
    exit;
}

if ($action === 'statuses') {
    echo json_encode(['success'=>true,'statuses'=>$STATUSES]);
    exit;
}

if ($action === 'update_status') {
    $id     = (int)($_POST['id']     ?? 0);
    $status =       $_POST['status'] ?? '';
    $trackingCode = trim($_POST['tracking_code'] ?? '');

    if (!$id || !in_array($status, $STATUSES, true) || strlen($trackingCode) > 100) {
        echo json_encode(['success'=>false,'message'=>'Valid order ID and status required']); exit;
    }

    try {
        $db->beginTransaction();
        $stmt = $db->prepare('SELECT status,payment_status,payment_method,delivery_type,tracking_code FROM orders WHERE order_id=? FOR UPDATE');
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        if (!$order) {
            throw new DomainException('Order not found.');
        }
        $allowedTransitions = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['processing', 'cancelled'],
            'processing' => ['dispatched', 'cancelled'],
            'dispatched' => ['delivered'],
            'delivered' => [],
            'cancelled' => [],
        ];
        if ($status !== $order['status'] && !in_array($status, $allowedTransitions[$order['status']] ?? [], true)) {
            throw new DomainException('That order status transition is not allowed.');
        }
        if ($status === 'cancelled' && $order['payment_status'] === 'paid') {
            throw new DomainException('Mark the payment refunded before cancelling a paid order.');
        }
        if (in_array($status, ['processing', 'dispatched', 'delivered'], true)
            && $order['payment_method'] !== 'cash_on_delivery' && $order['payment_status'] !== 'paid') {
            throw new DomainException('Verify and mark the payment as paid before processing this prepaid order.');
        }
        if ($status === 'delivered' && $order['payment_status'] !== 'paid') {
            throw new DomainException('Mark payment as paid before completing delivery.');
        }

        $db->prepare('UPDATE orders SET status=?,tracking_code=? WHERE order_id=?')
            ->execute([$status, $trackingCode !== '' ? $trackingCode : $order['tracking_code'], $id]);

        if ($status === 'cancelled' && $order['status'] !== 'cancelled') {
            $lines = $db->prepare('SELECT product_id,qty FROM order_items WHERE order_id=? AND product_id IS NOT NULL');
            $lines->execute([$id]);
            $restore = $db->prepare('UPDATE products SET stock_qty=stock_qty+? WHERE product_id=?');
            $movement = $db->prepare(
                'INSERT INTO stock_movements (product_id,order_id,changed_by,quantity_change,reason) VALUES (?,?,?,?,"order cancelled")'
            );
            foreach ($lines->fetchAll() as $line) {
                $restore->execute([$line['qty'], $line['product_id']]);
                $movement->execute([$line['product_id'], $id, $_SESSION['admin_id'], $line['qty']]);
            }
        }

        if ($status !== $order['status']) {
            $db->prepare(
                'INSERT INTO order_status_history (order_id,status,note,changed_by) VALUES (?,?,?,?)'
            )->execute([$id, $status, 'Updated by owner', $_SESSION['admin_id']]);
        }
        $db->commit();
        audit_log($db, 'order_status_change', 'order', (string)$id,
            ['status' => $order['status']],
            ['status' => $status]
        );
    } catch (DomainException $e) {
        if ($db->inTransaction()) $db->rollBack();
        http_response_code(409);
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
        exit;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('Order status update failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Could not update order status.']);
        exit;
    }

    echo json_encode(['success'=>true,'message'=>"Order status updated to '$status'."]);
    exit;
}

if ($action === 'set_payment') {
    $id = (int)($_POST['id'] ?? 0);
    $paymentStatus = $_POST['payment_status'] ?? '';
    $paymentRef = trim($_POST['payment_ref'] ?? '');
    $paymentStatuses = ['pending', 'paid', 'failed', 'refunded'];
    if (!$id || !in_array($paymentStatus, $paymentStatuses, true) || strlen($paymentRef) > 100) {
        http_response_code(422);
        echo json_encode(['success'=>false,'message'=>'Valid order and payment details are required.']);
        exit;
    }
    try {
        $db->beginTransaction();
        $current = $db->prepare('SELECT payment_status,status FROM orders WHERE order_id=? FOR UPDATE');
        $current->execute([$id]);
        $order = $current->fetch();
        if (!$order) {
            throw new DomainException('Order not found.');
        }
        $paymentTransitions = [
            'pending' => ['pending', 'paid', 'failed'],
            'failed' => ['failed', 'pending', 'paid'],
            'paid' => ['paid', 'refunded'],
            'refunded' => ['refunded'],
        ];
        if (!in_array($paymentStatus, $paymentTransitions[$order['payment_status']] ?? [], true)) {
            throw new DomainException('That payment status transition is not allowed.');
        }
        if ($order['status'] === 'cancelled' && $paymentStatus === 'paid') {
            throw new DomainException('Cancelled orders cannot be marked paid.');
        }
        $db->prepare('UPDATE orders SET payment_status=?,payment_ref=? WHERE order_id=?')
            ->execute([$paymentStatus, $paymentRef !== '' ? $paymentRef : null, $id]);
        $db->commit();
        audit_log($db, 'payment_status_update', 'order', (string)$id,
            ['payment_status' => $order['payment_status']],
            ['payment_status' => $paymentStatus, 'payment_ref' => $paymentRef]
        );
    } catch (DomainException $e) {
        if ($db->inTransaction()) $db->rollBack();
        http_response_code($e->getMessage() === 'Order not found.' ? 404 : 409);
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
        exit;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('Payment status update failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Could not update payment status.']);
        exit;
    }
    echo json_encode(['success'=>true,'message'=>'Payment status updated.']);
    exit;
}

if ($action === 'delete') {
    http_response_code(405);
    echo json_encode(['success'=>false,'message'=>'Orders cannot be deleted. Cancel the order to preserve its history.']);
    exit;
}

http_response_code(400);
echo json_encode(['success'=>false,'message'=>'Unknown action.']);
