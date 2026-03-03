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
        redirect('debtors.php');
    }

    if ($action === 'add') {
        $name = $_POST['name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $total_debt = (float) ($_POST['total_debt'] ?? 0);
        $due_date = $_POST['due_date'] ?: null;
        $notes = $_POST['notes'] ?? '';

        if (empty($name) || $total_debt <= 0) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Nama dan jumlah hutang harus diisi dengan benar'];
            redirect('debtors.php');
        }

        $stmt = $db->prepare('INSERT INTO debtors (name, total_debt, remaining_debt, phone, address, due_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $total_debt, $total_debt, $phone, $address, $due_date, $notes]);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Peminjam berhasil ditambahkan'];
        redirect('debtors.php');
    }

    elseif ($action === 'edit') {
        $id = $_POST['id'] ?? 0;
        $name = $_POST['name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $due_date = $_POST['due_date'] ?: null;
        $notes = $_POST['notes'] ?? '';

        $stmt = $db->prepare('UPDATE debtors SET name=?, phone=?, address=?, due_date=?, notes=? WHERE id=?');
        $stmt->execute([$name, $phone, $address, $due_date, $notes, $id]);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Data peminjam diperbarui'];
        redirect('debtors.php');
    }

    elseif ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        // Cek apakah ada pembayaran? Dengan foreign key cascade, jika ada pembayaran akan terhapus.
        // Tapi kita ingin konfirmasi di sisi client, di sini langsung hapus.
        $stmt = $db->prepare('DELETE FROM debtors WHERE id=?');
        $stmt->execute([$id]);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Peminjam dihapus'];
        redirect('debtors.php');
    }
}

// Ambil semua peminjam untuk ditampilkan
$debtors = $db->query('SELECT * FROM debtors ORDER BY created_at DESC')->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
    <h2><i class="fas fa-users me-2 text-primary"></i>Manajemen Peminjam</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDebtorModal">
        <i class="fas fa-plus"></i> Tambah Peminjam
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>Nama</th>
                        <th>Telepon</th>
                        <th>Total Hutang</th>
                        <th>Sisa Hutang</th>
                        <th>Status</th>
                        <th>Jatuh Tempo</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($debtors as $d): ?>
                    <tr>
                        <td><?= htmlspecialchars($d['name']) ?></td>
                        <td><?= htmlspecialchars($d['phone']) ?></td>
                        <td>Rp <?= number_format($d['total_debt'], 0, ',', '.') ?></td>
                        <td>Rp <?= number_format($d['remaining_debt'], 0, ',', '.') ?></td>
                        <td>
                            <?php
                            $badge = match($d['status']) {
                                'paid' => 'bg-success',
                                'overdue' => 'bg-danger',
                                default => 'bg-primary'
                            };
                            ?>
                            <span class="badge <?= $badge ?>"><?= ucfirst($d['status']) ?></span>
                        </td>
                        <td><?= $d['due_date'] ? date('d/m/Y', strtotime($d['due_date'])) : '-' ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-info view-detail" data-id="<?= $d['id'] ?>">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-warning edit-debtor" data-id="<?= $d['id'] ?>">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger delete-debtor" data-id="<?= $d['id'] ?>" data-name="<?= htmlspecialchars($d['name']) ?>">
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

<!-- Modal Tambah (sama seperti di index) -->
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
                        <label>Nama Lengkap *</label>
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
                        <label>Total Hutang Awal *</label>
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

<!-- Modal Edit (akan diisi via JS) -->
<div class="modal fade" id="editDebtorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="debtors.php?action=edit">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <input type="hidden" name="id" id="edit-id">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Peminjam</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="name" id="edit-name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Telepon</label>
                        <input type="text" name="phone" id="edit-phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Alamat</label>
                        <textarea name="address" id="edit-address" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Tanggal Jatuh Tempo (opsional)</label>
                        <input type="date" name="due_date" id="edit-due_date" class="form-control">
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

<!-- Modal Hapus -->
<div class="modal fade" id="deleteDebtorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="debtors.php?action=delete">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <input type="hidden" name="id" id="delete-id">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus peminjam <strong id="delete-name"></strong>?</p>
                    <p class="text-danger">Semua data pembayaran dan pinjaman terkait juga akan ikut terhapus.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail (sama seperti sebelumnya) -->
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

<script>
// Script untuk mengisi modal edit
document.querySelectorAll('.edit-debtor').forEach(btn => {
    btn.addEventListener('click', function() {
        const id = this.dataset.id;
        fetch(`api/get_debtor.php?id=${id}`)
            .then(res => res.json())
            .then(data => {
                document.getElementById('edit-id').value = data.id;
                document.getElementById('edit-name').value = data.name;
                document.getElementById('edit-phone').value = data.phone || '';
                document.getElementById('edit-address').value = data.address || '';
                document.getElementById('edit-due_date').value = data.due_date || '';
                document.getElementById('edit-notes').value = data.notes || '';
                new bootstrap.Modal(document.getElementById('editDebtorModal')).show();
            });
    });
});

// Script untuk modal hapus
document.querySelectorAll('.delete-debtor').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('delete-id').value = this.dataset.id;
        document.getElementById('delete-name').innerText = this.dataset.name;
        new bootstrap.Modal(document.getElementById('deleteDebtorModal')).show();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>