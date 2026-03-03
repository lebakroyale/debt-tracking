<?php
require_once '../config/database.php';
if (!isAdmin()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$id = $_GET['id'] ?? 0;
if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'ID diperlukan']);
    exit;
}

$db = db();
$stmt = $db->prepare('
    SELECT p.*, d.name as debtor_name 
    FROM payments p
    JOIN debtors d ON p.debtor_id = d.id
    WHERE p.id = ?
');
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment) {
    http_response_code(404);
    echo json_encode(['error' => 'Pembayaran tidak ditemukan']);
    exit;
}

echo json_encode($payment);