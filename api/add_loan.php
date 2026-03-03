<?php
require_once '../config/database.php';
if (!isAdmin()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$csrf_token = $_POST['csrf_token'] ?? '';
if (!verifyCSRFToken($csrf_token)) {
    http_response_code(403);
    echo json_encode(['error' => 'CSRF token invalid']);
    exit;
}

$debtor_id = $_POST['debtor_id'] ?? 0;
$amount = (float) ($_POST['amount'] ?? 0);
$loan_date = $_POST['loan_date'] ?? date('Y-m-d');
$loan_type = $_POST['loan_type'] ?? 'additional';
$notes = $_POST['notes'] ?? '';

if (!$debtor_id || $amount <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Data tidak lengkap']);
    exit;
}

$db = db();

// Insert ke tabel loans
$stmt = $db->prepare('INSERT INTO loans (debtor_id, amount, loan_date, loan_type, notes, created_by) VALUES (?, ?, ?, ?, ?, ?)');
$stmt->execute([$debtor_id, $amount, $loan_date, $loan_type, $notes, $_SESSION['user_id']]);

// Update total_debt dan remaining_debt peminjam
$stmt = $db->prepare('UPDATE debtors SET total_debt = total_debt + ?, remaining_debt = remaining_debt + ?, status = "active" WHERE id = ?');
$stmt->execute([$amount, $amount, $debtor_id]);

$_SESSION['flash'] = ['type' => 'success', 'message' => 'Pinjaman berhasil ditambahkan'];
header('Location: ../admin.php');
exit;