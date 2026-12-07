<?php

header('Content-Type: application/json');
require_once 'db.php';
startOwnerSession();
require_once 'admin_auth.php';
admin_guard();

$db     = getDB();
$action = $_GET['action'] ?? 'stats';

if ($action === 'stats') {
    
    $totalUsers    = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
    $b2bUsers      = (int)$db->query("SELECT COUNT(*) FROM users WHERE account_type='B2B' AND is_trade_approved=1 AND role='customer'")->fetchColumn();
    $newUsersToday = (int)$db->query("SELECT COUNT(*) FROM users WHERE DATE(created_at)=CURDATE()")->fetchColumn();

    
    $totalProducts = (int)$db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();
    $lowStockCount = (int)$db->query("SELECT COUNT(*) FROM products WHERE is_active=1 AND stock_qty<=20")->fetchColumn();
    $outOfStock    = (int)$db->query("SELECT COUNT(*) FROM products WHERE is_active=1 AND stock_qty=0")->fetchColumn();

    
    $totalOrders   = (int)$db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $pendingOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
    $todayOrders   = (int)$db->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn();

    
    $totalRevenue  = (float)$db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid'")->fetchColumn();
    $todayRevenue  = (float)$db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE DATE(created_at)=CURDATE() AND payment_status='paid'")->fetchColumn();
    $monthRevenue  = (float)$db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE()) AND payment_status='paid'")->fetchColumn();

    echo json_encode([
        'success' => true,
        'stats'   => [
            'users' => [
                'total'    => $totalUsers,
                'b2b'      => $b2bUsers,
                'new_today'=> $newUsersToday,
            ],
            'products' => [
                'total'     => $totalProducts,
                'low_stock' => $lowStockCount,
                'out_of_stock' => $outOfStock,
            ],
            'orders' => [
                'total'   => $totalOrders,
                'pending' => $pendingOrders,
                'today'   => $todayOrders,
            ],
            'revenue' => [
                'total'   => $totalRevenue,
                'today'   => $todayRevenue,
                'month'   => $monthRevenue,
            ],
        ]
    ]);
    exit;
}

if ($action === 'recent_orders') {
    $limit = min(50,(int)($_GET['limit'] ?? 8));
    $stmt  = $db->prepare(
        'SELECT order_id,order_ref,customer_name,customer_phone,total,status,created_at
         FROM orders ORDER BY created_at DESC LIMIT ?'
    );
    $stmt->execute([$limit]);
    echo json_encode(['success'=>true,'orders'=>$stmt->fetchAll()]);
    exit;
}

if ($action === 'low_stock') {
    $threshold = max(1,(int)($_GET['threshold'] ?? 20));
    $stmt = $db->prepare(
        'SELECT product_id,sku,name,category,stock_qty FROM products
         WHERE is_active=1 AND stock_qty <= ? ORDER BY stock_qty ASC LIMIT 10'
    );
    $stmt->execute([$threshold]);
    echo json_encode(['success'=>true,'products'=>$stmt->fetchAll(),'threshold'=>$threshold]);
    exit;
}

if ($action === 'sales_chart') {
    $days = min(90, max(7, (int)($_GET['days'] ?? 30)));
    $stmt = $db->prepare(
        "SELECT DATE(created_at) AS date, COUNT(*) AS orders,
                COALESCE(SUM(CASE WHEN payment_status='paid' THEN total ELSE 0 END),0) AS revenue
         FROM orders
         WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
           AND status NOT IN ('cancelled')
         GROUP BY DATE(created_at)
         ORDER BY date ASC"
    );
    $stmt->execute([$days]);
    echo json_encode(['success'=>true,'chart'=>$stmt->fetchAll(),'days'=>$days]);
    exit;
}

if ($action === 'top_products') {
    $limit = min(20,(int)($_GET['limit'] ?? 5));
    $stmt  = $db->prepare(
        'SELECT p.product_id,p.name,p.category,p.stock_qty,
                COUNT(oi.item_id) AS times_ordered,
                COALESCE(SUM(oi.qty),0) AS units_sold
         FROM products p
         LEFT JOIN order_items oi ON oi.product_id = p.product_id
         GROUP BY p.product_id
         ORDER BY units_sold DESC, times_ordered DESC
         LIMIT ?'
    );
    $stmt->execute([$limit]);
    echo json_encode(['success'=>true,'products'=>$stmt->fetchAll()]);
    exit;
}

http_response_code(400);
echo json_encode(['success'=>false,'message'=>'Unknown action.']);
