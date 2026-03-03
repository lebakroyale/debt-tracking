<?php
require_once 'includes/header.php';
if (!isAdmin()) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Akses ditolak!'];
    redirect('index.php');
}

$db = db();

// Handle update settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Token CSRF tidak valid'];
        redirect('settings.php');
    }

    foreach ($_POST as $key => $value) {
        if (strpos($key, 'setting_') === 0) {
            $setting_key = substr($key, 8);
            $stmt = $db->prepare('UPDATE settings SET setting_value = ? WHERE setting_key = ?');
            $stmt->execute([$value, $setting_key]);
        }
    }
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Pengaturan disimpan'];
    redirect('settings.php');
}

// Ambil semua settings
$settings = $db->query('SELECT setting_key, setting_value, setting_type FROM settings')->fetchAll();
$settings_assoc = [];
foreach ($settings as $s) {
    $settings_assoc[$s['setting_key']] = $s;
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-cog me-2 text-primary"></i>Pengaturan Sistem</h2>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <div class="mb-3">
                <label class="form-label">Mata Uang</label>
                <input type="text" name="setting_currency" class="form-control" value="<?= htmlspecialchars($settings_assoc['currency']['setting_value'] ?? 'Rp ') ?>">
                <small class="text-muted">Simbol mata uang, misal: Rp , $, etc.</small>
            </div>
            <div class="mb-3">
                <label class="form-label">Format Tanggal</label>
                <input type="text" name="setting_date_format" class="form-control" value="<?= htmlspecialchars($settings_assoc['date_format']['setting_value'] ?? 'd/m/Y') ?>">
                <small>Gunakan format PHP date, misal d/m/Y</small>
            </div>
            <div class="mb-3">
                <label class="form-label">Item per Halaman</label>
                <input type="number" name="setting_items_per_page" class="form-control" value="<?= htmlspecialchars($settings_assoc['items_per_page']['setting_value'] ?? '10') ?>">
            </div>
            <div class="mb-3 form-check">
                <input type="checkbox" name="setting_due_date_notification" class="form-check-input" value="1" <?= ($settings_assoc['due_date_notification']['setting_value'] ?? '1') == '1' ? 'checked' : '' ?>>
                <label class="form-check-label">Aktifkan notifikasi jatuh tempo</label>
                <input type="hidden" name="setting_due_date_notification" value="0"> <!-- trick untuk checkbox -->
            </div>
            <div class="mb-3">
                <label class="form-label">Hari sebelum jatuh tempo untuk notifikasi</label>
                <input type="number" name="setting_due_days_before" class="form-control" value="<?= htmlspecialchars($settings_assoc['due_days_before']['setting_value'] ?? '7') ?>">
            </div>
            <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
        </form>
    </div>
</div>

<!-- Informasi Sistem -->
<div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white">
        <h5 class="mb-0">Informasi Sistem</h5>
    </div>
    <div class="card-body">
        <table class="table table-sm">
            <tr><td>PHP Version</td><td><?= phpversion() ?></td></tr>
            <tr><td>Database</td><td>MySQL</td></tr>
            <tr><td>Timezone</td><td><?= date_default_timezone_get() ?></td></tr>
            <tr><td>Upload Max Filesize</td><td><?= ini_get('upload_max_filesize') ?></td></tr>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>