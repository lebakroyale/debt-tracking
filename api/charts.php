<?php
require_once '../config/database.php';
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$db = db();
$type = $_GET['type'] ?? '';

if ($type === 'payment_trend') {
    $months = [];
    $data = [];
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $months[] = date('M Y', strtotime("-$i months"));
        $stmt = $db->prepare('SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE_FORMAT(payment_date, "%Y-%m") = ?');
        $stmt->execute([$month]);
        $data[] = $stmt->fetchColumn();
    }
    echo json_encode(['labels' => $months, 'data' => $data]);
}
elseif ($type === 'status_distribution') {
    $active = $db->query('SELECT COUNT(*) FROM debtors WHERE status = "active"')->fetchColumn();
    $paid = $db->query('SELECT COUNT(*) FROM debtors WHERE status = "paid"')->fetchColumn();
    $overdue = $db->query('SELECT COUNT(*) FROM debtors WHERE status = "overdue"')->fetchColumn();
    echo json_encode(['labels' => ['Aktif', 'Lunas', 'Terlambat'], 'data' => [$active, $paid, $overdue]]);
}
else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid type']);
}