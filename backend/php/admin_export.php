<?php
require_once 'db.php';
startOwnerSession();
require_once 'admin_auth.php';
admin_guard();

$db     = getDB();
$status = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');

$where  = '1=1';
$params = [];

if ($status !== '') { $where .= ' AND o.status = ?'; $params[] = $status; }
if ($search !== '') {
    $where   .= ' AND (o.order_ref LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?)';
    $like     = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like;
}

$stmt = $db->prepare(
    "SELECT o.order_ref, o.customer_name, o.customer_email, o.customer_phone,
            o.delivery_type, o.city, o.county, o.payment_method, o.payment_status,
            o.payment_ref, o.subtotal, o.delivery_fee, o.discount, o.total,
            o.status, o.tracking_code, o.created_at, o.updated_at
     FROM orders o WHERE $where ORDER BY o.created_at DESC"
);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$filename = 'orders-' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fputcsv($out, [
    'Order Ref', 'Customer Name', 'Email', 'Phone',
    'Delivery Type', 'City', 'County', 'Payment Method', 'Payment Status',
    'Payment Ref', 'Subtotal', 'Delivery Fee', 'Discount', 'Total',
    'Status', 'Tracking Code', 'Created At', 'Updated At'
]);
foreach ($orders as $o) {
    fputcsv($out, [
        $o['order_ref'], $o['customer_name'], $o['customer_email'], $o['customer_phone'],
        $o['delivery_type'], $o['city'] ?? '', $o['county'] ?? '',
        $o['payment_method'], $o['payment_status'], $o['payment_ref'] ?? '',
        $o['subtotal'], $o['delivery_fee'], $o['discount'], $o['total'],
        $o['status'], $o['tracking_code'] ?? '', $o['created_at'], $o['updated_at'],
    ]);
}
fclose($out);
exit;
