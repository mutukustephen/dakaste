<?php
require_once 'db.php';
startOwnerSession();
require_once 'admin_auth.php';
admin_guard();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { http_response_code(400); echo 'Missing order ID.'; exit; }

$stmt = $db->prepare('SELECT * FROM orders WHERE order_id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) { http_response_code(404); echo 'Order not found.'; exit; }

$items = $db->prepare('SELECT sku, product_name, unit_price, qty, line_total FROM order_items WHERE order_id = ?');
$items->execute([$id]);
$lines = $items->fetchAll();

$settings = get_settings($db);
$storeName  = htmlspecialchars($settings['store_name']  ?? 'Dakaste Autoparts');
$storePhone = htmlspecialchars($settings['store_phone'] ?? '+254 748609729');
$storeEmail = htmlspecialchars($settings['store_email'] ?? 'info@dakasteautoparts.co.ke');

function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function kes(string $v): string { return 'KES ' . number_format((float)$v, 2); }
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Invoice <?= h($order['order_ref']) ?> — <?= $storeName ?></title>
<style>
  * { box-sizing: border-box; }
  body { max-width: 900px; margin: 0 auto; padding: 32px; font: 13px Arial, sans-serif; color: #1f2937; }
  .inv-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 2px solid #1d3557; }
  .inv-brand { font-size: 22px; font-weight: 800; color: #1d3557; }
  .inv-brand small { display: block; margin-top: 4px; font-size: 12px; font-weight: 400; color: #64748b; }
  .inv-ref { text-align: right; }
  .inv-ref h2 { font-size: 16px; font-weight: 700; }
  .inv-ref p { margin-top: 4px; font-size: 12px; color: #64748b; }
  .section { margin-bottom: 20px; }
  .section-title { margin-bottom: 8px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: #64748b; }
  .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
  th { padding: 9px 8px; background: #1d3557; color: #fff; text-align: left; }
  td { padding: 8px; border-bottom: 1px solid #e2e8f0; }
  .text-right { text-align: right; }
  .totals { max-width: 280px; margin-left: auto; }
  .totals table td { padding: 5px 8px; }
  .totals .grand { font-size: 14px; font-weight: 800; color: #1d3557; }
  .status-badge { display: inline-block; padding: 3px 10px; border-radius: 12px; background: #e2e8f0; color: #1d3557; font-size: 11px; font-weight: 700; text-transform: uppercase; }
  .footer { margin-top: 30px; padding-top: 12px; border-top: 1px solid #e2e8f0; color: #64748b; font-size: 12px; line-height: 1.6; }
  @media (max-width: 640px) {
    body { padding: 20px; }
    .inv-header { gap: 16px; }
    .grid2 { grid-template-columns: 1fr; }
  }
  @media print {
    body { max-width: none; padding: 10px; }
    .no-print { display: none !important; }
  }
</style>
</head>
<body>
<div class="inv-header">
  <div>
    <div class="inv-brand"><?= $storeName ?><small>Auto Parts — Nairobi, Kenya</small></div>
    <div style="margin-top:8px;font-size:12px;color:#555;">
      <?= $storePhone ?> &nbsp;|&nbsp; <?= $storeEmail ?>
    </div>
  </div>
  <div class="inv-ref">
    <h2>INVOICE</h2>
    <p><?= h($order['order_ref']) ?></p>
    <p style="margin-top:4px;"><?= h((new DateTime($order['created_at']))->format('d M Y, H:i')) ?></p>
    <p style="margin-top:4px;"><span class="status-badge"><?= h(strtoupper($order['status'])) ?></span></p>
  </div>
</div>

<div class="grid2">
  <div class="section">
    <div class="section-title">Bill To</div>
    <strong><?= h($order['customer_name']) ?></strong><br>
    <?= h($order['customer_phone']) ?><br>
    <?= h($order['customer_email']) ?>
  </div>
  <div class="section">
    <div class="section-title">Delivery</div>
    <?php if ($order['delivery_type'] === 'pickup'): ?>
      <strong>Store Pickup</strong><br>Mombasa Road, Industrial Area, Nairobi
    <?php else: ?>
      <strong>Home Delivery</strong><br>
      <?= h($order['address'] ?? '') ?><br>
      <?= h(($order['city'] ?? '') . ($order['county'] ? ', ' . $order['county'] : '')) ?>
    <?php endif; ?>
    <?php if ($order['tracking_code']): ?><br>Tracking: <strong><?= h($order['tracking_code']) ?></strong><?php endif; ?>
  </div>
</div>

<div class="section">
  <div class="section-title">Items Ordered</div>
  <table>
    <thead>
      <tr><th>SKU</th><th>Product</th><th class="text-right">Unit Price</th><th class="text-right">Qty</th><th class="text-right">Line Total</th></tr>
    </thead>
    <tbody>
      <?php foreach ($lines as $line): ?>
      <tr>
        <td><?= h($line['sku']) ?></td>
        <td><?= h($line['product_name']) ?></td>
        <td class="text-right"><?= kes($line['unit_price']) ?></td>
        <td class="text-right"><?= (int)$line['qty'] ?></td>
        <td class="text-right"><?= kes($line['line_total']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="totals">
  <table>
    <tr><td>Subtotal</td><td class="text-right"><?= kes($order['subtotal']) ?></td></tr>
    <tr><td>Delivery Fee</td><td class="text-right"><?= kes($order['delivery_fee']) ?></td></tr>
    <?php if ((float)$order['discount'] > 0): ?>
    <tr><td>Discount</td><td class="text-right" style="color:#16a34a;">– <?= kes($order['discount']) ?></td></tr>
    <?php endif; ?>
    <tr class="grand"><td><strong>TOTAL</strong></td><td class="text-right"><strong><?= kes($order['total']) ?></strong></td></tr>
  </table>
</div>

<div class="section" style="margin-top:20px;">
  <div class="section-title">Payment</div>
  <?= h(strtoupper(str_replace('_',' ',$order['payment_method']))) ?> —
  Status: <strong><?= h(strtoupper($order['payment_status'])) ?></strong>
  <?php if ($order['payment_ref']): ?> — Ref: <strong><?= h($order['payment_ref']) ?></strong><?php endif; ?>
</div>

<div class="footer">
  Thank you for shopping with <?= $storeName ?>. For queries call <?= $storePhone ?> or email <?= $storeEmail ?>.
  <br>This is a computer-generated invoice.
</div>

<script>window.onload = function(){ window.print(); };</script>
</body>
</html>
<?php
