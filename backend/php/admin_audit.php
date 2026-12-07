<?php

header('Content-Type: application/json');
require_once 'db.php';
startOwnerSession();
require_once 'admin_auth.php';
superadmin_guard();

$db     = getDB();
$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $page       = max(1, (int)($_GET['page']    ?? 1));
    $perPage    = min(100, max(10, (int)($_GET['per_page'] ?? 50)));
    $offset     = ($page - 1) * $perPage;
    $actor      = trim($_GET['actor']         ?? '');
    $entityType = trim($_GET['entity_type']   ?? '');
    $actionFilter = trim($_GET['action_filter'] ?? '');
    $dateFrom   = trim($_GET['date_from']     ?? '');
    $dateTo     = trim($_GET['date_to']       ?? '');

    $where  = '1=1';
    $params = [];

    if ($actor !== '') {
        $where   .= ' AND actor_name LIKE ?';
        $params[] = "%$actor%";
    }
    if ($entityType !== '') {
        $where   .= ' AND entity_type = ?';
        $params[] = $entityType;
    }
    if ($actionFilter !== '') {
        $where   .= ' AND action = ?';
        $params[] = $actionFilter;
    }
    if ($dateFrom !== '') {
        $where   .= ' AND DATE(created_at) >= ?';
        $params[] = $dateFrom;
    }
    if ($dateTo !== '') {
        $where   .= ' AND DATE(created_at) <= ?';
        $params[] = $dateTo;
    }

    $countStmt = $db->prepare("SELECT COUNT(*) FROM admin_audit_log WHERE $where");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $params[] = $perPage;
    $params[] = $offset;
    $stmt = $db->prepare(
        "SELECT log_id, actor_id, actor_name, action, entity_type, entity_id,
                old_value, new_value, ip_address, created_at
         FROM admin_audit_log WHERE $where
         ORDER BY created_at DESC
         LIMIT ? OFFSET ?"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    echo json_encode([
        'success'     => true,
        'logs'        => $rows,
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => (int)ceil($total / $perPage),
    ]);
    exit;
}

if ($action === 'entity_types') {
    $rows = $db->query("SELECT DISTINCT entity_type FROM admin_audit_log ORDER BY entity_type")->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode(['success' => true, 'entity_types' => $rows]);
    exit;
}

if ($action === 'actions') {
    $rows = $db->query("SELECT DISTINCT action FROM admin_audit_log ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode(['success' => true, 'actions' => $rows]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Unknown action.']);
