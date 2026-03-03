<?php
require_once '../config/database.php';
if (!isLoggedIn()) {
    echo '<div class="alert alert-danger">Unauthorized</div>';
    exit;
}

$id = $_GET['id'] ?? 0;
if (!$id) {
    echo '<div class="alert alert-danger">ID tidak valid</div>';
    exit;
}

$db = db();

// Data peminjam
$stmt = $db->prepare('SELECT * FROM debtors WHERE id = ?');
$stmt->execute([$id]);
$debtor = $stmt->fetch();

if (!$debtor) {
    echo '<div class="alert alert-warning">Peminjam tidak ditemukan</div>';
    exit;
}

// Riwayat pembayaran
$payments = $db->prepare('
    SELECT * FROM payments WHERE debtor_id = ? ORDER BY payment_date DESC
');
$payments->execute([$id]);
$payments = $payments->fetchAll();

// Hitung progress
$progress = $debtor['total_debt'] > 0 ? ($debtor['total_debt'] - $debtor['remaining_debt']) / $debtor['total_debt'] * 100 : 0;
?>

<h4><?= htmlspecialchars($debtor['name']) ?></h4>
<p class="text-muted"><?= htmlspecialchars($debtor['phone']) ?> - <?= htmlspecialchars($debtor['address']) ?></p>

<div class="mb-3">
    <strong>Total Hutang:</strong> Rp <?= number_format($debtor['total_debt'], 0, ',', '.') ?><br>
    <strong>Sisa Hutang:</strong> Rp <?= number_format($debtor['remaining_debt'], 0, ',', '.') ?><br>
    <strong>Status:</strong> 
    <?php
    $badge = match($debtor['status']) {
        'paid' => 'bg-success',
        'overdue' => 'bg-danger',
        default => 'bg-primary'
    };
    ?>
    <span class="badge <?= $badge ?>"><?= ucfirst($debtor['status']) ?></span><br>
    <?php if ($debtor['due_date']): ?>
    <strong>Jatuh Tempo:</strong> <?= date('d/m/Y', strtotime($debtor['due_date'])) ?><br>
    <?php endif; ?>
    <?php if ($debtor['notes']): ?>
    <strong>Catatan:</strong> <?= nl2br(htmlspecialchars($debtor['notes'])) ?><br>
    <?php endif; ?>
</div>

<div class="progress mb-3" style="height: 20px;">
    <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $progress ?>%;" aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100">
        <?= round($progress) ?>%
    </div>
</div>

<h5>Riwayat Pembayaran</h5>
<?php if (count($payments) > 0): ?>
<div class="table-responsive">
    <table class="table table-sm table-hover">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Jumlah</th>
                <th>Metode</th>
                <th>Bukti</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($payments as $p): ?>
            <tr>
                <td><?= date('d/m/Y', strtotime($p['payment_date'])) ?></td>
                <td>Rp <?= number_format($p['amount'], 0, ',', '.') ?></td>
                <td><?= ucfirst($p['payment_method']) ?></td>
                <td>
                    <?php if ($p['proof_image']): ?>
                    <a href="../uploads/<?= $p['proof_image'] ?>" target="_blank">Lihat</a>
                    <?php else: ?>
                    -
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
<p class="text-muted">Belum ada pembayaran.</p>
<?php endif; ?>

<?php if (isAdmin()): ?>
<hr>
<div class="d-flex gap-2">
    <button class="btn btn-sm btn-primary" onclick="window.location.href='payments.php?action=add&debtor_id=<?= $id ?>'">Tambah Pembayaran</button>
    <button class="btn btn-sm btn-warning" onclick="window.location.href='debtors.php?action=edit&id=<?= $id ?>'">Edit Peminjam</button>
</div>
<?php endif; ?>