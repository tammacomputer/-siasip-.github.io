<?php
session_start();

// Proses Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIASIP | E-Absensi | Sistem Absensi Siswa & Pegawai</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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

        body { background-color: var(--pc-body-bg); font-family: 'Inter', sans-serif; color: #37474f; overflow-x: hidden; }

        /* Sidebar Layout */
        .pc-sidebar { width: var(--pc-sidebar-width); background: var(--pc-sidebar-background); height: 100vh; position: fixed; top: 0; left: 0; z-index: 1025; box-shadow: 1px 0 20px 0 rgba(0, 0, 0, 0.05); transition: all 0.3s ease-in-out; }
        .pc-sidebar .sidebar-header { height: var(--pc-sidebar-header-height); display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 15px 10px; border-bottom: 1px solid #f1f1f1; position: relative; }
        .pc-sidebar .sidebar-header .logo-img { max-height: 50px; margin-bottom: 10px; margin-right: 0; border-radius: 4px; }
        .sidebar-nav { padding: 15px 10px; height: calc(100vh - var(--pc-sidebar-header-height)); overflow-y: auto; }
        .nav-label { text-transform: uppercase; font-size: 11px; font-weight: 700; color: #adb5bd; padding: 15px 15px 5px; letter-spacing: 0.5px; }
        .sidebar-nav a { display: flex; align-items: center; padding: 12px 15px; color: var(--pc-sidebar-color); text-decoration: none; border-radius: 8px; margin-bottom: 4px; font-weight: 500; transition: all 0.2s; cursor: pointer; }
        .sidebar-nav a i { margin-right: 12px; font-size: 18px; width: 24px; text-align: center; }
        .sidebar-nav a:hover, .sidebar-nav a.active { color: var(--pc-primary); background: var(--pc-primary-light); }
        .logout-btn-nav { color: #dc3545 !important; margin-top: 20px !important; }
        .logout-btn-nav:hover { background: #fff0f0 !important; }

        /* Main Content Layout */
        .pc-container { margin-left: var(--pc-sidebar-width); min-height: 100vh; transition: all 0.3s ease-in-out; }
        .pc-header { height: var(--pc-header-height); background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(8px); position: sticky; top: 0; z-index: 1024; display: flex; align-items: center; padding: 0 30px; justify-content: space-between; border-bottom: 1px solid #f1f1f1; }
        .pc-content { padding: 25px 30px; }

        .card { border: none; box-shadow: 0 1px 20px 0 rgba(69, 90, 100, 0.08); border-radius: 12px; margin-bottom: 24px; }
        .card-header { background: transparent; border-bottom: 1px solid #f1f1f1; padding: 15px 20px; font-weight: 600; }

        .modal.fade .modal-dialog { transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.2s linear; transform: scale(0.85) translateY(-20px); opacity: 0; }
        .modal.show .modal-dialog { transform: scale(1) translateY(0); opacity: 1; }

        .btn { transition: all 0.2s ease-in-out; }
        .btn:active { transform: scale(0.95); }
        .table-hover tbody tr { transition: background 0.2s; }

        .stat-card { transition: transform 0.3s; border-left: 4px solid transparent; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card.primary { border-left-color: var(--pc-primary); }
        .stat-card.success { border-left-color: #2ecc71; }
        .stat-card.warning { border-left-color: #f1c40f; }

        .icon-box { width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 24px; }

        .profile-label { font-size: 12px; color: #adb5bd; font-weight: 700; text-transform: uppercase; margin-bottom: 2px; }
        .profile-value { font-size: 15px; color: #37474f; font-weight: 500; margin-bottom: 15px; }

        .page-view { display: none; }
        .page-view.active { display: block; animation: pc-fade 0.4s ease; }

        @keyframes pc-fade { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        @media (min-width: 1025px) { .pc-sidebar.desktop-collapsed { left: calc(var(--pc-sidebar-width) * -1); } .pc-container.desktop-collapsed { margin-left: 0; } }
        @media (max-width: 1024px) { .pc-sidebar { left: calc(var(--pc-sidebar-width) * -1); } .pc-container { margin-left: 0; } .pc-sidebar.mob-active { left: 0; } }

        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0, 0, 0, 0.4); backdrop-filter: blur(2px); z-index: 1024; opacity: 0; visibility: hidden; transition: all 0.3s ease; }
        .sidebar-overlay.active { opacity: 1; visibility: visible; }

        @media print {
            @page { size: landscape; margin: 15mm; } 
            .pc-sidebar, .pc-header, .btn, .no-print, .sidebar-overlay, .form-switch { display: none !important; }
            .pc-container { margin-left: 0 !important; }
            .pc-content { padding: 0 !important; }
            .card { border: none !important; box-shadow: none !important; margin: 0 !important;}
            .table-responsive { overflow: visible !important; max-height: none !important; border: none !important; }
            .sticky-top { position: static !important; }
            body { background: #fff !important; color: #000 !important; }
            .table-laporan-cetak th, .table-laporan-cetak td { padding: 4px 2px !important; font-size: 9px !important; border: 1px solid #000 !important; }
            .table-laporan-cetak th { background-color: #f8f9fa !important; }
        }
        
        #qrcode-container img { margin: 0 auto; border-radius: 8px; padding: 10px; background: #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .logo-preview-box { width: 150px; height: 150px; border: 2px dashed #ddd; border-radius: 8px; display: flex; align-items: center; justify-content: center; overflow: hidden; background: #f8f9fa; }
        .logo-preview-box img { max-width: 100%; max-height: 100%; object-fit: contain; }
        #modalStatus { z-index: 9999 !important; }
    </style>
</head>
<body>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
    <div class="pc-sidebar" id="mainSidebar">
        <div class="sidebar-header">
            <button class="btn btn-sm btn-light d-lg-none position-absolute top-0 end-0 m-2" onclick="toggleSidebar()"><i class="fas fa-times text-danger"></i></button>
            <img src="logo.png" alt="Logo Sekolah" id="sidebar-logo" class="logo-img" onerror="this.src='https://image2url.com/r2/default/images/1774696680627-3e01cfd3-16ff-4900-bdd3-f6871ccfa61e.png'">
            <h5 class="mb-0 fw-bold text-primary text-center" id="sidebar-title">SIASIP | E-Absensi</h5>
        </div>
        <div class="sidebar-nav">
            <div class="nav-label">Navigasi Utama</div>
            <a onclick="switchPage('dashboard')" id="nav-dashboard" class="active"><i class="fas fa-home"></i> Dashboard</a>
            
            <div id="admin-only-section" style="display: none;">
                <div class="nav-label">Administrasi</div>
                <a onclick="switchPage('pengaturan')" id="nav-pengaturan"><i class="fas fa-cogs"></i> Konfigurasi</a>
                <a onclick="switchPage('pengaturan-kelas')" id="nav-pengaturan-kelas"><i class="fas fa-chalkboard"></i> Pengaturan Kelas</a>
            </div>

            <!-- Menu Dropdown Master Data (Menggabungkan Pengguna & Siswa) -->
            <div class="nav-label">Data Sekolah</div>
            <a data-bs-toggle="collapse" href="#collapseMasterData" role="button" aria-expanded="false" aria-controls="collapseMasterData" class="d-flex justify-content-between align-items-center">
                <span><i class="fas fa-database"></i> Master Data</span>
                <i class="fas fa-chevron-down" style="font-size: 12px; margin-right: 0; width: auto;"></i>
            </a>
            <div class="collapse" id="collapseMasterData">
                <div class="rounded mb-2" style="background-color: var(--pc-primary-light); padding: 5px 0;">
                    <div id="menu-admin-pengguna" style="display: none;">
                        <a onclick="switchPage('admin')" id="nav-admin" style="padding-left: 25px; margin-bottom: 2px;"><i class="fas fa-user-shield"></i> Daftar Pengguna Sistem</a>
                    </div>
                    <a onclick="switchPage('siswa')" id="nav-siswa" style="padding-left: 25px; margin-bottom: 0;"><i class="fas fa-user-graduate"></i> Data Siswa</a>
                </div>
            </div>

            <!-- Menu Dropdown Data Absensi -->
            <a data-bs-toggle="collapse" href="#collapseAbsensi" role="button" aria-expanded="false" aria-controls="collapseAbsensi" class="d-flex justify-content-between align-items-center mt-2">
                <span><i class="fas fa-calendar-check"></i> Data Absensi</span>
                <i class="fas fa-chevron-down" style="font-size: 12px; margin-right: 0; width: auto;"></i>
            </a>
            <div class="collapse" id="collapseAbsensi">
                <div class="rounded mb-2" style="background-color: var(--pc-primary-light); padding: 5px 0;">
                    <div id="menu-pegawai-admin" style="display: none;">
                        <a onclick="switchPage('pegawai')" id="nav-pegawai" style="padding-left: 25px; margin-bottom: 2px;"><i class="fas fa-user-tie"></i> Absen Pegawai</a>
                    </div>
                    <a onclick="switchPage('input-absensi')" id="nav-input-absensi" style="padding-left: 25px; margin-bottom: 0;"><i class="fas fa-user-edit"></i> Absen Siswa</a>
                </div>
            </div>

            <!-- Menu Dropdown Laporan Absensi -->
            <a data-bs-toggle="collapse" href="#collapseLaporan" role="button" aria-expanded="false" aria-controls="collapseLaporan" class="d-flex justify-content-between align-items-center">
                <span><i class="fas fa-file-invoice"></i> Laporan Absensi</span>
                <i class="fas fa-chevron-down" style="font-size: 12px; margin-right: 0; width: auto;"></i>
            </a>
            <div class="collapse" id="collapseLaporan">
                <div class="rounded mb-2" style="background-color: var(--pc-primary-light); padding: 5px 0;">
                    <div id="menu-laporan-pegawai-admin" style="display: none;">
                        <a onclick="switchPage('laporan-pegawai')" id="nav-laporan-pegawai" style="padding-left: 25px; margin-bottom: 2px;"><i class="fas fa-user-tie"></i> Laporan Pegawai</a>
                    </div>
                    <a onclick="switchPage('laporan')" id="nav-laporan" style="padding-left: 25px; margin-bottom: 0;"><i class="fas fa-user-graduate"></i> Laporan Siswa</a>
                </div>
            </div>

            <div class="nav-label">Akun</div>
            <a onclick="logoutApp()" class="logout-btn-nav"><i class="fas fa-sign-out-alt"></i> Keluar Sistem</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="pc-container">
        <!-- Header -->
        <header class="pc-header">
            <div class="d-flex align-items-center">
                <button class="btn btn-light me-3" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h5 class="mb-0 fw-semibold text-muted" id="page-title-display">Dashboard Overview</h5>
            </div>
            <div class="d-flex align-items-center">
                <div class="text-end me-3 d-none d-md-block">
                    <div class="fw-bold small" id="display-nama-user">Memuat...</div>
                    <div class="text-muted small" id="display-role-user">Role</div>
                </div>
                <div class="bg-primary-light p-2 rounded-circle text-primary"><i class="fas fa-user"></i></div>
            </div>
        </header>

        <main class="pc-content">
            
            <!-- DASHBOARD PAGE -->
            <div id="page-dashboard" class="page-view active">
                <div class="row g-4 mb-4">
                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card primary h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="icon-box bg-primary-light text-primary me-3"><i class="fas fa-users"></i></div>
                                    <div>
                                        <p class="text-muted mb-1 small fw-bold text-uppercase">Total Siswa</p>
                                        <h3 class="mb-0 fw-bold" id="dash-total-siswa">0</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Kartu Total Pegawai (Khusus Admin) -->
                    <div class="col-xl-3 col-md-6" id="dash-card-pegawai" style="display: none;">
                        <div class="card stat-card info h-100" style="border-left-color: #0dcaf0;">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="icon-box text-info me-3" style="background: #e0f8fd; color: #0dcaf0 !important;"><i class="fas fa-user-tie"></i></div>
                                    <div>
                                        <p class="text-muted mb-1 small fw-bold text-uppercase">Total Pegawai</p>
                                        <h3 class="mb-0 fw-bold" id="dash-total-pegawai">0</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card success h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="icon-box bg-light-success text-success me-3" style="background: #e8f7ee; color: #2ecc71 !important;"><i class="fas fa-user-check"></i></div>
                                    <div>
                                        <p class="text-muted mb-1 small fw-bold text-uppercase">Hadir Hari Ini</p>
                                        <h3 class="mb-0 fw-bold" id="dash-hadir">0</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card warning h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="icon-box bg-light-warning text-warning me-3" style="background: #fff8e6; color: #f1c40f !important;"><i class="fas fa-user-times"></i></div>
                                    <div>
                                        <p class="text-muted mb-1 small fw-bold text-uppercase">Absen (Tdk Hadir)</p>
                                        <h3 class="mb-0 fw-bold" id="dash-absen">0</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-12">
                        <div class="card">
                            <div class="card-header d-flex align-items-center bg-light">
                                <i class="fas fa-id-card me-2 text-primary"></i><span class="fw-bold">Profil Saya (Data Real-time)</span>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4 text-center border-end d-flex flex-column align-items-center justify-content-center p-4">
                                        <div class="bg-primary-light rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 100px; height: 100px;">
                                            <i class="fas fa-user-tie fa-4x text-primary"></i>
                                        </div>
                                        <h4 class="fw-bold mb-1" id="prof-nama">Nama Pegawai</h4>
                                        <span class="badge bg-primary px-3 py-2 mb-3" id="prof-role">Role Akses</span>
                                        <p class="text-muted small mb-0"><i class="fas fa-clock me-1"></i> Sesi Aktif Anda</p>
                                    </div>
                                    <div class="col-md-8 p-4">
                                        <div class="row">
                                            <div class="col-sm-6">
                                                <div class="profile-label"><i class="bi bi-person-vcard text-primary me-2 fs-6"></i>NIK</div>
                                                <div class="profile-value" id="prof-nik">-</div>
                                                <div class="profile-label"><i class="bi bi-person-badge text-success me-2 fs-6"></i>NIP</div>
                                                <div class="profile-value" id="prof-nip">-</div>
                                                <div class="profile-label"><i class="bi bi-shield-lock text-info me-2 fs-6"></i>Username</div>
                                                <div class="profile-value"><code><span id="prof-username">-</span></code></div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="profile-label"><i class="bi bi-calendar2-heart text-warning me-2 fs-6"></i>Tempat, Tanggal Lahir</div>
                                                <div class="profile-value" id="prof-ttl">-</div>
                                                <div class="profile-label"><i class="bi bi-briefcase text-danger me-2 fs-6"></i>Status Kepegawaian</div>
                                                <div class="profile-value" id="prof-status">-</div>
                                                <div class="profile-label"><i class="bi bi-award text-secondary me-2 fs-6"></i>Pangkat / Golongan</div>
                                                <div class="profile-value" id="prof-pangkat">-</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabel Data Pegawai Terbaru di Dashboard (Khusus Admin) -->
                <div class="row" id="tabel-dashboard-pegawai-container" style="display: none;">
                    <div class="col-xl-12 mt-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center bg-light">
                                <div><i class="fas fa-users-cog me-2 text-primary"></i><span class="fw-bold">Data Pegawai Sistem (Guru / Staf)</span></div>
                                <button class="btn btn-sm btn-outline-primary" onclick="switchPage('admin')">Lihat Semua <i class="fas fa-arrow-right ms-1"></i></button>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive border rounded" style="max-height: 300px; overflow-y: auto;">
                                    <table class="table table-hover align-middle mb-0 text-center">
                                        <thead class="table-light sticky-top" style="z-index: 2;">
                                            <tr>
                                                <th>No</th>
                                                <th class="text-start">Nama Pegawai</th>
                                                <th>NIP / NIK</th>
                                                <th>Username Login</th>
                                                <th>Status Kepegawaian</th>
                                                <th>Hak Akses / Role</th>
                                            </tr>
                                        </thead>
                                        <tbody id="table-dashboard-pegawai-body">
                                            <tr><td colspan="6" class="text-center py-4"><div class="spinner-border text-primary spinner-border-sm align-middle me-2" role="status"></div><span class="text-muted small fw-bold align-middle">Memuat Data...</span></td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- PENGATURAN KELAS PAGE -->
            <div id="page-pengaturan-kelas" class="page-view">
                <div class="row">
                    <div class="col-xl-10 mx-auto">
                        <div class="card">
                            <div class="card-header bg-light d-flex align-items-center">
                                <i class="fas fa-chalkboard text-primary me-2"></i><span class="fw-bold">Manajemen Data Kelas</span>
                            </div>
                            <div class="card-body p-4">
                                <div class="row">
                                    <!-- Form Input Kelas -->
                                    <div class="col-md-5 mb-4 mb-md-0 border-end pe-md-4">
                                        <h6 class="fw-bold mb-3"><i class="fas fa-plus-circle text-success me-2"></i>Tambah Kelas Baru</h6>
                                        <form id="form-pengaturan-kelas" onsubmit="simpanKelas(event)">
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Nama Sekolah / Instansi</label>
                                                <input type="text" name="nama_sekolah_kelas" id="kelas-nama-sekolah" class="form-control" required placeholder="Contoh: SD Negeri 1 Nusantara" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">NPSN</label>
                                                <input type="text" name="npsn_kelas" id="kelas-npsn" class="form-control" required placeholder="Contoh: 12345678" readonly>
                                            </div>
                                            <div class="mb-4">
                                                <label class="form-label small fw-bold">Nama Kelas</label>
                                                <input type="text" name="nama_kelas" id="kelas-nama" class="form-control" required placeholder="Contoh: Kelas 1, Kelas A1, dsb.">
                                            </div>
                                            <div class="text-end">
                                                <button type="reset" class="btn btn-light px-4 border me-2"><i class="fas fa-undo me-2"></i>Reset</button>
                                                <button type="submit" class="btn btn-primary px-4 shadow"><i class="fas fa-save me-2"></i>Simpan</button>
                                            </div>
                                        </form>
                                    </div>
                                    
                                    <!-- Tabel Daftar Kelas -->
                                    <div class="col-md-7 ps-md-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h6 class="fw-bold mb-0"><i class="fas fa-list text-primary me-2"></i>Daftar Kelas Tersimpan</h6>
                                            <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalUploadKelas"><i class="fas fa-file-csv me-1"></i>Import CSV</button>
                                        </div>
                                        <div class="table-responsive border rounded" style="max-height: 400px; overflow-y: auto;">
                                            <table class="table table-hover table-bordered align-middle text-center mb-0">
                                                <thead class="table-light sticky-top">
                                                    <tr>
                                                        <th width="10%">No</th>
                                                        <th>Nama Sekolah</th>
                                                        <th width="20%">NPSN</th>
                                                        <th>Nama Kelas</th>
                                                        <th width="15%">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="table-kelas-body">
                                                    <tr><td colspan="5" class="text-center text-muted small py-4"><div class="spinner-border text-primary spinner-border-sm align-middle me-2"></div>Memuat Data...</td></tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <!-- Pagination Controls -->
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <div class="small text-muted fw-medium" id="kelas-pagination-info"></div>
                                            <ul class="pagination pagination-sm mb-0" id="kelas-pagination"></ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MANAJEMEN ADMIN PAGE -->
            <div id="page-admin" class="page-view">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="fw-bold"><i class="fas fa-users-cog text-primary me-2"></i>Daftar Pengguna Sistem</span>
                        <div>
                            <button class="btn btn-success btn-sm me-2" data-bs-toggle="modal" data-bs-target="#modalUploadAdmin"><i class="fas fa-file-excel me-1"></i>Import Excel</button>
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahAdmin"><i class="fas fa-plus me-1"></i>Tambah User</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-5">
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                                    <input type="text" id="search-admin" class="form-control border-start-0" placeholder="Cari NIK, NIP, atau Nama Pegawai..." oninput="currentPageAdmin=1; renderAdmin()">
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive border rounded" style="max-height: 60vh; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light sticky-top" style="z-index: 2;">
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Pegawai</th>
                                        <th>Satuan Pendidikan</th>
                                        <th>Username</th>
                                        <th>Akses</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="table-admin-body">
                                    <tr><td colspan="6" class="text-center py-4"><div class="spinner-border text-primary spinner-border-sm align-middle me-2" role="status"></div><span class="text-muted small fw-bold align-middle">Memuat Data Pengguna...</span></td></tr>
                                </tbody>
                            </table>
                        </div>
                        <!-- Pagination Controls Admin -->
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="small text-muted fw-medium" id="admin-pagination-info"></div>
                            <ul class="pagination pagination-sm mb-0" id="admin-pagination"></ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- DATA PEGAWAI PAGE -->
            <div id="page-pegawai" class="page-view">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center bg-light">
                        <span class="fw-bold"><i class="fas fa-user-tie text-primary me-2"></i>Daftar Data Pegawai (Guru & Staf) & Input Absensi</span>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4 align-items-end">
                            <div class="col-md-4">
                                <label class="small fw-bold mb-1">Tanggal Absensi Pegawai</label>
                                <input type="date" id="input-tanggal-pegawai" class="form-control" onchange="currentPagePegawai=1; renderPegawai()">
                            </div>
                            <div class="col-md-4">
                                <div class="form-check form-switch pb-2">
                                    <input class="form-check-input" type="checkbox" id="live-sync-pegawai" onchange="toggleRealTime()" checked>
                                    <label class="form-check-label small fw-bold text-success" for="live-sync-pegawai"><i class="fas fa-satellite-dish me-1"></i>Live Sinkronisasi (Scan QR)</label>
                                </div>
                            </div>
                        </div>
                        <form id="form-absensi-pegawai" onsubmit="simpanAbsensiPegawai(event)">
                            <div class="table-responsive border rounded" style="max-height: 550px; overflow-y: auto;">
                                <table class="table table-hover table-bordered align-middle text-center mb-0">
                                    <thead class="table-light sticky-top" style="z-index: 10;">
                                        <tr>
                                            <th rowspan="2" class="align-middle text-start bg-light">No</th>
                                            <th rowspan="2" class="align-middle text-center bg-light">ID</th>
                                            <th rowspan="2" class="align-middle text-start bg-light">Nama Pegawai</th>
                                            <th rowspan="2" class="align-middle text-start bg-light">NIP / NIK</th>
                                            <th rowspan="2" class="align-middle bg-light">Tempat, Tgl Lahir</th>
                                            <th rowspan="2" class="align-middle bg-light">Status</th>
                                            <th rowspan="2" class="align-middle bg-light">Pangkat / Gol.</th>
                                            <th rowspan="2" class="align-middle bg-light">Jabatan</th>
                                            <th colspan="4" class="bg-light border-bottom border-dark">Input Kehadiran</th>
                                            <th rowspan="2" class="align-middle bg-light">Aksi</th>
                                        </tr>
                                        <tr class="small bg-light">
                                            <th title="Hadir" width="60">H</th><th title="Izin" width="60">I</th><th title="Sakit" width="60">S</th><th title="Alpa" width="60">A</th>
                                        </tr>
                                    </thead>
                                    <tbody id="table-pegawai-body">
                                        <tr><td colspan="13" class="text-center py-4"><div class="spinner-border text-primary spinner-border-sm align-middle me-2" role="status"></div><span class="text-muted small fw-bold align-middle">Memuat Data Pegawai...</span></td></tr>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Tambahkan Kontrol Pagination di sini -->
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div class="small text-muted fw-medium" id="pegawai-pagination-info"></div>
                                <ul class="pagination pagination-sm mb-0" id="pegawai-pagination"></ul>
                            </div>
                            
                            <div class="text-end mt-4">
                                <button type="submit" class="btn btn-primary px-4 shadow" id="btn-simpan-absensi-pegawai"><i class="fas fa-save me-2"></i>Simpan Kehadiran Pegawai</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- HALAMAN PENGATURAN SEKOLAH -->
            <div id="page-pengaturan" class="page-view">
                <div class="row">
                    <div class="col-xl-8 mx-auto">
                        <div class="card">
                            <div class="card-header bg-light d-flex align-items-center">
                                <i class="fas fa-school text-primary me-2"></i><span class="fw-bold">Konfigurasi Profil & Logo Sekolah</span>
                            </div>
                            <div class="card-body p-4">
                                <form id="form-pengaturan" onsubmit="simpanPengaturan(event)">
                                    <div class="row align-items-center mb-4">
                                        <div class="col-12 text-center mb-3">
                                            <div class="logo-preview-box mx-auto mb-2" style="width: 140px; height: 140px;">
                                                <img id="preview-logo-sekolah" src="logo.png" alt="Logo">
                                            </div>
                                        </div>
                                        <div class="col-12" id="container-upload-logo">
                                            <div class="mx-auto" style="max-width: 400px;">
                                                <label class="form-label small fw-bold text-center d-block">Upload Logo Baru (Opsional)</label>
                                                <input type="file" name="logo" class="form-control" accept=".jpg, .jpeg, .png, image/jpeg, image/png" onchange="previewImage(this)">
                                            </div>
                                        </div>
                                    </div>
                                    <hr class="mb-4">
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Nama Sekolah / Instansi</label>
                                        <input type="text" name="nama_sekolah" id="cfg-nama" class="form-control" required placeholder="Contoh: SD Negeri 1 Nusantara">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">NPSN</label>
                                        <input type="text" name="npsn" id="cfg-npsn" class="form-control" placeholder="Contoh: 12345678">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Alamat Lengkap</label>
                                        <textarea name="alamat" id="cfg-alamat" class="form-control" rows="3"></textarea>
                                    </div>
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold">Nomor Telepon</label>
                                            <input type="text" name="telepon" id="cfg-telepon" class="form-control">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold">Email Sekolah</label>
                                            <input type="email" name="email" id="cfg-email" class="form-control">
                                        </div>
                                    </div>
                                    <div class="text-end" id="action-pengaturan-container">
                                        <button type="button" class="btn btn-secondary px-4 shadow me-2" id="btn-batal-pengaturan" style="display: none;" onclick="loadPengaturan()"><i class="fas fa-times me-2"></i>Batal</button>
                                        <button type="button" class="btn btn-warning px-4 shadow text-white" id="btn-edit-pengaturan" style="display: none;" onclick="setPengaturanMode('edit')"><i class="fas fa-edit me-2"></i>Edit Konfigurasi</button>
                                        <button type="submit" class="btn btn-primary px-4 shadow" id="btn-simpan-pengaturan"><i class="fas fa-save me-2"></i>Simpan Konfigurasi</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- DATA SISWA PAGE -->
            <div id="page-siswa" class="page-view">
                <div class="card">
                    <div class="card-body">
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                                    <input type="text" id="search-nik" class="form-control border-start-0" placeholder="Cari ID, NISN atau Nama..." oninput="currentPageSiswa=1; renderSiswa()">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" id="filter-kelas-siswa" onchange="currentPageSiswa=1; renderSiswa()" style="display: none;">
                                    <option value="Semua">Semua Kelas</option>
                                    <!-- Options digenerate via API -->
                                </select>
                            </div>
                            <div class="col-md-5 text-md-end" id="siswa-actions" style="display: none;">
                                <button class="btn btn-outline-success me-2" data-bs-toggle="modal" data-bs-target="#modalUploadSiswa"><i class="fas fa-file-excel me-2"></i>Import</button>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahSiswa"><i class="fas fa-plus me-2"></i>Tambah Siswa</button>
                            </div>
                        </div>
                        <div class="table-responsive border rounded" style="max-height: 60vh; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light sticky-top" style="z-index: 2;">
                                    <tr>
                                        <th>No</th><th>ID</th><th>NPSN</th><th>NISN</th><th>Nama Lengkap</th><th>NIK</th><th>L/P</th><th>Kelas</th><th id="th-aksi-siswa" style="display: none;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="table-siswa-body">
                                    <tr><td colspan="9" class="text-center py-4"><div class="spinner-border text-primary spinner-border-sm align-middle me-2" role="status"></div><span class="text-muted small fw-bold align-middle">Memuat Data Siswa...</span></td></tr>
                                </tbody>
                            </table>
                        </div>
                        <!-- Pagination Controls Siswa -->
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="small text-muted fw-medium" id="siswa-pagination-info"></div>
                            <ul class="pagination pagination-sm mb-0" id="siswa-pagination"></ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- INPUT ABSENSI PAGE -->
            <div id="page-input-absensi" class="page-view">
                <div class="card">
                    <div class="card-body">
                        <div class="row g-3 mb-4 align-items-end">
                            <div class="col-md-4">
                                <label class="small fw-bold mb-1">Tanggal Absensi</label>
                                <!-- Tambahkan reset halaman ke 1 saat mengganti tanggal -->
                                <input type="date" id="input-tanggal" class="form-control" onchange="currentPageInputAbsensi=1; renderInputAbsensi()">
                            </div>
                            <div class="col-md-4">
                                <label class="small fw-bold mb-1">Pilih Kelas</label>
                                <!-- Tambahkan reset halaman ke 1 saat mengganti kelas -->
                                <select class="form-select" id="input-kelas" onchange="currentPageInputAbsensi=1; renderInputAbsensi()">
                                    <option value="Semua">Semua Kelas</option>
                                    <!-- Options digenerate via API -->
                                </select>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check form-switch pb-2">
                                    <input class="form-check-input" type="checkbox" id="live-sync-siswa" onchange="toggleRealTime()" checked>
                                    <label class="form-check-label small fw-bold text-success" for="live-sync-siswa"><i class="fas fa-satellite-dish me-1"></i>Live Sinkronisasi (Scan QR)</label>
                                </div>
                            </div>
                        </div>
                        <form id="form-absensi" onsubmit="simpanAbsensi(event)">
                            <div class="table-responsive shadow-sm border rounded" style="max-height: 500px; overflow-y: auto;">
                                <table class="table table-hover table-bordered text-center mb-0">
                                    <thead class="table-light sticky-top" style="z-index: 10;">
                                        <tr>
                                            <th rowspan="2" class="align-middle bg-light">No</th><th rowspan="2" class="align-middle bg-light">NISN</th><th rowspan="2" class="align-middle text-start bg-light">Nama Lengkap</th><th rowspan="2" class="align-middle bg-light">NIK</th><th rowspan="2" class="align-middle bg-light">L/P</th><th rowspan="2" class="align-middle bg-light">Kelas</th><th colspan="4" class="bg-light border-bottom border-dark">Status Kehadiran</th>
                                            <th rowspan="2" class="align-middle bg-light">Aksi</th>
                                        </tr>
                                        <tr class="small bg-light"><th title="Hadir" width="60">H</th><th title="Izin" width="60">I</th><th title="Sakit" width="60">S</th><th title="Alpa" width="60">A</th></tr>
                                    </thead>
                                    <tbody id="table-input-absensi-body">
                                        <tr><td colspan="11" class="text-center py-4"><div class="spinner-border text-primary spinner-border-sm align-middle me-2" role="status"></div><span class="text-muted small fw-bold align-middle">Memuat Data Absensi...</span></td></tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Tambahkan Kontrol Pagination di sini -->
                            <div class="d-flex justify-content-between align-items-center mt-3 mb-2">
                                <div class="small text-muted fw-medium" id="input-absensi-pagination-info"></div>
                                <ul class="pagination pagination-sm mb-0" id="input-absensi-pagination"></ul>
                            </div>

                            <div class="text-end mt-4">
                                <button type="submit" class="btn btn-primary px-5 shadow" id="btn-simpan-absensi"><i class="fas fa-save me-2"></i>Simpan Kehadiran</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- LAPORAN PAGE -->
            <div id="page-laporan" class="page-view">
                <div class="card">
                    <div class="card-body">
                        <div class="d-none d-print-block text-center mb-4 pb-3" style="border-bottom: 4px double #000;">
                            <img id="print-logo" src="logo.png" alt="Logo" style="max-height: 90px; margin-bottom: 10px;">
                            <h4 class="fw-bold mb-1 text-uppercase" id="print-nama-sekolah">NAMA SEKOLAH</h4>
                            <div class="small text-dark">NPSN: <span id="print-npsn">-</span><br><span id="print-alamat">-</span><br>Telp: <span id="print-telepon">-</span> | Email: <span id="print-email">-</span></div>
                        </div>
                        <div class="d-none d-print-block text-center mb-4">
                            <h5 class="fw-bold text-decoration-underline mb-1">REKAPITULASI KEHADIRAN BULANAN SISWA</h5>
                            <div class="small text-dark fw-bold" id="print-tanggal-laporan">Bulan: </div>
                        </div>

                        <div class="row g-3 align-items-end mb-4 no-print">
                            <div class="col-auto">
                                <label class="small fw-bold mb-1">Filter Bulan</label>
                                <input type="month" id="laporan-bulan" class="form-control" onchange="renderLaporan()" style="width: 170px;">
                            </div>
                            <div class="col-auto" id="container-filter-kelas-laporan" style="display: none;">
                                <label class="small fw-bold mb-1">Filter Kelas</label>
                                <select class="form-select" id="laporan-kelas" onchange="renderLaporan()" style="width: 160px;">
                                    <option value="Semua">Semua Kelas</option>
                                    <!-- Options digenerate via API -->
                                </select>
                            </div>
                            <div class="col-auto">
                                <div class="form-check form-switch pt-2">
                                    <input class="form-check-input" type="checkbox" id="laporan-realtime" onchange="toggleRealTime()" checked>
                                    <label class="form-check-label small fw-bold" for="laporan-realtime">Sinkron Otomatis</label>
                                </div>
                            </div>
                            <div class="col text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    <button class="btn btn-outline-success" onclick="downloadCSV()"><i class="fas fa-file-csv me-1"></i>CSV</button>
                                    <button class="btn btn-outline-primary" onclick="window.print()"><i class="fas fa-print me-1"></i>Cetak</button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="table-responsive border rounded" style="max-height: 60vh; overflow-y: auto;">
                            <table class="table table-hover table-bordered align-middle mb-0 table-laporan-cetak">
                                <thead class="table-light sticky-top" style="z-index: 2;">
                                    <tr>
                                        <th rowspan="2" class="align-middle text-center">No</th><th rowspan="2" class="align-middle text-center">NISN</th><th rowspan="2" class="align-middle text-start">Nama Lengkap</th><th rowspan="2" class="align-middle text-center">NIK</th><th rowspan="2" class="align-middle text-center">L/P</th><th rowspan="2" class="align-middle text-center">Kelas</th><th colspan="31" class="text-center border-bottom border-dark" id="th-bulan">Bulan ...</th>
                                    </tr>
                                    <tr id="th-tanggal-laporan">
                                        <!-- Angka 1-31 digenerate JS -->
                                    </tr>
                                </thead>
                                <tbody id="table-laporan-body"></tbody>
                            </table>
                        </div>
                        <div class="small text-muted mt-2 no-print"><i class="fas fa-info-circle me-1"></i>Keterangan: H (Hadir), I (Izin), S (Sakit), A (Alpa).</div>
                        
                        <!-- Area Tanda Tangan (Ditampilkan Saat Print) -->
                        <div class="mt-5 d-none d-print-block" style="page-break-inside: avoid;">
                            <div class="row">
                                <div class="col-7"></div>
                                <div class="col-5 text-center">
                                    <p class="mb-5" id="print-ttd-tanggal-siswa">........................., ........................<br>Mengetahui,<br>Kepala Sekolah</p>
                                    <p class="fw-bold mb-0 text-decoration-underline" id="print-ttd-nama-siswa">.......................................</p>
                                    <p class="mb-0">NIP. <span id="print-ttd-nip-siswa">...................</span></p>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- LAPORAN PEGAWAI PAGE -->
            <div id="page-laporan-pegawai" class="page-view">
                <div class="card">
                    <div class="card-body">
                        <div class="d-none d-print-block text-center mb-4 pb-3" style="border-bottom: 4px double #000;">
                            <img id="print-logo-pegawai" src="logo.png" alt="Logo" style="max-height: 90px; margin-bottom: 10px;">
                            <h4 class="fw-bold mb-1 text-uppercase" id="print-nama-sekolah-pegawai">NAMA SEKOLAH</h4>
                            <div class="small text-dark">NPSN: <span id="print-npsn-pegawai">-</span><br><span id="print-alamat-pegawai">-</span><br>Telp: <span id="print-telepon-pegawai">-</span> | Email: <span id="print-email-pegawai">-</span></div>
                        </div>
                        <div class="d-none d-print-block text-center mb-4">
                            <h5 class="fw-bold text-decoration-underline mb-1">REKAPITULASI KEHADIRAN BULANAN PEGAWAI</h5>
                            <div class="small text-dark fw-bold" id="print-tanggal-laporan-pegawai">Bulan: </div>
                        </div>

                        <div class="row g-3 align-items-end mb-4 no-print">
                            <div class="col-auto">
                                <label class="small fw-bold mb-1">Filter Bulan</label>
                                <input type="month" id="laporan-pegawai-bulan" class="form-control" onchange="renderLaporanPegawai()" style="width: 170px;">
                            </div>
                            <div class="col text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    <button class="btn btn-outline-success" onclick="downloadCSVPegawai()"><i class="fas fa-file-csv me-1"></i>CSV</button>
                                    <button class="btn btn-outline-primary" onclick="window.print()"><i class="fas fa-print me-1"></i>Cetak</button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="table-responsive border rounded" style="max-height: 60vh; overflow-y: auto;">
                            <table class="table table-hover table-bordered align-middle mb-0 table-laporan-cetak">
                                <thead class="table-light sticky-top" style="z-index: 2;">
                                    <tr>
                                        <th rowspan="2" class="align-middle text-center">No</th><th rowspan="2" class="align-middle text-start">Nama Pegawai</th><th rowspan="2" class="align-middle text-center">NIP / NIK</th><th rowspan="2" class="align-middle text-center">Akses / Jabatan</th><th colspan="31" class="text-center border-bottom border-dark" id="th-bulan-pegawai">Bulan ...</th>
                                    </tr>
                                    <tr id="th-tanggal-laporan-pegawai">
                                        <!-- Angka 1-31 digenerate JS -->
                                    </tr>
                                </thead>
                                <tbody id="table-laporan-pegawai-body"></tbody>
                            </table>
                        </div>
                        <div class="small text-muted mt-2 no-print"><i class="fas fa-info-circle me-1"></i>Keterangan: H (Hadir), I (Izin), S (Sakit), A (Alpa).</div>
                        
                        <!-- Area Tanda Tangan (Ditampilkan Saat Print) -->
                        <div class="mt-5 d-none d-print-block" style="page-break-inside: avoid;">
                            <div class="row">
                                <div class="col-7"></div>
                                <div class="col-5 text-center">
                                    <p class="mb-5" id="print-ttd-tanggal-pegawai">........................., ........................<br>Mengetahui,<br>Kepala Sekolah</p>
                                    <p class="fw-bold mb-0 text-decoration-underline" id="print-ttd-nama-pegawai">.......................................</p>
                                    <p class="mb-0">NIP. <span id="print-ttd-nip-pegawai">...................</span></p>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- MODALS -->
    <div class="modal fade" id="modalStatus" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content shadow-lg border-0 text-center"><div class="modal-body p-4"><div id="status-icon-container" class="mb-3" style="font-size: 3.5rem;"></div><h5 id="status-title" class="fw-bold mb-2">Status</h5><p id="status-message" class="text-muted small mb-4"></p><button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal">Tutup</button></div></div></div></div>
    <div class="modal fade" id="modalKonfirmasiHapus" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content shadow-lg border-0 text-center"><div class="modal-body p-4"><div class="mb-3 text-danger" style="font-size: 3rem;"><i class="fas fa-exclamation-circle"></i></div><h5 class="fw-bold mb-2">Hapus Data?</h5><p class="text-muted small mb-4">Tindakan ini permanen. Apakah Anda yakin?</p><div class="d-flex gap-2"><button type="button" class="btn btn-light w-100" data-bs-dismiss="modal">Batal</button><button type="button" id="btn-eksekusi-hapus" class="btn btn-danger w-100">Hapus</button></div></div></div></div></div>
    <div class="modal fade" id="modalLogout" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content shadow-lg border-0 text-center"><div class="modal-body p-4"><div class="mb-3 text-warning" style="font-size: 3rem;"><i class="fas fa-sign-out-alt"></i></div><h5 class="fw-bold mb-2">Keluar Sistem?</h5><p class="text-muted small mb-4">Sesi Anda akan berakhir. Pastikan semua data telah tersimpan.</p><div class="d-flex gap-2"><button type="button" class="btn btn-light w-100" data-bs-dismiss="modal">Batal</button><button type="button" onclick="executeLogout()" class="btn btn-danger w-100">Keluar</button></div></div></div></div></div>
    <div class="modal fade" id="modalQRCode" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content shadow-lg border-0 text-center"><div class="modal-header bg-info text-white"><h5 class="modal-title fw-bold" id="qr-modal-title">QR Code</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body p-4"><h6 id="qr-nama-siswa" class="fw-bold mb-3 text-dark">Nama</h6><div id="qrcode-container" class="d-flex justify-content-center mb-3"></div><p class="text-muted small mb-0" id="qr-nisn-siswa">Data: -</p></div><div class="modal-footer border-0 justify-content-center p-2"><button type="button" class="btn btn-light w-100" data-bs-dismiss="modal">Tutup</button></div></div></div></div>
    <div class="modal fade" id="modalTambahAdmin" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content shadow-lg border-0"><div class="modal-header bg-primary text-white"><h5 class="modal-title fw-bold">Tambah Pengguna</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><form id="form-tambah-admin" onsubmit="tambahAdmin(event)"><div class="modal-body p-4"><div class="row g-3"><div class="col-12"><label class="form-label small fw-bold">Nama Lengkap</label><input type="text" name="name" class="form-control" required></div><div class="col-md-6"><label class="form-label small fw-bold">NIK</label><input type="text" name="nik" class="form-control"></div><div class="col-md-6"><label class="form-label small fw-bold">NIP</label><input type="text" name="nip" class="form-control"></div><div class="col-md-6"><label class="form-label small fw-bold">Tempat Lahir</label><input type="text" name="tempat_lahir" class="form-control"></div><div class="col-md-6"><label class="form-label small fw-bold">Tanggal Lahir</label><input type="date" name="tgl_lahir" class="form-control"></div><div class="col-md-6"><label class="form-label small fw-bold">Status Kepegawaian</label><select name="status_pegawai" class="form-select"><option value="">-- Pilih Status --</option><option value="PNS">PNS</option><option value="PPPK">PPPK</option><option value="Honorer">Honorer</option><option value="GTY">GTY</option></select></div><div class="col-md-6"><label class="form-label small fw-bold">Pangkat / Golongan</label><input type="text" name="pangkat_golongan" class="form-control"></div><hr class="my-2"><div class="col-md-4"><label class="form-label small fw-bold">NPSN</label><input type="text" name="npsn" class="form-control" placeholder="Opsional"></div><div class="col-md-8"><label class="form-label small fw-bold">Nama Satuan Pendidikan</label><input type="text" name="nama_satuan_pendidikan" class="form-control" placeholder="Contoh: SD Negeri 1 Nusantara"></div><hr class="my-2"><div class="col-md-6"><label class="form-label small fw-bold">Username</label><input type="text" name="username" class="form-control" required></div><div class="col-md-6"><label class="form-label small fw-bold">Password</label><input type="password" name="password" class="form-control" required></div><div class="col-12"><label class="form-label small fw-bold">Role Akses</label><select name="role" class="form-select" id="tambah-admin-role" required><!-- Options digenerate via API --></select></div></div></div><div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary px-4">Simpan</button></div></form></div></div></div>
    <div class="modal fade" id="modalEditAdmin" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content shadow-lg border-0"><div class="modal-header bg-warning"><h5 class="modal-title fw-bold text-white">Edit Data</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><form id="form-edit-admin" onsubmit="simpanEditAdmin(event)"><div class="modal-body p-4"><input type="hidden" name="id" id="edit-admin-id"><div class="row g-3"><div class="col-12"><label class="form-label small fw-bold">Nama Lengkap</label><input type="text" name="name" class="form-control" id="edit-admin-nama" required></div><div class="col-md-6"><label class="form-label small fw-bold">NIK</label><input type="text" name="nik" class="form-control" id="edit-admin-nik"></div><div class="col-md-6"><label class="form-label small fw-bold">NIP</label><input type="text" name="nip" class="form-control" id="edit-admin-nip"></div><div class="col-md-6"><label class="form-label small fw-bold">Tempat Lahir</label><input type="text" name="tempat_lahir" class="form-control" id="edit-admin-tempat-lahir"></div><div class="col-md-6"><label class="form-label small fw-bold">Tanggal Lahir</label><input type="date" name="tgl_lahir" class="form-control" id="edit-admin-tgl-lahir"></div><div class="col-md-6"><label class="form-label small fw-bold">Status Kepegawaian</label><select name="status_pegawai" class="form-select" id="edit-admin-status-pegawai"><option value="">-- Pilih Status --</option><option value="PNS">PNS</option><option value="PPPK">PPPK</option><option value="Honorer">Honorer</option><option value="GTY">GTY</option></select></div><div class="col-md-6"><label class="form-label small fw-bold">Pangkat / Golongan</label><input type="text" name="pangkat_golongan" class="form-control" id="edit-admin-pangkat"></div><hr class="my-2"><div class="col-md-4"><label class="form-label small fw-bold">NPSN</label><input type="text" name="npsn" class="form-control" id="edit-admin-npsn"></div><div class="col-md-8"><label class="form-label small fw-bold">Nama Satuan Pendidikan</label><input type="text" name="nama_satuan_pendidikan" class="form-control" id="edit-admin-satuan-pendidikan"></div><hr class="my-2"><div class="col-md-6"><label class="form-label small fw-bold">Username</label><input type="text" name="username" class="form-control" id="edit-admin-username" required></div><div class="col-md-6"><label class="form-label small fw-bold">Password Baru</label><input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak diubah"></div><div class="col-12"><label class="form-label small fw-bold">Role Akses</label><select name="role" class="form-select" id="edit-admin-role" required><!-- Options digenerate via API --></select></div></div></div><div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-warning px-4 text-white">Simpan Perubahan</button></div></form></div></div></div>
    <div class="modal fade" id="modalTambahSiswa" tabindex="-1"><div class="modal-dialog"><div class="modal-content shadow-lg border-0"><div class="modal-header bg-primary text-white"><h5 class="modal-title fw-bold">Tambah Siswa</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><form id="form-tambah-siswa" onsubmit="tambahSiswa(event)"><div class="modal-body p-4"><div class="mb-3"><label class="form-label small fw-bold">Nama Lengkap</label><input type="text" name="nama" class="form-control" required></div><div class="row mb-3"><div class="col-md-6"><label class="form-label small fw-bold">NIK</label><input type="text" name="nik" class="form-control"></div><div class="col-md-6"><label class="form-label small fw-bold">NISN</label><input type="text" name="nisn" class="form-control" required></div></div><div class="row mb-3"><div class="col-md-6"><label class="form-label small fw-bold">Jenis Kelamin</label><select name="jk" class="form-select"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div><div class="col-md-6"><label class="form-label small fw-bold">Kelas</label><select name="kelas" class="form-select" id="form-kelas" required><!-- Digenerate Otomatis --></select></div></div><div class="row mb-3"><div class="col-md-6"><label class="form-label small fw-bold">Tempat Lahir</label><input type="text" name="tempat_lahir" class="form-control"></div><div class="col-md-6"><label class="form-label small fw-bold">Tgl Lahir</label><input type="date" name="tgl_lahir" class="form-control"></div></div><div class="mb-3"><label class="form-label small fw-bold">Nama Ibu</label><input type="text" name="nama_ibu" class="form-control"></div></div><div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary px-4">Simpan</button></div></form></div></div></div>
    <div class="modal fade" id="modalEditSiswa" tabindex="-1"><div class="modal-dialog"><div class="modal-content shadow-lg border-0"><div class="modal-header bg-warning text-white"><h5 class="modal-title fw-bold">Edit Siswa</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><form id="form-edit-siswa" onsubmit="simpanEditSiswa(event)"><div class="modal-body p-4"><input type="hidden" name="id" id="edit-id"><div class="mb-3"><label class="form-label small fw-bold">Nama Lengkap</label><input type="text" name="nama" class="form-control" id="edit-nama" required></div><div class="row mb-3"><div class="col-md-6"><label class="form-label small fw-bold">NIK</label><input type="text" name="nik" class="form-control" id="edit-nik"></div><div class="col-md-6"><label class="form-label small fw-bold">NISN</label><input type="text" name="nisn" class="form-control" id="edit-nisn" required></div></div><div class="row mb-3"><div class="col-md-6"><label class="form-label small fw-bold">Jenis Kelamin</label><select name="jk" class="form-select" id="edit-jk"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div><div class="col-md-6"><label class="form-label small fw-bold">Kelas</label><select name="kelas" class="form-select" id="edit-kelas" required><!-- Digenerate Otomatis --></select></div></div><div class="row mb-3"><div class="col-md-6"><label class="form-label small fw-bold">Tempat Lahir</label><input type="text" name="tempat_lahir" class="form-control" id="edit-tempat-lahir"></div><div class="col-md-6"><label class="form-label small fw-bold">Tgl Lahir</label><input type="date" name="tgl_lahir" class="form-control" id="edit-tgl-lahir"></div></div><div class="mb-3"><label class="form-label small fw-bold">Nama Ibu</label><input type="text" name="nama_ibu" class="form-control" id="edit-nama-ibu"></div></div><div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-warning px-4 text-white">Simpan</button></div></form></div></div></div>
    <div class="modal fade" id="modalUploadAdmin" tabindex="-1"><div class="modal-dialog"><div class="modal-content shadow-lg border-0"><div class="modal-header bg-success text-white"><h5 class="modal-title fw-bold"><i class="fas fa-file-excel me-2"></i>Import Data Pengguna</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><form id="form-upload-admin" onsubmit="uploadAdminExcel(event)"><div class="modal-body p-4"><div class="alert alert-info border-0 small"><strong>Format Excel:</strong> Kolom A-L: Nama Lengkap, NIK, NIP, Tempat Lahir, Tgl Lahir (YYYY-MM-DD), Username, Password, Role, Status Pegawai, Pangkat/Gol., NPSN, Satuan Pendidikan.<br><a href="#" onclick="downloadFormatAdmin(event)" class="alert-link text-decoration-underline mt-2 d-inline-block"><i class="fas fa-download me-1"></i>Download Template Format CSV</a></div><div class="mb-3"><label class="form-label small fw-bold">Pilih File Excel / CSV</label><input type="file" id="file-excel-admin" class="form-control" accept=".xlsx, .xls, .csv" required></div><div id="upload-status-admin-msg"></div></div><div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" id="btn-import-admin-execute" class="btn btn-success px-4">Mulai Import</button></div></form></div></div></div>
    
    <!-- Modal Upload Data Siswa -->
    <div class="modal fade" id="modalUploadSiswa" tabindex="-1"><div class="modal-dialog"><div class="modal-content shadow-lg border-0"><div class="modal-header bg-success text-white"><h5 class="modal-title fw-bold"><i class="fas fa-file-excel me-2"></i>Import Data Siswa</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><form id="form-upload-siswa" onsubmit="uploadSiswaExcel(event)"><div class="modal-body p-4"><div class="alert alert-info border-0 small"><strong>Format Excel:</strong> Kolom A-H: Nama Lengkap, L/P, NIK, NISN, Tempat Lahir, Tgl Lahir (YYYY-MM-DD), Nama Ibu, Kelas. <br><em>Sistem akan mengecek NISN / NIK agar tidak ada duplikasi data.</em><br><a href="#" onclick="downloadFormatSiswa(event)" class="alert-link text-decoration-underline mt-2 d-inline-block"><i class="fas fa-download me-1"></i>Download Template Format CSV</a></div><div class="mb-3"><label class="form-label small fw-bold">Pilih File Excel / CSV</label><input type="file" id="file-excel-siswa" class="form-control" accept=".xlsx, .xls, .csv" required></div><div id="upload-status-msg"></div></div><div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" id="btn-import-execute" class="btn btn-success px-4">Mulai Import</button></div></form></div></div></div>

    <!-- Modal Upload Data Kelas -->
    <div class="modal fade" id="modalUploadKelas" tabindex="-1"><div class="modal-dialog"><div class="modal-content shadow-lg border-0"><div class="modal-header bg-success text-white"><h5 class="modal-title fw-bold"><i class="fas fa-file-csv me-2"></i>Import Data Kelas</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><form id="form-upload-kelas" onsubmit="uploadKelasCSV(event)"><div class="modal-body p-4"><div class="alert alert-info border-0 small"><strong>Format CSV/Excel:</strong> Kolom A: Nama Kelas.<br><em>Sistem otomatis menyematkan Nama Sekolah dan NPSN sesuai dengan admin yang sedang login.</em><br><a href="#" onclick="downloadFormatKelas(event)" class="alert-link text-decoration-underline mt-2 d-inline-block"><i class="fas fa-download me-1"></i>Download Template Format CSV</a></div><div class="mb-3"><label class="form-label small fw-bold">Pilih File CSV / Excel</label><input type="file" id="file-csv-kelas" class="form-control" accept=".csv, .xlsx, .xls" required></div><div id="upload-status-kelas-msg"></div></div><div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" id="btn-import-kelas-execute" class="btn btn-success px-4">Mulai Import</button></div></form></div></div></div>
    
    <div class="modal fade" id="modalKonfirmasiReset" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content shadow-lg border-0 text-center"><div class="modal-body p-4"><div class="mb-3 text-danger" style="font-size: 3rem;"><i class="fas fa-exclamation-triangle"></i></div><h5 class="fw-bold mb-2">Reset Absensi Siswa?</h5><p class="text-muted small mb-4">Data absensi akan dihapus. Yakin melanjutkan?</p><div class="d-flex gap-2"><button type="button" class="btn btn-light w-100" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-danger w-100" onclick="executeResetAbsensi()">Reset</button></div></div></div></div></div>
    <div class="modal fade" id="modalKonfirmasiResetPegawai" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content shadow-lg border-0 text-center"><div class="modal-body p-4"><div class="mb-3 text-danger" style="font-size: 3rem;"><i class="fas fa-user-slash"></i></div><h5 class="fw-bold mb-2">Reset Absensi Pegawai?</h5><p class="text-muted small mb-4">Data absensi akan dihapus. Yakin melanjutkan?</p><div class="d-flex gap-2"><button type="button" class="btn btn-light w-100" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-danger w-100" onclick="executeResetAbsensiPegawai()">Reset</button></div></div></div></div></div>

    <!-- SCRIPTS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    
    <script>
        function escapeHTML(str) {
            if (str === null || str === undefined) return '';
            return String(str).replace(/[&<>'"]/g, function(tag) {
                const chars = { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' };
                return chars[tag] || tag;
            });
        }

        // Helper fungsi loading tabel
        function tableLoader(colspan, text="Memuat Data...") {
            return `<tr><td colspan="${colspan}" class="text-center py-4"><div class="spinner-border text-primary spinner-border-sm align-middle me-2" role="status"></div><span class="text-muted small fw-bold align-middle">${text}</span></td></tr>`;
        }

        // --- SISTEM PROTEKSI & PENGECEKAN STATUS LOGIN ---
        function checkAuthStatus() {
            const userStr = localStorage.getItem('loggedInUser');
            if (!userStr) {
                window.location.replace('?logout=true');
                return null;
            }
            const userObj = JSON.parse(userStr);
            if (userObj.role === 'Super Admin') {
                window.location.replace('admin_dashboard.php');
                return null;
            }
            return userObj;
        }

        const loggedInUser = checkAuthStatus();

        // Mencegah halaman dashboard diakses dari cache jika user sudah logout di tab lain / via tombol back
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                if (!localStorage.getItem('loggedInUser')) {
                    window.location.replace('?logout=true');
                }
            }
        });
        // ---------------------------------------------------

        document.getElementById('display-nama-user').innerText = escapeHTML(loggedInUser.name);
        let displayRoleInfo = loggedInUser.role === 'Admin' ? 'Kepala Sekolah' : loggedInUser.role;
        document.getElementById('display-role-user').innerText = escapeHTML(displayRoleInfo);

        if (loggedInUser.role === 'Admin') {
            document.getElementById('admin-only-section').style.display = 'block';
            if(document.getElementById('menu-admin-pengguna')) document.getElementById('menu-admin-pengguna').style.display = 'block';
            document.getElementById('menu-pegawai-admin').style.display = 'block';
            document.getElementById('menu-laporan-pegawai-admin').style.display = 'block';
            document.getElementById('filter-kelas-siswa').style.display = 'block';
            document.getElementById('container-filter-kelas-laporan').style.display = 'block';
            document.getElementById('siswa-actions').style.display = 'block';
            document.getElementById('th-aksi-siswa').style.display = 'table-cell';
        } else {
            document.getElementById('admin-only-section').style.display = 'none';
            if(document.getElementById('menu-admin-pengguna')) document.getElementById('menu-admin-pengguna').style.display = 'none';
            const kls = loggedInUser.role.replace('Guru ', '');
            const restrict = `<option value="${escapeHTML(kls)}">${escapeHTML(kls)}</option>`;
            document.querySelectorAll('#form-kelas, #edit-kelas, #input-kelas').forEach(el => el.innerHTML = restrict);
            document.getElementById('siswa-actions').style.display = 'none';
            document.getElementById('th-aksi-siswa').style.display = 'none';
            if (document.getElementById('btn-reset-pegawai')) document.getElementById('btn-reset-pegawai').style.display = 'none';
        }

        let dataSiswa = [], usersDB = [], dataAbsensi = [], dataAbsensiPegawai = [], dataKelas = [], npsnSekolah = '-'; 
        let currentPageKelas = 1;
        const itemsPerPageKelas = 10;
        let currentPageAdmin = 1;
        const itemsPerPageAdmin = 10;
        // Variabel Navigasi Data Siswa
        let currentPageSiswa = 1;
        const itemsPerPageSiswa = 10;
        // Variabel Navigasi Data Pegawai
        let currentPagePegawai = 1;
        const itemsPerPagePegawai = 10;
        // Variabel Navigasi Input Absensi
        let currentPageInputAbsensi = 1;
        const itemsPerPageInputAbsensi = 10;

        // Daftar Role Statis yang Dikecualikan dari Pengecekan Kelas (Non-Aktif)
        const staticRoles = [
            "Guru Agama Budha", "Guru Agama Hindu", "Guru Agama Islam", "Guru Agama Katolik", "Guru Agama Kristen",
            "Guru Bahasa Arab", "Guru Bahasa Indonesia", "Guru Bahasa Inggris", "Guru Bahasa Jawa", "Guru Bimbingan Konseling",
            "Guru Biologi", "Guru Ekonomi", "Guru Fisika", "Guru IPA", "Guru IPS", "Guru Matematika", "Guru Pendidikan Khusus",
            "Guru Penjasorkes", "Guru PPKN", "Guru Prakarya Dan Kewirausahaan", "Guru Sejarah", "Guru Seni Budaya",
            "Guru Seni Rupa", "Guru Sosiologi", "Guru TIK", "Tenaga Administrasi Sekolah", "Tutor",
            "Guru Kelas 1", "Guru Kelas 2", "Guru Kelas 3", "Guru Kelas 4", "Guru Kelas 5", "Guru Kelas 6",
            "Guru Kelas 7", "Guru Kelas 8", "Guru Kelas 9", "Guru Kelas 10", "Guru Kelas 11", "Guru Kelas 12",
            "Guru Kelas A", "Guru Kelas B"
        ];

        function showStatus(isSuccess, title, msg) {
            const container = document.getElementById('status-icon-container');
            container.innerHTML = isSuccess ? '<i class="fas fa-check-circle text-success"></i>' : '<i class="fas fa-times-circle text-danger"></i>';
            document.getElementById('status-title').innerText = title;
            document.getElementById('status-title').className = `fw-bold mb-2 ${isSuccess ? 'text-success' : 'text-danger'}`;
            document.getElementById('status-message').innerHTML = msg;
            new bootstrap.Modal(document.getElementById('modalStatus')).show();
        }

        // ============================================
        // AJAX DATA FETCHING & POPULASI DROPDOWN
        // ============================================

        async function loadDataKelas() {
            try { 
                dataKelas = await (await fetch('api.php?action=get_kelas')).json(); 
                if (document.getElementById('page-pengaturan-kelas').classList.contains('active')) {
                    renderKelas(); 
                }
                populateKelasDropdowns();
                populateRoleDropdowns(); // Tambahan: Populate otomatis role saat data kelas berubah
            } 
            catch(e) { console.error("Gagal memuat data kelas", e); }
        }

        function populateKelasDropdowns() {
            if (loggedInUser.role !== 'Admin') return;

            let userNpsn = loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah;
            let kelasAdmin = dataKelas.filter(k => k.npsn === userNpsn);

            let optsWithSemua = '<option value="Semua">Semua Kelas</option>';
            let optsNoSemua = '';

            if (kelasAdmin.length === 0) {
                optsNoSemua = '<option value="">(Belum Ada Kelas, Tambah di Pengaturan)</option>';
            } else {
                kelasAdmin.forEach(k => {
                    let opt = `<option value="${escapeHTML(k.nama_kelas)}">${escapeHTML(k.nama_kelas)}</option>`;
                    optsWithSemua += opt;
                    optsNoSemua += opt;
                });
            }

            const elsWithSemua = ['filter-kelas-siswa', 'input-kelas', 'laporan-kelas'];
            elsWithSemua.forEach(id => {
                const el = document.getElementById(id);
                if(el) el.innerHTML = optsWithSemua;
            });

            const elsNoSemua = ['form-kelas', 'edit-kelas'];
            elsNoSemua.forEach(id => {
                const el = document.getElementById(id);
                if(el) el.innerHTML = optsNoSemua;
            });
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

        function changePageKelas(page) {
            currentPageKelas = page;
            renderKelas();
        }
        
        function changePageAdmin(page) {
            currentPageAdmin = page;
            renderAdmin();
        }

        function changePageSiswa(page) {
            currentPageSiswa = page;
            renderSiswa();
        }

        // Fungsi pindah halaman untuk Pegawai
        function changePagePegawai(page) {
            currentPagePegawai = page;
            renderPegawai();
        }

        // Fungsi pindah halaman untuk Input Absensi
        function changePageInputAbsensi(page) {
            currentPageInputAbsensi = page;
            renderInputAbsensi();
        }

        // Fungsi baru untuk mempopulasi dropdown Role Akses Pengguna
        function populateRoleDropdowns() {
            let userNpsn = loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah;
            let kelasLokal = dataKelas;
            if (loggedInUser.role !== 'Super Admin') {
                kelasLokal = dataKelas.filter(k => k.npsn === userNpsn);
            }

            let htmlOptions = '';
            
            // Admin/Kepala Sekolah tidak bisa membuat Admin lain, jadi kita hide opsi Admin jika bukan Super Admin
            if (loggedInUser.role === 'Super Admin') {
                htmlOptions += '<option value="Admin">Kepala Sekolah (Admin)</option>';
            }

            // Gabungkan role statis dan dinamis
            let allRoles = [];

            // 1. Dinamis dari data kelas
            kelasLokal.forEach(k => {
                allRoles.push("Guru " + escapeHTML(k.nama_kelas));
            });

            // 2. Tambahkan role statis (Hindari Duplikat)
            staticRoles.forEach(r => {
                if (!allRoles.includes(r)) {
                    allRoles.push(r);
                }
            });

            // Buat element options
            allRoles.forEach(roleName => {
                htmlOptions += `<option value="${escapeHTML(roleName)}">${escapeHTML(roleName)}</option>`;
            });

            // Terapkan ke Form Tambah Admin
            let elTambah = document.getElementById('tambah-admin-role');
            if (elTambah) {
                elTambah.innerHTML = htmlOptions;
            }

            // Terapkan ke Form Edit Admin
            let elEdit = document.getElementById('edit-admin-role');
            if (elEdit) {
                let currentVal = elEdit.getAttribute('data-current-val') || elEdit.value;
                let editHtmlOptions = htmlOptions;
                
                // FIX: Jika user yang diedit adalah Admin, tambahkan opsi Admin secara manual agar tidak masuk status Dihapus
                if (currentVal === 'Admin' && loggedInUser.role !== 'Super Admin') {
                    editHtmlOptions = '<option value="Admin">Kepala Sekolah (Admin)</option>' + editHtmlOptions;
                }

                elEdit.innerHTML = editHtmlOptions;
                
                // Pastikan jika ada role sebelumnya yang tak masuk list (misal kelas sudah dihapus) tetap muncul sementara
                if (currentVal && currentVal !== 'Admin') {
                    let exists = Array.from(elEdit.options).some(opt => opt.value === currentVal);
                    if (!exists && currentVal !== '') {
                        elEdit.innerHTML += `<option value="${escapeHTML(currentVal)}">${escapeHTML(currentVal)} (Non-Aktif / Dihapus)</option>`;
                    }
                    elEdit.value = currentVal;
                }
            }
        }

        function renderKelas() {
            const tbody = document.getElementById('table-kelas-body');
            const infoLabel = document.getElementById('kelas-pagination-info');
            const paginationContainer = document.getElementById('kelas-pagination');
            if(!tbody) return;

            let userNpsn = loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah;
            let kelasAdmin = dataKelas.filter(k => k.npsn === userNpsn);

            if(kelasAdmin.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted small py-4">Belum ada data kelas yang ditambahkan. Silakan tambah kelas.</td></tr>';
                if (infoLabel) infoLabel.innerText = 'Menampilkan 0 data';
                if (paginationContainer) paginationContainer.innerHTML = '';
                return;
            }

            // Pagination Logic
            const totalPages = Math.ceil(kelasAdmin.length / itemsPerPageKelas);
            if (currentPageKelas > totalPages) currentPageKelas = totalPages;
            if (currentPageKelas < 1) currentPageKelas = 1;

            const startIndex = (currentPageKelas - 1) * itemsPerPageKelas;
            const endIndex = startIndex + itemsPerPageKelas;
            const currentData = kelasAdmin.slice(startIndex, endIndex);

            let html = '';
            currentData.forEach((k, i) => {
                let actualIndex = startIndex + i + 1;
                html += `<tr>
                    <td>${actualIndex}</td>
                    <td class="fw-bold">${escapeHTML(k.nama_sekolah)}</td>
                    <td><span class="badge bg-secondary bg-opacity-10 text-dark border">${escapeHTML(k.npsn)}</span></td>
                    <td class="fw-bold text-primary">${escapeHTML(k.nama_kelas)}</td>
                    <td>
                        <button class="btn btn-sm btn-light text-danger shadow-sm border" onclick="confirmDelete('${k.id_kelas}', 'kelas')" title="Hapus Kelas"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>`;
            });
            tbody.innerHTML = html;

            // Update Pagination Text and Controls
            if (infoLabel) {
                let endInfo = endIndex > kelasAdmin.length ? kelasAdmin.length : endIndex;
                infoLabel.innerText = `Menampilkan ${startIndex + 1}-${endInfo} dari ${kelasAdmin.length} kelas`;
            }
            renderPaginationControls('kelas-pagination', totalPages, currentPageKelas, 'changePageKelas');
        }

        async function simpanKelas(e) {
            e.preventDefault();
            const fd = new FormData(e.target);
            fd.append('action', 'add_kelas');

            try {
                let res = await fetch('api.php', { method: 'POST', body: fd });
                let data = await res.json();
                if(data.status === 'success') {
                    showStatus(true, "Berhasil!", "Data kelas berhasil ditambahkan ke database.");
                    
                    // Simpan nilai input saat ini agar bisa auto-fill setelah reset form
                    let curNamaSekolah = document.getElementById('kelas-nama-sekolah').value;
                    let curNPSN = document.getElementById('kelas-npsn').value;
                    
                    e.target.reset();
                    document.getElementById('kelas-nama-sekolah').value = curNamaSekolah || '';
                    document.getElementById('kelas-npsn').value = curNPSN || '';
                    
                    await loadDataKelas(); // Reload data agar masuk ke tabel & dropdown
                } else {
                    showStatus(false, "Gagal!", data.msg || "Gagal menyimpan data kelas.");
                }
            } catch(err) {
                showStatus(false, "Error!", "Koneksi ke server bermasalah.");
            }
        }

        async function loadDataSiswa() {
            const tbSiswa = document.getElementById('table-siswa-body'); if(tbSiswa) tbSiswa.innerHTML = tableLoader(9, "Memuat Data Siswa...");
            const tbInput = document.getElementById('table-input-absensi-body'); if(tbInput) tbInput.innerHTML = tableLoader(11, "Memuat Data Absensi...");
            try { dataSiswa = await (await fetch('api.php?action=get_siswa')).json(); renderSiswa(); updateDashboard(); renderInputAbsensi(); } 
            catch(e) { console.error(e); }
        }

        async function loadDataUsers() {
            const tbAdmin = document.getElementById('table-admin-body'); if(tbAdmin) tbAdmin.innerHTML = tableLoader(6, "Memuat Data Pengguna...");
            const tbPegawai = document.getElementById('table-pegawai-body'); if(tbPegawai) tbPegawai.innerHTML = tableLoader(13, "Memuat Data Pegawai...");
            const tbDashPegawai = document.getElementById('table-dashboard-pegawai-body'); if(tbDashPegawai) tbDashPegawai.innerHTML = tableLoader(6, "Memuat Data...");
            try { 
                usersDB = await (await fetch('api.php?action=get_users')).json(); 
                renderAdmin(); renderPegawai(); renderProfile(); updateDashboard(); 
            } 
            catch(e) { console.error(e); }
        }
        
        // Fungsi untuk menggenerate data Tanda Tangan secara Otomatis
        function updateSignatureData() {
            let adminNpsn = loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah;
            // Cari user yang rolenya 'Admin' (Kepala Sekolah) berdasarkan NPSN Sekolah ini
            let kepalaSekolah = usersDB.find(u => u.role === 'Admin' && (u.npsn ? u.npsn : npsnSekolah) === adminNpsn);
            
            let namaKepsek = kepalaSekolah ? kepalaSekolah.name : (loggedInUser.role === 'Admin' ? loggedInUser.name : '.......................................');
            let nipKepsek = kepalaSekolah ? (kepalaSekolah.nip || '-') : (loggedInUser.role === 'Admin' ? (loggedInUser.nip || '-') : '...................');
            
            // Format Tanggal Indo (contoh: 25 Oktober 2023)
            const now = new Date();
            const bulanIndo = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            let tglStr = `${now.getDate()} ${bulanIndo[now.getMonth()]} ${now.getFullYear()}`;

            let ttdTanggalHTML = `........................., ${tglStr}<br>Mengetahui,<br>Kepala Sekolah`;

            // Terapkan ke Tanda Tangan Laporan Siswa
            const elNamaSiswa = document.getElementById('print-ttd-nama-siswa'); if(elNamaSiswa) elNamaSiswa.innerText = namaKepsek;
            const elNipSiswa = document.getElementById('print-ttd-nip-siswa'); if(elNipSiswa) elNipSiswa.innerText = nipKepsek;
            const elTglSiswa = document.getElementById('print-ttd-tanggal-siswa'); if(elTglSiswa) elTglSiswa.innerHTML = ttdTanggalHTML;

            // Terapkan ke Tanda Tangan Laporan Pegawai
            const elNamaPeg = document.getElementById('print-ttd-nama-pegawai'); if(elNamaPeg) elNamaPeg.innerText = namaKepsek;
            const elNipPeg = document.getElementById('print-ttd-nip-pegawai'); if(elNipPeg) elNipPeg.innerText = nipKepsek;
            const elTglPeg = document.getElementById('print-ttd-tanggal-pegawai'); if(elTglPeg) elTglPeg.innerHTML = ttdTanggalHTML;
        }

        async function loadDataAbsensi() {
            try { 
                let t = await (await fetch('api.php?action=get_absensi')).json(); 
                dataAbsensi = Array.isArray(t) ? t : (t.data || Object.values(t || {})); 
                updateDashboard(); renderInputAbsensi(); 
            } catch(e) { console.error(e); }
        }
        
        async function loadDataAbsensiPegawai() {
            try { 
                let t = await (await fetch('api.php?action=get_absensi_pegawai')).json(); 
                dataAbsensiPegawai = Array.isArray(t) ? t : (t.data || Object.values(t || {})); 
                if(document.getElementById('page-pegawai').classList.contains('active')) renderPegawai(); 
            } catch(e) { console.error(e); }
        }

        function setPengaturanMode(mode) {
            const isReadonly = (mode === 'view' || mode === 'view_only');
            ['cfg-nama', 'cfg-npsn', 'cfg-alamat', 'cfg-telepon', 'cfg-email'].forEach(id => document.getElementById(id).disabled = isReadonly);
            const logoInput = document.querySelector('input[name="logo"]'); if(logoInput) logoInput.disabled = isReadonly;
            const btnSimpan = document.getElementById('btn-simpan-pengaturan'), btnEdit = document.getElementById('btn-edit-pengaturan'), btnBatal = document.getElementById('btn-batal-pengaturan'), containerUpload = document.getElementById('container-upload-logo');

            if (mode === 'view') {
                if(btnSimpan) btnSimpan.style.display = 'none'; if(btnBatal) btnBatal.style.display = 'none';
                if(btnEdit) btnEdit.style.display = 'inline-block'; if(containerUpload) containerUpload.style.display = 'none';
            } else if (mode === 'edit') {
                if(btnSimpan) btnSimpan.style.display = 'inline-block'; if(btnBatal) btnBatal.style.display = document.getElementById('cfg-nama').dataset.hasId === 'true' ? 'inline-block' : 'none';
                if(btnEdit) btnEdit.style.display = 'none'; if(containerUpload) containerUpload.style.display = 'block';
            } else {
                if(btnSimpan) btnSimpan.style.display = 'none'; if(btnBatal) btnBatal.style.display = 'none';
                if(btnEdit) btnEdit.style.display = 'none'; if(containerUpload) containerUpload.style.display = 'none';
            }
        }

        async function loadPengaturan() {
            let url = 'api.php?action=get_pengaturan';
            if (loggedInUser.role === 'Admin' && loggedInUser.npsn) url += '&npsn=' + encodeURIComponent(loggedInUser.npsn);
            try {
                let data = await (await fetch(url)).json();
                const userDetail = usersDB.find(u => String(u.id) === String(loggedInUser.id));
                if(data && data.npsn) npsnSekolah = data.npsn; else if (loggedInUser.npsn) npsnSekolah = loggedInUser.npsn;

                let namaSekolah = data.nama_sekolah || '', npsnVal = data.npsn || '';
                if (loggedInUser.role === 'Admin') {
                    if (userDetail && userDetail.nama_satuan_pendidikan) namaSekolah = userDetail.nama_satuan_pendidikan;
                    if (userDetail && userDetail.npsn) { npsnVal = userDetail.npsn; npsnSekolah = userDetail.npsn; } 
                    else if (loggedInUser.npsn) npsnVal = loggedInUser.npsn;
                }

                document.getElementById('cfg-nama').value = namaSekolah; document.getElementById('cfg-npsn').value = npsnVal;
                document.getElementById('cfg-alamat').value = data.alamat || ''; document.getElementById('cfg-telepon').value = data.telepon || '';
                document.getElementById('cfg-email').value = data.email || '';
                
                // Set value for Pengaturan Kelas page auto-fill
                if(document.getElementById('kelas-nama-sekolah')) document.getElementById('kelas-nama-sekolah').value = namaSekolah;
                if(document.getElementById('kelas-npsn')) document.getElementById('kelas-npsn').value = npsnVal;

                if (loggedInUser.role === 'Admin') {
                    document.getElementById('cfg-nama').readOnly = true; document.getElementById('cfg-nama').classList.add('bg-light');
                    document.getElementById('cfg-npsn').readOnly = true; document.getElementById('cfg-npsn').classList.add('bg-light');
                }
                
                if(data.logo) {
                    ['preview-logo-sekolah', 'sidebar-logo', 'print-logo', 'print-logo-pegawai'].forEach(id => document.getElementById(id).src = data.logo);
                }
                if(namaSekolah && namaSekolah !== 'E-Absensi') {
                    let shortName = namaSekolah.length > 15 ? namaSekolah.substring(0, 15) + '...' : namaSekolah;
                    document.getElementById('sidebar-title').innerText = escapeHTML(shortName);
                }
                ['print-nama-sekolah', 'print-nama-sekolah-pegawai'].forEach(id => document.getElementById(id).innerText = escapeHTML(namaSekolah || 'NAMA SEKOLAH'));
                ['print-npsn', 'print-npsn-pegawai'].forEach(id => document.getElementById(id).innerText = escapeHTML(npsnVal || '-'));
                ['print-alamat', 'print-alamat-pegawai'].forEach(id => document.getElementById(id).innerText = escapeHTML(data.alamat || '-'));
                ['print-telepon', 'print-telepon-pegawai'].forEach(id => document.getElementById(id).innerText = escapeHTML(data.telepon || '-'));
                ['print-email', 'print-email-pegawai'].forEach(id => document.getElementById(id).innerText = escapeHTML(data.email || '-'));

                const hasData = !!data.id; document.getElementById('cfg-nama').dataset.hasId = hasData ? 'true' : 'false';
                setPengaturanMode(loggedInUser.role === 'Admin' ? (hasData ? 'view' : 'edit') : 'view_only');
            } catch (err) { console.error("Gagal memuat pengaturan:", err); }
        }

        function previewImage(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                // Validasi tipe file di sisi klien
                const validTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                if (!validTypes.includes(file.type)) {
                    showStatus(false, "Format Ditolak!", "Hanya file JPG, JPEG, dan PNG yang diperbolehkan untuk logo.");
                    input.value = ''; // Reset input
                    return;
                }
                
                var reader = new FileReader();
                reader.onload = function(e) { document.getElementById('preview-logo-sekolah').src = e.target.result; }
                reader.readAsDataURL(file);
            }
        }

        async function simpanPengaturan(e) {
            e.preventDefault();
            const btn = document.getElementById('btn-simpan-pengaturan'), oldText = btn.innerHTML;
            btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menyimpan...';
            const fd = new FormData(e.target); fd.append('action', 'update_pengaturan');
            
            if (loggedInUser.role === 'Admin') {
                const userDetail = usersDB.find(u => String(u.id) === String(loggedInUser.id));
                fd.set('npsn', (userDetail && userDetail.npsn) ? userDetail.npsn : (loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah));
                fd.set('nama_sekolah', (userDetail && userDetail.nama_satuan_pendidikan) ? userDetail.nama_satuan_pendidikan : document.getElementById('cfg-nama').value);
                fd.append('update_by_npsn', 'true');
            }
            
            try {
                let data = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                if(data.status === 'success') { showStatus(true, "Berhasil!", "Konfigurasi profil sekolah berhasil disimpan."); await loadPengaturan(); } 
                else showStatus(false, "Gagal!", "Gagal menyimpan perubahan. " + (data.msg || ''));
            } catch(err) { showStatus(false, "Error!", "Terjadi masalah pada koneksi server."); } finally { btn.disabled = false; btn.innerHTML = oldText; }
        }

        // ============================================
        // LOGIKA MENU SIDEBAR & NAVIGASI 
        // ============================================
        function switchPage(pageId) {
            if ((pageId === 'admin' || pageId === 'pengaturan' || pageId === 'pengaturan-kelas') && loggedInUser.role !== 'Admin') {
                showStatus(false, 'Akses Ditolak', 'Anda tidak memiliki hak akses ke halaman ini.');
                return;
            }

            document.querySelectorAll('.page-view').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.sidebar-nav a').forEach(el => el.classList.remove('active'));
            document.getElementById('page-' + pageId).classList.add('active');
            let nav = document.getElementById('nav-' + pageId);
            if(nav) nav.classList.add('active');
            
            const titles = { 'dashboard': 'Dashboard Overview', 'admin': 'Daftar Pengguna Sistem', 'pegawai': 'Data Pegawai & Input Kehadiran', 'pengaturan': 'Konfigurasi', 'pengaturan-kelas': 'Pengaturan Kelas', 'siswa': 'Master Data Siswa', 'input-absensi': 'Input Kehadiran', 'laporan': 'Laporan Absensi Siswa', 'laporan-pegawai': 'Laporan Absensi Pegawai'};
            document.getElementById('page-title-display').innerText = titles[pageId] || 'E-Absensi';
            
            if (window.innerWidth <= 1024) { document.getElementById('mainSidebar').classList.remove('mob-active'); const overlay = document.getElementById('sidebarOverlay'); if(overlay) overlay.classList.remove('active'); }

            if (pageId === 'dashboard') updateDashboard();
            if (pageId === 'siswa') renderSiswa();
            if (pageId === 'admin') renderAdmin();
            if (pageId === 'pegawai') renderPegawai();
            if (pageId === 'input-absensi') renderInputAbsensi();
            if (pageId === 'laporan') renderLaporan();
            if (pageId === 'laporan-pegawai') renderLaporanPegawai();
            if (pageId === 'pengaturan-kelas') {
                renderKelas();
                document.getElementById('kelas-nama-sekolah').value = document.getElementById('cfg-nama').value || '';
                document.getElementById('kelas-npsn').value = document.getElementById('cfg-npsn').value || npsnSekolah || '';
            }
        }

        let rtInterval = null;
        function toggleRealTime() {
            if(rtInterval) clearInterval(rtInterval);
            rtInterval = setInterval(async () => {
                try {
                    let ts = await (await fetch('api.php?action=get_absensi')).json(); dataAbsensi = Array.isArray(ts) ? ts : (ts.data || Object.values(ts || {}));
                    let tp = await (await fetch('api.php?action=get_absensi_pegawai')).json(); dataAbsensiPegawai = Array.isArray(tp) ? tp : (tp.data || Object.values(tp || {}));
                } catch(e) { console.error("Gagal menarik data", e); }

                const cbLapSiswa = document.getElementById('laporan-realtime'); if(cbLapSiswa && cbLapSiswa.checked && document.getElementById('page-laporan').classList.contains('active')) renderLaporan(true); 
                if(document.getElementById('page-laporan-pegawai').classList.contains('active')) renderLaporanPegawai(true); 
                const cbInputSiswa = document.getElementById('live-sync-siswa'); if(cbInputSiswa && cbInputSiswa.checked && document.getElementById('page-input-absensi').classList.contains('active')) await syncInputAbsensi(false); 
                const cbInputPegawai = document.getElementById('live-sync-pegawai'); if(cbInputPegawai && cbInputPegawai.checked && document.getElementById('page-pegawai').classList.contains('active')) await syncInputPegawai(false);
                if(document.getElementById('page-dashboard').classList.contains('active')) updateDashboard();
            }, 3000); 
        }

        async function syncInputAbsensi(needFetch = true) {
            try {
                if(needFetch) { let t = await (await fetch('api.php?action=get_absensi')).json(); dataAbsensi = Array.isArray(t) ? t : (t.data || Object.values(t || {})); }
                const tgl = document.getElementById('input-tanggal').value; if(!tgl) return;
                
                (dataSiswa || []).forEach(s => {
                    let rec = (dataAbsensi || []).find(a => String(a.id_siswa || a.id) === String(s.id) && a.tanggal && a.tanggal.startsWith(tgl));
                    if(rec && rec.status) {
                        let safeStatus = rec.status.trim().toLowerCase();
                        document.getElementsByName(`st_${s.id}`).forEach(radio => {
                            if(radio.value.toLowerCase() === safeStatus && !radio.checked) {
                                radio.checked = true; let tr = radio.closest('tr');
                                if(tr) { tr.style.transition = 'background-color 0.4s'; tr.style.backgroundColor = '#d4edda'; setTimeout(() => tr.style.backgroundColor = '', 2000); }
                            }
                        });
                    }
                });
            } catch(e) { console.error(e); }
        }

        async function syncInputPegawai(needFetch = true) {
            try {
                if(needFetch) { let t = await (await fetch('api.php?action=get_absensi_pegawai')).json(); dataAbsensiPegawai = Array.isArray(t) ? t : (t.data || Object.values(t || {})); }
                const tgl = document.getElementById('input-tanggal-pegawai').value; if(!tgl) return;
                
                (usersDB || []).forEach(u => {
                    let rec = (dataAbsensiPegawai || []).find(a => String(a.id_pegawai || a.id_user || a.id) === String(u.id) && a.tanggal && a.tanggal.startsWith(tgl));
                    if(rec && rec.status) {
                        let safeStatus = rec.status.trim().toLowerCase();
                        document.getElementsByName(`st_peg_${u.id}`).forEach(radio => {
                            if(radio.value.toLowerCase() === safeStatus && !radio.checked) {
                                radio.checked = true; let tr = radio.closest('tr');
                                if(tr) { tr.style.transition = 'background-color 0.4s'; tr.style.backgroundColor = '#d4edda'; setTimeout(() => tr.style.backgroundColor = '', 2000); }
                            }
                        });
                    }
                });
            } catch(e) { console.error(e); }
        }

        function toggleSidebar() { 
            const sidebar = document.getElementById('mainSidebar'), container = document.querySelector('.pc-container'), overlay = document.getElementById('sidebarOverlay');
            if (window.innerWidth <= 1024) { sidebar.classList.toggle('mob-active'); if(overlay) overlay.classList.toggle('active'); } 
            else { sidebar.classList.toggle('desktop-collapsed'); container.classList.toggle('desktop-collapsed'); }
        }
        
        function logoutApp() { new bootstrap.Modal(document.getElementById('modalLogout')).show(); }
        // Menggunakan replace() agar setelah logout riwayat kembali dihapus
        function executeLogout() { localStorage.removeItem('loggedInUser'); window.location.replace('?logout=true'); }

        function getSiswaSesuaiAkses() {
            let validSiswa = dataSiswa;
            if (loggedInUser.role !== 'Super Admin') {
                let userNpsn = loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah;
                validSiswa = validSiswa.filter(s => (s.npsn ? s.npsn : npsnSekolah) === userNpsn);
            }
            if (loggedInUser.role !== 'Admin' && loggedInUser.role !== 'Super Admin') {
                validSiswa = validSiswa.filter(s => s.kelas === loggedInUser.role.replace('Guru ', ''));
            }
            return validSiswa;
        }

        // Tampilkan data pegawai tabel Dashboard Khusus Admin
        function renderDashboardPegawai(validPegawai) {
            const tbody = document.getElementById('table-dashboard-pegawai-body');
            if (!tbody) return;
            if(validPegawai.length === 0) { tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted small">Tidak ada data pegawai yang terdaftar.</td></tr>'; return; }
            let html = '';
            validPegawai.forEach((u, i) => {
                let displayRole = u.role === 'Admin' ? 'Kepala Sekolah' : u.role;
                let badgeClass = u.role === 'Admin' ? 'bg-info' : 'bg-success';
                
                // Cek status role kelas (kecualikan jika role masuk dalam kategori staticRoles)
                if (u.role && u.role.startsWith('Guru ') && !staticRoles.includes(u.role)) {
                    let nk = u.role.replace('Guru ', '');
                    let unpsn = u.npsn || npsnSekolah;
                    let isExist = dataKelas.some(k => k.nama_kelas === nk && k.npsn === unpsn);
                    if (!isExist) {
                        displayRole = u.role + ' (Non-Aktif)';
                        badgeClass = 'bg-danger';
                    }
                }

                let statusBadge = u.status_pegawai ? `<span class="badge bg-secondary bg-opacity-10 text-dark border">${escapeHTML(u.status_pegawai)}</span>` : '<span class="text-muted">-</span>';
                html += `<tr>
                    <td>${i+1}</td>
                    <td class="text-start fw-bold">${escapeHTML(u.name)}</td>
                    <td><div class="small fw-medium text-dark">NIP: ${escapeHTML(u.nip)||'-'}</div><div class="small text-muted">NIK: ${escapeHTML(u.nik)||'-'}</div></td>
                    <td><code>${escapeHTML(u.username)}</code></td>
                    <td>${statusBadge}</td>
                    <td><span class="badge ${badgeClass}">${escapeHTML(displayRole)}</span></td>
                </tr>`;
            });
            tbody.innerHTML = html;
        }

        function updateDashboard() {
            let siswa = getSiswaSesuaiAkses(); document.getElementById('dash-total-siswa').innerText = siswa.length;
            const now = new Date(), today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
            const ids = siswa.map(s => String(s.id));
            let todayAbs = (dataAbsensi || []).filter(a => a.tanggal && a.tanggal.startsWith(today) && ids.includes(String(a.id_siswa || a.id)));
            document.getElementById('dash-hadir').innerText = todayAbs.filter(a => a.status && a.status.trim().toLowerCase() === 'hadir').length;
            document.getElementById('dash-absen').innerText = todayAbs.filter(a => a.status && a.status.trim().toLowerCase() !== 'hadir').length;

            // Khusus Tampilan Admin (Kepala Sekolah) pada halaman utama (Dashboard)
            if (loggedInUser.role === 'Admin') {
                document.getElementById('dash-card-pegawai').style.display = 'block';
                let validPegawai = usersDB.filter(u => u.role !== 'Super Admin');
                let adminNpsn = loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah;
                validPegawai = validPegawai.filter(u => (u.npsn ? u.npsn : npsnSekolah) === adminNpsn);
                
                document.getElementById('dash-total-pegawai').innerText = validPegawai.length;
                
                // Menampilkan tabel khusus untuk data pegawai di Dashboard Admin
                renderDashboardPegawai(validPegawai);
                document.getElementById('tabel-dashboard-pegawai-container').style.display = 'flex';
            }
        }

        function renderProfile() {
            const userDetail = usersDB.find(u => String(u.id) === String(loggedInUser.id));
            if (userDetail) {
                document.getElementById('prof-nama').innerText = escapeHTML(userDetail.name) || '-';
                document.getElementById('prof-role').innerText = escapeHTML(userDetail.role === 'Admin' ? 'Kepala Sekolah' : (userDetail.role || '-'));
                document.getElementById('prof-nik').innerText = escapeHTML(userDetail.nik) || 'Belum diatur';
                document.getElementById('prof-nip').innerText = escapeHTML(userDetail.nip) || 'Belum diatur';
                document.getElementById('prof-username').innerText = escapeHTML(userDetail.username) || '-';
                document.getElementById('prof-ttl').innerText = escapeHTML((userDetail.tempat_lahir || '-') + ', ' + (userDetail.tgl_lahir || '-'));
                document.getElementById('prof-status').innerText = escapeHTML(userDetail.status_pegawai) || 'Belum diatur';
                document.getElementById('prof-pangkat').innerText = escapeHTML(userDetail.pangkat_golongan) || 'Belum diatur';
            }
        }

        function renderAdmin() {
            const tbody = document.getElementById('table-admin-body');
            const infoLabel = document.getElementById('admin-pagination-info');
            const paginationContainer = document.getElementById('admin-pagination');
            
            let filtered = usersDB.filter(u => u.role !== 'Super Admin');
            if (loggedInUser.role === 'Admin') {
                let adminNpsn = loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah;
                filtered = filtered.filter(u => (u.npsn ? u.npsn : npsnSekolah) === adminNpsn);
            }
            const searchVal = (document.getElementById('search-admin')?.value || '').toLowerCase();
            if (searchVal) {
                filtered = filtered.filter(u => (u.nik && u.nik.toLowerCase().includes(searchVal)) || (u.nip && u.nip.toLowerCase().includes(searchVal)) || (u.name && u.name.toLowerCase().includes(searchVal)));
            }

            if(filtered.length === 0) { 
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted small">Tidak ada data.</td></tr>'; 
                if (infoLabel) infoLabel.innerText = 'Menampilkan 0 data';
                if (paginationContainer) paginationContainer.innerHTML = '';
                return; 
            }

            // Pagination Logic
            const totalPages = Math.ceil(filtered.length / itemsPerPageAdmin);
            if (currentPageAdmin > totalPages) currentPageAdmin = totalPages;
            if (currentPageAdmin < 1) currentPageAdmin = 1;

            const startIndex = (currentPageAdmin - 1) * itemsPerPageAdmin;
            const endIndex = startIndex + itemsPerPageAdmin;
            const currentData = filtered.slice(startIndex, endIndex);

            let html = '';
            currentData.forEach((u, i) => {
                let actualIndex = startIndex + i + 1;
                let displayRole = u.role === 'Admin' ? 'Kepala Sekolah' : u.role;
                let badgeClass = u.role === 'Admin' ? 'bg-info' : 'bg-success';
                
                // Cek status role kelas (kecualikan jika role masuk dalam kategori staticRoles)
                if (u.role && u.role.startsWith('Guru ') && !staticRoles.includes(u.role)) {
                    let nk = u.role.replace('Guru ', '');
                    let unpsn = u.npsn || npsnSekolah;
                    let isExist = dataKelas.some(k => k.nama_kelas === nk && k.npsn === unpsn);
                    if (!isExist) {
                        displayRole = u.role + ' (Non-Aktif)';
                        badgeClass = 'bg-danger';
                    }
                }

                let delBtn = u.id == loggedInUser.id ? '<span class="small text-muted border p-1 ms-1 bg-light">Anda</span>' : `<button class="btn btn-sm btn-light text-danger ms-1" onclick="confirmDelete('${escapeHTML(u.id)}', 'admin')"><i class="fas fa-trash"></i></button>`;
                html += `<tr><td>${actualIndex}</td><td><div class="fw-bold">${escapeHTML(u.name)}</div><div class="small text-muted">NIP: ${escapeHTML(u.nip)||'-'} | NIK: ${escapeHTML(u.nik)||'-'}</div></td><td><span class="small">${escapeHTML(u.nama_satuan_pendidikan)||'-'}</span></td><td><code>${escapeHTML(u.username)}</code></td><td><span class="badge ${badgeClass}">${escapeHTML(displayRole)}</span></td><td class="text-nowrap"><button class="btn btn-sm btn-light text-info me-1" onclick="generateQRPegawai('${escapeHTML(u.id)}')"><i class="fas fa-qrcode"></i></button><button class="btn btn-sm btn-light text-success me-1" onclick="downloadQRPegawai('${escapeHTML(u.id)}')"><i class="fas fa-download"></i></button><button class="btn btn-sm btn-light text-warning" onclick="bukaEditAdmin('${escapeHTML(u.id)}')"><i class="fas fa-edit"></i></button>${delBtn}</td></tr>`;
            });
            tbody.innerHTML = html;

            // Update Pagination Text and Controls
            if (infoLabel) {
                let endInfo = endIndex > filtered.length ? filtered.length : endIndex;
                infoLabel.innerText = `Menampilkan ${startIndex + 1}-${endInfo} dari ${filtered.length} pengguna`;
            }
            renderPaginationControls('admin-pagination', totalPages, currentPageAdmin, 'changePageAdmin');
        }

        function renderPegawai() {
            const tbody = document.getElementById('table-pegawai-body'), tgl = document.getElementById('input-tanggal-pegawai')?.value;
            const infoLabel = document.getElementById('pegawai-pagination-info');
            const paginationContainer = document.getElementById('pegawai-pagination');
            
            if(!tbody || !tgl) return;
            
            let validPegawai = usersDB.filter(u => u.role !== 'Super Admin');
            if (loggedInUser.role === 'Admin') {
                let adminNpsn = loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah;
                validPegawai = validPegawai.filter(u => (u.npsn ? u.npsn : npsnSekolah) === adminNpsn);
            }
            
            if(validPegawai.length === 0) { 
                tbody.innerHTML = '<tr><td colspan="13" class="text-center py-4 text-muted small">Tidak ada data pegawai.</td></tr>'; 
                if (infoLabel) infoLabel.innerText = 'Menampilkan 0 data';
                if (paginationContainer) paginationContainer.innerHTML = '';
                return; 
            }

            // Pagination Logic
            const totalPages = Math.ceil(validPegawai.length / itemsPerPagePegawai);
            if (currentPagePegawai > totalPages) currentPagePegawai = totalPages;
            if (currentPagePegawai < 1) currentPagePegawai = 1;

            const startIndex = (currentPagePegawai - 1) * itemsPerPagePegawai;
            const endIndex = startIndex + itemsPerPagePegawai;
            const currentData = validPegawai.slice(startIndex, endIndex);

            let html = '';
            currentData.forEach((u, i) => {
                let actualIndex = startIndex + i + 1;
                let rec = (dataAbsensiPegawai || []).find(a => String(a.id_pegawai || a.id_user || a.id) === String(u.id) && a.tanggal && a.tanggal.startsWith(tgl));
                let stat = rec ? rec.status.trim().toLowerCase() : '';
                
                let displayRole = u.role === 'Admin' ? 'Kepala Sekolah' : u.role;
                let badgeClass = u.role === 'Admin' ? 'bg-info' : 'bg-success';
                
                // Cek status role kelas (kecualikan jika role masuk dalam kategori staticRoles)
                if (u.role && u.role.startsWith('Guru ') && !staticRoles.includes(u.role)) {
                    let nk = u.role.replace('Guru ', '');
                    let unpsn = u.npsn || npsnSekolah;
                    let isExist = dataKelas.some(k => k.nama_kelas === nk && k.npsn === unpsn);
                    if (!isExist) {
                        displayRole = u.role + ' (Non-Aktif)';
                        badgeClass = 'bg-danger';
                    }
                }

                // Hanya memunculkan icon Hapus/Reset Absen jika data absennya sudah ada
                let actionBtn = stat !== '' ? `<button type="button" class="btn btn-sm btn-outline-danger shadow-sm" onclick="hapusAbsenPegawaiIndividu('${u.id}', '${tgl}')" title="Reset/Hapus Absen"><i class="fas fa-eraser"></i></button>` : `<span class="text-muted small">-</span>`;
                let statusBadge = u.status_pegawai ? `<span class="badge bg-secondary bg-opacity-10 text-dark border">${escapeHTML(u.status_pegawai)}</span>` : '<span class="text-muted">-</span>';

                html += `<tr><td>${actualIndex}</td><td class="fw-bold text-primary">${escapeHTML(u.id)}</td><td class="text-start fw-bold">${escapeHTML(u.name)}</td><td class="text-start"><div class="small">NIP: ${escapeHTML(u.nip)||'-'}</div><div class="small text-muted">NIK: ${escapeHTML(u.nik)||'-'}</div></td><td><span class="small">${escapeHTML((u.tempat_lahir || '-') + ', ' + (u.tgl_lahir || '-'))}</span></td><td>${statusBadge}</td><td><span class="small">${escapeHTML(u.pangkat_golongan)||'-'}</span></td><td><span class="badge ${u.role === 'Admin' ? 'bg-info' : 'bg-success'}">${escapeHTML(u.role === 'Admin' ? 'Kepala Sekolah' : u.role)}</span></td>
                <td><input type="radio" class="form-check-input border-secondary" name="st_peg_${u.id}" value="Hadir" ${stat==='hadir'?'checked':''}></td>
                <td><input type="radio" class="form-check-input border-secondary" name="st_peg_${u.id}" value="Izin" ${stat==='izin'?'checked':''}></td>
                <td><input type="radio" class="form-check-input border-secondary" name="st_peg_${u.id}" value="Sakit" ${stat==='sakit'?'checked':''}></td>
                <td><input type="radio" class="form-check-input border-secondary" name="st_peg_${u.id}" value="Alpa" ${stat==='alpa'?'checked':''}></td>
                <td class="text-nowrap">${actionBtn}</td></tr>`;
            });
            tbody.innerHTML = html;
            
            // Update Pagination Text and Controls
            if (infoLabel) {
                let endInfo = endIndex > validPegawai.length ? validPegawai.length : endIndex;
                infoLabel.innerText = `Menampilkan ${startIndex + 1}-${endInfo} dari ${validPegawai.length} pegawai`;
            }
            renderPaginationControls('pegawai-pagination', totalPages, currentPagePegawai, 'changePagePegawai');
        }

        function renderSiswa() {
            const tbody = document.getElementById('table-siswa-body');
            const infoLabel = document.getElementById('siswa-pagination-info');
            const paginationContainer = document.getElementById('siswa-pagination');
            
            let filtered = getSiswaSesuaiAkses();
            const searchVal = (document.getElementById('search-nik')?.value || '').toLowerCase();
            if (searchVal) {
                filtered = filtered.filter(s => (s.id && String(s.id).includes(searchVal)) || (s.nisn && s.nisn.toLowerCase().includes(searchVal)) || (s.nama && s.nama.toLowerCase().includes(searchVal)));
            }
            const kelasFilter = document.getElementById('filter-kelas-siswa')?.value;
            if (loggedInUser.role === 'Admin' && kelasFilter && kelasFilter !== 'Semua') {
                filtered = filtered.filter(s => s.kelas === kelasFilter);
            }

            if(filtered.length === 0) { 
                tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted small">Tidak ada data.</td></tr>'; 
                if (infoLabel) infoLabel.innerText = 'Menampilkan 0 data';
                if (paginationContainer) paginationContainer.innerHTML = '';
                return; 
            }

            // Pagination Logic
            const totalPages = Math.ceil(filtered.length / itemsPerPageSiswa);
            if (currentPageSiswa > totalPages) currentPageSiswa = totalPages;
            if (currentPageSiswa < 1) currentPageSiswa = 1;

            const startIndex = (currentPageSiswa - 1) * itemsPerPageSiswa;
            const endIndex = startIndex + itemsPerPageSiswa;
            const currentData = filtered.slice(startIndex, endIndex);

            let html = '';
            currentData.forEach((s, i) => {
                let actualIndex = startIndex + i + 1;
                let aksiHtml = loggedInUser.role === 'Admin' ? `<td class="text-nowrap"><button class="btn btn-sm btn-light text-info me-1" onclick="generateQRSiswa('${escapeHTML(s.id)}')"><i class="fas fa-qrcode"></i></button><button class="btn btn-sm btn-light text-success me-1" onclick="downloadQRSiswa('${escapeHTML(s.id)}')"><i class="fas fa-download"></i></button><button class="btn btn-sm btn-light text-warning me-1" onclick="bukaEditSiswa('${escapeHTML(s.id)}')"><i class="fas fa-edit"></i></button><button class="btn btn-sm btn-light text-danger" onclick="confirmDelete('${escapeHTML(s.id)}', 'siswa')"><i class="fas fa-trash"></i></button></td>` : '';
                let displayNpsn = s.npsn ? s.npsn : npsnSekolah;
                let npsnBadge = (displayNpsn && displayNpsn !== '-') ? `<span class="badge bg-secondary bg-opacity-10 text-dark border">${escapeHTML(displayNpsn)}</span>` : '<span class="text-muted">-</span>';
                html += `<tr><td>${actualIndex}</td><td class="fw-bold text-primary">${escapeHTML(s.id)}</td><td>${npsnBadge}</td><td>${escapeHTML(s.nisn)||'-'}</td><td class="fw-bold">${escapeHTML(s.nama)}</td><td>${escapeHTML(s.nik)||'-'}</td><td>${escapeHTML(s.jk)}</td><td><span class="badge bg-primary bg-opacity-10 text-primary border border-primary">${escapeHTML(s.kelas)}</span></td>${aksiHtml}</tr>`;
            });
            tbody.innerHTML = html;

            // Update Pagination Text and Controls
            if (infoLabel) {
                let endInfo = endIndex > filtered.length ? filtered.length : endIndex;
                infoLabel.innerText = `Menampilkan ${startIndex + 1}-${endInfo} dari ${filtered.length} siswa`;
            }
            renderPaginationControls('siswa-pagination', totalPages, currentPageSiswa, 'changePageSiswa');
        }

        function renderInputAbsensi() {
            const tbody = document.getElementById('table-input-absensi-body'), tgl = document.getElementById('input-tanggal')?.value;
            const infoLabel = document.getElementById('input-absensi-pagination-info');
            const paginationContainer = document.getElementById('input-absensi-pagination');

            if(!tbody || !tgl) return;
            let filtered = getSiswaSesuaiAkses(), kelasFilter = document.getElementById('input-kelas')?.value;
            if (loggedInUser.role === 'Admin' && kelasFilter && kelasFilter !== 'Semua') filtered = filtered.filter(s => s.kelas === kelasFilter);
            
            if(filtered.length === 0) { 
                tbody.innerHTML = '<tr><td colspan="11" class="text-center py-4 text-muted small">Tidak ada data siswa.</td></tr>'; 
                if (infoLabel) infoLabel.innerText = 'Menampilkan 0 data';
                if (paginationContainer) paginationContainer.innerHTML = '';
                return; 
            }

            // Pagination Logic
            const totalPages = Math.ceil(filtered.length / itemsPerPageInputAbsensi);
            if (currentPageInputAbsensi > totalPages) currentPageInputAbsensi = totalPages;
            if (currentPageInputAbsensi < 1) currentPageInputAbsensi = 1;

            const startIndex = (currentPageInputAbsensi - 1) * itemsPerPageInputAbsensi;
            const endIndex = startIndex + itemsPerPageInputAbsensi;
            const currentData = filtered.slice(startIndex, endIndex);

            let html = '';
            currentData.forEach((s, i) => {
                let actualIndex = startIndex + i + 1;
                let rec = (dataAbsensi || []).find(a => String(a.id_siswa || a.id) === String(s.id) && a.tanggal && a.tanggal.startsWith(tgl));
                let stat = rec ? rec.status.trim().toLowerCase() : '';
                
                let actionBtns = stat !== '' ? `<button type="button" class="btn btn-sm btn-outline-danger shadow-sm" onclick="hapusAbsenSiswaIndividu('${s.id}', '${tgl}')" title="Reset/Hapus Absen"><i class="fas fa-eraser"></i></button>` : `<span class="text-muted small">-</span>`;

                html += `<tr><td>${actualIndex}</td><td>${escapeHTML(s.nisn)||'-'}</td><td class="text-start fw-bold">${escapeHTML(s.nama)}</td><td>${escapeHTML(s.nik)||'-'}</td><td>${escapeHTML(s.jk)}</td><td><span class="badge bg-primary bg-opacity-10 text-primary border border-primary">${escapeHTML(s.kelas)}</span></td>
                <td><input type="radio" class="form-check-input border-secondary" name="st_${s.id}" value="Hadir" ${stat==='hadir'?'checked':''}></td>
                <td><input type="radio" class="form-check-input border-secondary" name="st_${s.id}" value="Izin" ${stat==='izin'?'checked':''}></td>
                <td><input type="radio" class="form-check-input border-secondary" name="st_${s.id}" value="Sakit" ${stat==='sakit'?'checked':''}></td>
                <td><input type="radio" class="form-check-input border-secondary" name="st_${s.id}" value="Alpa" ${stat==='alpa'?'checked':''}></td>
                <td class="text-nowrap">${actionBtns}</td></tr>`;
            });
            tbody.innerHTML = html;

            // Update Pagination Text and Controls
            if (infoLabel) {
                let endInfo = endIndex > filtered.length ? filtered.length : endIndex;
                infoLabel.innerText = `Menampilkan ${startIndex + 1}-${endInfo} dari ${filtered.length} siswa`;
            }
            renderPaginationControls('input-absensi-pagination', totalPages, currentPageInputAbsensi, 'changePageInputAbsensi');
        }

        function renderLaporan(isRealTimeUpdate = false) {
            const tbody = document.getElementById('table-laporan-body'), valBulan = document.getElementById('laporan-bulan')?.value;
            if(!tbody || !valBulan) return;
            
            const [y, m] = valBulan.split('-'); const daysInMonth = new Date(y, m, 0).getDate();
            if(!isRealTimeUpdate) {
                document.getElementById('th-bulan').innerText = `Tanggal (Bulan ${m}/${y})`; document.getElementById('print-tanggal-laporan').innerText = `Bulan: ${m}/${y}`;
                let thDays = ''; for(let d=1; d<=daysInMonth; d++) thDays += `<th class="text-center px-1" style="min-width: 22px;">${d}</th>`;
                document.getElementById('th-tanggal-laporan').innerHTML = thDays;
                tbody.innerHTML = tableLoader(daysInMonth + 6, "Memuat Laporan...");
            }

            setTimeout(() => {
                let filtered = getSiswaSesuaiAkses(), kelasFilter = document.getElementById('laporan-kelas')?.value;
                if (loggedInUser.role === 'Admin' && kelasFilter && kelasFilter !== 'Semua') filtered = filtered.filter(s => s.kelas === kelasFilter);
                
                if(filtered.length === 0) { tbody.innerHTML = `<tr><td colspan="${daysInMonth + 6}" class="text-center py-4 text-muted small">Tidak ada data.</td></tr>`; return; }
                let html = '';
                filtered.forEach((s, i) => {
                    let idMatch = String(s.id);
                    html += `<tr><td class="text-center">${i+1}</td><td class="text-center">${escapeHTML(s.nisn)||'-'}</td><td class="text-start text-nowrap-print fw-bold" style="white-space: nowrap;">${escapeHTML(s.nama)}</td><td class="text-center">${escapeHTML(s.nik)||'-'}</td><td class="text-center">${escapeHTML(s.jk)}</td><td class="text-center">${escapeHTML(s.kelas)}</td>`;
                    for(let d=1; d<=daysInMonth; d++) {
                        let tglStr = `${y}-${m}-${String(d).padStart(2, '0')}`;
                        let rec = (dataAbsensi || []).find(a => String(a.id_siswa || a.id) === idMatch && a.tanggal && a.tanggal.startsWith(tglStr));
                        
                        let cellHtml = '<span class="text-muted">-</span>'; 
                        if(rec && rec.status) {
                            let l = rec.status.toLowerCase();
                            let char = '-', badge = '';
                            if(l === 'hadir') { char = 'H'; badge = 'bg-success'; }
                            else if(l === 'izin') { char = 'I'; badge = 'bg-info text-dark'; }
                            else if(l === 'sakit') { char = 'S'; badge = 'bg-warning text-dark'; }
                            else if(l === 'alpa') { char = 'A'; badge = 'bg-danger'; }
                            
                            if (badge) {
                                cellHtml = `<span class="badge ${badge} p-1" style="width: 20px;">${char}</span>`;
                            }
                        }
                        html += `<td class="text-center px-1">${cellHtml}</td>`;
                    }
                    html += `</tr>`;
                });
                tbody.innerHTML = html;
            }, isRealTimeUpdate ? 0 : 200);
        }

        function renderLaporanPegawai(isRealTimeUpdate = false) {
            const tbody = document.getElementById('table-laporan-pegawai-body'), valBulan = document.getElementById('laporan-pegawai-bulan')?.value;
            if(!tbody || !valBulan) return;
            
            const [y, m] = valBulan.split('-'); const daysInMonth = new Date(y, m, 0).getDate();
            if(!isRealTimeUpdate) {
                document.getElementById('th-bulan-pegawai').innerText = `Tanggal (Bulan ${m}/${y})`; document.getElementById('print-tanggal-laporan-pegawai').innerText = `Bulan: ${m}/${y}`;
                let thDays = ''; for(let d=1; d<=daysInMonth; d++) thDays += `<th class="text-center px-1" style="min-width: 22px;">${d}</th>`;
                document.getElementById('th-tanggal-laporan-pegawai').innerHTML = thDays;
                tbody.innerHTML = tableLoader(daysInMonth + 4, "Memuat Laporan Pegawai...");
            }

            setTimeout(() => {
                let validPegawai = usersDB.filter(u => u.role !== 'Super Admin');
                if (loggedInUser.role === 'Admin') {
                    let adminNpsn = loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah;
                    validPegawai = validPegawai.filter(u => (u.npsn ? u.npsn : npsnSekolah) === adminNpsn);
                }
                
                if(validPegawai.length === 0) { tbody.innerHTML = `<tr><td colspan="${daysInMonth + 4}" class="text-center py-4 text-muted small">Tidak ada data pegawai.</td></tr>`; return; }
                let html = '';
                validPegawai.forEach((u, i) => {
                    let idMatch = String(u.id);
                    html += `<tr><td class="text-center">${i+1}</td><td class="text-start text-nowrap-print fw-bold" style="white-space: nowrap;">${escapeHTML(u.name)}</td><td class="text-center"><div class="small">NIP: ${escapeHTML(u.nip)||'-'}</div><div class="small text-muted">NIK: ${escapeHTML(u.nik)||'-'}</div></td><td class="text-center"><span class="badge ${u.role === 'Admin' ? 'bg-info' : 'bg-success'}">${escapeHTML(u.role === 'Admin' ? 'Kepala Sekolah' : u.role)}</span></td>`;
                    for(let d=1; d<=daysInMonth; d++) {
                        let tglStr = `${y}-${m}-${String(d).padStart(2, '0')}`;
                        let rec = (dataAbsensiPegawai || []).find(a => String(a.id_pegawai || a.id_user || a.id) === idMatch && a.tanggal && a.tanggal.startsWith(tglStr));
                        
                        let cellHtml = '<span class="text-muted">-</span>'; 
                        if(rec && rec.status) {
                            let l = rec.status.toLowerCase();
                            let char = '-', badge = '';
                            if(l === 'hadir') { char = 'H'; badge = 'bg-success'; }
                            else if(l === 'izin') { char = 'I'; badge = 'bg-info text-dark'; }
                            else if(l === 'sakit') { char = 'S'; badge = 'bg-warning text-dark'; }
                            else if(l === 'alpa') { char = 'A'; badge = 'bg-danger'; }
                            
                            if (badge) {
                                cellHtml = `<span class="badge ${badge} p-1" style="width: 20px;">${char}</span>`;
                            }
                        }
                        html += `<td class="text-center px-1">${cellHtml}</td>`;
                    }
                    html += `</tr>`;
                });
                tbody.innerHTML = html;
            }, isRealTimeUpdate ? 0 : 200);
        }

        // ============================================
        // AJAX OPERATIONS & SUBMITS
        // ============================================
        async function simpanAbsensi(e) {
            e.preventDefault(); const btn = document.getElementById('btn-simpan-absensi'), oldHTML = btn.innerHTML;
            btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menyimpan...';
            const tgl = document.getElementById('input-tanggal').value;
            let toSave = [];
            getSiswaSesuaiAkses().forEach(s => {
                let r = document.querySelector(`input[name="st_${s.id}"]:checked`);
                if(r) toSave.push({ id_siswa: s.id, tanggal: tgl, status: r.value });
            });
            if(toSave.length === 0) { showStatus(false, "Info", "Belum ada absensi yang dipilih."); btn.disabled = false; btn.innerHTML = oldHTML; return; }
            
            const fd = new FormData(); fd.append('action', 'save_absensi'); fd.append('data', JSON.stringify(toSave));
            try {
                let d = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                if(d.status === 'success') { showStatus(true, "Berhasil!", "Data absensi siswa tersimpan."); await loadDataAbsensi(); } 
                else showStatus(false, "Gagal!", "Terjadi kesalahan.");
            } catch(er) { showStatus(false, "Error!", "Koneksi ke server bermasalah."); }
            btn.disabled = false; btn.innerHTML = oldHTML;
        }

        async function simpanAbsensiPegawai(e) {
            e.preventDefault(); const btn = document.getElementById('btn-simpan-absensi-pegawai'), oldHTML = btn.innerHTML;
            btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menyimpan...';
            const tgl = document.getElementById('input-tanggal-pegawai').value;
            let toSave = [];
            let validPegawai = usersDB.filter(u => u.role !== 'Super Admin');
            if (loggedInUser.role === 'Admin') { let adminNpsn = loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah; validPegawai = validPegawai.filter(u => (u.npsn ? u.npsn : npsnSekolah) === adminNpsn); }
            validPegawai.forEach(u => {
                let r = document.querySelector(`input[name="st_peg_${u.id}"]:checked`);
                if(r) toSave.push({ id_pegawai: u.id, tanggal: tgl, status: r.value });
            });
            if(toSave.length === 0) { showStatus(false, "Info", "Belum ada absensi pegawai dipilih."); btn.disabled = false; btn.innerHTML = oldHTML; return; }
            
            const fd = new FormData(); fd.append('action', 'save_absensi_pegawai'); fd.append('data', JSON.stringify(toSave));
            try {
                let d = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                if(d.status === 'success') { showStatus(true, "Berhasil!", "Data absensi pegawai tersimpan."); await loadDataAbsensiPegawai(); } 
                else showStatus(false, "Gagal!", "Terjadi kesalahan.");
            } catch(er) { showStatus(false, "Error!", "Koneksi server bermasalah."); }
            btn.disabled = false; btn.innerHTML = oldHTML;
        }

        async function tambahAdmin(e) { 
            e.preventDefault(); const fd = new FormData(e.target); fd.append('action', 'add_user');
            
            // Auto append data admin npsn jika masih kosong
            if (loggedInUser.role === 'Admin') {
                if (!fd.get('npsn')) {
                    fd.set('npsn', loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah);
                }
                const userDetail = usersDB.find(u => String(u.id) === String(loggedInUser.id));
                if (!fd.get('nama_satuan_pendidikan') && userDetail && userDetail.nama_satuan_pendidikan) {
                    fd.set('nama_satuan_pendidikan', userDetail.nama_satuan_pendidikan);
                }
            }

            try {
                let d = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                if(d.status === 'success') { await loadDataUsers(); e.target.reset(); bootstrap.Modal.getInstance(document.getElementById('modalTambahAdmin')).hide(); showStatus(true, "Berhasil!", "Pengguna ditambahkan."); } 
                else showStatus(false, "Gagal!", d.msg || "Kesalahan server.");
            } catch(er) { showStatus(false, "Gagal!", "Koneksi bermasalah."); }
        }

        function bukaEditAdmin(id) {
            const u = usersDB.find(x => String(x.id) === String(id));
            if(u) {
                document.getElementById('edit-admin-id').value = u.id; document.getElementById('edit-admin-nama').value = u.name;
                document.getElementById('edit-admin-nik').value = u.nik || ''; document.getElementById('edit-admin-nip').value = u.nip || '';
                document.getElementById('edit-admin-tempat-lahir').value = u.tempat_lahir || ''; document.getElementById('edit-admin-tgl-lahir').value = u.tgl_lahir || '';
                document.getElementById('edit-admin-status-pegawai').value = u.status_pegawai || ''; document.getElementById('edit-admin-pangkat').value = u.pangkat_golongan || '';
                document.getElementById('edit-admin-npsn').value = u.npsn || ''; document.getElementById('edit-admin-satuan-pendidikan').value = u.nama_satuan_pendidikan || '';
                
                // Simpan role eksisting, lalu panggil populate lagi agar role yang tidak aktif tapi dipakai user tetap muncul
                document.getElementById('edit-admin-role').setAttribute('data-current-val', u.role);
                populateRoleDropdowns(); 
                document.getElementById('edit-admin-username').value = u.username; document.getElementById('edit-admin-role').value = u.role;
                
                new bootstrap.Modal(document.getElementById('modalEditAdmin')).show();
            }
        }

        async function simpanEditAdmin(e) {
            e.preventDefault(); const fd = new FormData(e.target); fd.append('action', 'edit_user');
            
            if (loggedInUser.role === 'Admin') {
                if (!fd.get('npsn')) {
                    fd.set('npsn', loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah);
                }
                const userDetail = usersDB.find(u => String(u.id) === String(loggedInUser.id));
                if (!fd.get('nama_satuan_pendidikan') && userDetail && userDetail.nama_satuan_pendidikan) {
                    fd.set('nama_satuan_pendidikan', userDetail.nama_satuan_pendidikan);
                }
            }

            try {
                let d = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                if(d.status === 'success') { await loadDataUsers(); bootstrap.Modal.getInstance(document.getElementById('modalEditAdmin')).hide(); e.target.reset(); showStatus(true, "Terupdate!", "Informasi pengguna diperbarui."); } 
                else showStatus(false, "Gagal!", d.msg || "Kesalahan memproses data.");
            } catch(er) { showStatus(false, "Gagal!", "Koneksi bermasalah."); }
        }

        async function tambahSiswa(e) {
            e.preventDefault(); const fd = new FormData(e.target); fd.append('action', 'add_siswa');
            fd.append('npsn', loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah);
            try {
                let d = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                if(d.status === 'success') { await loadDataSiswa(); e.target.reset(); bootstrap.Modal.getInstance(document.getElementById('modalTambahSiswa')).hide(); showStatus(true, "Berhasil!", "Siswa ditambahkan."); } 
                else showStatus(false, "Gagal!", d.msg || "Kesalahan server.");
            } catch(er) { showStatus(false, "Gagal!", "Koneksi bermasalah."); }
        }

        function bukaEditSiswa(id) {
            const s = dataSiswa.find(x => String(x.id) === String(id));
            if(s) {
                document.getElementById('edit-id').value = s.id; document.getElementById('edit-nama').value = s.nama;
                document.getElementById('edit-nik').value = s.nik || ''; document.getElementById('edit-nisn').value = s.nisn || '';
                document.getElementById('edit-jk').value = s.jk; document.getElementById('edit-kelas').value = s.kelas;
                document.getElementById('edit-tempat-lahir').value = s.tempat_lahir || ''; document.getElementById('edit-tgl-lahir').value = s.tgl_lahir || '';
                document.getElementById('edit-nama-ibu').value = s.nama_ibu || '';
                new bootstrap.Modal(document.getElementById('modalEditSiswa')).show();
            }
        }

        async function simpanEditSiswa(e) {
            e.preventDefault(); const fd = new FormData(e.target); fd.append('action', 'edit_siswa');
            fd.append('npsn', dataSiswa.find(x => String(x.id) === document.getElementById('edit-id').value)?.npsn || npsnSekolah);
            try {
                let d = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                if(d.status === 'success') { await loadDataSiswa(); bootstrap.Modal.getInstance(document.getElementById('modalEditSiswa')).hide(); e.target.reset(); showStatus(true, "Terupdate!", "Informasi siswa diperbarui."); } 
                else showStatus(false, "Gagal!", d.msg || "Terjadi kesalahan.");
            } catch(er) { showStatus(false, "Gagal!", "Koneksi bermasalah."); }
        }

        let deleteId = null, deleteType = '';
        let tempDeleteTanggal = null; // Menyimpan parameter tanggal untuk hapus absen

        function confirmDelete(id, type) { deleteId = id; deleteType = type; new bootstrap.Modal(document.getElementById('modalKonfirmasiHapus')).show(); }
        
        document.getElementById('btn-eksekusi-hapus').addEventListener('click', async () => {
            const fd = new FormData(); 
            
            // Logika Hapus Absensi Siswa Individu
            if (deleteType === 'absen_siswa_individu') {
                fd.append('action', 'delete_absensi_individu');
                fd.append('id_siswa', deleteId);
                fd.append('tanggal', tempDeleteTanggal);
                try {
                    let d = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                    if(d.status === 'success') { showStatus(true, "Berhasil!", "Absensi siswa dihapus."); await loadDataAbsensi(); } 
                    else showStatus(false, "Gagal!", d.msg || "Terjadi kesalahan.");
                } catch(er) { showStatus(false, "Error!", "Koneksi bermasalah."); }
                bootstrap.Modal.getInstance(document.getElementById('modalKonfirmasiHapus')).hide();
                return;
            } 
            // Logika Hapus Absensi Pegawai Individu
            else if (deleteType === 'absen_pegawai_individu') {
                fd.append('action', 'delete_absensi_pegawai_individu');
                fd.append('id_pegawai', deleteId);
                fd.append('tanggal', tempDeleteTanggal);
                try {
                    let d = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                    if(d.status === 'success') { showStatus(true, "Berhasil!", "Absensi pegawai dihapus."); await loadDataAbsensiPegawai(); } 
                    else showStatus(false, "Gagal!", d.msg || "Terjadi kesalahan.");
                } catch(er) { showStatus(false, "Error!", "Koneksi bermasalah."); }
                bootstrap.Modal.getInstance(document.getElementById('modalKonfirmasiHapus')).hide();
                return;
            }

            // Logika Hapus Utama (Siswa, Kelas, User)
            let act = 'delete_user';
            if (deleteType === 'siswa') act = 'delete_siswa';
            else if (deleteType === 'kelas') act = 'delete_kelas';
            
            fd.append('action', act); 
            fd.append('id', deleteId);
            try {
                let d = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                if(d.status === 'success') { 
                    if(deleteType === 'siswa') await loadDataSiswa(); 
                    else if(deleteType === 'kelas') await loadDataKelas();
                    else await loadDataUsers(); 
                    
                    bootstrap.Modal.getInstance(document.getElementById('modalKonfirmasiHapus')).hide(); 
                    showStatus(true, "Terhapus!", "Data berhasil dihapus."); 
                } else {
                    bootstrap.Modal.getInstance(document.getElementById('modalKonfirmasiHapus')).hide(); 
                    showStatus(false, "Gagal!", d.msg || "Gagal menghapus data.");
                }
            } catch(er) { 
                bootstrap.Modal.getInstance(document.getElementById('modalKonfirmasiHapus')).hide(); 
                showStatus(false, "Gagal!", "Koneksi bermasalah."); 
            }
        });

        function confirmResetAbsensi() {
            const bln = document.getElementById('laporan-bulan').value, kls = document.getElementById('laporan-kelas')?.value || 'Semua';
            document.getElementById('reset-bulan-text').innerText = bln; document.getElementById('reset-kelas-text').innerText = kls;
            new bootstrap.Modal(document.getElementById('modalKonfirmasiReset')).show();
        }
        async function executeResetAbsensi() {
            const bln = document.getElementById('laporan-bulan').value, kls = document.getElementById('laporan-kelas')?.value || 'Semua';
            const fd = new FormData(); fd.append('action', 'reset_absensi'); fd.append('bulan', bln); fd.append('kelas', kls);
            try {
                let d = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                bootstrap.Modal.getInstance(document.getElementById('modalKonfirmasiReset')).hide();
                if(d.status === 'success') { showStatus(true, "Berhasil!", "Data absensi siswa berhasil direset."); await loadDataAbsensi(); renderLaporan(); } 
                else showStatus(false, "Gagal!", d.msg || "Gagal reset.");
            } catch(e) { showStatus(false, "Error!", "Koneksi bermasalah."); }
        }

        function confirmResetAbsensiPegawai() {
            const bln = document.getElementById('laporan-pegawai-bulan').value;
            document.getElementById('reset-bulan-pegawai-text').innerText = bln;
            new bootstrap.Modal(document.getElementById('modalKonfirmasiResetPegawai')).show();
        }
        async function executeResetAbsensiPegawai() {
            const bln = document.getElementById('laporan-pegawai-bulan').value;
            const fd = new FormData(); fd.append('action', 'reset_absensi_pegawai'); fd.append('bulan', bln);
            try {
                let d = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                bootstrap.Modal.getInstance(document.getElementById('modalKonfirmasiResetPegawai')).hide();
                if(d.status === 'success') { showStatus(true, "Berhasil!", "Data absensi pegawai berhasil direset."); await loadDataAbsensiPegawai(); renderLaporanPegawai(); } 
                else showStatus(false, "Gagal!", d.msg || "Gagal reset.");
            } catch(e) { showStatus(false, "Error!", "Koneksi bermasalah."); }
        }

        // FUNGSI RESET INDIVIDU ABSENSI SISWA DAN PEGAWAI
        function hapusAbsenSiswaIndividu(id_siswa, tanggal) {
            deleteId = id_siswa;
            tempDeleteTanggal = tanggal;
            deleteType = 'absen_siswa_individu';
            new bootstrap.Modal(document.getElementById('modalKonfirmasiHapus')).show();
        }

        function hapusAbsenPegawaiIndividu(id_pegawai, tanggal) {
            deleteId = id_pegawai;
            tempDeleteTanggal = tanggal;
            deleteType = 'absen_pegawai_individu';
            new bootstrap.Modal(document.getElementById('modalKonfirmasiHapus')).show();
        }

        // ============================================
        // IMPORT EXCEL LOGIC
        // ============================================
        async function uploadSiswaExcel(e) {
            e.preventDefault(); const file = document.getElementById('file-excel-siswa').files[0];
            if (!file) { alert("Pilih file excel terlebih dahulu!"); return; }
            const btn = document.getElementById('btn-import-execute'); btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
            document.getElementById('upload-status-msg').innerHTML = '';
            
            const reader = new FileReader();
            reader.onload = async function(e) {
                try {
                    const data = new Uint8Array(e.target.result), workbook = XLSX.read(data, {type: 'array'}), firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                    const excelRows = XLSX.utils.sheet_to_json(firstSheet, {header: 1});
                    if (excelRows.length < 2) throw new Error("File kosong atau tidak memiliki data.");
                    
                    let parsedData = [];
                    for(let i=1; i<excelRows.length; i++) {
                        let row = excelRows[i]; if (!row || row.length === 0 || !row[0]) continue;
                        parsedData.push({
                            nama: row[0]||'', jk: row[1]||'', nik: row[2]||'', nisn: row[3]||'',
                            tempat_lahir: row[4]||'', tgl_lahir: row[5]||'', nama_ibu: row[6]||'', kelas: row[7]||'',
                            npsn: loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah
                        });
                    }
                    if(parsedData.length === 0) throw new Error("Tidak ada baris data yang valid ditemukan.");
                    
                    const fd = new FormData(); fd.append('action', 'bulk_add_siswa'); fd.append('data', JSON.stringify(parsedData));
                    let res = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                    
                    if(res.status === 'success') {
                        // Menampilkan res.msg yang juga membawa info jika ada data yang dilewati karena duplikat
                        document.getElementById('upload-status-msg').innerHTML = `<div class="alert alert-success mt-3 small"><i class="fas fa-check-circle me-1"></i> ${res.msg}</div>`;
                        await loadDataSiswa(); 
                        setTimeout(() => bootstrap.Modal.getInstance(document.getElementById('modalUploadSiswa')).hide(), 4000);
                    } else throw new Error(res.msg || "Gagal import.");
                } catch(err) { document.getElementById('upload-status-msg').innerHTML = `<div class="alert alert-danger mt-3 small"><i class="fas fa-times-circle me-1"></i> ${err.message}</div>`; }
                finally { btn.disabled = false; btn.innerHTML = 'Mulai Import'; }
            };
            reader.readAsArrayBuffer(file);
        }

        async function uploadAdminExcel(e) {
            e.preventDefault(); const file = document.getElementById('file-excel-admin').files[0];
            if (!file) { alert("Pilih file excel terlebih dahulu!"); return; }
            const btn = document.getElementById('btn-import-admin-execute'); btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
            document.getElementById('upload-status-admin-msg').innerHTML = '';
            
            const reader = new FileReader();
            reader.onload = async function(e) {
                try {
                    const data = new Uint8Array(e.target.result), workbook = XLSX.read(data, {type: 'array'}), firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                    const excelRows = XLSX.utils.sheet_to_json(firstSheet, {header: 1});
                    if (excelRows.length < 2) throw new Error("File kosong atau tidak memiliki data.");
                    
                    let parsedData = []; let forceNpsn = loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah;
                    const defaultPassword = 'password123';
                    
                    for(let i=1; i<excelRows.length; i++) {
                        let row = excelRows[i]; if (!row || row.length === 0 || !row[0]) continue;
                        let rawRole = row[7] || '';
                        if(rawRole.toLowerCase().includes('admin') || rawRole.toLowerCase().includes('kepala')) rawRole = 'Admin';
                        
                        let assignedNpsn = row[10] ? row[10] : forceNpsn;
                        
                        parsedData.push({
                            name: row[0]||'', nik: row[1]||'', nip: row[2]||'', tempat_lahir: row[3]||'', tgl_lahir: row[4]||'',
                            username: row[5]||'', password: row[6]||defaultPassword, role: rawRole,
                            status_pegawai: row[8]||'', pangkat_golongan: row[9]||'', npsn: assignedNpsn, nama_satuan_pendidikan: row[11]||''
                        });
                    }
                    if(parsedData.length === 0) throw new Error("Tidak ada baris data yang valid ditemukan.");
                    
                    const fd = new FormData(); fd.append('action', 'bulk_add_user'); fd.append('data', JSON.stringify(parsedData));
                    let res = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                    
                    if(res.status === 'success') {
                        document.getElementById('upload-status-admin-msg').innerHTML = `<div class="alert alert-success mt-3 small"><i class="fas fa-check-circle me-1"></i> ${res.msg}</div>`;
                        await loadDataUsers(); setTimeout(() => bootstrap.Modal.getInstance(document.getElementById('modalUploadAdmin')).hide(), 2500);
                    } else throw new Error(res.msg || "Gagal import.");
                } catch(err) { document.getElementById('upload-status-admin-msg').innerHTML = `<div class="alert alert-danger mt-3 small"><i class="fas fa-times-circle me-1"></i> Error: ${err.message}</div>`; }
                finally { btn.disabled = false; btn.innerHTML = 'Mulai Import'; }
            };
            reader.readAsArrayBuffer(file);
        }

        async function uploadKelasCSV(e) {
            e.preventDefault(); const file = document.getElementById('file-csv-kelas').files[0];
            if (!file) { alert("Pilih file CSV terlebih dahulu!"); return; }
            const btn = document.getElementById('btn-import-kelas-execute'); btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
            document.getElementById('upload-status-kelas-msg').innerHTML = '';
            
            const reader = new FileReader();
            reader.onload = async function(e) {
                try {
                    const data = new Uint8Array(e.target.result), workbook = XLSX.read(data, {type: 'array'}), firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                    const excelRows = XLSX.utils.sheet_to_json(firstSheet, {header: 1});
                    if (excelRows.length < 2) throw new Error("File kosong atau tidak memiliki data kelas.");
                    
                    let parsedData = [];
                    let baseNamaSekolah = document.getElementById('kelas-nama-sekolah').value || document.getElementById('cfg-nama').value || 'E-Absensi';
                    let baseNpsn = loggedInUser.npsn ? loggedInUser.npsn : npsnSekolah;

                    for(let i=1; i<excelRows.length; i++) {
                        let row = excelRows[i]; if (!row || row.length === 0 || !row[0]) continue;
                        parsedData.push({
                            nama_kelas: String(row[0]).trim(),
                            nama_sekolah: baseNamaSekolah,
                            npsn: baseNpsn
                        });
                    }
                    if(parsedData.length === 0) throw new Error("Tidak ada data nama kelas valid yang ditemukan di file.");
                    
                    const fd = new FormData(); fd.append('action', 'bulk_add_kelas'); fd.append('data', JSON.stringify(parsedData));
                    let res = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                    
                    if(res.status === 'success') {
                        document.getElementById('upload-status-kelas-msg').innerHTML = `<div class="alert alert-success mt-3 small"><i class="fas fa-check-circle me-1"></i> ${res.msg}</div>`;
                        await loadDataKelas(); setTimeout(() => bootstrap.Modal.getInstance(document.getElementById('modalUploadKelas')).hide(), 2500);
                    } else throw new Error(res.msg || "Gagal memproses import data kelas.");
                } catch(err) { document.getElementById('upload-status-kelas-msg').innerHTML = `<div class="alert alert-danger mt-3 small"><i class="fas fa-times-circle me-1"></i> Error: ${err.message}</div>`; }
                finally { btn.disabled = false; btn.innerHTML = 'Mulai Import'; }
            };
            reader.readAsArrayBuffer(file);
        }

        // ============================================
        // QR CODE LOGIC
        // ============================================
        function generateQRPegawai(id) {
            const u = usersDB.find(x => String(x.id) === String(id)); if(!u) return;
            document.getElementById('qr-modal-title').innerText = `QR Code Pegawai`; document.getElementById('qr-nama-siswa').innerText = escapeHTML(u.name); document.getElementById('qr-nisn-siswa').innerText = `Data QR: PEG-${escapeHTML(u.id)}`;
            const container = document.getElementById('qrcode-container'); container.innerHTML = ''; 
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalQRCode')).show();
            setTimeout(() => new QRCode(container, { text: `PEG-${u.id}`, width: 180, height: 180, colorDark : "#000000", colorLight : "#ffffff", correctLevel : QRCode.CorrectLevel.H }), 200);
        }
        function downloadQRPegawai(id) {
            const u = usersDB.find(x => String(x.id) === String(id)); if(!u) return;
            const tempDiv = document.createElement('div'); tempDiv.style.position = 'absolute'; tempDiv.style.left = '-9999px'; document.body.appendChild(tempDiv);
            new QRCode(tempDiv, { text: `PEG-${u.id}`, width: 300, height: 300, correctLevel: QRCode.CorrectLevel.H });
            setTimeout(() => {
                const canvas = tempDiv.querySelector('canvas'), img = tempDiv.querySelector('img'); let dataUrl = canvas ? canvas.toDataURL("image/png") : (img ? img.src : '');
                if (dataUrl) { const link = document.createElement('a'); link.href = dataUrl; link.download = `QR_Pegawai_${u.name.replace(/[^a-z0-9]/gi, '_').toLowerCase()}.png`; document.body.appendChild(link); link.click(); document.body.removeChild(link); }
                document.body.removeChild(tempDiv);
            }, 600); 
        }
        function generateQRSiswa(id) {
            const s = dataSiswa.find(x => String(x.id) === String(id)); if(!s) return;
            document.getElementById('qr-modal-title').innerText = 'QR Code Siswa'; document.getElementById('qr-nama-siswa').innerText = escapeHTML(s.nama); document.getElementById('qr-nisn-siswa').innerText = "Data QR: SISWA-" + escapeHTML(s.id);
            const container = document.getElementById('qrcode-container'); container.innerHTML = ''; 
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalQRCode')).show();
            setTimeout(() => new QRCode(container, { text: `SISWA-${s.id}`, width: 180, height: 180, colorDark : "#000000", colorLight : "#ffffff", correctLevel : QRCode.CorrectLevel.H }), 200);
        }
        function downloadQRSiswa(id) {
            const s = dataSiswa.find(x => String(x.id) === String(id)); if(!s) return;
            const tempDiv = document.createElement('div'); tempDiv.style.position = 'absolute'; tempDiv.style.left = '-9999px'; document.body.appendChild(tempDiv);
            new QRCode(tempDiv, { text: `SISWA-${s.id}`, width: 300, height: 300, correctLevel: QRCode.CorrectLevel.H });
            setTimeout(() => {
                const canvas = tempDiv.querySelector('canvas'), img = tempDiv.querySelector('img'); let dataUrl = canvas ? canvas.toDataURL("image/png") : (img ? img.src : '');
                if (dataUrl) { const link = document.createElement('a'); link.href = dataUrl; link.download = `QR_Siswa_${s.nama.replace(/[^a-z0-9]/gi, '_').toLowerCase()}.png`; document.body.appendChild(link); link.click(); document.body.removeChild(link); }
                if (document.body.contains(tempDiv)) document.body.removeChild(tempDiv);
            }, 600);
        }

        // ============================================
        // CSV EXPORT
        // ============================================
        function downloadCSV() {
            let csv = [], rows = document.querySelectorAll("#page-laporan .table-laporan-cetak tr");
            for (let i = 0; i < rows.length; i++) {
                let row = [], cols = rows[i].querySelectorAll("td, th");
                for (let j = 0; j < cols.length; j++) row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
                csv.push(row.join(","));
            }
            let csvFile = new Blob(["\uFEFF"+csv.join("\n")], {type: "text/csv;charset=utf-8;"});
            let downloadLink = document.createElement("a"); downloadLink.download = `Rekap_Absensi_Siswa_${document.getElementById('laporan-bulan').value}.csv`; downloadLink.href = window.URL.createObjectURL(csvFile); downloadLink.style.display = "none";
            document.body.appendChild(downloadLink); downloadLink.click(); document.body.removeChild(downloadLink);
        }
        function downloadCSVPegawai() {
            let csv = [], rows = document.querySelectorAll("#page-laporan-pegawai .table-laporan-cetak tr");
            for (let i = 0; i < rows.length; i++) {
                let row = [], cols = rows[i].querySelectorAll("td, th");
                for (let j = 0; j < cols.length; j++) row.push('"' + cols[j].innerText.replace(/"/g, '""').replace(/\n/g, ' | ') + '"');
                csv.push(row.join(","));
            }
            let csvFile = new Blob(["\uFEFF"+csv.join("\n")], {type: "text/csv;charset=utf-8;"});
            let downloadLink = document.createElement("a"); downloadLink.download = `Rekap_Absensi_Pegawai_${document.getElementById('laporan-pegawai-bulan').value}.csv`; downloadLink.href = window.URL.createObjectURL(csvFile); downloadLink.style.display = "none";
            document.body.appendChild(downloadLink); downloadLink.click(); document.body.removeChild(downloadLink);
        }

        // FUNGSI DOWNLOAD TEMPLATE IMPORT
        function downloadFormatAdmin(e) {
            e.preventDefault();
            let csv = ["Nama Lengkap,NIK,NIP,Tempat Lahir,Tgl Lahir,Username,Password,Role,Status Pegawai,Pangkat/Gol.,NPSN,Satuan Pendidikan"];
            csv.push("Budi Santoso,1234567890123456,198001012010011001,Jakarta,1980-01-01,budisantoso,password123,Admin,PNS,Penata Tingkat I / III/d,10101234,SD Negeri 1 Nusantara");
            let csvFile = new Blob(["\uFEFF"+csv.join("\n")], {type: "text/csv;charset=utf-8;"});
            let downloadLink = document.createElement("a"); downloadLink.download = "Template_Import_Pegawai.csv"; downloadLink.href = window.URL.createObjectURL(csvFile); downloadLink.style.display = "none";
            document.body.appendChild(downloadLink); downloadLink.click(); document.body.removeChild(downloadLink);
        }

        function downloadFormatSiswa(e) {
            e.preventDefault();
            let csv = ["Nama Lengkap,L/P,NIK,NISN,Tempat Lahir,Tgl Lahir,Nama Ibu,Kelas"];
            csv.push("Ahmad Rizal,L,3507012345670001,0012345678,Malang,2010-05-15,Siti Aminah,Kelas 1");
            let csvFile = new Blob(["\uFEFF"+csv.join("\n")], {type: "text/csv;charset=utf-8;"});
            let downloadLink = document.createElement("a"); downloadLink.download = "Template_Import_Siswa.csv"; downloadLink.href = window.URL.createObjectURL(csvFile); downloadLink.style.display = "none";
            document.body.appendChild(downloadLink); downloadLink.click(); document.body.removeChild(downloadLink);
        }

        function downloadFormatKelas(e) {
            e.preventDefault();
            let csv = ["Nama Kelas"];
            csv.push("Kelas 1A");
            csv.push("Kelas 1B");
            csv.push("Kelas 2A");
            let csvFile = new Blob(["\uFEFF"+csv.join("\n")], {type: "text/csv;charset=utf-8;"});
            let downloadLink = document.createElement("a"); downloadLink.download = "Template_Import_Kelas.csv"; downloadLink.href = window.URL.createObjectURL(csvFile); downloadLink.style.display = "none";
            document.body.appendChild(downloadLink); downloadLink.click(); document.body.removeChild(downloadLink);
        }

        document.addEventListener("DOMContentLoaded", async () => {
            const now = new Date(), y = now.getFullYear(), m = String(now.getMonth() + 1).padStart(2, '0'), d = String(now.getDate()).padStart(2, '0');
            const today = `${y}-${m}-${d}`, currentMonth = `${y}-${m}`;
            document.getElementById('input-tanggal').value = today;
            const inputTglPegawai = document.getElementById('input-tanggal-pegawai'); if (inputTglPegawai) inputTglPegawai.value = today;
            document.getElementById('laporan-bulan').value = currentMonth; 
            const lapPegawaiBulan = document.getElementById('laporan-pegawai-bulan'); if(lapPegawaiBulan) lapPegawaiBulan.value = currentMonth;

            // Memuat Semua Data
            await loadDataUsers(); 
            // Load Pengaturan & Kelas terlebih dahulu
            await loadPengaturan();
            await loadDataKelas(); // Fitur baru memuat data kelas
            
            // Baru load Siswa dkk
            await Promise.all([loadDataSiswa(), loadDataAbsensi(), loadDataAbsensiPegawai()]); 
            
            // Set area Tanda Tangan
            updateSignatureData();
            
            toggleRealTime();
        });
    </script>
</body>
</html>