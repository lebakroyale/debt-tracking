<?php
require_once '../config/database.php';
if (!isLoggedIn()) {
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
$stmt = $db->prepare('SELECT * FROM debtors WHERE id = ?');
$stmt->execute([$id]);
$debtor = $stmt->fetch();

if (!$debtor) {
    http_response_code(404);
    echo json_encode(['error' => 'Peminjam tidak ditemukan']);
    exit;
}

echo json_encode($debtor);