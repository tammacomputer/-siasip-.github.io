<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR Code Pegawai | E-Absensi</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css">

    <style>
        /* Styling khusus untuk halaman scan agar tetap rapi */
        body { background-color: #f4f7f6; }
        .scan-wrapper {
            margin-top: 120px;
            min-height: 70vh;
        }
        /* Custom Scanner Style */
        #reader {
            background: #ffffff;
            border: none !important;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: hidden;
            padding: 20px;
            margin: 0 auto;
            max-width: 500px;
        }
        #reader__scan_region {
            border-radius: 15px;
            overflow: hidden;
        }
        #reader button {
            background-color: #198754; /* Warna hijau untuk membedakan dengan siswa */
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 500;
            margin-top: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        #reader button:hover {
            background-color: #146c43;
        }
    </style>
</head>
<body>

    <!-- Navigasi -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm fixed-top" id="mainNav">
        <div class="container">
            <a class="navbar-brand fw-bold fs-4 text-primary" href="index.php"><i class="bi bi-mortarboard-fill me-2"></i>E-Absensi</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 fw-semibold align-items-center">
                    <li class="nav-item"><a class="nav-link text-dark" href="index.php">Kembali ke Beranda</a></li>
                    <li class="nav-item"><a class="nav-link active text-success" href="scan_pegawai.php"><i class="bi bi-person-vcard me-1"></i>Scan QR Pegawai</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Scan Section -->
    <div class="container scan-wrapper text-center mb-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="mb-4">
                    <h2 class="fw-bold text-dark mb-2">Scan ID Card Pegawai</h2>
                    <p class="text-muted">Arahkan QR Code Guru/Pegawai ke kamera untuk merekam kehadiran otomatis.</p>
                </div>

                <!-- Kontainer Kamera Scanner -->
                <div id="reader"></div>

                <!-- Kontainer Pesan Hasil Scan -->
                <div id="scan-result" class="mt-4" style="display: none;">
                    <div class="alert alert-success border-0 shadow-sm rounded-4 py-3 px-4 d-inline-block">
                        <i class="bi bi-check-circle-fill fs-2 text-success d-block mb-2"></i>
                        <h5 class="fw-bold mb-1 text-dark">Scan Berhasil!</h5>
                        <p class="mb-0 text-muted small" id="result-text">Mencatat data pegawai...</p>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Modal Hasil Scan -->
    <div class="modal fade" id="modalScanResult" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content shadow-lg border-0 text-center">
                <div class="modal-body p-4">
                    <div id="modal-icon-container" class="mb-3" style="font-size: 3.5rem;"></div>
                    <h5 id="modal-title" class="fw-bold mb-2">Status</h5>
                    <p id="modal-message" class="text-muted small mb-4"></p>
                    <button type="button" class="btn btn-success w-100 shadow-sm py-2 fw-bold" data-bs-dismiss="modal">Tutup & Lanjut Scan</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-top py-4 text-center mt-auto">
        <div class="container">
            <p class="mb-0 text-muted small fw-medium">&copy; 2026 E-Absensi. All rights reserved.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Library HTML5 QR Code Scanner -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            let isScanning = true;
            let autoCloseTimeout; // Menyimpan status timeout auto-close
            const scanModalEl = document.getElementById('modalScanResult');
            const scanModal = new bootstrap.Modal(scanModalEl);
            
            // Event listener untuk reset status scanning saat modal ditutup
            scanModalEl.addEventListener('hidden.bs.modal', function () {
                isScanning = true;
            });

            // Fungsi ketika QR Code berhasil terbaca
            function onScanSuccess(decodedText, decodedResult) {
                if(!isScanning) return; // Mencegah scan ganda secara cepat
                isScanning = false;

                // Tangkap elemen-elemen UI Pesan Hasil Scan (Inline)
                const resultDiv = document.getElementById('scan-result');
                const resultAlert = resultDiv.querySelector('.alert');
                const resultIcon = resultDiv.querySelector('i');
                const resultTitle = resultDiv.querySelector('h5');
                const resultText = document.getElementById('result-text');
                
                // Tangkap elemen Modal
                const modalIcon = document.getElementById('modal-icon-container');
                const modalTitle = document.getElementById('modal-title');
                const modalMessage = document.getElementById('modal-message');
                
                resultDiv.style.display = 'block';
                
                // Ubah UI menjadi status "Loading/Memproses"
                resultAlert.className = 'alert alert-info border-0 shadow-sm rounded-4 py-3 px-4 d-inline-block';
                resultIcon.className = 'bi bi-hourglass-split fs-2 text-info d-block mb-2';
                resultTitle.innerText = 'Memproses...';
                resultText.innerHTML = `Mengecek data Pegawai: <strong class="text-dark">${decodedText}</strong>`;
                
                // Integrasi Backend: Mengirim decodedText ke api.php via POST
                // Catatan: Karena QR Code pegawai men-generate string "PEG-{id}",
                // backend api.php secara otomatis mendeteksi hal ini dan menyimpannya di absensi_pegawai
                const fd = new FormData();
                fd.append('action', 'scan_qr');
                fd.append('qr_data', decodedText);

                fetch('api.php', {
                    method: 'POST',
                    body: fd
                })
                .then(response => response.json())
                .then(data => {
                    // Sembunyikan pesan loading
                    resultDiv.style.display = 'none';

                    // Atur konten modal berdasarkan respon API
                    if(data.status === 'success') {
                        // Cek apakah pesan berisi kalimat "sudah melakukan absensi"
                        if(data.msg.includes('sudah melakukan absensi')) {
                            modalIcon.innerHTML = '<i class="bi bi-info-circle-fill text-info"></i>';
                            modalTitle.innerText = 'Sudah Absen';
                            modalTitle.className = 'fw-bold mb-2 text-info';
                        } else {
                            modalIcon.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i>';
                            modalTitle.innerText = 'Berhasil!';
                            modalTitle.className = 'fw-bold mb-2 text-success';
                        }
                        
                        modalMessage.innerHTML = data.msg;
                        scanModal.show();
                        
                        // Reset timeout jika ada request scan sebelumnya yg belum nutup
                        if(autoCloseTimeout) clearTimeout(autoCloseTimeout);
                        
                        // Auto Close Modal setelah 2 detik
                        autoCloseTimeout = setTimeout(() => {
                            if(document.getElementById('modalScanResult').classList.contains('show')) {
                                scanModal.hide();
                                // Status isScanning akan otomatis di-reset jadi true berkat hidden.bs.modal listener
                            }
                        }, 2000);

                    } 
                    else {
                        modalIcon.innerHTML = '<i class="bi bi-x-circle-fill text-danger"></i>';
                        modalTitle.innerText = 'Gagal!';
                        modalTitle.className = 'fw-bold mb-2 text-danger';
                        modalMessage.innerHTML = data.msg;
                        scanModal.show();
                    }
                })
                .catch(error => {
                    resultDiv.style.display = 'none';
                    modalIcon.innerHTML = '<i class="bi bi-exclamation-triangle-fill text-warning"></i>';
                    modalTitle.innerText = 'Error Koneksi!';
                    modalTitle.className = 'fw-bold mb-2 text-warning';
                    modalMessage.innerHTML = 'Gagal terhubung ke database server.';
                    scanModal.show();
                });
            }

            function onScanFailure(error) {
                // Diabaikan agar tidak spamming log
            }

            // Inisialisasi Scanner
            let html5QrcodeScanner = new Html5QrcodeScanner(
                "reader",
                { 
                    fps: 10, 
                    qrbox: {width: 250, height: 250},
                    rememberLastUsedCamera: true
                },
                /* verbose= */ false);
                
            html5QrcodeScanner.render(onScanSuccess, onScanFailure);
        });
    </script>
</body>
</html>