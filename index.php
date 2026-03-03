<?php
require_once 'includes/header.php';

// Hanya viewer dan admin bisa lihat (admin juga bisa lihat sebagai preview)
// Tapi jika admin ingin lihat viewer, dia bisa, jadi tidak masalah

// Ambil data untuk dashboard viewer
$db = db();

// Total uang dipinjamkan
$stmt = $db->query('SELECT SUM(total_debt) as total FROM debtors');
$total_lent = $stmt->fetch()['total'] ?? 0;

// Total yang sudah dibayar
$stmt = $db->query('SELECT SUM(amount) as total FROM payments');
$total_paid = $stmt->fetch()['total'] ?? 0;

// Sisa hutang
$stmt = $db->query('SELECT SUM(remaining_debt) as total FROM debtors');
$remaining = $stmt->fetch()['total'] ?? 0;

// Jumlah peminjam aktif
$stmt = $db->query('SELECT COUNT(*) as count FROM debtors WHERE status = "active"');
$active_borrowers = $stmt->fetch()['count'] ?? 0;

// Daftar peminjam (untuk tabel)
$debtors = $db->query('SELECT id, name, total_debt, remaining_debt, status, due_date FROM debtors ORDER BY remaining_debt DESC')->fetchAll();

// Riwayat pembayaran terbaru (10)
$recent_payments = $db->query('
    SELECT p.*, d.name as debtor_name 
    FROM payments p 
    JOIN debtors d ON p.debtor_id = d.id 
    ORDER BY p.payment_date DESC, p.id DESC 
    LIMIT 10
')->fetchAll();

// Data untuk grafik (opsional) - pembayaran per bulan 6 bulan terakhir
$months = [];
$payments_data = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $months[] = date('M Y', strtotime("-$i months"));
    $stmt = $db->prepare('SELECT COALESCE(SUM(amount),0) as total FROM payments WHERE DATE_FORMAT(payment_date, "%Y-%m") = ?');
    $stmt->execute([$month]);
    $payments_data[] = $stmt->fetch()['total'];
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-chart-pie me-2 text-primary"></i>Dashboard Viewer</h2>
    </div>
</div>

<!-- Statistik Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card stats-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stats-icon bg-primary bg-opacity-10 text-primary rounded-3 p-3 me-3">
                        <i class="fas fa-hand-holding-usd fa-2x"></i>
                    </div>
                    <div>
                        <span class="text-muted small">Total Dipinjamkan</span>
                        <h4 class="mb-0 fw-bold">Rp <?= number_format($total_lent, 0, ',', '.') ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stats-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stats-icon bg-success bg-opacity-10 text-success rounded-3 p-3 me-3">
                        <i class="fas fa-check-circle fa-2x"></i>
                    </div>
                    <div>
                        <span class="text-muted small">Sudah Dibayar</span>
                        <h4 class="mb-0 fw-bold">Rp <?= number_format($total_paid, 0, ',', '.') ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stats-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stats-icon bg-warning bg-opacity-10 text-warning rounded-3 p-3 me-3">
                        <i class="fas fa-clock fa-2x"></i>
                    </div>
                    <div>
                        <span class="text-muted small">Sisa Hutang</span>
                        <h4 class="mb-0 fw-bold">Rp <?= number_format($remaining, 0, ',', '.') ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stats-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stats-icon bg-info bg-opacity-10 text-info rounded-3 p-3 me-3">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                    <div>
                        <span class="text-muted small">Peminjam Aktif</span>
                        <h4 class="mb-0 fw-bold"><?= $active_borrowers ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Grafik Sederhana (opsional) -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 fw-bold">Trend Pembayaran 6 Bulan</div>
            <div class="card-body">
                <canvas id="paymentChart" style="height: 250px;"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 fw-bold">Status Hutang</div>
            <div class="card-body">
                <canvas id="statusChart" style="height: 250px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Daftar Peminjam -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap">
        <h5 class="mb-0"><i class="fas fa-users me-2 text-primary"></i>Daftar Peminjam</h5>
        <?php if (isAdmin()): ?>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addDebtorModal">
            <i class="fas fa-plus"></i> Tambah Peminjam
        </button>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>Nama</th>
                        <th>Total Hutang</th>
                        <th>Sisa Hutang</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($debtors as $d): ?>
                    <tr>
                        <td><?= htmlspecialchars($d['name']) ?></td>
                        <td>Rp <?= number_format($d['total_debt'], 0, ',', '.') ?></td>
                        <td>Rp <?= number_format($d['remaining_debt'], 0, ',', '.') ?></td>
                        <td>
                            <?php
                            $statusClass = '';
                            if ($d['status'] == 'paid') $statusClass = 'badge bg-success';
                            elseif ($d['status'] == 'overdue') $statusClass = 'badge bg-danger';
                            else $statusClass = 'badge bg-primary';
                            ?>
                            <span class="<?= $statusClass ?>"><?= ucfirst($d['status']) ?></span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-info view-detail" data-id="<?= $d['id'] ?>">
                                <i class="fas fa-eye"></i> Detail
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Riwayat Pembayaran Terbaru -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="fas fa-history me-2 text-primary"></i>Riwayat Pembayaran Terbaru</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Peminjam</th>
                        <th>Jumlah</th>
                        <th>Metode</th>
                        <th>Bukti</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_payments as $p): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($p['payment_date'])) ?></td>
                        <td><?= htmlspecialchars($p['debtor_name']) ?></td>
                        <td>Rp <?= number_format($p['amount'], 0, ',', '.') ?></td>
                        <td><?= ucfirst($p['payment_method']) ?></td>
                        <td>
                            <?php if ($p['proof_image']): ?>
                            <a href="uploads/<?= $p['proof_image'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-image"></i>
                            </a>
                            <?php else: ?>
                            -
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Detail Peminjam -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Peminjam</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="detailContent">
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Peminjam (hanya admin) -->
<?php if (isAdmin()): ?>
<div class="modal fade" id="addDebtorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="debtors.php?action=add">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Peminjam Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Telepon</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Alamat</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Total Hutang Awal</label>
                        <input type="number" name="total_debt" class="form-control" step="0.01" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label>Tanggal Jatuh Tempo (opsional)</label>
                        <input type="date" name="due_date" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Catatan</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
// Data untuk chart
const months = <?= json_encode($months) ?>;
const paymentsData = <?= json_encode($payments_data) ?>;
const statusData = {
    active: <?= $db->query('SELECT COUNT(*) FROM debtors WHERE status = "active"')->fetchColumn() ?>,
    paid: <?= $db->query('SELECT COUNT(*) FROM debtors WHERE status = "paid"')->fetchColumn() ?>,
    overdue: <?= $db->query('SELECT COUNT(*) FROM debtors WHERE status = "overdue"')->fetchColumn() ?>
};
</script>

<?php require_once 'includes/footer.php'; ?>