<?php
session_start();
@include 'koneksi.php';

$login_error = false;

// Proses Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin_dashboard.php");
    exit;
}

// Proses Login Khusus Master Admin (HANYA Super Admin)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Gunakan Prepared Statement untuk mencegah SQL Injection
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM super_admins WHERE username=?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $password_match = false;

        // Cek password hash dengan backward compatibility untuk plaintext
        if (password_verify($password, $user['password'])) {
            $password_match = true;
        } elseif ($password === $user['password']) {
            $password_match = true;
            // Upgrade otomatis ke format hash yang aman
            $new_hash = password_hash($password, PASSWORD_DEFAULT);
            $update_stmt = mysqli_prepare($koneksi, "UPDATE super_admins SET password=? WHERE id=?");
            mysqli_stmt_bind_param($update_stmt, "si", $new_hash, $user['id']);
            mysqli_stmt_execute($update_stmt);
            mysqli_stmt_close($update_stmt);
        }

        if ($password_match) {
            $_SESSION['master_logged_in'] = true;
            $_SESSION['master_user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role'],
                'name' => $user['name']
            ];
            header("Location: admin_dashboard.php");
            exit;
        } else {
            $login_error = true;
        }
    } else {
        $login_error = true;
    }
    mysqli_stmt_close($stmt);
}

$is_logged_in = isset($_SESSION['master_logged_in']) && $_SESSION['master_logged_in'] === true;
$master_user = $is_logged_in ? $_SESSION['master_user'] : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Panel | SIASIP | E-Absensi</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        :root {
            --pc-sidebar-width: 260px;
            --pc-header-height: 70px;
            --pc-sidebar-header-height: 130px;
            --pc-sidebar-background: #ffffff;
            --pc-sidebar-color: #5b6b79;
            --pc-primary: #4680ff;
            --pc-primary-light: #e9f0ff;
            --pc-body-bg: #f8f9fa;
        }

        body { 
            background-color: var(--pc-body-bg); 
            font-family: 'Inter', sans-serif; 
            color: #37474f;
            overflow-x: hidden;
        }

        <?php if (!$is_logged_in): ?>
        /* --- STYLE LOGIN KHUSUS --- */
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7f6; }
        .login-card { border: none; border-radius: 24px; overflow: hidden; box-shadow: 0 15px 35px rgba(0,0,0,0.1); }
        .login-header { background: linear-gradient(45deg, #1e293b, #3b82f6); color: white; padding: 3rem 1.5rem; text-align: center; }
        .form-control-login { border-radius: 12px; padding: 12px 15px; background-color: #f8f9fa; border: 2px solid transparent; transition: all 0.3s; }
        .form-control-login:focus { background-color: #fff; box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.2); border-color: #3b82f6; }
        <?php else: ?>
        /* --- STYLE DASHBOARD UTAMA --- */
        .pc-sidebar {
            width: var(--pc-sidebar-width);
            background: var(--pc-sidebar-background);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1025;
            box-shadow: 1px 0 20px 0 rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease-in-out;
        }

        .pc-sidebar .sidebar-header {
            height: var(--pc-sidebar-header-height);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 15px 10px; border-bottom: 1px solid #f1f1f1; position: relative;
        }
        .pc-sidebar .sidebar-header .logo-img { max-height: 50px; margin-bottom: 10px; border-radius: 4px; }

        .sidebar-nav { padding: 15px 10px; height: calc(100vh - var(--pc-sidebar-header-height)); overflow-y: auto; }
        .nav-label { text-transform: uppercase; font-size: 11px; font-weight: 700; color: #adb5bd; padding: 15px 15px 5px; letter-spacing: 0.5px; }
        .sidebar-nav a { display: flex; align-items: center; padding: 12px 15px; color: var(--pc-sidebar-color); text-decoration: none; border-radius: 8px; margin-bottom: 4px; font-weight: 500; transition: all 0.2s; cursor: pointer; }
        .sidebar-nav a i { margin-right: 12px; font-size: 18px; width: 24px; text-align: center; }
        .sidebar-nav a:hover, .sidebar-nav a.active { color: var(--pc-primary); background: var(--pc-primary-light); }
        .logout-btn-nav { color: #dc3545 !important; margin-top: 20px !important; }
        .logout-btn-nav:hover { background: #fff0f0 !important; }

        .pc-container { margin-left: var(--pc-sidebar-width); min-height: 100vh; transition: all 0.3s ease-in-out; }
        .pc-header { height: var(--pc-header-height); background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(8px); position: sticky; top: 0; z-index: 1024; display: flex; align-items: center; padding: 0 30px; justify-content: space-between; border-bottom: 1px solid #f1f1f1; }
        .pc-content { padding: 25px 30px; }

        .card { border: none; box-shadow: 0 1px 20px 0 rgba(69, 90, 100, 0.08); border-radius: 12px; margin-bottom: 24px; }
        .card-header { background: transparent; border-bottom: 1px solid #f1f1f1; padding: 15px 20px; font-weight: 600; }

        .stat-card { transition: transform 0.3s; border-left: 4px solid transparent; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card.primary { border-left-color: var(--pc-primary); }
        .stat-card.success { border-left-color: #2ecc71; }
        
        .icon-box { width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 24px; }

        .page-view { display: none; }
        .page-view.active { display: block; animation: pc-fade 0.4s ease; }

        @keyframes pc-fade { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        @media (max-width: 1024px) {
            .pc-sidebar { left: calc(var(--pc-sidebar-width) * -1); }
            .pc-container { margin-left: 0; }
            .pc-sidebar.mob-active { left: 0; }
        }

        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0, 0, 0, 0.4); backdrop-filter: blur(2px); z-index: 1024; opacity: 0; visibility: hidden; transition: all 0.3s ease; }
        .sidebar-overlay.active { opacity: 1; visibility: visible; }
        
        /* QR Code Styling */
        #qrcode-container img { margin: 0 auto; border-radius: 8px; padding: 10px; background: #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        <?php endif; ?>
    </style>
</head>
<body class="<?= !$is_logged_in ? 'd-flex align-items-center justify-content-center' : '' ?>" style="<?= !$is_logged_in ? 'height: 100vh;' : '' ?>">

    <?php if (!$is_logged_in): ?>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card login-card">
                    <div class="login-header">
                        <h3 class="fw-bold mb-0"><i class="fas fa-shield-alt me-2 text-warning"></i>Super Admin</h3>
                        <p class="small opacity-75 mt-2 mb-0">Panel Kontrol Akses Tertinggi</p>
                    </div>
                    <div class="card-body p-4 p-md-5">
                        <?php if($login_error): ?>
                        <div class="alert alert-danger mb-4 small border-0 shadow-sm rounded-3">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            Kredensial salah atau Anda bukan Super Admin!
                        </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-4">
                                <label class="form-label fw-semibold small text-muted">Username Super Admin</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0"><i class="bi bi-person-badge text-muted"></i></span>
                                    <input type="text" name="username" class="form-control form-control-login border-start-0" placeholder="Username Anda..." required>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold small text-muted">Password Akun</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0"><i class="bi bi-shield-lock text-muted"></i></span>
                                    <input type="password" name="password" class="form-control form-control-login border-start-0" placeholder="••••••••" required>
                                </div>
                            </div>
                            <button type="submit" name="login" class="btn btn-primary w-100 py-3 shadow-sm fw-bold rounded-pill mt-2" style="background: #3b82f6; border: none;">
                                Akses Dashboard
                            </button>
                        </form>
                        <div class="text-center mt-4 pt-3 border-top">
                            <a href="index.php" class="text-decoration-none small text-muted fw-medium"><i class="fas fa-arrow-left me-1"></i> Kembali ke Portal Utama</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    <!-- ==========================================
         HALAMAN DASHBOARD SUPER ADMIN
         ========================================== -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar Super Admin -->
    <div class="pc-sidebar" id="mainSidebar">
        <div class="sidebar-header">
            <button class="btn btn-sm btn-light d-lg-none position-absolute top-0 end-0 m-2" onclick="toggleSidebar()">
                <i class="fas fa-times text-danger"></i>
            </button>
            <i class="fas fa-shield-virus fa-3x text-primary mb-2"></i>
            <h5 class="mb-0 fw-bold text-primary text-center">Super Admin</h5>
        </div>
        <div class="sidebar-nav">
            <div class="nav-label">Navigasi Master</div>
            <a onclick="switchPage('dashboard')" id="nav-dashboard" class="active">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a onclick="switchPage('admin')" id="nav-admin">
                <i class="fas fa-users-cog"></i> Kelola Pengguna
            </a>
            <a onclick="switchPage('siswa')" id="nav-siswa">
                <i class="fas fa-user-graduate"></i> Master Data Siswa
            </a>
            <a onclick="switchPage('kelas')" id="nav-kelas">
                <i class="fas fa-chalkboard"></i> Daftar Kelas
            </a>
            <div class="nav-label">Pengaturan Sesi</div>
            <a href="?logout=true" class="logout-btn-nav">
                <i class="fas fa-power-off"></i> Keluar Sistem
            </a>
        </div>
    </div>

    <!-- Konten Utama -->
    <div class="pc-container">
        <header class="pc-header">
            <div class="d-flex align-items-center">
                <button class="btn btn-light me-3 d-lg-none" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <h5 class="mb-0 fw-semibold text-muted" id="page-title-display">Dashboard Admin SIASIP | Sistem Absensi Siswa & Pegawai</h5>
            </div>
            <div class="d-flex align-items-center">
                <div class="text-end me-3 d-none d-md-block">
                    <div class="fw-bold small"><?= htmlspecialchars($master_user['name'], ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="text-muted small"><?= htmlspecialchars($master_user['role'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="bg-primary-light p-2 rounded-circle text-primary">
                    <i class="fas fa-user-shield"></i>
                </div>
            </div>
        </header>

        <main class="pc-content">
            
            <div id="page-dashboard" class="page-view active">
                <div class="row g-4 mb-4">
                    <div class="col-xl-4 col-md-6">
                        <div class="card stat-card primary h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="icon-box bg-primary-light text-primary me-3">
                                        <i class="fas fa-user-tie"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted mb-1 small fw-bold text-uppercase">Total Kepala Sekolah</p>
                                        <h3 class="mb-0 fw-bold" id="count-admin">0</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-6">
                        <div class="card stat-card success h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="icon-box bg-light-success text-success me-3" style="background: #e8f7ee; color: #2ecc71 !important;">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted mb-1 small fw-bold text-uppercase">Total Guru / Pegawai</p>
                                        <h3 class="mb-0 fw-bold" id="count-guru">0</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-header bg-light d-flex align-items-center">
                        <i class="fas fa-info-circle text-primary me-2"></i>
                        <span class="fw-bold">Informasi Akses Super Admin</span>
                    </div>
                    <div class="card-body p-4">
                        <p class="text-muted mb-0">
                            Anda saat ini masuk sebagai <strong>Super Admin</strong>. Dari panel ini, Anda dapat melihat, menambah, mengubah, dan menghapus seluruh data hak akses pengguna, meliputi akun <strong>Kepala Sekolah (Admin)</strong> maupun akun <strong>Guru/Staff Pegawai</strong> yang telah didaftarkan ke sistem. Anda juga dapat melihat daftar keseluruhan <strong>Data Siswa</strong> yang terintegrasi beserta QR Code nya serta daftar <strong>Kelas</strong> di tiap sekolah.
                        </p>
                    </div>
                </div>
            </div>

            <div id="page-admin" class="page-view">
                <div class="card border-0 shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center bg-white p-4">
                        <span class="fw-bold fs-5"><i class="fas fa-users-cog text-primary me-2"></i>Daftar Pengguna Sistem</span>
                        <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahAdmin">
                            <i class="fas fa-plus me-1"></i>Tambah Pengguna Baru
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-5">
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                                    <input type="text" id="search-admin" class="form-control border-start-0" placeholder="Cari Nama, Username, atau NPSN..." oninput="currentPageAdmin=1; renderAdmins()">
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive border rounded" style="max-height: 60vh; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0 text-center">
                                <thead class="table-light sticky-top" style="z-index: 2;">
                                    <tr>
                                        <th class="py-3">No</th>
                                        <th class="py-3">ID Pengguna</th>
                                        <th class="py-3">ID Pegawai</th>
                                        <th class="text-start py-3">Nama Pegawai / Guru</th>
                                        <th class="py-3">Satuan Pendidikan</th>
                                        <th class="py-3">NPSN</th>
                                        <th class="py-3">NIP / NIK</th>
                                        <th class="py-3">Username Login</th>
                                        <th class="py-3">Hak Akses Sistem</th>
                                        <th class="py-3 text-end pe-4">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="table-admin-body">
                                    <tr><td colspan="10" class="py-5 text-muted"><div class="spinner-border text-primary spinner-border-sm me-2"></div>Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <!-- Kontrol Paginasi Admin -->
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <div class="small text-muted fw-medium" id="admin-pagination-info"></div>
                            <ul class="pagination pagination-sm mb-0" id="admin-pagination"></ul>
                        </div>
                    </div>
                </div>
            </div>

            <div id="page-siswa" class="page-view">
                <div class="card border-0 shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center bg-white p-4">
                        <span class="fw-bold fs-5"><i class="fas fa-user-graduate text-primary me-2"></i>Master Data Siswa</span>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-5">
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                                    <input type="text" id="search-siswa-sa" class="form-control border-start-0" placeholder="Cari ID, NISN, Nama Siswa atau NPSN..." oninput="currentPageSiswaSA=1; renderSiswaSA()">
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive border rounded" style="max-height: 60vh; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0 text-center">
                                <thead class="table-light sticky-top" style="z-index: 2;">
                                    <tr>
                                        <th class="py-3">No</th>
                                        <th class="py-3">ID Siswa</th>
                                        <th class="py-3">NPSN</th>
                                        <th class="py-3">NISN</th>
                                        <th class="text-start py-3">Nama Lengkap</th>
                                        <th class="py-3">NIK</th>
                                        <th class="py-3">L/P</th>
                                        <th class="py-3">Kelas</th>
                                        <th class="py-3 text-end pe-4">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="table-siswa-sa-body">
                                    <tr><td colspan="9" class="py-5 text-muted"><div class="spinner-border text-primary spinner-border-sm me-2"></div>Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <!-- Kontrol Paginasi Siswa -->
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <div class="small text-muted fw-medium" id="siswa-sa-pagination-info"></div>
                            <ul class="pagination pagination-sm mb-0" id="siswa-sa-pagination"></ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- HALAMAN DAFTAR KELAS -->
            <div id="page-kelas" class="page-view">
                <div class="card border-0 shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center bg-white p-4">
                        <span class="fw-bold fs-5"><i class="fas fa-chalkboard text-primary me-2"></i>Daftar Seluruh Kelas</span>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-5">
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                                    <input type="text" id="search-kelas-sa" class="form-control border-start-0" placeholder="Cari ID Kelas, Nama Kelas, NPSN..." oninput="currentPageKelasSA=1; renderKelasSA()">
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive border rounded" style="max-height: 60vh; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0 text-center">
                                <thead class="table-light sticky-top" style="z-index: 2;">
                                    <tr>
                                        <th class="py-3">No</th>
                                        <th class="py-3">ID Kelas</th>
                                        <th class="py-3">NPSN</th>
                                        <th class="text-start py-3">Nama Sekolah</th>
                                        <th class="py-3">Nama Kelas</th>
                                        <th class="py-3 text-end pe-4">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="table-kelas-sa-body">
                                    <tr><td colspan="6" class="py-5 text-muted"><div class="spinner-border text-primary spinner-border-sm me-2"></div>Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <!-- Kontrol Paginasi Kelas -->
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <div class="small text-muted fw-medium" id="kelas-sa-pagination-info"></div>
                            <ul class="pagination pagination-sm mb-0" id="kelas-sa-pagination"></ul>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- Modals -->
    <div class="modal fade" id="modalQRCode" tabindex="-1">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content shadow-lg border-0 text-center rounded-4">
                <div class="modal-header bg-info text-white border-0 p-3">
                    <h5 class="modal-title fw-bold" id="qr-modal-title">QR Code</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <h6 id="qr-nama-siswa" class="fw-bold mb-3 text-dark">Nama</h6>
                    <div id="qrcode-container" class="d-flex justify-content-center mb-3"></div>
                    <p class="text-muted small mb-0" id="qr-nisn-siswa">Data: -</p>
                </div>
                <div class="modal-footer border-0 justify-content-center p-2">
                    <button type="button" class="btn btn-light w-100 fw-bold shadow-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalStatus" tabindex="-1">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content shadow-lg border-0 text-center rounded-4">
                <div class="modal-body p-4">
                    <div id="status-icon-container" class="mb-3" style="font-size: 3.5rem;"></div>
                    <h5 id="status-title" class="fw-bold mb-2">Status</h5>
                    <p id="status-message" class="text-muted small mb-4"></p>
                    <button type="button" class="btn btn-primary w-100 fw-bold shadow-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalKonfirmasiHapus" tabindex="-1">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content shadow-lg border-0 text-center rounded-4">
                <div class="modal-body p-4">
                    <div class="mb-3 text-danger" style="font-size: 3.5rem;"><i class="fas fa-exclamation-circle"></i></div>
                    <h5 class="fw-bold mb-2">Hapus Data?</h5>
                    <p class="text-muted small mb-4">Apakah Anda yakin? Data yang dihapus tidak bisa dikembalikan.</p>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light w-100 fw-bold" data-bs-dismiss="modal">Batal</button>
                        <button type="button" id="btn-eksekusi-hapus" class="btn btn-danger w-100 fw-bold shadow-sm">Hapus</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL TAMBAH ADMIN -->
    <div class="modal fade" id="modalTambahAdmin" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="modal-header bg-primary text-white border-0 p-4">
                    <h5 class="modal-title fw-bold">Tambah Pengguna Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="form-tambah-admin" onsubmit="tambahAdmin(event)">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-12"><label class="form-label small fw-bold text-muted">Nama Lengkap</label><input type="text" name="name" class="form-control" required></div>
                            <div class="col-md-4"><label class="form-label small fw-bold text-muted">NPSN</label><input type="text" name="npsn" class="form-control" required></div>
                            <div class="col-md-4"><label class="form-label small fw-bold text-muted">NIK</label><input type="text" name="nik" class="form-control" required></div>
                            <div class="col-md-4"><label class="form-label small fw-bold text-muted">NIP</label><input type="text" name="nip" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label small fw-bold text-muted">Tempat Lahir</label><input type="text" name="tempat_lahir" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label small fw-bold text-muted">Tanggal Lahir</label><input type="date" name="tgl_lahir" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label small fw-bold text-muted">Status Kepegawaian</label>
                                <select name="status_pegawai" class="form-select" required>
                                    <option value="">-- Pilih Status --</option>
                                    <option value="PNS">PNS</option><option value="PPPK">PPPK</option>
                                    <option value="Honorer">Honorer</option><option value="GTY">Guru Tetap Yayasan</option>
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label small fw-bold text-muted">Pangkat / Golongan</label><input type="text" name="pangkat_golongan" class="form-control"></div>
                            <div class="col-12"><label class="form-label small fw-bold text-muted">Nama Satuan Pendidikan</label><input type="text" name="nama_satuan_pendidikan" class="form-control" placeholder="Contoh: SD Negeri 1 Nusantara"></div>
                            <div class="col-12"><hr class="my-2 border-light"></div>
                            <div class="col-md-6"><label class="form-label small fw-bold text-muted">Username Login</label><input type="text" name="username" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label small fw-bold text-muted">Password</label><input type="password" name="password" class="form-control" required></div>
                            <div class="col-12"><label class="form-label small fw-bold text-muted">Tentukan Hak Akses Role</label>
                                <select name="role" class="form-select" required>
                                    <option value="Admin">Kepala Sekolah (Admin)</option>
                                    <option value="Guru Kelas A">Guru Kelas A</option>
                                    <option value="Guru Kelas B">Guru Kelas B</option>
                                    <option value="Guru Kelas 1">Guru Kelas 1</option>
                                    <option value="Guru Kelas 2">Guru Kelas 2</option>
                                    <option value="Guru Kelas 3">Guru Kelas 3</option>
                                    <option value="Guru Kelas 4">Guru Kelas 4</option>
                                    <option value="Guru Kelas 5">Guru Kelas 5</option>
                                    <option value="Guru Kelas 6">Guru Kelas 6</option>
                                    <option value="Guru Kelas 6">Guru Kelas 7</option>
                                    <option value="Guru Kelas 6">Guru Kelas 8</option>
                                    <option value="Guru Kelas 6">Guru Kelas 9</option>
                                    <option value="Guru Kelas 6">Guru Kelas 10</option>
                                    <option value="Guru Kelas 6">Guru Kelas 11</option>
                                    <option value="Guru Kelas 6">Guru Kelas 12</option>
                                    <option value="Guru Agama Budha">Guru Agama Budha</option>
                                    <option value="Guru Agama Hindu">Guru Agama Hindu</option>
                                    <option value="Guru Agama Islam">Guru Agama Islam</option>
                                    <option value="Guru Agama Katolik">Guru Agama Katolik</option>
                                    <option value="Guru Agama Kristen">Guru Agama Kristen</option>
                                    <option value="Guru Bahasa Arab">Guru Bahasa Arab</option>
                                    <option value="Guru Bahasa Indonesia">Guru Bahasa Indonesia</option>
                                    <option value="Guru Bahasa Inggris">Guru Bahasa Inggris</option>
                                    <option value="Guru Bahasa Jawa">Guru Bahasa Jawa</option>
                                    <option value="Guru Bimbingan Konseling">Guru Bimbingan Konseling</option>
                                    <option value="Guru Biologi">Guru Biologi</option>
                                    <option value="Guru Ekonomi">Guru Ekonomi</option>
                                    <option value="Guru Fisika">Guru Fisika</option>
                                    <option value="Guru IPA">Guru IPA</option>
                                    <option value="Guru IPS">Guru IPS</option>
                                    <option value="Guru Matematika">Guru Matematika</option>
                                    <option value="Guru Pendidikan Khusus">Guru Pendidikan Khusus</option>
                                    <option value="Guru Penjasorkes">Guru Penjasorkes</option>
                                    <option value="Guru PPKN">Guru PPKN</option>
                                    <option value="Guru Prakarya Dan Kewirausahaan">Guru Prakarya Dan Kewirausahaan</option>
                                    <option value="Guru Sejarah">Guru Sejarah</option>
                                    <option value="Guru Seni Budaya">Guru Seni Budaya</option>
                                    <option value="Guru Seni Rupa">Guru Seni Rupa</option>
                                    <option value="Guru Sosiologi">Guru Sosiologi</option>
                                    <option value="Guru TIK">Guru TIK</option>
                                    <option value="Tenaga Administrasi Sekolah">Tenaga Administrasi Sekolah</option>
                                    <option value="Tutor">Tutor</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4">
                        <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4 fw-bold">Simpan Pengguna</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT ADMIN -->
    <div class="modal fade" id="modalEditAdmin" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="modal-header bg-warning border-0 p-4">
                    <h5 class="modal-title fw-bold text-white">Edit Data Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="form-edit-admin" onsubmit="simpanEditAdmin(event)">
                    <div class="modal-body p-4">
                        <input type="hidden" name="id" id="edit-admin-id">
                        <div class="row g-3">
                            <div class="col-12"><label class="form-label small fw-bold text-muted">Nama Lengkap</label><input type="text" name="name" class="form-control" id="edit-admin-nama" required></div>
                            <div class="col-md-4"><label class="form-label small fw-bold text-muted">NPSN</label><input type="text" name="npsn" class="form-control" id="edit-admin-npsn" required></div>
                            <div class="col-md-4"><label class="form-label small fw-bold text-muted">NIK</label><input type="text" name="nik" class="form-control" id="edit-admin-nik" required></div>
                            <div class="col-md-4"><label class="form-label small fw-bold text-muted">NIP</label><input type="text" name="nip" class="form-control" id="edit-admin-nip"></div>
                            <div class="col-md-6"><label class="form-label small fw-bold text-muted">Tempat Lahir</label><input type="text" name="tempat_lahir" class="form-control" id="edit-admin-tempat-lahir"></div>
                            <div class="col-md-6"><label class="form-label small fw-bold text-muted">Tanggal Lahir</label><input type="date" name="tgl_lahir" class="form-control" id="edit-admin-tgl-lahir"></div>
                            <div class="col-md-6"><label class="form-label small fw-bold text-muted">Status Kepegawaian</label>
                                <select name="status_pegawai" class="form-select" id="edit-admin-status-pegawai" required>
                                    <option value="">-- Pilih Status --</option>
                                    <option value="PNS">PNS</option><option value="PPPK">PPPK</option>
                                    <option value="Honorer">Honorer</option><option value="GTY">Guru Tetap Yayasan</option>
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label small fw-bold text-muted">Pangkat / Golongan</label><input type="text" name="pangkat_golongan" class="form-control" id="edit-admin-pangkat"></div>
                            <div class="col-12"><label class="form-label small fw-bold text-muted">Nama Satuan Pendidikan</label><input type="text" name="nama_satuan_pendidikan" class="form-control" id="edit-admin-satuan-pendidikan" placeholder="Contoh: SD Negeri 1 Nusantara"></div>
                            <div class="col-12"><hr class="my-2 border-light"></div>
                            <div class="col-md-6"><label class="form-label small fw-bold text-muted">Username Login</label><input type="text" name="username" class="form-control" id="edit-admin-username" required></div>
                            <div class="col-md-6"><label class="form-label small fw-bold text-muted">Ubah Password</label><input type="password" name="password" class="form-control" placeholder="(Kosongkan jika tak diubah)"></div>
                            <div class="col-12"><label class="form-label small fw-bold text-muted">Tentukan Hak Akses Role</label>
                                <select name="role" class="form-select" id="edit-admin-role" required>
                                    <option value="Admin">Kepala Sekolah (Admin)</option>
                                    <option value="Guru Kelas A">Guru Kelas A</option>
                                    <option value="Guru Kelas B">Guru Kelas B</option>
                                    <option value="Guru Kelas 1">Guru Kelas 1</option>
                                    <option value="Guru Kelas 2">Guru Kelas 2</option>
                                    <option value="Guru Kelas 3">Guru Kelas 3</option>
                                    <option value="Guru Kelas 4">Guru Kelas 4</option>
                                    <option value="Guru Kelas 5">Guru Kelas 5</option>
                                    <option value="Guru Kelas 6">Guru Kelas 6</option>
                                    <option value="Guru Kelas 6">Guru Kelas 7</option>
                                    <option value="Guru Kelas 6">Guru Kelas 8</option>
                                    <option value="Guru Kelas 6">Guru Kelas 9</option>
                                    <option value="Guru Kelas 6">Guru Kelas 10</option>
                                    <option value="Guru Kelas 6">Guru Kelas 11</option>
                                    <option value="Guru Kelas 6">Guru Kelas 12</option>
                                    <option value="Guru Agama Budha">Guru Agama Budha</option>
                                    <option value="Guru Agama Hindu">Guru Agama Hindu</option>
                                    <option value="Guru Agama Islam">Guru Agama Islam</option>
                                    <option value="Guru Agama Katolik">Guru Agama Katolik</option>
                                    <option value="Guru Agama Kristen">Guru Agama Kristen</option>
                                    <option value="Guru Bahasa Arab">Guru Bahasa Arab</option>
                                    <option value="Guru Bahasa Indonesia">Guru Bahasa Indonesia</option>
                                    <option value="Guru Bahasa Inggris">Guru Bahasa Inggris</option>
                                    <option value="Guru Bahasa Jawa">Guru Bahasa Jawa</option>
                                    <option value="Guru Bimbingan Konseling">Guru Bimbingan Konseling</option>
                                    <option value="Guru Biologi">Guru Biologi</option>
                                    <option value="Guru Ekonomi">Guru Ekonomi</option>
                                    <option value="Guru Fisika">Guru Fisika</option>
                                    <option value="Guru IPA">Guru IPA</option>
                                    <option value="Guru IPS">Guru IPS</option>
                                    <option value="Guru Matematika">Guru Matematika</option>
                                    <option value="Guru Pendidikan Khusus">Guru Pendidikan Khusus</option>
                                    <option value="Guru Penjasorkes">Guru Penjasorkes</option>
                                    <option value="Guru PPKN">Guru PPKN</option>
                                    <option value="Guru Prakarya Dan Kewirausahaan">Guru Prakarya Dan Kewirausahaan</option>
                                    <option value="Guru Sejarah">Guru Sejarah</option>
                                    <option value="Guru Seni Budaya">Guru Seni Budaya</option>
                                    <option value="Guru Seni Rupa">Guru Seni Rupa</option>
                                    <option value="Guru Sosiologi">Guru Sosiologi</option>
                                    <option value="Guru TIK">Guru TIK</option>
                                    <option value="Tenaga Administrasi Sekolah">Tenaga Administrasi Sekolah</option>
                                    <option value="Tutor">Tutor</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4">
                        <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning px-4 text-white fw-bold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts Inti -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        const loggedInUserId = <?= $is_logged_in ? $master_user['id'] : 'null' ?>;
        let usersDB = [];
        let dataSiswa = [];
        let dataKelasSA = [];
        let npsnSekolah = '-';

        // Variabel Navigasi Data Admin
        let currentPageAdmin = 1;
        const itemsPerPageAdmin = 10;
        
        // Variabel Navigasi Data Siswa (Super Admin)
        let currentPageSiswaSA = 1;
        const itemsPerPageSiswaSA = 10;
        
        // Variabel Navigasi Data Kelas (Super Admin)
        let currentPageKelasSA = 1;
        const itemsPerPageKelasSA = 10;

        // XSS Sanitizer Function
        function escapeHTML(str) {
            if (str === null || str === undefined) return '';
            return String(str).replace(/[&<>'"]/g, function(tag) {
                const chars = { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' };
                return chars[tag] || tag;
            });
        }

        function showStatus(isSuccess, title, msg) {
            const container = document.getElementById('status-icon-container');
            container.innerHTML = isSuccess ? '<i class="fas fa-check-circle text-success"></i>' : '<i class="fas fa-times-circle text-danger"></i>';
            document.getElementById('status-title').innerText = title;
            document.getElementById('status-title').className = `fw-bold mb-2 ${isSuccess ? 'text-success' : 'text-danger'}`;
            document.getElementById('status-message').innerText = msg;
            new bootstrap.Modal(document.getElementById('modalStatus')).show();
        }

        function switchPage(pageId) {
            document.querySelectorAll('.page-view').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.sidebar-nav a').forEach(el => el.classList.remove('active'));
            document.getElementById('page-' + pageId).classList.add('active');
            let nav = document.getElementById('nav-' + pageId);
            if(nav) nav.classList.add('active');
            
            const titles = { 'dashboard': 'Overview Dashboard', 'admin': 'Kelola Semua Pengguna', 'siswa': 'Master Data Siswa', 'kelas': 'Daftar Seluruh Kelas' };
            document.getElementById('page-title-display').innerText = titles[pageId] || 'Super Admin Panel';
            if (window.innerWidth <= 1024) {
                document.getElementById('mainSidebar').classList.remove('mob-active');
                document.getElementById('sidebarOverlay').classList.remove('active');
            }
        }

        function toggleSidebar() { 
            const sidebar = document.getElementById('mainSidebar');
            const container = document.querySelector('.pc-container');
            const overlay = document.getElementById('sidebarOverlay');
            if (window.innerWidth <= 1024) {
                sidebar.classList.toggle('mob-active');
                if(overlay) overlay.classList.toggle('active');
            } else {
                sidebar.classList.toggle('desktop-collapsed');
                container.classList.toggle('desktop-collapsed');
            }
        }

        async function loadPengaturan() {
            try {
                let res = await fetch('api.php?action=get_pengaturan');
                let data = await res.json();
                if(data && data.npsn) npsnSekolah = data.npsn;
            } catch(e) { console.error("Gagal memuat pengaturan", e); }
        }

        async function loadAdmins() {
            try {
                let res = await fetch('api.php?action=get_users');
                usersDB = await res.json();
                renderAdmins(); updateDashboardStats();
            } catch(e) { console.error("Gagal memuat data", e); }
        }

        async function loadSiswaSA() {
            try {
                let res = await fetch('api.php?action=get_siswa');
                dataSiswa = await res.json();
                renderSiswaSA();
            } catch(e) { console.error("Gagal memuat data siswa", e); }
        }
        
        async function loadKelasSA() {
            try {
                let res = await fetch('api.php?action=get_kelas');
                dataKelasSA = await res.json();
                renderKelasSA();
            } catch(e) { console.error("Gagal memuat data kelas", e); }
        }

        function updateDashboardStats() {
            const admins = usersDB.filter(u => u.role === 'Admin').length;
            const gurus = usersDB.filter(u => u.role !== 'Admin' && u.role !== 'Super Admin').length;
            document.getElementById('count-admin').innerText = admins;
            document.getElementById('count-guru').innerText = gurus;
        }

        // FUNGSI UMUM UNTUK PAGINATION
        function renderPaginationControls(containerId, totalPages, currentPage, functionName) {
            const container = document.getElementById(containerId);
            if (!container) return;
            if (totalPages <= 1) { container.innerHTML = ''; return; }

            let html = '';
            html += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}"><a class="page-link" href="#" onclick="event.preventDefault(); ${functionName}(${currentPage - 1})"><i class="fas fa-chevron-left"></i></a></li>`;
            
            let startPage = Math.max(1, currentPage - 2);
            let endPage = Math.min(totalPages, currentPage + 2);
            
            if (startPage > 1) {
                html += `<li class="page-item"><a class="page-link" href="#" onclick="event.preventDefault(); ${functionName}(1)">1</a></li>`;
                if (startPage > 2) html += `<li class="page-item disabled"><a class="page-link" href="#">...</a></li>`;
            }
            for (let i = startPage; i <= endPage; i++) {
                html += `<li class="page-item ${currentPage === i ? 'active' : ''}"><a class="page-link" href="#" onclick="event.preventDefault(); ${functionName}(${i})">${i}</a></li>`;
            }
            if (endPage < totalPages) {
                if (endPage < totalPages - 1) html += `<li class="page-item disabled"><a class="page-link" href="#">...</a></li>`;
                html += `<li class="page-item"><a class="page-link" href="#" onclick="event.preventDefault(); ${functionName}(${totalPages})">${totalPages}</a></li>`;
            }

            html += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}"><a class="page-link" href="#" onclick="event.preventDefault(); ${functionName}(${currentPage + 1})"><i class="fas fa-chevron-right"></i></a></li>`;
            container.innerHTML = html;
        }

        function changePageAdmin(page) {
            currentPageAdmin = page;
            renderAdmins();
        }
        
        function changePageSiswaSA(page) {
            currentPageSiswaSA = page;
            renderSiswaSA();
        }
        
        function changePageKelasSA(page) {
            currentPageKelasSA = page;
            renderKelasSA();
        }

        function generateQRPegawai(id) {
            const u = usersDB.find(x => String(x.id) === String(id));
            if(!u) return;
            const qrData = 'PEG-' + u.id;
            const nama = u.name || 'Pegawai';
            document.getElementById('qr-modal-title').innerText = `QR Code Pegawai`;
            document.getElementById('qr-nama-siswa').innerText = escapeHTML(nama);
            document.getElementById('qr-nisn-siswa').innerText = `Data QR: ${escapeHTML(qrData)}`;
            
            const container = document.getElementById('qrcode-container'); container.innerHTML = ''; 
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalQRCode'));
            modal.show();
            
            setTimeout(() => {
                container.innerHTML = '';
                new QRCode(container, { text: String(qrData), width: 180, height: 180, colorDark : "#000000", colorLight : "#ffffff", correctLevel : QRCode.CorrectLevel.H });
            }, 200);
        }

        function downloadQRPegawai(id) {
            const u = usersDB.find(x => String(x.id) === String(id));
            if(!u) return;
            const qrData = 'PEG-' + u.id; const nama = u.name || 'Pegawai';
            const tempDiv = document.createElement('div');
            tempDiv.style.position = 'absolute'; tempDiv.style.left = '-9999px';
            document.body.appendChild(tempDiv);
            new QRCode(tempDiv, { text: String(qrData), width: 300, height: 300, colorDark: "#000000", colorLight: "#ffffff", correctLevel: QRCode.CorrectLevel.H });

            setTimeout(() => {
                const canvas = tempDiv.querySelector('canvas'); const img = tempDiv.querySelector('img'); let dataUrl = '';
                if (canvas) dataUrl = canvas.toDataURL("image/png"); else if (img && img.src) dataUrl = img.src;
                if (dataUrl) {
                    const link = document.createElement('a'); link.href = dataUrl;
                    link.download = `QR_Pegawai_${nama.replace(/[^a-z0-9]/gi, '_').toLowerCase()}.png`;
                    document.body.appendChild(link); link.click(); document.body.removeChild(link);
                } else showStatus(false, "Gagal!", "Tidak dapat membuat file gambar QR Code.");
                document.body.removeChild(tempDiv);
            }, 600); 
        }

        function generateQRSiswaSA(id) {
            const s = dataSiswa.find(x => String(x.id) === String(id));
            if(!s) { showStatus(false, "Gagal", "Data Siswa tidak ditemukan."); return; }
            let qrData = 'SISWA-' + s.id; const namaSiswa = s.nama || 'Siswa';
            document.getElementById('qr-modal-title').innerText = 'QR Code Siswa';
            document.getElementById('qr-nama-siswa').innerText = escapeHTML(namaSiswa); 
            document.getElementById('qr-nisn-siswa').innerText = "Data QR: " + escapeHTML(qrData);
            
            const container = document.getElementById('qrcode-container'); container.innerHTML = ''; 
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalQRCode'));
            modal.show();
            
            setTimeout(() => {
                container.innerHTML = '';
                try { new QRCode(container, { text: String(qrData), width: 180, height: 180, colorDark : "#000000", colorLight : "#ffffff", correctLevel : QRCode.CorrectLevel.H }); } 
                catch(e) { console.error("QRCode Error:", e); showStatus(false, "Gagal", "Sistem gagal menyusun gambar QR Code."); }
            }, 300);
        }

        function downloadQRSiswaSA(id) {
            const s = dataSiswa.find(x => String(x.id) === String(id));
            if(!s) return;
            let qrData = 'SISWA-' + s.id; const namaSiswa = s.nama || 'Siswa';
            const tempDiv = document.createElement('div');
            tempDiv.style.position = 'absolute'; tempDiv.style.left = '-9999px';
            document.body.appendChild(tempDiv);
            
            try {
                new QRCode(tempDiv, { text: String(qrData), width: 300, height: 300, colorDark: "#000000", colorLight: "#ffffff", correctLevel : QRCode.CorrectLevel.H });
                setTimeout(() => {
                    const canvas = tempDiv.querySelector('canvas'); const img = tempDiv.querySelector('img'); let dataUrl = '';
                    if (canvas && canvas.width > 0) dataUrl = canvas.toDataURL("image/png"); else if (img && img.src && img.src.length > 10) dataUrl = img.src;
                    if (dataUrl) {
                        const link = document.createElement('a'); link.href = dataUrl;
                        link.download = `QR_Siswa_${namaSiswa.replace(/[^a-z0-9]/gi, '_').toLowerCase()}.png`;
                        document.body.appendChild(link); link.click(); document.body.removeChild(link);
                    } else showStatus(false, "Gagal!", "Tidak dapat membuat file gambar QR Code.");
                    if (document.body.contains(tempDiv)) document.body.removeChild(tempDiv);
                }, 600);
            } catch(e) {
                if (document.body.contains(tempDiv)) document.body.removeChild(tempDiv);
                showStatus(false, "Gagal!", "Sistem gagal menyusun gambar QR Code.");
            }
        }

        function renderAdmins() {
            const tbody = document.getElementById('table-admin-body'); let html = '';
            const infoLabel = document.getElementById('admin-pagination-info');
            const paginationContainer = document.getElementById('admin-pagination');
            
            let filtered = usersDB.filter(u => u.role !== 'Super Admin');
            const searchInput = document.getElementById('search-admin');
            if (searchInput) {
                const searchVal = searchInput.value.toLowerCase();
                if (searchVal) {
                    filtered = filtered.filter(u => 
                        (u.name && u.name.toLowerCase().includes(searchVal)) || 
                        (u.username && u.username.toLowerCase().includes(searchVal)) ||
                        (u.role && u.role.toLowerCase().includes(searchVal)) ||
                        (u.npsn && u.npsn.toLowerCase().includes(searchVal)) ||
                        (u.nama_satuan_pendidikan && u.nama_satuan_pendidikan.toLowerCase().includes(searchVal))
                    );
                }
            }

            if(filtered.length === 0) {
                html = '<tr><td colspan="10" class="text-center py-5 text-muted small">Tidak ada data pengguna yang cocok.</td></tr>';
                if (infoLabel) infoLabel.innerText = 'Menampilkan 0 data';
                if (paginationContainer) paginationContainer.innerHTML = '';
            } else {
                // Logika Pagination
                const totalPages = Math.ceil(filtered.length / itemsPerPageAdmin);
                if (currentPageAdmin > totalPages) currentPageAdmin = totalPages;
                if (currentPageAdmin < 1) currentPageAdmin = 1;

                const startIndex = (currentPageAdmin - 1) * itemsPerPageAdmin;
                const endIndex = startIndex + itemsPerPageAdmin;
                const currentData = filtered.slice(startIndex, endIndex);

                currentData.forEach((u, i) => {
                    let actualIndex = startIndex + i + 1;
                    let roleBadge = u.role === 'Admin' ? 'bg-info' : 'bg-success';
                    let displayRole = u.role === 'Admin' ? 'Kepala Sekolah' : u.role;
                    let displayNpsn = u.npsn ? u.npsn : npsnSekolah;

                    let delBtn = u.id == loggedInUserId 
                        ? '<span class="badge bg-light text-muted border px-2 py-1"><i class="fas fa-ban me-1"></i>Anda</span>' 
                        : `<button class="btn btn-sm btn-light text-danger shadow-sm border" onclick="confirmDelete('${escapeHTML(u.id)}')" title="Hapus Akun"><i class="fas fa-trash"></i></button>`;
                    
                    html += `<tr>
                        <td class="py-3">${actualIndex}</td>
                        <td class="py-3 fw-bold text-primary">${escapeHTML(u.id)}</td>
                        <td class="py-3 fw-bold text-primary">${escapeHTML(u.id)}</td>
                        <td class="text-start py-3 fw-bold">${escapeHTML(u.name)}</td>
                        <td class="py-3"><span class="small fw-medium text-dark">${escapeHTML(u.nama_satuan_pendidikan) || '-'}</span></td>
                        <td class="py-3"><span class="badge bg-secondary bg-opacity-10 text-dark border px-2 py-1">${escapeHTML(displayNpsn)}</span></td>
                        <td class="py-3"><div class="small text-muted">NIP: ${escapeHTML(u.nip)||'-'}<br>NIK: ${escapeHTML(u.nik)||'-'}</div></td>
                        <td class="py-3"><code>${escapeHTML(u.username)}</code></td>
                        <td class="py-3"><span class="badge ${roleBadge} px-3 py-2 rounded-pill">${escapeHTML(displayRole)}</span></td>
                        <td class="py-3 text-end pe-4 text-nowrap">
                            <button class="btn btn-sm btn-light text-info shadow-sm border me-1" onclick="generateQRPegawai('${escapeHTML(u.id)}')" title="Tampilkan QR Code"><i class="fas fa-qrcode"></i></button>
                            <button class="btn btn-sm btn-light text-success shadow-sm border me-1" onclick="downloadQRPegawai('${escapeHTML(u.id)}')" title="Download QR Code"><i class="fas fa-download"></i></button>
                            <button class="btn btn-sm btn-light text-warning shadow-sm border me-1" onclick="bukaEditAdmin('${escapeHTML(u.id)}')" title="Edit Data"><i class="fas fa-edit"></i></button>
                            ${delBtn}
                        </td>
                    </tr>`;
                });
                
                // Update Teks Info dan Tombol Paginasi
                if (infoLabel) {
                    let endInfo = endIndex > filtered.length ? filtered.length : endIndex;
                    infoLabel.innerText = `Menampilkan ${startIndex + 1}-${endInfo} dari ${filtered.length} pengguna`;
                }
                renderPaginationControls('admin-pagination', totalPages, currentPageAdmin, 'changePageAdmin');
            }
            tbody.innerHTML = html;
        }

        function renderSiswaSA() {
            const tbody = document.getElementById('table-siswa-sa-body'); let html = '';
            const infoLabel = document.getElementById('siswa-sa-pagination-info');
            const paginationContainer = document.getElementById('siswa-sa-pagination');

            let filtered = dataSiswa;
            const searchInput = document.getElementById('search-siswa-sa');
            if (searchInput) {
                const searchVal = searchInput.value.toLowerCase();
                if (searchVal) {
                    filtered = filtered.filter(s => 
                        (s.id && String(s.id).includes(searchVal)) ||
                        (s.nama && s.nama.toLowerCase().includes(searchVal)) || 
                        (s.nisn && s.nisn.toLowerCase().includes(searchVal)) ||
                        (s.npsn && s.npsn.toLowerCase().includes(searchVal))
                    );
                }
            }

            if(filtered.length === 0) {
                html = '<tr><td colspan="9" class="text-center py-5 text-muted small">Tidak ada data siswa ditemukan.</td></tr>';
                if (infoLabel) infoLabel.innerText = 'Menampilkan 0 data';
                if (paginationContainer) paginationContainer.innerHTML = '';
            } else {
                // Logika Pagination Siswa
                const totalPages = Math.ceil(filtered.length / itemsPerPageSiswaSA);
                if (currentPageSiswaSA > totalPages) currentPageSiswaSA = totalPages;
                if (currentPageSiswaSA < 1) currentPageSiswaSA = 1;

                const startIndex = (currentPageSiswaSA - 1) * itemsPerPageSiswaSA;
                const endIndex = startIndex + itemsPerPageSiswaSA;
                const currentData = filtered.slice(startIndex, endIndex);

                currentData.forEach((s, i) => {
                    let actualIndex = startIndex + i + 1;
                    let displayNpsn = s.npsn ? s.npsn : npsnSekolah;
                    html += `<tr>
                        <td class="py-3">${actualIndex}</td>
                        <td class="py-3 fw-bold text-primary">${escapeHTML(s.id)}</td>
                        <td class="py-3"><span class="badge bg-secondary bg-opacity-10 text-dark border px-2 py-1">${escapeHTML(displayNpsn)}</span></td>
                        <td class="py-3">${escapeHTML(s.nisn) || '-'}</td>
                        <td class="text-start py-3 fw-bold">${escapeHTML(s.nama)}</td>
                        <td class="py-3">${escapeHTML(s.nik) || '-'}</td>
                        <td class="py-3">${escapeHTML(s.jk) || '-'}</td>
                        <td class="py-3">${escapeHTML(s.kelas)}</td>
                        <td class="py-3 text-end pe-4 text-nowrap">
                            <button class="btn btn-sm btn-light text-info shadow-sm border me-1" onclick="generateQRSiswaSA('${escapeHTML(s.id)}')" title="Tampilkan QR Code"><i class="fas fa-qrcode"></i> QR</button>
                            <button class="btn btn-sm btn-light text-success shadow-sm border me-1" onclick="downloadQRSiswaSA('${escapeHTML(s.id)}')" title="Download QR Code"><i class="fas fa-download"></i> Unduh</button>
                            <button class="btn btn-sm btn-light text-danger shadow-sm border" onclick="confirmDeleteSiswa('${escapeHTML(s.id)}')" title="Hapus Siswa"><i class="fas fa-trash"></i> Hapus</button>
                        </td>
                    </tr>`;
                });
                
                // Update Teks Info dan Tombol Paginasi
                if (infoLabel) {
                    let endInfo = endIndex > filtered.length ? filtered.length : endIndex;
                    infoLabel.innerText = `Menampilkan ${startIndex + 1}-${endInfo} dari ${filtered.length} siswa`;
                }
                renderPaginationControls('siswa-sa-pagination', totalPages, currentPageSiswaSA, 'changePageSiswaSA');
            }
            tbody.innerHTML = html;
        }
        
        function renderKelasSA() {
            const tbody = document.getElementById('table-kelas-sa-body'); let html = '';
            const infoLabel = document.getElementById('kelas-sa-pagination-info');
            const paginationContainer = document.getElementById('kelas-sa-pagination');

            let filtered = dataKelasSA;
            const searchInput = document.getElementById('search-kelas-sa');
            if (searchInput) {
                const searchVal = searchInput.value.toLowerCase();
                if (searchVal) {
                    filtered = filtered.filter(k => 
                        (k.id_kelas && String(k.id_kelas).includes(searchVal)) ||
                        (k.nama_kelas && k.nama_kelas.toLowerCase().includes(searchVal)) || 
                        (k.nama_sekolah && k.nama_sekolah.toLowerCase().includes(searchVal)) ||
                        (k.npsn && k.npsn.toLowerCase().includes(searchVal))
                    );
                }
            }

            if(filtered.length === 0) {
                html = '<tr><td colspan="6" class="text-center py-5 text-muted small">Tidak ada data kelas ditemukan.</td></tr>';
                if (infoLabel) infoLabel.innerText = 'Menampilkan 0 data';
                if (paginationContainer) paginationContainer.innerHTML = '';
            } else {
                // Logika Pagination Kelas
                const totalPages = Math.ceil(filtered.length / itemsPerPageKelasSA);
                if (currentPageKelasSA > totalPages) currentPageKelasSA = totalPages;
                if (currentPageKelasSA < 1) currentPageKelasSA = 1;

                const startIndex = (currentPageKelasSA - 1) * itemsPerPageKelasSA;
                const endIndex = startIndex + itemsPerPageKelasSA;
                const currentData = filtered.slice(startIndex, endIndex);

                currentData.forEach((k, i) => {
                    let actualIndex = startIndex + i + 1;
                    html += `<tr>
                        <td class="py-3">${actualIndex}</td>
                        <td class="py-3 fw-bold text-primary">${escapeHTML(k.id_kelas)}</td>
                        <td class="py-3"><span class="badge bg-secondary bg-opacity-10 text-dark border px-2 py-1">${escapeHTML(k.npsn)}</span></td>
                        <td class="text-start py-3">${escapeHTML(k.nama_sekolah) || '-'}</td>
                        <td class="py-3 fw-bold text-primary">${escapeHTML(k.nama_kelas)}</td>
                        <td class="py-3 text-end pe-4 text-nowrap">
                            <button class="btn btn-sm btn-light text-danger shadow-sm border" onclick="confirmDeleteKelas('${escapeHTML(k.id_kelas)}')" title="Hapus Kelas"><i class="fas fa-trash"></i> Hapus</button>
                        </td>
                    </tr>`;
                });
                
                // Update Teks Info dan Tombol Paginasi
                if (infoLabel) {
                    let endInfo = endIndex > filtered.length ? filtered.length : endIndex;
                    infoLabel.innerText = `Menampilkan ${startIndex + 1}-${endInfo} dari ${filtered.length} kelas`;
                }
                renderPaginationControls('kelas-sa-pagination', totalPages, currentPageKelasSA, 'changePageKelasSA');
            }
            tbody.innerHTML = html;
        }

        async function tambahAdmin(e) { 
            e.preventDefault();
            const fd = new FormData(e.target); fd.append('action', 'add_user');
            try {
                let res = await fetch('api.php', { method: 'POST', body: fd });
                let data = await res.json();
                if(data.status === 'success') { 
                    await loadAdmins(); e.target.reset(); 
                    bootstrap.Modal.getInstance(document.getElementById('modalTambahAdmin')).hide(); 
                    showStatus(true, "Berhasil!", "Pengguna baru telah ditambahkan ke sistem."); 
                } else showStatus(false, "Gagal!", data.msg || "Terjadi kesalahan saat menyimpan data.");
            } catch(e) { showStatus(false, "Gagal!", "Koneksi ke server bermasalah."); }
        }

        function bukaEditAdmin(id) {  
            const u = usersDB.find(x => String(x.id) === String(id));
            if(u) {
                document.getElementById('edit-admin-id').value = u.id; 
                document.getElementById('edit-admin-nama').value = u.name; 
                document.getElementById('edit-admin-npsn').value = u.npsn || ''; 
                document.getElementById('edit-admin-nik').value = u.nik || ''; 
                document.getElementById('edit-admin-nip').value = u.nip || ''; 
                document.getElementById('edit-admin-tempat-lahir').value = u.tempat_lahir || ''; 
                document.getElementById('edit-admin-tgl-lahir').value = u.tgl_lahir || ''; 
                document.getElementById('edit-admin-status-pegawai').value = u.status_pegawai || ''; 
                document.getElementById('edit-admin-pangkat').value = u.pangkat_golongan || ''; 
                document.getElementById('edit-admin-satuan-pendidikan').value = u.nama_satuan_pendidikan || ''; 
                document.getElementById('edit-admin-username').value = u.username; 
                document.getElementById('edit-admin-role').value = u.role === 'Admin' ? 'Admin' : u.role; 
                new bootstrap.Modal(document.getElementById('modalEditAdmin')).show();
            }
        }

        async function simpanEditAdmin(e) {  
            e.preventDefault(); 
            const fd = new FormData(e.target); fd.append('action', 'edit_user'); 
            try {
                let res = await fetch('api.php', { method: 'POST', body: fd });
                let data = await res.json();
                if(data.status === 'success') { 
                    await loadAdmins(); 
                    bootstrap.Modal.getInstance(document.getElementById('modalEditAdmin')).hide(); 
                    e.target.reset(); showStatus(true, "Terupdate!", "Informasi pengguna berhasil diperbarui."); 
                } else showStatus(false, "Gagal!", data.msg || "Terjadi kesalahan saat memproses data.");
            } catch(e) { showStatus(false, "Gagal!", "Koneksi ke server bermasalah."); }
        }

        let deleteId = null;
        let deleteType = 'admin'; // Indikator apakah yang dihapus user, siswa, atau kelas

        function confirmDelete(id) { 
            deleteId = id; 
            deleteType = 'admin';
            new bootstrap.Modal(document.getElementById('modalKonfirmasiHapus')).show(); 
        }

        function confirmDeleteSiswa(id) {
            deleteId = id;
            deleteType = 'siswa';
            new bootstrap.Modal(document.getElementById('modalKonfirmasiHapus')).show();
        }
        
        function confirmDeleteKelas(id) {
            deleteId = id;
            deleteType = 'kelas';
            new bootstrap.Modal(document.getElementById('modalKonfirmasiHapus')).show();
        }

        document.getElementById('btn-eksekusi-hapus').addEventListener('click', async () => { 
            const fd = new FormData(); 
            let actionName = 'delete_user';
            
            if (deleteType === 'siswa') actionName = 'delete_siswa';
            else if (deleteType === 'kelas') actionName = 'delete_kelas';
            
            fd.append('action', actionName); 
            fd.append('id', deleteId); 
            if (deleteType === 'kelas') fd.append('id_kelas', deleteId); // Antisipasi keamanan parameter key di API
            
            try {
                let res = await fetch('api.php', { method: 'POST', body: fd }); 
                if((await res.json()).status === 'success') { 
                    if (deleteType === 'siswa') {
                        await loadSiswaSA();
                    } else if (deleteType === 'kelas') {
                        await loadKelasSA();
                    } else {
                        await loadAdmins(); 
                    }
                    bootstrap.Modal.getInstance(document.getElementById('modalKonfirmasiHapus')).hide(); 
                    
                    let successMsg = "Data pengguna berhasil dihapus secara permanen.";
                    if (deleteType === 'siswa') successMsg = "Data siswa berhasil dihapus secara permanen.";
                    else if (deleteType === 'kelas') successMsg = "Data kelas berhasil dihapus secara permanen.";
                    
                    showStatus(true, "Terhapus!", successMsg); 
                } 
            } catch(e) { showStatus(false, "Gagal!", "Koneksi ke server bermasalah."); }
        });

        // --- SISTEM PROTEKSI TOMBOL BACK (KEMBALI) ---
        // 1. Mengunci riwayat saat ini agar user tidak terlempar ke halaman sebelumnya (index.php)
        window.history.pushState(null, null, window.location.href);
        window.addEventListener('popstate', function(event) {
            window.history.pushState(null, null, window.location.href);
        });

        // 2. Memastikan halaman memuat ulang jika diakses dari Cache Memori (BFCache) browser
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
        // ----------------------------------------------

        document.addEventListener('DOMContentLoaded', async () => {
            await loadPengaturan();
            await loadAdmins();
            await loadSiswaSA();
            await loadKelasSA();
        });
    </script>
    <?php endif; ?>
</body>
</html>