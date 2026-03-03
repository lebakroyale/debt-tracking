<?php
require_once 'includes/header.php';
if (!isAdmin()) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Akses ditolak!'];
    redirect('index.php');
}

$db = db();

// Filter periode
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? 'all';
$filter_status = $_GET['status'] ?? 'all';

// Query ringkasan eksekutif
$total_lent = $db->query('SELECT SUM(total_debt) FROM debtors')->fetchColumn();
$total_paid = $db->query('SELECT SUM(amount) FROM payments')->fetchColumn();
$remaining = $db->query('SELECT SUM(remaining_debt) FROM debtors')->fetchColumn();
$collection_rate = $total_lent > 0 ? round(($total_paid / $total_lent) * 100, 2) : 0;

// Data insight
$growth = $db->query('
    SELECT 
        (SELECT COALESCE(SUM(amount),0) FROM loans WHERE YEAR(loan_date) = YEAR(CURDATE())) as loan_this_year,
        (SELECT COALESCE(SUM(amount),0) FROM loans WHERE YEAR(loan_date) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 YEAR))) as loan_last_year
')->fetch();
$loan_growth = $growth['loan_last_year'] > 0 ? round((($growth['loan_this_year'] - $growth['loan_last_year']) / $growth['loan_last_year']) * 100, 2) : 0;

$overdue_count = $db->query('SELECT COUNT(*) FROM debtors WHERE status = "overdue"')->fetchColumn();
$overdue_ratio = $total_lent > 0 ? round(($db->query('SELECT COALESCE(SUM(remaining_debt),0) FROM debtors WHERE status = "overdue"')->fetchColumn() / $total_lent) * 100, 2) : 0;

// Top performer (peminjam dengan pembayaran terbanyak)
$top_performer = $db->query('
    SELECT d.name, SUM(p.amount) as total_paid
    FROM payments p
    JOIN debtors d ON p.debtor_id = d.id
    GROUP BY p.debtor_id
    ORDER BY total_paid DESC
    LIMIT 1
')->fetch();

// Tabel analisis peminjam per kategori
$debtor_categories = [
    'lunas' => $db->query('SELECT COUNT(*) FROM debtors WHERE status = "paid"')->fetchColumn(),
    'aktif' => $db->query('SELECT COUNT(*) FROM debtors WHERE status = "active"')->fetchColumn(),
    'overdue' => $overdue_count
];

// Tabel analisis pembayaran (bulanan)
if ($month === 'all') {
    $payments_analysis = $db->prepare('
        SELECT 
            DATE_FORMAT(payment_date, "%M %Y") as periode,
            COUNT(*) as jumlah_transaksi,
            SUM(amount) as total_bayar
        FROM payments
        WHERE YEAR(payment_date) = ?
        GROUP BY YEAR(payment_date), MONTH(payment_date)
        ORDER BY payment_date DESC
    ');
    $payments_analysis->execute([$year]);
} else {
    $payments_analysis = $db->prepare('
        SELECT 
            DATE_FORMAT(payment_date, "%d %M %Y") as periode,
            COUNT(*) as jumlah_transaksi,
            SUM(amount) as total_bayar
        FROM payments
        WHERE YEAR(payment_date) = ? AND MONTH(payment_date) = ?
        GROUP BY payment_date
        ORDER BY payment_date DESC
    ');
    $payments_analysis->execute([$year, $month]);
}
$payments_analysis = $payments_analysis->fetchAll();

// Data untuk grafik distribusi hutang per kategori (misal berdasarkan rentang)
$ranges = [
    '< 1 Juta' => $db->query('SELECT COUNT(*) FROM debtors WHERE total_debt < 1000000')->fetchColumn(),
    '1-5 Juta' => $db->query('SELECT COUNT(*) FROM debtors WHERE total_debt BETWEEN 1000000 AND 5000000')->fetchColumn(),
    '5-10 Juta' => $db->query('SELECT COUNT(*) FROM debtors WHERE total_debt BETWEEN 5000000 AND 10000000')->fetchColumn(),
    '> 10 Juta' => $db->query('SELECT COUNT(*) FROM debtors WHERE total_debt > 10000000')->fetchColumn()
];

// Rekomendasi
$overdue_recommend = $db->query('SELECT name, remaining_debt FROM debtors WHERE status = "overdue" ORDER BY remaining_debt DESC LIMIT 3')->fetchAll();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-file-alt me-2 text-primary"></i>Laporan Analisis</h2>
    </div>
</div>

<!-- Filter -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Tahun</label>
                <select name="year" class="form-select">
                    <?php for ($y = date('Y'); $y >= date('Y')-5; $y--): ?>
                    <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Bulan</label>
                <select name="month" class="form-select">
                    <option value="all" <?= $month == 'all' ? 'selected' : '' ?>>Semua Bulan</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $month == $m ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
                <a href="reports.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Ringkasan Eksekutif -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm bg-primary text-white">
            <div class="card-body">
                <h6>Total Dipinjam</h6>
                <h4>Rp <?= number_format($total_lent, 0, ',', '.') ?></h4>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm bg-success text-white">
            <div class="card-body">
                <h6>Total Dibayar</h6>
                <h4>Rp <?= number_format($total_paid, 0, ',', '.') ?></h4>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm bg-warning text-white">
            <div class="card-body">
                <h6>Sisa Hutang</h6>
                <h4>Rp <?= number_format($remaining, 0, ',', '.') ?></h4>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm bg-info text-white">
            <div class="card-body">
                <h6>Collection Rate</h6>
                <h4><?= $collection_rate ?>%</h4>
            </div>
        </div>
    </div>
</div>

<!-- Insight -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6>Pertumbuhan Pinjaman (YoY)</h6>
                <h3 class="<?= $loan_growth >= 0 ? 'text-success' : 'text-danger' ?>">
                    <?= $loan_growth >= 0 ? '+' : '' ?><?= $loan_growth ?>%
                </h3>
                <small>Tahun ini vs tahun lalu</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6>Rasio Keterlambatan</h6>
                <h3 class="text-danger"><?= $overdue_ratio ?>%</h3>
                <small><?= $overdue_count ?> peminjam terlambat</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6>Top Performer</h6>
                <h5><?= $top_performer ? htmlspecialchars($top_performer['name']) : '-' ?></h5>
                <small>Total bayar: Rp <?= number_format($top_performer['total_paid'] ?? 0, 0, ',', '.') ?></small>
            </div>
        </div>
    </div>
</div>

<!-- Grafik Distribusi Hutang -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">Distribusi Status Peminjam</div>
            <div class="card-body">
                <canvas id="statusPie" style="height: 250px;"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">Distribusi Jumlah Hutang</div>
            <div class="card-body">
                <canvas id="rangeBar" style="height: 250px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Analisis Pembayaran -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap">
        <h5 class="mb-0">Analisis Pembayaran Periode <?= $month == 'all' ? 'Tahun '.$year : date('F Y', mktime(0,0,0,$month,1,$year)) ?></h5>
        <div>
            <button class="btn btn-sm btn-outline-primary" onclick="exportToPDF()"><i class="fas fa-file-pdf"></i> PDF</button>
            <button class="btn btn-sm btn-outline-success" onclick="exportToCSV()"><i class="fas fa-file-csv"></i> CSV</button>
            <button class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>Periode</th>
                        <th>Jumlah Transaksi</th>
                        <th>Total Pembayaran</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments_analysis as $row): ?>
                    <tr>
                        <td><?= $row['periode'] ?></td>
                        <td><?= $row['jumlah_transaksi'] ?></td>
                        <td>Rp <?= number_format($row['total_bayar'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Rekomendasi -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="fas fa-lightbulb me-2 text-warning"></i>Rekomendasi</h5>
    </div>
    <div class="card-body">
        <?php if (count($overdue_recommend) > 0): ?>
        <p>Fokus pada peminjam dengan keterlambatan tertinggi:</p>
        <ul>
            <?php foreach ($overdue_recommend as $o): ?>
            <li><?= htmlspecialchars($o['name']) ?> (sisa Rp <?= number_format($o['remaining_debt'], 0, ',', '.') ?>)</li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p>Tidak ada rekomendasi khusus. Semua peminjam dalam keadaan baik.</p>
        <?php endif; ?>
    </div>
</div>

<script>
// Data untuk chart
const statusLabels = ['Lunas', 'Aktif', 'Terlambat'];
const statusData = [<?= $debtor_categories['lunas'] ?>, <?= $debtor_categories['aktif'] ?>, <?= $debtor_categories['overdue'] ?>];
const rangeLabels = <?= json_encode(array_keys($ranges)) ?>;
const rangeData = <?= json_encode(array_values($ranges)) ?>;

function exportToPDF() {
    // Implementasi sederhana, bisa menggunakan jsPDF atau window.print
    window.print();
}

function exportToCSV() {
    let csv = "Periode,Jumlah Transaksi,Total Pembayaran\n";
    <?php foreach ($payments_analysis as $row): ?>
    csv += "<?= $row['periode'] ?>,<?= $row['jumlah_transaksi'] ?>,<?= $row['total_bayar'] ?>\n";
    <?php endforeach; ?>
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'laporan_<?= $year ?>_<?= $month ?>.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}
</script>

<?php require_once 'includes/footer.php'; ?>