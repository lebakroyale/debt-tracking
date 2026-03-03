<?php
require_once 'includes/header.php';

$db = db();
$user_id = $_SESSION['user_id'];

// Handle update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Token CSRF tidak valid'];
        redirect('profile.php');
    }

    $full_name = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Ambil user
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    // Update nama dan email
    $stmt = $db->prepare('UPDATE users SET full_name = ?, email = ? WHERE id = ?');
    $stmt->execute([$full_name, $email, $user_id]);

    // Jika ingin ganti password
    if (!empty($current_password) && !empty($new_password)) {
        if (!password_verify($current_password, $user['password'])) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Password saat ini salah'];
            redirect('profile.php');
        }
        if ($new_password !== $confirm_password) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Konfirmasi password tidak cocok'];
            redirect('profile.php');
        }
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([$hashed, $user_id]);
    }

    $_SESSION['full_name'] = $full_name;
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Profil berhasil diperbarui'];
    redirect('profile.php');
}

// Ambil data user
$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-id-card me-2 text-primary"></i>Profil Pengguna</h2>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" readonly disabled>
            </div>
            <div class="mb-3">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Role</label>
                <input type="text" class="form-control" value="<?= ucfirst($user['role']) ?>" readonly disabled>
            </div>
            <hr>
            <h5>Ganti Password (kosongkan jika tidak ingin ganti)</h5>
            <div class="mb-3">
                <label class="form-label">Password Saat Ini</label>
                <input type="password" name="current_password" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label">Password Baru</label>
                <input type="password" name="new_password" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label">Konfirmasi Password Baru</label>
                <input type="password" name="confirm_password" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>