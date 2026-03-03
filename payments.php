<?php
require_once 'includes/header.php';
if (!isAdmin()) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Akses ditolak!'];
    redirect('index.php');
}

$db = db();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($csrf_token)) {
        $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Token CSRF tidak valid'];
        redirect('payments.php');
    }

    if ($action === 'add') {
        $debtor_id = $_POST['debtor_id'] ?? 0;
        $amount = (float) ($_POST['amount'] ?? 0);
        $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
        $method = $_POST['method'] ?? 'cash';
        $notes = $_POST['notes'] ?? '';

        // Validasi sisa hutang
        $stmt = $db->prepare('SELECT remaining_debt FROM debtors WHERE id = ?');
        $stmt->execute([$debtor_id]);
        $remaining = $stmt->fetchColumn();
        if ($amount > $remaining) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Jumlah pembayaran melebihi sisa hutang!'];
            redirect('payments.php');
        }

        // Upload file jika ada
        $proof_image = null;
        if (isset($_FILES['proof']) && $_FILES['proof']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
            $ext = strtolower(pathinfo($_FILES['proof']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed) && $_FILES['proof']['size'] <= 5 * 1024 * 1024) {
                $new_name = uniqid() . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['proof']['tmp_name'], 'uploads/' . $new_name);
                $proof_image = $new_name;
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'File tidak valid atau terlalu besar (max 5MB)'];
                redirect('payments.php');
            }
        }

        // Insert pembayaran
        $stmt = $db->prepare('INSERT INTO payments (debtor_id, amount, payment_date, payment_method, proof_image, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$debtor_id, $amount, $payment_date, $method, $proof_image, $notes, $_SESSION['user_id']]);

        // Update sisa hutang
        $new_remaining = $remaining - $amount;
        $stmt = $db->prepare('UPDATE debtors SET remaining_debt = ? WHERE id = ?');
        $stmt->execute([$new_remaining, $debtor_id]);

        // Update status jika lunas
        if ($new_remaining == 0) {
            $stmt = $db->prepare('UPDATE debtors SET status = "paid" WHERE id = ?');
            $stmt->execute([$debtor_id]);
        } elseif ($new_remaining > 0) {
            // Jika sebelumnya paid tapi jadi aktif? tidak mungkin karena paid berarti remaining=0.
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Pembayaran berhasil dicatat'];
        redirect('payments.php');
    }

    elseif ($action === 'edit') {
        $id = $_POST['id'] ?? 0;
        $amount = (float) ($_POST['amount'] ?? 0);
        $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
        $method = $_POST['method'] ?? 'cash';
        $notes = $_POST['notes'] ?? '';

        // Ambil data pembayaran lama untuk menyesuaikan sisa hutang
        $stmt = $db->prepare('SELECT debtor_id, amount, proof_image FROM payments WHERE id = ?');
        $stmt->execute([$id]);
        $old = $stmt->fetch();
        if (!$old) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Data pembayaran tidak ditemukan'];
            redirect('payments.php');
        }

        // Hitung selisih
        $diff = $amount - $old['amount'];

        // Ambil sisa hutang terkini
        $stmt = $db->prepare('SELECT remaining_debt FROM debtors WHERE id = ?');
        $stmt->execute([$old['debtor_id']]);
        $remaining = $stmt->fetchColumn();

        // Validasi jika mengurangi jumlah, pastikan sisa hutang tidak negatif setelah dikembalikan? Logika: Jika pembayaran dikurangi (diff negatif), maka sisa hutang bertambah. Itu aman.
        // Jika diff positif (menambah jumlah bayar), pastikan tidak melebihi sisa hutang saat ini + jumlah lama? sebenarnya sisa hutang saat ini sudah termasuk pembayaran lama. Rumus:
        // Sisa hutang setelah edit = sisa_hutang_sekarang - diff
        // Karena sisa_hutang_sekarang = remaining_sebelum_edit - old_amount? Lebih mudah: hitung ulang dari total_debt dikurangi total pembayaran lain.
        // Alternatif: ambil total_debt peminjam, hitung total pembayaran lain (selain yang diedit), lalu hitung sisa baru = total_debt - (total_payments_lain + amount_baru).
        // Tapi untuk sederhana, kita batasi: jumlah baru tidak boleh melebihi (remaining_sekarang + old_amount) karena itu akan melebihi hutang awal.
        $max_allowed = $remaining + $old['amount'];
        if ($amount > $max_allowed) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Jumlah pembayaran melebihi hutang yang tersisa'];
            redirect('payments.php');
        }

        // Update file jika ada
        if (isset($_FILES['proof']) && $_FILES['proof']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
            $ext = strtolower(pathinfo($_FILES['proof']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed) && $_FILES['proof']['size'] <= 5 * 1024 * 1024) {
                // Hapus file lama
                if ($old['proof_image'] && file_exists('uploads/' . $old['proof_image'])) {
                    unlink('uploads/' . $old['proof_image']);
                }
                $new_name = uniqid() . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['proof']['tmp_name'], 'uploads/' . $new_name);
                $proof_image = $new_name;
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'File tidak valid atau terlalu besar (max 5MB)'];
                redirect('payments.php');
            }
        } else {
            $proof_image = $old['proof_image']; // tetap pakai yang lama
        }

        // Update pembayaran
        $stmt = $db->prepare('UPDATE payments SET amount=?, payment_date=?, payment_method=?, proof_image=?, notes=? WHERE id=?');
        $stmt->execute([$amount, $payment_date, $method, $proof_image, $notes, $id]);

        // Update sisa hutang: selisih diff
        $new_remaining = $remaining - $diff;
        $stmt = $db->prepare('UPDATE debtors SET remaining_debt = ? WHERE id = ?');
        $stmt->execute([$new_remaining, $old['debtor_id']]);

        // Update status jika perlu
        if ($new_remaining == 0) {
            $stmt = $db->prepare('UPDATE debtors SET status = "paid" WHERE id = ?');
            $stmt->execute([$old['debtor_id']]);
        } elseif ($new_remaining > 0) {
            // Jika sebelumnya paid dan sekarang ada sisa (karena pembayaran dikurangi), ubah status jadi active
            $stmt = $db->prepare('UPDATE debtors SET status = "active" WHERE id = ? AND status = "paid"');
            $stmt->execute([$old['debtor_id']]);
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Pembayaran berhasil diupdate'];
        redirect('payments.php');
    }

    elseif ($action === 'delete') {
        $id = $_POST['id'] ?? 0;

        // Ambil data pembayaran
        $stmt = $db->prepare('SELECT debtor_id, amount, proof_image FROM payments WHERE id = ?');
        $stmt->execute([$id]);
        $payment = $stmt->fetch();
        if (!$payment) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Data tidak ditemukan'];
            redirect('payments.php');
        }

        // Hapus file
        if ($payment['proof_image'] && file_exists('uploads/' . $payment['proof_image'])) {
            unlink('uploads/' . $payment['proof_image']);
        }

        // Update sisa hutang: tambahkan kembali jumlah yang dibayar
        $stmt = $db->prepare('UPDATE debtors SET remaining_debt = remaining_debt + ? WHERE id = ?');
        $stmt->execute([$payment['amount'], $payment['debtor_id']]);

        // Update status jika sebelumnya paid menjadi active
        $stmt = $db->prepare('UPDATE debtors SET status = "active" WHERE id = ? AND remaining_debt > 0');
        $stmt->execute([$payment['debtor_id']]);

        // Hapus pembayaran
        $stmt = $db->prepare('DELETE FROM payments WHERE id = ?');
        $stmt->execute([$id]);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Pembayaran dihapus'];
        redirect('payments.php');
    }
}

// Ambil semua pembayaran
$payments = $db->query('
    SELECT p.*, d.name as debtor_name 
    FROM payments p 
    JOIN debtors d ON p.debtor_id = d.id 
    ORDER BY p.payment_date DESC, p.id DESC
')->fetchAll();

// Ambil daftar peminjam untuk dropdown
$debtors = $db->query('SELECT id, name FROM debtors ORDER BY name')->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
    <h2><i class="fas fa-money-bill-wave me-2 text-primary"></i>Manajemen Pembayaran</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
        <i class="fas fa-plus"></i> Tambah Pembayaran
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Peminjam</th>
                        <th>Jumlah</th>
                        <th>Metode</th>
                        <th>Bukti</th>
                        <th>Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($p['payment_date'])) ?></td>
                        <td><?= htmlspecialchars($p['debtor_name']) ?></td>
                        <td>Rp <?= number_format($p['amount'], 0, ',', '.') ?></td>
                        <td><?= ucfirst($p['payment_method']) ?></td>
                        <td>
                            <?php if ($p['proof_image']): ?>
                            <a href="uploads/<?= $p['proof_image'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-image"></i> Lihat
                            </a>
                            <?php else: ?>
                            -
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($p['notes']) ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-warning edit-payment" data-id="<?= $p['id'] ?>">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger delete-payment" data-id="<?= $p['id'] ?>">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Pembayaran -->
<div class="modal fade" id="addPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="payments.php?action=add" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Pembayaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Peminjam *</label>
                        <select name="debtor_id" class="form-select" required>
                            <option value="">Pilih Peminjam</option>
                            <?php foreach ($debtors as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Jumlah *</label>
                        <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label>Tanggal Pembayaran *</label>
                        <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Metode Pembayaran</label>
                        <select name="method" class="form-select">
                            <option value="cash">Tunai</option>
                            <option value="transfer">Transfer</option>
                            <option value="other">Lainnya</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Bukti Transfer (jika transfer, max 5MB)</label>
                        <input type="file" name="proof" class="form-control" accept=".jpg,.jpeg,.png,.gif,.pdf">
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

<!-- Modal Edit Pembayaran -->
<div class="modal fade" id="editPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="payments.php?action=edit" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <input type="hidden" name="id" id="edit-id">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Pembayaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Peminjam</label>
                        <input type="text" id="edit-debtor_name" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label>Jumlah *</label>
                        <input type="number" name="amount" id="edit-amount" class="form-control" step="0.01" min="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label>Tanggal Pembayaran *</label>
                        <input type="date" name="payment_date" id="edit-payment_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Metode Pembayaran</label>
                        <select name="method" id="edit-method" class="form-select">
                            <option value="cash">Tunai</option>
                            <option value="transfer">Transfer</option>
                            <option value="other">Lainnya</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Bukti Saat Ini</label>
                        <div id="current-proof"></div>
                        <label>Ganti Bukti (kosongkan jika tidak diganti)</label>
                        <input type="file" name="proof" class="form-control" accept=".jpg,.jpeg,.png,.gif,.pdf">
                    </div>
                    <div class="mb-3">
                        <label>Catatan</label>
                        <textarea name="notes" id="edit-notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus Pembayaran -->
<div class="modal fade" id="deletePaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="payments.php?action=delete">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <input type="hidden" name="id" id="delete-id">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus pembayaran ini?</p>
                    <p class="text-danger">Sisa hutang peminjam akan dikembalikan.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Edit payment
document.querySelectorAll('.edit-payment').forEach(btn => {
    btn.addEventListener('click', function() {
        const id = this.dataset.id;
        fetch(`api/get_payment.php?id=${id}`)
            .then(res => res.json())
            .then(data => {
                document.getElementById('edit-id').value = data.id;
                document.getElementById('edit-debtor_name').value = data.debtor_name;
                document.getElementById('edit-amount').value = data.amount;
                document.getElementById('edit-payment_date').value = data.payment_date;
                document.getElementById('edit-method').value = data.payment_method;
                document.getElementById('edit-notes').value = data.notes || '';
                if (data.proof_image) {
                    document.getElementById('current-proof').innerHTML = `<a href="uploads/${data.proof_image}" target="_blank">Lihat bukti saat ini</a>`;
                } else {
                    document.getElementById('current-proof').innerHTML = 'Tidak ada bukti';
                }
                new bootstrap.Modal(document.getElementById('editPaymentModal')).show();
            });
    });
});

// Delete payment
document.querySelectorAll('.delete-payment').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('delete-id').value = this.dataset.id;
        new bootstrap.Modal(document.getElementById('deletePaymentModal')).show();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>