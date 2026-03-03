<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

$current_page = basename($_SERVER['PHP_SELF']);
$user_role = $_SESSION['role'] ?? 'viewer';
$full_name = $_SESSION['full_name'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Pelacakan Hutang</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Navbar untuk mobile -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom fixed-top">
        <div class="container-fluid">
            <button class="btn btn-outline-primary me-2 d-lg-none" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-hand-holding-usd text-primary me-2"></i>Debt Tracker
            </a>
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-user-circle"></i> <span class="d-none d-sm-inline"><?= htmlspecialchars($full_name) ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                    <li><a class="dropdown-item" href="profile.php"><i class="fas fa-id-card me-2"></i>Profil</a></li>
                    <?php if (isAdmin()): ?>
                    <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Pengaturan</a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <div class="d-flex" id="wrapper">
        <div class="bg-white border-end" id="sidebar-wrapper">
            <div class="sidebar-heading text-center py-3 text-primary fw-bold">
                <i class="fas fa-chart-line me-2"></i>Menu
            </div>
            <div class="list-group list-group-flush">
                <a href="index.php" class="list-group-item list-group-item-action <?= $current_page == 'index.php' ? 'active' : '' ?>">
                    <i class="fas fa-home me-2"></i>Dashboard Viewer
                </a>
                <?php if (isAdmin()): ?>
                <a href="admin.php" class="list-group-item list-group-item-action <?= $current_page == 'admin.php' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard Admin
                </a>
                <a href="debtors.php" class="list-group-item list-group-item-action <?= $current_page == 'debtors.php' ? 'active' : '' ?>">
                    <i class="fas fa-users me-2"></i>Data Peminjam
                </a>
                <a href="payments.php" class="list-group-item list-group-item-action <?= $current_page == 'payments.php' ? 'active' : '' ?>">
                    <i class="fas fa-money-bill-wave me-2"></i>Pembayaran
                </a>
                <a href="reports.php" class="list-group-item list-group-item-action <?= $current_page == 'reports.php' ? 'active' : '' ?>">
                    <i class="fas fa-file-alt me-2"></i>Laporan Analisis
                </a>
                <?php endif; ?>
            </div>
        </div>
        <div id="page-content-wrapper">
            <div class="container-fluid px-3 px-md-4 py-4">
                <!-- Flash message -->
                <?php if (isset($_SESSION['flash'])): ?>
                    <div class="alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show" role="alert">
                        <?= $_SESSION['flash']['message'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php unset($_SESSION['flash']); endif; ?>