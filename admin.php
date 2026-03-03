<?php
require_once 'includes/header.php';

if (!isAdmin()) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Akses ditolak!'];
    redirect('index.php');
}

$db = db();

// Statistik lengkap
$total_lent = $db->query('SELECT SUM(total_debt) FROM debtors')->fetchColumn();
$total_paid = $db->query('SELECT SUM(amount) FROM payments')->fetchColumn();
$remaining = $db->query('SELECT SUM(remaining_debt) FROM debtors')->fetchColumn();
$total_debtors = $db->query('SELECT COUNT(*) FROM debtors')->fetchColumn();
$total_payments = $db->query('SELECT COUNT(*) FROM payments')->fetchColumn();

// Jatuh tempo minggu ini
$next_week = date('Y-m-d', strtotime('+7 days'));
$due_soon = $db->prepare('SELECT * FROM debtors WHERE due_date BETWEEN CURDATE() AND ? AND status != "paid" ORDER BY due_date');
$due_soon->execute([$next_week]);
$due_soon_list = $due_soon->fetchAll();

// Top 5 peminjam dengan sisa hutang terbesar
$top_debtors = $db->query('SELECT name, remaining_debt FROM debtors ORDER BY remaining_debt DESC LIMIT 5')->fetchAll();

// Aktivitas terbaru (log dari payments & loans)
$recent_activities = $db->query('
    (SELECT "payment" as type, p.created_at, CONCAT(u.full_name, " menambah pembayaran Rp ", p.amount, " untuk ", d.name) as description
     FROM payments p
     JOIN users u ON p.created_by = u.id
     JOIN debtors d ON p.debtor_id = d.id
     ORDER BY p.created_at DESC LIMIT 5)
    UNION ALL
    (SELECT "loan" as type, l.created_at, CONCAT(u.full_name, " menambah pinjaman Rp ", l.amount, " untuk ", d.name) as description
     FROM loans l
     JOIN users u ON l.created_by = u.id
     JOIN debtors d ON l.debtor_id = d.id
     ORDER BY l.created_at DESC LIMIT 5)
    ORDER BY created_at DESC LIMIT 10
')->fetchAll();

// Data grafik trend pembayaran vs pinjaman 6 bulan
$months = [];
$payment_trend = [];
$loan_trend = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $months[] = date('M Y', strtotime("-$i months"));
    $stmt = $db->prepare('SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE_FORMAT(payment_date, "%Y-%m") = ?');
    $stmt->execute([$month]);
    $payment_trend[] = $stmt->fetchColumn();
    $stmt = $db->prepare('SELECT COALESCE(SUM(amount),0) FROM loans WHERE DATE_FORMAT(loan_date, "%Y-%m") = ?');
    $stmt->execute([$month]);
    $loan_trend[] = $stmt->fetchColumn();
}

// Data status hutang untuk doughnut
$status_counts = [
    'active' => $db->query('SELECT COUNT(*) FROM debtors WHERE status = "active"')->fetchColumn(),
    'paid' => $db->query('SELECT COUNT(*) FROM debtors WHERE status = "paid"')->fetchColumn(),
    'overdue' => $db->query('SELECT COUNT(*) FROM debtors WHERE status = "overdue"')->fetchColumn()
];
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-tachometer-alt me-2 text-primary"></i>Dashboard Admin</h2>
    </div>
</div>

<!-- Statistik Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card stats-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stats-icon bg-primary bg-opacity-10 text-primary rounded-3 p-2 me-2">
                        <i class="fas fa-hand-holding-usd fa-lg"></i>
                    </div>
                    <div class="small">
                        <span class="text-muted d-block">Total Dipinjam</span>
                        <h6 class="mb-0 fw-bold">Rp <?= number_format($total_lent, 0, ',', '.') ?></h6>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card stats-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stats-icon bg-success bg-opacity-10 text-success rounded-3 p-2 me-2">
                        <i class="fas fa-check-circle fa-lg"></i>
                    </div>
                    <div class="small">
                        <span class="text-muted d-block">Telah Dibayar</span>
                        <h6 class="mb-0 fw-bold">Rp <?= number_format($total_paid, 0, ',', '.') ?></h6>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card stats-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stats-icon bg-warning bg-opacity-10 text-warning rounded-3 p-2 me-2">
                        <i class="fas fa-clock fa-lg"></i>
                    </div>
                    <div class="small">
                        <span class="text-muted d-block">Sisa Hutang</span>
                        <h6 class="mb-0 fw-bold">Rp <?= number_format($remaining, 0, ',', '.') ?></h6>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card stats-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stats-icon bg-info bg-opacity-10 text-info rounded-3 p-2 me-2">
                        <i class="fas fa-users fa-lg"></i>
                    </div>
                    <div class="small">
                        <span class="text-muted d-block">Jumlah Peminjam</span>
                        <h6 class="mb-0 fw-bold"><?= $total_debtors ?></h6>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card stats-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stats-icon bg-secondary bg-opacity-10 text-secondary rounded-3 p-2 me-2">
                        <i class="fas fa-credit-card fa-lg"></i>
                    </div>
                    <div class="small">
                        <span class="text-muted d-block">Total Transaksi</span>
                        <h6 class="mb-0 fw-bold"><?= $total_payments ?></h6>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card stats-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stats-icon bg-danger bg-opacity-10 text-danger rounded-3 p-2 me-2">
                        <i class="fas fa-exclamation-triangle fa-lg"></i>
                    </div>
                    <div class="small">
                        <span class="text-muted d-block">Jatuh Tempo</span>
                        <h6 class="mb-0 fw-bold"><?= count($due_soon_list) ?></h6>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body d-flex flex-wrap gap-2">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDebtorModal">
                    <i class="fas fa-user-plus"></i> Tambah Peminjam
                </button>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                    <i class="fas fa-money-bill"></i> Tambah Pembayaran
                </button>
                <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#addLoanModal">
                    <i class="fas fa-plus-circle"></i> Tambah Pinjaman
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Grafik -->
<div class="row g-3 mb-4">
    <div class="col-md-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold">Trend Pembayaran vs Pinjaman Baru</div>
            <div class="card-body">
                <canvas id="trendChart" style="height: 250px;"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold">Distribusi Status Hutang</div>
            <div class="card-body">
                <canvas id="statusDoughnut" style="height: 250px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Dua kolom: Jatuh tempo dan Top debtors -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold">
                <i class="fas fa-calendar-exclamation me-2 text-warning"></i>Jatuh Tempo Minggu Ini
            </div>
            <div class="list-group list-group-flush">
                <?php if (count($due_soon_list) > 0): ?>
                    <?php foreach ($due_soon_list as $d): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong><?= htmlspecialchars($d['name']) ?></strong><br>
                            <small class="text-muted">Jatuh tempo: <?= date('d/m/Y', strtotime($d['due_date'])) ?></small>
                        </div>
                        <span class="badge bg-warning">Rp <?= number_format($d['remaining_debt'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="list-group-item text-muted">Tidak ada hutang jatuh tempo minggu ini.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold">
                <i class="fas fa-arrow-up me-2 text-danger"></i>Top 5 Peminjam (Sisa Hutang)
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($top_debtors as $d): ?>
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <span><?= htmlspecialchars($d['name']) ?></span>
                    <span class="badge bg-danger">Rp <?= number_format($d['remaining_debt'], 0, ',', '.') ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Aktivitas Terbaru -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold">
        <i class="fas fa-history me-2 text-primary"></i>Aktivitas Terbaru
    </div>
    <div class="list-group list-group-flush">
        <?php foreach ($recent_activities as $act): ?>
        <div class="list-group-item">
            <small class="text-muted"><?= date('d/m/Y H:i', strtotime($act['created_at'])) ?></small>
            <p class="mb-0"><?= htmlspecialchars($act['description']) ?></p>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modal-Modal (sama seperti di index, ditambah modal untuk payment dan loan) -->
<?php include 'includes/modals.php'; ?>

<script>
// Data untuk chart admin
const months = <?= json_encode($months) ?>;
const paymentTrend = <?= json_encode($payment_trend) ?>;
const loanTrend = <?= json_encode($loan_trend) ?>;
const statusCounts = <?= json_encode(array_values($status_counts)) ?>;
</script>

<?php require_once 'includes/footer.php'; ?>