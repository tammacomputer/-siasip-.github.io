<?php
session_start();
// Pastikan koneksi.php tersedia di satu folder
@include 'koneksi.php';

$login_error = false;
$login_success = false;
$userDataJSON = "";

// Aksi ketika form disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Gunakan Prepared Statement untuk mencegah SQL Injection
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM users WHERE username=?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $password_match = false;

        // Cek password hash dengan backward compatibility untuk plaintext (jika database masih pakai teks biasa)
        if (password_verify($password, $user['password'])) {
            $password_match = true;
        } elseif ($password === $user['password']) {
            $password_match = true;
            // Upgrade otomatis password plaintext menjadi Hash yang aman
            $new_hash = password_hash($password, PASSWORD_DEFAULT);
            $update_stmt = mysqli_prepare($koneksi, "UPDATE users SET password=? WHERE id=?");
            mysqli_stmt_bind_param($update_stmt, "si", $new_hash, $user['id']);
            mysqli_stmt_execute($update_stmt);
            mysqli_stmt_close($update_stmt);
        }
        
        if ($password_match) {
            $login_success = true;
            
            // Simpan sesi PHP
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            
            // Buat array JSON untuk diumpan ke localStorage sebagai bridge ke dashboard.php (SPA)
            $userData = [
                'id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role'],
                'name' => $user['name'],
                'npsn' => $user['npsn'] ?? '' 
            ];
            $userDataJSON = json_encode($userData);
        } else {
            $login_error = true;
        }
    } else {
        $login_error = true;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIASIP | E-Absensi | Sistem Absensi Siswa & Pegawai</title>

    <!-- Script Proteksi Tombol Back ke Halaman Login -->
    <script>
        function preventBackToLogin() {
            const loggedInUser = localStorage.getItem('loggedInUser');
            if (loggedInUser) {
                const userObj = JSON.parse(loggedInUser);
                if (userObj.role === 'Super Admin') {
                    window.location.replace('admin_dashboard.php');
                } else {
                    window.location.replace('dashboard.php');
                }
            }
        }
        // Eksekusi segera saat halaman mulai dimuat
        preventBackToLogin();
        
        // Atasi load halaman dari cache memori browser (BFCache) jika user menekan tombol Back
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                preventBackToLogin();
            }
        });
    </script>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css">

    <style>
        /* Efek interaktif untuk Cards */
        .card-hover {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important;
        }
        .icon-circle {
            width: 70px; 
            height: 70px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Custom scrollbar untuk tabel riwayat */
        .table-responsive::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .table-responsive::-webkit-scrollbar-track {
            background: #f1f1f1; 
            border-radius: 4px;
        }
        .table-responsive::-webkit-scrollbar-thumb {
            background: #c1c1c1; 
            border-radius: 4px;
        }
        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8; 
        }

        /* --- STYLING GAMBAR HERO RESPONSIF & MELENGKUNG --- */
        .hero-img-custom {
            width: 100%;
            max-width: 75%;
            height: auto;
            object-fit: cover;
            backdrop-filter: blur(10px);
            /* Efek melengkung organik yang selaras dengan gelombang background */
            border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
            transition: all 0.5s ease-in-out;
            margin: 0 auto;
        }
        .hero-img-custom:hover {
            /* Berubah bentuk perlahan saat disentuh/hover */
            border-radius: 60% 40% 30% 70% / 50% 60% 50% 40%;
            transform: scale(1.02);
        }

        /* --- RESPONSIVE TWEAKS --- */
        @media (max-width: 991.98px) {
            .navbar-collapse {
                background-color: #ffffff;
                border-radius: 16px;
                padding: 1.5rem;
                margin-top: 1rem;
                box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            }
            .navbar-collapse .nav-link {
                color: #333 !important;
                font-weight: 600;
                padding: 12px 15px;
                border-bottom: 1px solid #f1f1f1;
            }
            .navbar-collapse .nav-item:last-child .nav-link {
                border-bottom: none;
            }
            .btn-nav-login {
                background-color: #4e73df !important;
                color: #ffffff !important;
                margin-top: 10px;
            }
            .navbar-collapse .dropdown-menu {
                border: none;
                background-color: #f8f9fa;
                padding-left: 15px;
            }
            .hero-img-custom {
                max-width: 65%; /* Penyesuaian saat di tablet */
            }
        }
        
        .btn-nav-login {
            background-color: #ffffff;
            color: #4e73df;
        }

        /* Penyesuaian Elemen Khusus Layar Kecil (HP) */
        @media (max-width: 575.98px) {
            .hero-section {
                padding-top: 120px;
                padding-bottom: 60px;
            }
            .hero-section h1 {
                font-size: 2rem;
                line-height: 1.3;
            }
            .hero-section p {
                font-size: 0.95rem;
            }
            .btn-custom {
                width: 100%;
                margin-bottom: 10px;
            }
            .modal-body {
                padding: 1.25rem !important;
            }
            .stat-box {
                padding: 0.75rem !important;
            }
            .stat-box .fs-2 {
                font-size: 1.25rem !important;
            }
            .stat-box .small {
                font-size: 0.65rem !important;
            }
            .btn-mobile-full {
                width: 100% !important;
                margin-top: 10px;
                display: block;
            }
            .flex-col-mobile {
                flex-direction: column !important;
                align-items: stretch !important;
            }
            .table-riwayat-mobile th, .table-riwayat-mobile td {
                font-size: 0.85rem;
            }
            .hero-img-custom {
                max-width: 85%; /* Membesar dengan proporsional di layar HP */
                border-radius: 40px; /* Lengkungan lebih stabil di mobile */
            }
            .hero-img-custom:hover {
                border-radius: 35px;
            }
        }

        /* Styling Scanner Kamera */
        #reader-absensi, #reader-cek {
            background: #ffffff;
            border: none !important;
        }
        #reader-absensi button, #reader-cek button {
            background-color: #4e73df;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.9rem;
            margin-top: 10px;
            cursor: pointer;
        }

        /* --- STYLING FLOATING WHATSAPP BUTTON --- */
        .wa-float {
            position: fixed;
            width: 60px;
            height: 60px;
            bottom: 40px;
            right: 40px;
            background-color: #25d366;
            color: #FFF;
            border-radius: 50px;
            text-align: center;
            font-size: 30px;
            box-shadow: 2px 2px 10px rgba(0,0,0,0.2);
            z-index: 1000;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }
        .wa-float:hover {
            background-color: #1ebd57;
            color: white;
            transform: scale(1.1) translateY(-5px);
            box-shadow: 0 10px 20px rgba(37, 211, 102, 0.4);
        }
        @media (max-width: 575.98px) {
            .wa-float {
                width: 55px;
                height: 55px;
                bottom: 25px;
                right: 25px;
                font-size: 28px;
            }
        }
    </style>
</head>
<body>

    <?php if($login_success): ?>
    <script>
        // Bridge Login: Simpan sesi dari DB MySQL ke LocalStorage lalu arahkan ke Dashboard
        localStorage.setItem('loggedInUser', JSON.stringify(<?php echo $userDataJSON; ?>));
        // Ganti location.href ke location.replace agar halaman login tidak tersimpan di memori 'Back'
        window.location.replace('dashboard.php');
    </script>
    <?php endif; ?>

    <!-- Navigasi -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top" id="mainNav">
        <div class="container">
            <a class="navbar-brand fw-bold fs-4" href="#"><i class="bi bi-mortarboard-fill text-white me-2"></i>SIASIP | E-Absensi</a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 fw-semibold align-items-lg-center text-start text-lg-start">
                    <li class="nav-item"><a class="nav-link text-white" href="#beranda">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="#digital-absensi">Informasi</a></li>
                    <!-- <li class="nav-item"><a class="nav-link text-white" href="https://wa.me/6281252288155?text=Halo%20Admin%20SIASIP,%20saya%20butuh%20bantuan%20terkait%20aplikasi%20E-Absensi." target="_blank"><i class="bi bi-whatsapp me-1 text-success"></i>Pusat Bantuan</a></li>
                     -->
                    <!-- MENU SCAN QR CODE DROPDOWN -->
                    <li class="nav-item dropdown ms-lg-3">
                        <a class="nav-link dropdown-toggle text-white" href="#" id="navbarScanDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-qr-code-scan me-1"></i>Scan QR Code
                        </a>
                        <ul class="dropdown-menu shadow-sm border-0 rounded-3 mt-2" aria-labelledby="navbarScanDropdown">
                            <li>
                                <a class="dropdown-item py-2" href="#" data-bs-toggle="modal" data-bs-target="#modalScanAbsensi">
                                    <i class="bi bi-qr-code-scan text-primary me-2"></i>Scan Langsung (Siswa & Pegawai)
                                </a>
                            </li>
                        </ul>
                    </li>

                    <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                        <button class="btn btn-nav-login rounded-pill px-4 fw-bold shadow-sm w-100" data-bs-toggle="modal" data-bs-target="#loginModal">
                            <i class="bi bi-person-circle me-2"></i>Login Member
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header id="beranda" class="hero-section">
        <div class="container text-center text-lg-start z-1">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-5 mb-lg-0 animate-on-scroll">
                    <h1 class="display-4 fw-bold mb-4">Sistem Absensi Siswa & Pegawai</h1>
                    <p class="lead mb-4 opacity-75">Manajemen kelas yang lebih efisien bagi guru dan pemantauan menyeluruh bagi administrator sekolah.</p>
                    <div class="d-grid gap-3 d-sm-flex justify-content-sm-center justify-content-lg-start">
                        <button class="btn btn-light btn-custom text-primary shadow-sm px-4 py-2" data-bs-toggle="modal" data-bs-target="#cekAbsensiModal">
                            <i class="bi bi-search me-2"></i>Cek Absensi
                        </button>
                        <button class="btn btn-outline-light btn-custom px-4 py-2" data-bs-toggle="modal" data-bs-target="#tutorialModal">
                            <i class="bi bi-journal-text me-2"></i>Panduan Pengguna
                        </button>
                    </div>
                </div>
                <div class="col-lg-6 animate-on-scroll text-center">
                    <!-- Foto Utama dengan efek melengkung & skala proporsional dinamis -->
                    <img src="https://image2url.com/r2/default/images/1775320602870-d0edf96f-55b2-44f7-b8ee-61c934bd402a.png" alt="Guru mengajar" class="img-fluid border border-5 border-white border-opacity-25 shadow-lg p-2 bg-white bg-opacity-25 hero-img-custom">
                </div>
            </div>
        </div>
        <div class="hero-shape">
            <svg viewBox="0 0 1200 120" preserveAspectRatio="none"><path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V120H0V95.8C59.71,118.08,130.83,120.34,201.44,111.4,242.02,106.37,282.88,96.42,321.39,56.44Z" class="shape-fill"></path></svg>
        </div>
    </header>

    <!-- Section Digital Absensi -->
    <section class="py-5" id="digital-absensi" style="background-color: #f8f9fa;">
        <div class="container py-4">
            <div class="text-center mb-5 animate-on-scroll">
                <h2 class="fw-bold text-dark">Digital Absensi</h2>
                <p class="text-muted">Fitur unggulan untuk kemudahan manajemen kehadiran pendidik dan tenaga kependidikan serta siswa</p>
                <div class="mx-auto bg-primary rounded" style="width: 60px; height: 4px; margin-top: 15px;"></div>
            </div>
            
            <div class="row g-4 justify-content-center">
                <div class="col-md-4 animate-on-scroll">
                    <div class="card h-100 border-0 shadow-sm rounded-4 text-center p-4 card-hover bg-white">
                        <div class="card-body">
                            <div class="icon-circle bg-danger bg-opacity-10 text-danger rounded-circle mb-4">
                                <i class="bi bi-qr-code-scan fs-1"></i>
                            </div>
                            <h4 class="fw-bold mb-3">Scan QR Code</h4>
                            <p class="text-muted mb-0">Siswa cukup memindai kartu pelajar di depan perangkat untuk mencatat absensi dalam hitungan detik.</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 animate-on-scroll">
                    <div class="card h-100 border-0 shadow-sm rounded-4 text-center p-4 card-hover bg-white">
                        <div class="card-body">
                            <div class="icon-circle bg-success bg-opacity-10 text-success rounded-circle mb-4">
                                <i class="bi bi-activity fs-1"></i>
                            </div>
                            <h4 class="fw-bold mb-3">Laporan Real-Time</h4>
                            <p class="text-muted mb-0">Kehadiran akan tersinkronisasi otomatis dengan server dan dapat dipantau langsung melalui Dashboard interaktif.</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 animate-on-scroll">
                    <div class="card h-100 border-0 shadow-sm rounded-4 text-center p-4 card-hover bg-white">
                        <div class="card-body">
                            <div class="icon-circle bg-warning bg-opacity-10 text-warning rounded-circle mb-4">
                                <i class="bi bi-shield-lock fs-1"></i>
                            </div>
                            <h4 class="fw-bold mb-3">Sistem Terpusat</h4>
                            <p class="text-muted mb-0">Seluruh data administrasi, riwayat kelas, dan informasi akun guru dikelola aman di satu tempat.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal Panduan/Tutorial Penggunaan -->
    <div class="modal fade" id="tutorialModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="modal-header bg-info text-white border-0 p-3 p-md-4" style="background: linear-gradient(45deg, #393b72, #3b82f6) !important;">
                    <h5 class="modal-title fw-bold fs-5 fs-md-4"><i class="bi bi-book me-2"></i>Panduan Penggunaan SIASIP</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4 bg-light">
                    <p class="text-muted mb-4 text-center">Aplikasi SIASIP dirancang untuk mempermudah pencatatan kehadiran menggunakan teknologi QR Code. Berikut adalah tutorial cara menggunakan aplikasi ini berdasarkan peran Anda.</p>
                    
                    <div class="accordion accordion-flush border rounded-4 overflow-hidden shadow-sm" id="accordionTutorial">
                        
                        <!-- Accordion Item 1: Publik -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button fw-bold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTutorial1">
                                    <i class="bi bi-people-fill text-primary me-2 fs-5"></i> 1. Siswa, Pegawai & Wali Murid (Akses Publik)
                                </button>
                            </h2>
                            <div id="collapseTutorial1" class="accordion-collapse collapse show" data-bs-parent="#accordionTutorial">
                                <div class="accordion-body bg-white text-muted small">
                                    <p class="mb-3">Pengguna tingkat ini tidak memerlukan akun (tidak perlu <em>login</em>) untuk absen atau cek riwayat.</p>
                                    
                                    <h6 class="fw-bold text-dark"><i class="bi bi-qr-code-scan me-1"></i> A. Cara Melakukan Absensi</h6>
                                    <ol class="mb-3">
                                        <li>Kunjungi halaman utama atau perangkat pemindai (scanner) di sekolah.</li>
                                        <li>Klik tombol <strong>"Scan QR Code"</strong> di menu navigasi atas, lalu pilih <strong>"Scan Langsung"</strong>.</li>
                                        <li>Arahkan Kartu Pelajar/Pegawai Anda ke kamera perangkat. Tahan sejenak.</li>
                                        <li>Jika berhasil, akan muncul notifikasi hijau <strong>"Absen Berhasil!"</strong>.</li>
                                    </ol>

                                    <h6 class="fw-bold text-dark"><i class="bi bi-clock-history me-1"></i> B. Cara Cek Riwayat & Rekap Absensi</h6>
                                    <ol class="mb-0">
                                        <li>Klik tombol <strong>"Cek Absensi"</strong> di tengah layar (Hero Section).</li>
                                        <li>Masukkan <strong>NISN / ID</strong> Anda, atau gunakan ikon kamera untuk scan QR.</li>
                                        <li>Klik <strong>"Cari"</strong>. Layar akan menampilkan profil, rekap bulan ini (H, I, S, A), dan 5 riwayat terakhir.</li>
                                        <li>Klik tombol <strong>"Download PDF"</strong> untuk mencetak bukti kehadiran.</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Accordion Item 2: Guru/Staf -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-bold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTutorial2">
                                    <i class="bi bi-person-workspace text-success me-2 fs-5"></i> 2. Guru Kelas / Staf
                                </button>
                            </h2>
                            <div id="collapseTutorial2" class="accordion-collapse collapse" data-bs-parent="#accordionTutorial">
                                <div class="accordion-body bg-white text-muted small">
                                    <p class="mb-3">Guru memiliki akses untuk mengelola data kehadiran di kelas yang diampunya.</p>
                                    
                                    <h6 class="fw-bold text-dark">A. Login ke Dashboard</h6>
                                    <p class="mb-3">Klik tombol <strong>"Login Member"</strong> di pojok kanan atas, masukkan Username & Password dari Admin, lalu klik masuk.</p>
                                    
                                    <h6 class="fw-bold text-dark">B. Cara Input Absensi Manual</h6>
                                    <ol class="mb-3">
                                        <li>Di menu Sidebar sebelah kiri, buka <strong>"Data Absensi"</strong> lalu klik <strong>"Absen Siswa"</strong>.</li>
                                        <li>Pilih <strong>Tanggal</strong> dan <strong>Kelas</strong>.</li>
                                        <li>Klik tombol pilihan (Hadir/Izin/Sakit/Alpa) untuk masing-masing siswa.</li>
                                        <li>Klik tombol biru <strong>"Simpan Kehadiran"</strong> di bagian bawah.</li>
                                    </ol>

                                    <h6 class="fw-bold text-dark">C. Menggunakan Fitur "Live Sinkronisasi"</h6>
                                    <p class="mb-0">Pastikan switch <strong>"Live Sinkronisasi (Scan QR)"</strong> aktif berwarna hijau. Biarkan halaman terbuka, setiap ada siswa di kelas Anda yang scan QR di gerbang, baris namanya di layar Anda otomatis berubah menjadi "Hadir" dan berkedip hijau tanpa perlu refresh.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Accordion Item 3: Admin -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-bold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTutorial3">
                                    <i class="bi bi-building-gear text-warning me-2 fs-5"></i> 3. Admin (Kepala Sekolah)
                                </button>
                            </h2>
                            <div id="collapseTutorial3" class="accordion-collapse collapse" data-bs-parent="#accordionTutorial">
                                <div class="accordion-body bg-white text-muted small">
                                    <p class="mb-3">Admin memiliki hak penuh pada satu instansi sekolah.</p>
                                    <ul class="mb-0">
                                        <li class="mb-2"><strong>Manajemen Profil:</strong> Pilih menu "Profil Sekolah" untuk mengubah Nama Sekolah, NPSN, Alamat, dan Logo Sekolah untuk kop surat laporan.</li>
                                        <li class="mb-2"><strong>Manajemen Data:</strong> Di menu "Data Siswa" atau "Manajemen User", Anda dapat menambah data manual, <strong>Import Excel</strong> secara masal, hingga mencetak/mengunduh gambar QR Code untuk ID Card.</li>
                                        <li><strong>Cetak & Unduh Laporan:</strong> Di menu "Laporan Absensi", pilih filter bulan. Anda memiliki opsi untuk ekspor ke <strong>CSV</strong>, <strong>Cetak Fisik/PDF</strong>, atau mereset data.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Accordion Item 4: Super Admin -->
                        <div class="accordion-item border-bottom-0">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-bold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTutorial4">
                                    <i class="bi bi-shield-lock-fill text-danger me-2 fs-5"></i> 4. Info Pemesanan atau Sewa Aplikasi SIASIP
                                </button>
                            </h2>
                            <div id="collapseTutorial4" class="accordion-collapse collapse" data-bs-parent="#accordionTutorial">
                                <div class="accordion-body bg-white text-muted small">
                                    <p class="mb-2">Admin adalah pemilik (data) dari data yang diupload oleh admin ke sistem aplikasi ini</p>
                                    <ol class="mb-0">
                                        <li>Hubungi di Nomor WhatApp: <strong>081 252 288 155</strong> </li>
                                        <li><strong>Kelola Pengguna:</strong> Anda dapat menambah, mengubah, atau menghapus data Pendidik dan Tenaga Kependidikan serta Siwa.</li>
                                        <li><strong>Master Data Siswa:</strong> Anda dapat memantau seluruh data Pendidik dan Tenaga Kependidikan serta Siswa didalam sistem Aplikasi ini integrasi fitur QR Code pada Pendidik dan Tenaga Kependidikan serta Siswa, Kepala Sekolah sebagai Admin dan Guru serta Siswa sebagai User, dilengkapi fitur Download QR Code serta hasil absensi Pendidik dan Tenaaga Kependidikan serta Siswa harian/bulanan.</li>
                                    </ol>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
                <div class="modal-footer border-0 p-3 p-md-4 justify-content-center bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-info text-white px-5 fw-bold rounded-pill shadow-sm" data-bs-dismiss="modal">Saya Mengerti</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Cek Absensi (Pencarian Progres Absensi) -->
    <div class="modal fade" id="cekAbsensiModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="modal-header bg-primary text-white border-0 p-3 p-md-4">
                    <h5 class="modal-title fw-bold fs-5 fs-md-4"><i class="bi bi-search me-2"></i>Pencarian Progres Absensi</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <form id="formCekAbsensi" onsubmit="cekAbsensiPublik(event)">
                        <div class="mb-4">
                            <label class="form-label fw-semibold text-muted small">ID (Siswa atau Pegawai)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0"><i class="bi bi-person-vcard text-muted"></i></span>
                                <input type="text" id="inputKeyword" class="form-control form-control-lg bg-light border-0" placeholder="Masukkan ID atau Scan..." required>
                                <button class="btn btn-outline-secondary px-3 border-0 bg-light" type="button" onclick="toggleCekScanner()" title="Gunakan Kamera Scanner">
                                    <i class="bi bi-qr-code-scan text-dark"></i>
                                </button>
                                <button class="btn btn-primary px-3 px-md-4 fw-bold" type="submit" id="btnCekAbsensi">Cari</button>
                            </div>
                        </div>
                        
                        <!-- Kontainer Kamera Cek Absensi -->
                        <div id="reader-cek-container" class="mb-3 text-center" style="display: none;">
                            <div id="reader-cek" class="mx-auto" style="max-width: 350px; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05);"></div>
                            <small class="text-muted mt-2 d-block">Arahkan QR Code ke kamera untuk mengecek riwayat.</small>
                        </div>
                    </form>

                    <!-- Container Hasil Cek -->
                    <div id="hasilCekAbsensi" style="display: none;">
                        <!-- Detail -->
                        <div class="card bg-light border-0 mb-4 rounded-4 shadow-sm">
                            <div class="card-body p-3">
                                <h5 class="fw-bold text-dark mb-2" id="resNama">-</h5>
                                <div class="d-flex flex-wrap gap-2 mt-1">
                                    <span class="badge bg-secondary bg-opacity-10 text-dark border" id="resLabel1"><i class="bi bi-person-badge me-1"></i>ID: <span id="resValue1">-</span></span>
                                    <span class="badge bg-secondary bg-opacity-10 text-dark border" id="resLabel2"><i class="bi bi-house-door me-1"></i>Kelas/Jabatan: <span id="resValue2">-</span></span>
                                </div>
                            </div>
                        </div>

                        <!-- Statistik -->
                        <h6 class="fw-bold mb-3 text-dark">Rekap Bulan Ini (<span id="resBulan" class="text-primary">-</span>)</h6>
                        <div class="row g-2 g-md-3 mb-4">
                            <div class="col-6 col-md-3">
                                <div class="stat-box p-3 bg-success bg-opacity-10 rounded-4 text-center border border-success border-opacity-25 h-100">
                                    <div class="fs-2 fw-bold text-success" id="statHadir">0</div>
                                    <div class="small text-muted fw-semibold text-uppercase" style="font-size: 0.75rem;">Hadir</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="stat-box p-3 bg-info bg-opacity-10 rounded-4 text-center border border-info border-opacity-25 h-100">
                                    <div class="fs-2 fw-bold text-info" id="statIzin">0</div>
                                    <div class="small text-muted fw-semibold text-uppercase" style="font-size: 0.75rem;">Izin</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="stat-box p-3 bg-warning bg-opacity-10 rounded-4 text-center border border-warning border-opacity-25 h-100">
                                    <div class="fs-2 fw-bold text-warning" id="statSakit">0</div>
                                    <div class="small text-muted fw-semibold text-uppercase" style="font-size: 0.75rem;">Sakit</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="stat-box p-3 bg-danger bg-opacity-10 rounded-4 text-center border border-danger border-opacity-25 h-100">
                                    <div class="fs-2 fw-bold text-danger" id="statAlpa">0</div>
                                    <div class="small text-muted fw-semibold text-uppercase" style="font-size: 0.75rem;">Alpa</div>
                                </div>
                            </div>
                        </div>

                        <!-- Riwayat Terakhir -->
                        <div class="d-flex flex-col-mobile justify-content-between align-items-start align-items-sm-center gap-2 mb-3">
                            <h6 class="fw-bold text-dark mb-0">5 Riwayat Absensi Terakhir</h6>
                            <button type="button" class="btn btn-sm btn-outline-danger shadow-sm fw-bold btn-mobile-full" onclick="downloadPDFRiwayat()">
                                <i class="bi bi-file-earmark-pdf-fill me-1"></i>Download PDF
                            </button>
                        </div>
                        
                        <!-- Kontainer Tabel Scrollable -->
                        <div class="table-responsive bg-white rounded-4 shadow-sm border" style="max-height: 250px; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0 table-riwayat-mobile text-nowrap" id="tableRiwayatSiswa">
                                <thead class="table-light sticky-top" style="z-index: 1;">
                                    <tr>
                                        <th class="ps-3 ps-md-4">ID</th>
                                        <th>Nama Lengkap</th>
                                        <th>Tanggal</th>
                                        <th>Status Kehadiran</th>
                                    </tr>
                                </thead>
                                <tbody id="resRiwayat">
                                    <!-- Terisi via JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Pesan Error -->
                    <div id="errorCekAbsensi" class="alert alert-danger mb-0 rounded-4 border-0 shadow-sm mt-3" style="display: none;">
                        <i class="bi bi-exclamation-circle-fill me-2"></i> <span id="errorCekText"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Scan Absensi (Kehadiran Utama - Bisa Siswa & Pegawai) -->
    <div class="modal fade" id="modalScanAbsensi" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="modal-header bg-primary text-white border-0 p-3 p-md-4">
                    <h5 class="modal-title fw-bold fs-5 fs-md-4"><i class="bi bi-qr-code-scan me-2"></i>Scan QR Absensi</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4 text-center">
                    <p class="text-muted small">Arahkan QR Code Siswa atau Pegawai ke kamera untuk merekam kehadiran otomatis.</p>
                    
                    <div id="reader-absensi" class="mx-auto" style="max-width: 400px; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05);"></div>
                    
                    <div id="scan-result-absensi" class="mt-4" style="display: none;">
                        <div class="alert border-0 shadow-sm rounded-4 py-2 px-3 d-inline-block w-100 bg-light">
                            <span id="result-text-absensi">Memproses...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Hasil Scan Absensi (Popup) -->
    <div class="modal fade" id="modalScanResult" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" style="z-index: 1060;">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content shadow-lg border-0 text-center rounded-4">
                <div class="modal-body p-4">
                    <div id="modal-icon-container" class="mb-3" style="font-size: 3.5rem;"></div>
                    <h5 id="modal-title" class="fw-bold mb-2">Status</h5>
                    <p id="modal-message" class="text-muted small mb-4"></p>
                    <button type="button" class="btn btn-primary w-100 shadow-sm py-2 fw-bold" onclick="tutupModalHasil()">Tutup & Lanjut Scan</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Login -->
    <div class="modal fade" id="loginModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="login-header bg-primary text-white p-4 rounded-top-4 text-center">
                    <h3 class="fw-bold mb-0">Portal Login</h3>
                    <p class="small opacity-75 mt-2 mb-0">Silakan masuk sesuai dengan kredensial Anda</p>
                </div>
                <div class="modal-body p-4 p-md-5">
                    <?php if($login_error): ?>
                    <div class="alert alert-danger mb-4 small border-0 shadow-sm" role="alert" style="display: block;">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <span>Username atau password salah!</span>
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Username / Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0"><i class="bi bi-person text-muted"></i></span>
                                <input type="text" name="username" class="form-control bg-light border-0" placeholder="Contoh: guru_kelas1" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Kata Sandi</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0"><i class="bi bi-key text-muted"></i></span>
                                <input type="password" name="password" class="form-control bg-light border-0" placeholder="••••••••" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 btn-custom py-3 shadow-sm fw-bold rounded-pill">Masuk ke Dashboard</button>
                    </form>
                    
                    <div class="mt-4 pt-3 border-top text-center">
                        <p class="text-muted small mb-0">Butuh bantuan akses? <a href="#" class="text-decoration-none fw-bold">Hubungi Admin IT</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-top py-4 text-center">
        <div class="container">
            <p class="mb-0 text-muted small fw-medium">&copy; 2026 SIASIP | E-Absensi. All rights reserved.</p>
        </div>
    </footer>

    <!-- Floating WhatsApp Button -->
    <a href="https://wa.me/6281252288155?text=Halo%20Admin%20SIASIP,%20saya%20butuh%20bantuan%20terkait%20aplikasi%20E-Absensi." target="_blank" class="wa-float" title="Pusat Bantuan WhatsApp">
        <i class="bi bi-whatsapp"></i>
    </a>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Library jsPDF & jsPDF-AutoTable untuk fitur Download PDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.1/jspdf.plugin.autotable.min.js"></script>

    <!-- Library HTML5 QR Code Scanner -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

    <script>
        let scanResultModal = null; // Variabel global untuk Modal Hasil Popup
        
        // Utilitas XSS Sanitizer untuk JavaScript
        function escapeHTML(str) {
            if (str === null || str === undefined) return '';
            return String(str).replace(/[&<>'"]/g, function(tag) {
                const chars = { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' };
                return chars[tag] || tag;
            });
        }

        document.addEventListener("DOMContentLoaded", function() {
            
            // Buka Modal otomatis jika terjadi error login
            <?php if($login_error): ?>
            var loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
            loginModal.show();
            <?php else: ?>
            // Tampilkan Modal Panduan (Tutorial) secara otomatis setiap kali halaman dimuat/direfresh
            var tutorialModal = new bootstrap.Modal(document.getElementById('tutorialModal'));
            tutorialModal.show();
            <?php endif; ?>

            // Inisialisasi Modal Hasil Scan
            scanResultModal = new bootstrap.Modal(document.getElementById('modalScanResult'));
            
            // Fix bug scrolling saat multiple modal bertumpuk di Bootstrap
            document.getElementById('modalScanResult').addEventListener('hidden.bs.modal', function () {
                if (document.getElementById('modalScanAbsensi').classList.contains('show')) {
                    document.body.classList.add('modal-open');
                }
            });

            // UI SCRIPTS
            const navbar = document.getElementById("mainNav");
            window.addEventListener("scroll", function() {
                if (window.scrollY > 50) {
                    navbar.classList.add("navbar-scrolled");
                    navbar.classList.remove("navbar-dark");
                    navbar.classList.add("navbar-light");
                } else {
                    navbar.classList.remove("navbar-scrolled");
                    navbar.classList.remove("navbar-light");
                    navbar.classList.add("navbar-dark");
                }
            });

            // Menangani warna teks menu dropdown saat digulir
            const dropdownToggle = document.getElementById('navbarScanDropdown');
            window.addEventListener("scroll", function() {
                if (window.scrollY > 50) {
                    dropdownToggle.classList.remove("text-white");
                    dropdownToggle.classList.add("text-dark");
                } else {
                    dropdownToggle.classList.remove("text-dark");
                    dropdownToggle.classList.add("text-white");
                }
            });

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                    }
                });
            }, { threshold: 0.1 });

            document.querySelectorAll('.animate-on-scroll').forEach(el => observer.observe(el));
        });

        // --- FUNGSI SCANNER ABSENSI UTAMA (Di Modal Index) ---
        let html5QrcodeScannerAbsensi = null;
        const modalScanAbsensiEl = document.getElementById('modalScanAbsensi');
        let autoCloseTimeout; // Menyimpan status setTimeout
        
        if(modalScanAbsensiEl) {
            modalScanAbsensiEl.addEventListener('shown.bs.modal', function () {
                if(!html5QrcodeScannerAbsensi) {
                    html5QrcodeScannerAbsensi = new Html5QrcodeScanner(
                        "reader-absensi",
                        { fps: 10, qrbox: {width: 250, height: 250}, rememberLastUsedCamera: true },
                        false);
                    
                    html5QrcodeScannerAbsensi.render(function(decodedText) {
                        // Jeda scanner sementara memproses agar tidak scan ganda
                        html5QrcodeScannerAbsensi.pause(true); 
                        
                        const resultDiv = document.getElementById('scan-result-absensi');
                        const resultText = document.getElementById('result-text-absensi');
                        resultDiv.style.display = 'block';
                        resultText.innerHTML = `<i class="bi bi-hourglass-split me-1 text-info"></i> Memproses data...`;
                        
                        // Penting: Hapus prefix 'SISWA-' jika ada (seperti pada format Halaman Admin)
                        let finalData = decodedText;
                        if(finalData.startsWith('SISWA-')) {
                            finalData = finalData.replace('SISWA-', '');
                        }

                        const fd = new FormData();
                        fd.append('action', 'scan_qr');
                        fd.append('qr_data', finalData); // Mengirim ID/NISN/Pegawai yang telah disesuaikan

                        fetch('api.php', { method: 'POST', body: fd })
                        .then(res => res.json())
                        .then(data => {
                            // Sembunyikan status loading
                            resultDiv.style.display = 'none';

                            const modalIcon = document.getElementById('modal-icon-container');
                            const modalTitle = document.getElementById('modal-title');
                            const modalMessage = document.getElementById('modal-message');

                            if(data.status === 'success') {
                                if(data.msg.includes('sudah melakukan absensi')) {
                                    modalIcon.innerHTML = '<i class="bi bi-info-circle-fill text-info"></i>';
                                    modalTitle.innerText = 'Sudah Absen';
                                    modalTitle.className = 'fw-bold mb-2 text-info';
                                } else {
                                    modalIcon.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i>';
                                    modalTitle.innerText = 'Absen Berhasil!';
                                    modalTitle.className = 'fw-bold mb-2 text-success';
                                }
                                
                                modalMessage.innerHTML = data.msg;
                                scanResultModal.show();
                                
                                // Reset timeout sebelumnya jika ada agar tidak bentrok
                                if (autoCloseTimeout) clearTimeout(autoCloseTimeout);
                                
                                // Auto Close Modal setelah 2 detik khusus untuk status Success
                                autoCloseTimeout = setTimeout(() => {
                                    if(document.getElementById('modalScanResult').classList.contains('show')) {
                                        tutupModalHasil();
                                    }
                                }, 2000);

                            } else {
                                modalIcon.innerHTML = '<i class="bi bi-x-circle-fill text-danger"></i>';
                                modalTitle.innerText = 'Gagal!';
                                modalTitle.className = 'fw-bold mb-2 text-danger';
                                modalMessage.innerHTML = data.msg;
                                scanResultModal.show();
                            }
                            
                        }).catch(err => {
                            resultDiv.style.display = 'none';
                            const modalIcon = document.getElementById('modal-icon-container');
                            const modalTitle = document.getElementById('modal-title');
                            const modalMessage = document.getElementById('modal-message');
                            
                            modalIcon.innerHTML = '<i class="bi bi-exclamation-triangle-fill text-warning"></i>';
                            modalTitle.innerText = 'Error Koneksi!';
                            modalTitle.className = 'fw-bold mb-2 text-warning';
                            modalMessage.innerHTML = 'Gagal terhubung ke database server.';
                            
                            scanResultModal.show();
                        });
                    }, function(error) {
                        // ignore background errors
                    });
                }
            });

            modalScanAbsensiEl.addEventListener('hidden.bs.modal', function () {
                if(html5QrcodeScannerAbsensi) {
                    html5QrcodeScannerAbsensi.clear();
                    html5QrcodeScannerAbsensi = null;
                }
                document.getElementById('scan-result-absensi').style.display = 'none';
            });
        }

        // Fungsi Tombol "Tutup & Lanjut Scan" pada Modal Popup Hasil
        function tutupModalHasil() {
            scanResultModal.hide();
            // Lanjutkan scanner agar siap menangkap QR Code selanjutnya
            if(html5QrcodeScannerAbsensi) {
                html5QrcodeScannerAbsensi.resume();
            }
        }

        // --- FUNGSI SCANNER UNTUK CEK ABSENSI PUBLIK (Modal Pencarian) ---
        let html5QrcodeScannerCek = null;
        function toggleCekScanner() {
            const container = document.getElementById('reader-cek-container');
            if (container.style.display === 'none') {
                container.style.display = 'block';
                if (!html5QrcodeScannerCek) {
                    html5QrcodeScannerCek = new Html5QrcodeScanner("reader-cek", { fps: 10, qrbox: {width: 200, height: 200}, rememberLastUsedCamera: true }, false);
                    html5QrcodeScannerCek.render(function(decodedText) {
                        html5QrcodeScannerCek.pause(true);
                        document.getElementById('inputKeyword').value = decodedText;
                        container.style.display = 'none';
                        html5QrcodeScannerCek.clear(); html5QrcodeScannerCek = null;
                        document.getElementById('formCekAbsensi').dispatchEvent(new Event('submit'));
                    }, function(error) { });
                }
            } else {
                container.style.display = 'none';
                if (html5QrcodeScannerCek) { html5QrcodeScannerCek.clear(); html5QrcodeScannerCek = null; }
            }
        }
        
        document.getElementById('cekAbsensiModal').addEventListener('hidden.bs.modal', function() {
            const container = document.getElementById('reader-cek-container');
            container.style.display = 'none';
            if (html5QrcodeScannerCek) { html5QrcodeScannerCek.clear(); html5QrcodeScannerCek = null; }
        });

        async function cekAbsensiPublik(e) {
            e.preventDefault();
            const keyword = document.getElementById('inputKeyword').value;
            const btn = document.getElementById('btnCekAbsensi');
            const hasil = document.getElementById('hasilCekAbsensi');
            const err = document.getElementById('errorCekAbsensi');
            const errText = document.getElementById('errorCekText');

            btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
            err.style.display = 'none'; hasil.style.display = 'none';

            const fd = new FormData(); fd.append('action', 'cek_absensi_publik'); fd.append('keyword', keyword);

            try {
                let response = await fetch('api.php', { method: 'POST', body: fd });
                let data = await response.json();

                if (data.status === 'success') {
                    document.getElementById('resNama').innerText = escapeHTML(data.data_user.nama);
                    
                    let label1Text = 'ID';
                    let label2Text = data.tipe === 'siswa' ? 'Kelas' : 'Jabatan';

                    document.getElementById('resLabel1').innerHTML = `<i class="bi bi-person-badge me-1"></i>${label1Text}: <span id="resValue1" class="fw-bold">${escapeHTML(data.data_user.id_nomor)}</span>`;
                    document.getElementById('resLabel2').innerHTML = `<i class="bi bi-briefcase me-1"></i>${label2Text}: <span id="resValue2" class="fw-bold">${escapeHTML(data.data_user.posisi)}</span>`;
                    
                    const namaBulan = new Date().toLocaleString('id-ID', { month: 'long', year: 'numeric' });
                    document.getElementById('resBulan').innerText = namaBulan;

                    document.getElementById('statHadir').innerText = data.stats.Hadir;
                    document.getElementById('statIzin').innerText = data.stats.Izin;
                    document.getElementById('statSakit').innerText = data.stats.Sakit;
                    document.getElementById('statAlpa').innerText = data.stats.Alpa;

                    let riwayatHtml = '';
                    if (data.riwayat.length === 0) {
                        riwayatHtml = '<tr><td colspan="4" class="text-center text-muted small py-4">Belum ada riwayat absensi terbaru.</td></tr>';
                    } else {
                        data.riwayat.forEach(r => {
                            let badgeClass = 'bg-success';
                            if(r.status === 'Izin') badgeClass = 'bg-info';
                            if(r.status === 'Sakit') badgeClass = 'bg-warning text-dark';
                            if(r.status === 'Alpa') badgeClass = 'bg-danger';
                            
                            let parts = r.tanggal.split('-');
                            let fDate = `${parts[2]}/${parts[1]}/${parts[0]}`;

                            riwayatHtml += `<tr>
                                <td class="ps-3 ps-md-4 fw-medium text-dark">${escapeHTML(r.id_nomor)}</td>
                                <td class="fw-medium text-dark">${escapeHTML(r.nama)}</td>
                                <td class="text-muted">${escapeHTML(fDate)}</td>
                                <td><span class="badge ${badgeClass} px-3 py-2 rounded-pill">${escapeHTML(r.status)}</span></td>
                            </tr>`;
                        });
                    }
                    document.getElementById('resRiwayat').innerHTML = riwayatHtml;
                    hasil.style.display = 'block';
                } else {
                    errText.innerText = escapeHTML(data.msg);
                    err.style.display = 'block';
                }
            } catch (error) {
                errText.innerText = 'Terjadi kesalahan koneksi ke server.';
                err.style.display = 'block';
            } finally {
                btn.disabled = false; btn.innerText = 'Cari';
            }
        }

        // --- FUNGSI DOWNLOAD PDF ---
        function downloadPDFRiwayat() {
            if (!window.jspdf) {
                alert("Library pembuat PDF belum termuat seutuhnya, tunggu sebentar.");
                return;
            }
            
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            const namaUtama = document.getElementById('resNama').innerText;
            const noInduk = document.getElementById('resValue1').innerText;
            const posisi = document.getElementById('resValue2').innerText;
            const bulan = document.getElementById('resBulan').innerText;

            // Header Dokumen
            doc.setFontSize(16);
            doc.setTextColor(40);
            doc.text("Laporan Riwayat Absensi", 14, 20);
            
            // Detail Informasi
            doc.setFontSize(11);
            doc.setTextColor(80);
            doc.text(`Nama Lengkap  : ${namaUtama}`, 14, 32);
            doc.text(`No Identitas        : ${noInduk}`, 14, 38);
            doc.text(`Keterangan Posisi : ${posisi}`, 14, 44);
            doc.text(`Periode Laporan   : ${bulan}`, 14, 50);

            // Eksekusi Pembuatan Tabel menggunakan jsPDF-AutoTable
            doc.autoTable({
                startY: 56,
                html: '#tableRiwayatSiswa',
                theme: 'grid',
                headStyles: { fillColor: [78, 115, 223], textColor: [255, 255, 255] },
                styles: { fontSize: 10, cellPadding: 4 },
                // Abaikan jika tidak ada sel (untuk mencegah rendering error saat kosong)
                didParseCell: function (data) {} 
            });

            // Eksekusi Unduhan
            doc.save(`Riwayat_Absensi_${noInduk}.pdf`);
        }
    </script>
</body>
</html>