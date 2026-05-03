<?php
session_start();
include 'koneksi.php';
header('Content-Type: application/json');

// Mengambil parameter aksi dari POST atau GET
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ==========================================
// PENGAMANAN ENDPOINT (Sistem Otorisasi Ketat / RBAC)
// ==========================================
$public_actions = ['scan_qr', 'cek_absensi_publik'];

if (!in_array($action, $public_actions)) {
    // 1. Validasi session dasar (Mencegah akses tanpa login)
    if (!isset($_SESSION['user_id']) && !isset($_SESSION['master_logged_in'])) {
        echo json_encode(['status' => 'error', 'msg' => 'Akses ditolak. Sesi tidak sah atau telah berakhir.']);
        exit;
    }

    // 2. Proteksi Broken Access Control (Membatasi hak eksekusi modifikasi data HANYA untuk Admin/Super Admin)
    // Daftar aksi yang DILARANG KERAS diakses oleh Guru/Pegawai biasa
    $admin_only_actions = [
        'add_kelas', 'delete_kelas', 'bulk_add_kelas',
        'add_user', 'edit_user', 'delete_user', 'bulk_add_user',
        'add_siswa', 'edit_siswa', 'delete_siswa', 'bulk_add_siswa',
        'update_pengaturan',
        'reset_absensi', 'reset_absensi_pegawai',
        'save_absensi_pegawai', 'delete_absensi_pegawai_individu' // Guru hanya bisa ubah absen siswa, BUKAN pegawai
    ];

    if (in_array($action, $admin_only_actions)) {
        $is_super_admin = isset($_SESSION['master_logged_in']) && $_SESSION['master_logged_in'] === true;
        $is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'Admin';
        
        // Jika yang merequest BUKAN Super Admin dan BUKAN Admin Kepala Sekolah, TOLAK AKSES
        if (!$is_super_admin && !$is_admin) {
            echo json_encode(['status' => 'error', 'msg' => 'Akses Ditolak! Anda tidak memiliki izin tingkat Admin untuk melakukan tindakan ini.']);
            exit;
        }
    }
}

// ==========================================
// 0. BAGIAN PENGATURAN KELAS
// ==========================================
if ($action == 'get_kelas') {
    $query = mysqli_query($koneksi, "SELECT * FROM tambah_kelas");
    $data = [];
    if($query){
        while($row = mysqli_fetch_assoc($query)) {
            $data[] = $row;
        }
    }
    echo json_encode($data);
    exit;
}

if ($action == 'add_kelas') {
    $npsn = $_POST['npsn_kelas'] ?? '';
    $nama_sekolah = $_POST['nama_sekolah_kelas'] ?? '';
    $nama_kelas = $_POST['nama_kelas'] ?? '';

    // Cek duplikasi kelas di sekolah yang sama
    $stmt_cek = mysqli_prepare($koneksi, "SELECT id_kelas FROM tambah_kelas WHERE npsn=? AND nama_kelas=?");
    mysqli_stmt_bind_param($stmt_cek, "ss", $npsn, $nama_kelas);
    mysqli_stmt_execute($stmt_cek);
    if(mysqli_num_rows(mysqli_stmt_get_result($stmt_cek)) > 0) {
        echo json_encode(['status' => 'error', 'msg' => 'Nama kelas ini sudah ada!']);
        exit;
    }

    $stmt = mysqli_prepare($koneksi, "INSERT INTO tambah_kelas (npsn, nama_sekolah, nama_kelas) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sss", $npsn, $nama_sekolah, $nama_kelas);
    $q = mysqli_stmt_execute($stmt);
    
    echo json_encode(['status' => $q ? 'success' : 'error', 'msg' => $q ? 'Berhasil' : 'Gagal menyimpan data kelas ke database.']);
    mysqli_stmt_close($stmt);
    exit;
}

if ($action == 'delete_kelas') {
    $id = (int)$_POST['id'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM tambah_kelas WHERE id_kelas=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    $q = mysqli_stmt_execute($stmt);
    echo json_encode(['status' => $q ? 'success' : 'error']);
    mysqli_stmt_close($stmt);
    exit;
}

if ($action == 'bulk_add_kelas') {
    $kelas_data = json_decode($_POST['data'], true);
    $count = 0;
    $skipped = [];
    
    if(is_array($kelas_data)){
        $stmt_cek = mysqli_prepare($koneksi, "SELECT id_kelas FROM tambah_kelas WHERE npsn=? AND nama_kelas=?");
        $stmt_insert = mysqli_prepare($koneksi, "INSERT INTO tambah_kelas (npsn, nama_sekolah, nama_kelas) VALUES (?, ?, ?)");
        
        foreach($kelas_data as $k) {
            $nama_kelas = $k['nama_kelas'] ?? '';
            $npsn = $k['npsn'] ?? '';
            $nama_sekolah = $k['nama_sekolah'] ?? '';
            
            if(!empty($nama_kelas) && !empty($npsn)) {
                mysqli_stmt_bind_param($stmt_cek, "ss", $npsn, $nama_kelas);
                mysqli_stmt_execute($stmt_cek);
                $res_cek = mysqli_stmt_get_result($stmt_cek);
                
                if (mysqli_num_rows($res_cek) > 0) {
                    $skipped[] = "$nama_kelas (Duplikat)";
                } else {
                    mysqli_stmt_bind_param($stmt_insert, "sss", $npsn, $nama_sekolah, $nama_kelas);
                    if(mysqli_stmt_execute($stmt_insert)) {
                        $count++;
                    }
                }
            }
        }
        mysqli_stmt_close($stmt_cek);
        mysqli_stmt_close($stmt_insert);
    }
    
    $keterangan = !empty($skipped) ? "Dilewati: " . implode("; ", $skipped) : "";

    if ($count > 0) {
        echo json_encode(['status' => 'success', 'count' => $count, 'msg' => "$count data kelas berhasil diimport. " . $keterangan]);
    } else {
        echo json_encode(['status' => 'error', 'msg' => $keterangan ? $keterangan : "Tidak ada data kelas baru yang diimport."]);
    }
    exit;
}

// ==========================================
// 1. BAGIAN DATA SISWA
// ==========================================

if ($action == 'get_siswa') {
    $query = mysqli_query($koneksi, "SELECT id_siswa AS id, nama_lengkap AS nama, jk, nik, nisn, tempat_lahir, tgl_lahir, nama_ibu, kelas, npsn FROM siswa");
    $data = [];
    if($query){
        while($row = mysqli_fetch_assoc($query)) {
            $data[] = $row;
        }
    }
    echo json_encode($data);
    exit;
}

if ($action == 'add_siswa') {
    $nisn = $_POST['nisn'] ?? '';
    $nik = $_POST['nik'] ?? '';
    
    // Cek duplikasi sebelum insert
    if (!empty($nisn) || !empty($nik)) {
        $stmt_cek = mysqli_prepare($koneksi, "SELECT id_siswa FROM siswa WHERE (nisn != '' AND nisn=?) OR (nik != '' AND nik=?)");
        mysqli_stmt_bind_param($stmt_cek, "ss", $nisn, $nik);
        mysqli_stmt_execute($stmt_cek);
        if(mysqli_num_rows(mysqli_stmt_get_result($stmt_cek)) > 0) {
            echo json_encode(['status' => 'error', 'msg' => 'Gagal: NISN atau NIK tersebut sudah terdaftar di sistem!']);
            exit;
        }
        mysqli_stmt_close($stmt_cek);
    }

    // Prepared Statement
    $stmt = mysqli_prepare($koneksi, "INSERT INTO siswa (nama_lengkap, jk, nik, nisn, tempat_lahir, tgl_lahir, nama_ibu, kelas, npsn) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssssssss", $_POST['nama'], $_POST['jk'], $_POST['nik'], $_POST['nisn'], $_POST['tempat_lahir'], $_POST['tgl_lahir'], $_POST['nama_ibu'], $_POST['kelas'], $_POST['npsn']);
    
    $q = mysqli_stmt_execute($stmt);
    echo json_encode(['status' => $q ? 'success' : 'error', 'msg' => $q ? 'Berhasil' : 'Gagal menyimpan data siswa ke database.']);
    mysqli_stmt_close($stmt);
    exit;
}

if ($action == 'edit_siswa') {
    $id = (int)$_POST['id'];
    $nisn = $_POST['nisn'] ?? '';
    $nik = $_POST['nik'] ?? '';

    // Cek duplikasi dengan mengecualikan ID yang sedang diedit
    if (!empty($nisn) || !empty($nik)) {
        $stmt_cek = mysqli_prepare($koneksi, "SELECT id_siswa FROM siswa WHERE ((nisn != '' AND nisn=?) OR (nik != '' AND nik=?)) AND id_siswa != ?");
        mysqli_stmt_bind_param($stmt_cek, "ssi", $nisn, $nik, $id);
        mysqli_stmt_execute($stmt_cek);
        if(mysqli_num_rows(mysqli_stmt_get_result($stmt_cek)) > 0) {
            echo json_encode(['status' => 'error', 'msg' => 'Gagal: NISN atau NIK sudah digunakan oleh siswa lain!']);
            exit;
        }
        mysqli_stmt_close($stmt_cek);
    }

    $stmt = mysqli_prepare($koneksi, "UPDATE siswa SET nama_lengkap=?, jk=?, nik=?, nisn=?, tempat_lahir=?, tgl_lahir=?, nama_ibu=?, kelas=?, npsn=? WHERE id_siswa=?");
    mysqli_stmt_bind_param($stmt, "sssssssssi", $_POST['nama'], $_POST['jk'], $_POST['nik'], $_POST['nisn'], $_POST['tempat_lahir'], $_POST['tgl_lahir'], $_POST['nama_ibu'], $_POST['kelas'], $_POST['npsn'], $id);
    
    $q = mysqli_stmt_execute($stmt);
    echo json_encode(['status' => $q ? 'success' : 'error']);
    mysqli_stmt_close($stmt);
    exit;
}

if ($action == 'delete_siswa') {
    $id = (int)$_POST['id'];
    
    // Hapus juga riwayat absensi siswa ini
    $stmt1 = mysqli_prepare($koneksi, "DELETE FROM absensi WHERE id_siswa=?");
    mysqli_stmt_bind_param($stmt1, "i", $id);
    mysqli_stmt_execute($stmt1);
    mysqli_stmt_close($stmt1);

    $stmt2 = mysqli_prepare($koneksi, "DELETE FROM siswa WHERE id_siswa=?");
    mysqli_stmt_bind_param($stmt2, "i", $id);
    $q = mysqli_stmt_execute($stmt2);
    mysqli_stmt_close($stmt2);
    
    echo json_encode(['status' => $q ? 'success' : 'error']);
    exit;
}

if ($action == 'bulk_add_siswa') {
    $siswa_data = json_decode($_POST['data'], true);
    $count = 0;
    $skipped = [];
    
    if(is_array($siswa_data)){
        // Query untuk cek duplikasi berdasarkan NISN atau NIK
        $stmt_cek = mysqli_prepare($koneksi, "SELECT id_siswa FROM siswa WHERE (nisn != '' AND nisn = ?) OR (nik != '' AND nik = ?)");
        // Query untuk Insert Data
        $stmt_insert = mysqli_prepare($koneksi, "INSERT INTO siswa (nama_lengkap, jk, nik, nisn, tempat_lahir, tgl_lahir, nama_ibu, kelas, npsn) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        foreach($siswa_data as $s) {
            $nama = $s['nama'] ?? '';
            $nisn = $s['nisn'] ?? '';
            $nik = $s['nik'] ?? '';
            
            if(!empty($nama)) {
                $is_duplicate = false;
                
                // Jika NISN atau NIK ada isinya, lakukan pengecekan
                if(!empty($nisn) || !empty($nik)) {
                    mysqli_stmt_bind_param($stmt_cek, "ss", $nisn, $nik);
                    mysqli_stmt_execute($stmt_cek);
                    $res_cek = mysqli_stmt_get_result($stmt_cek);
                    if (mysqli_num_rows($res_cek) > 0) {
                        $is_duplicate = true;
                    }
                }
                
                if ($is_duplicate) {
                    $skipped[] = "$nama (Duplikat NISN/NIK)";
                } else {
                    $npsn = $s['npsn'] ?? '';
                    mysqli_stmt_bind_param($stmt_insert, "sssssssss", $nama, $s['jk'], $nik, $nisn, $s['tempat_lahir'], $s['tgl_lahir'], $s['nama_ibu'], $s['kelas'], $npsn);
                    if(mysqli_stmt_execute($stmt_insert)) {
                        $count++;
                    }
                }
            }
        }
        mysqli_stmt_close($stmt_cek);
        mysqli_stmt_close($stmt_insert);
    }
    
    // Siapkan pesan keterangan jika ada siswa yang terlewat karena ganda
    $keterangan = !empty($skipped) ? "Dilewati: " . implode("; ", $skipped) : "";

    if ($count > 0) {
        echo json_encode(['status' => 'success', 'count' => $count, 'msg' => "$count data berhasil diimport. " . $keterangan]);
    } else {
        echo json_encode(['status' => 'error', 'msg' => $keterangan ? $keterangan : "Tidak ada data valid yang diimport."]);
    }
    exit;
}

// ==========================================
// 2. BAGIAN PENGGUNA (SUPER ADMIN / ADMIN / GURU)
// ==========================================

if ($action == 'get_users') {
    $query = mysqli_query($koneksi, "SELECT id, username, role, name, nik, nip, npsn, tempat_lahir, tgl_lahir, status_pegawai, pangkat_golongan, nama_satuan_pendidikan FROM users");
    $data = [];
    if($query){
        while($row = mysqli_fetch_assoc($query)) {
            $data[] = $row;
        }
    }
    echo json_encode($data);
    exit;
}

if ($action == 'add_user') {
    $username = $_POST['username'];
    $role = $_POST['role'];
    
    // Cek duplikasi
    $stmt_cek = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username=?");
    mysqli_stmt_bind_param($stmt_cek, "s", $username);
    mysqli_stmt_execute($stmt_cek);
    if(mysqli_num_rows(mysqli_stmt_get_result($stmt_cek)) > 0) {
        echo json_encode(['status' => 'error', 'msg' => 'Username sudah digunakan!']);
        exit;
    }
    
    if ($role === 'Super Admin') {
        $cek_sa = mysqli_query($koneksi, "SELECT id FROM users WHERE role='Super Admin'");
        if (mysqli_num_rows($cek_sa) > 0) {
            echo json_encode(['status' => 'error', 'msg' => 'Role Super Admin sudah ada dan tidak boleh ganda!']);
            exit;
        }
    }

    $npsn = $_POST['npsn'] ?? '';
    $nama_satuan_pendidikan = $_POST['nama_satuan_pendidikan'] ?? '';
    // Menggunakan hashing password untuk keamanan (Bcrypt)
    $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = mysqli_prepare($koneksi, "INSERT INTO users (username, password, role, name, nik, nip, npsn, tempat_lahir, tgl_lahir, status_pegawai, pangkat_golongan, nama_satuan_pendidikan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssssssssssss", $username, $hashed_password, $role, $_POST['name'], $_POST['nik'], $_POST['nip'], $npsn, $_POST['tempat_lahir'], $_POST['tgl_lahir'], $_POST['status_pegawai'], $_POST['pangkat_golongan'], $nama_satuan_pendidikan);
    
    $q = mysqli_stmt_execute($stmt);
    echo json_encode(['status' => $q ? 'success' : 'error', 'msg' => $q ? 'Berhasil' : 'Gagal menyimpan data pengguna ke database.']);
    mysqli_stmt_close($stmt);
    exit;
}

if ($action == 'edit_user') {
    $id = (int)$_POST['id'];
    $username = $_POST['username'];

    $stmt_cek = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username=? AND id != ?");
    mysqli_stmt_bind_param($stmt_cek, "si", $username, $id);
    mysqli_stmt_execute($stmt_cek);
    if(mysqli_num_rows(mysqli_stmt_get_result($stmt_cek)) > 0) {
        echo json_encode(['status' => 'error', 'msg' => 'Username sudah digunakan oleh akun lain!']);
        exit;
    }

    $npsn = $_POST['npsn'] ?? '';
    $nama_satuan = $_POST['nama_satuan_pendidikan'] ?? '';

    if (!empty($_POST['password'])) {
        $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($koneksi, "UPDATE users SET username=?, password=?, role=?, name=?, nik=?, nip=?, npsn=?, tempat_lahir=?, tgl_lahir=?, status_pegawai=?, pangkat_golongan=?, nama_satuan_pendidikan=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "ssssssssssssi", $username, $hashed_password, $_POST['role'], $_POST['name'], $_POST['nik'], $_POST['nip'], $npsn, $_POST['tempat_lahir'], $_POST['tgl_lahir'], $_POST['status_pegawai'], $_POST['pangkat_golongan'], $nama_satuan, $id);
    } else {
        $stmt = mysqli_prepare($koneksi, "UPDATE users SET username=?, role=?, name=?, nik=?, nip=?, npsn=?, tempat_lahir=?, tgl_lahir=?, status_pegawai=?, pangkat_golongan=?, nama_satuan_pendidikan=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "sssssssssssi", $username, $_POST['role'], $_POST['name'], $_POST['nik'], $_POST['nip'], $npsn, $_POST['tempat_lahir'], $_POST['tgl_lahir'], $_POST['status_pegawai'], $_POST['pangkat_golongan'], $nama_satuan, $id);
    }
    
    $q = mysqli_stmt_execute($stmt);
    echo json_encode(['status' => $q ? 'success' : 'error']);
    mysqli_stmt_close($stmt);
    exit;
}

if ($action == 'delete_user') {
    $id = (int)$_POST['id'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM users WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    $q = mysqli_stmt_execute($stmt);
    echo json_encode(['status' => $q ? 'success' : 'error']);
    mysqli_stmt_close($stmt);
    exit;
}

if ($action == 'bulk_add_user') {
    $data = json_decode($_POST['data'], true);
    $count = 0;
    $skipped = []; 

    if (is_array($data)) {
        // PERBAIKAN: Abaikan NIK / NIP yang kosong dari pengecekan duplikat
        $stmt_cek = mysqli_prepare($koneksi, "SELECT username, nik, nip FROM users WHERE username=? OR (nik != '' AND nik=?) OR (nip != '' AND nip=?)");
        $stmt_insert = mysqli_prepare($koneksi, "INSERT INTO users (name, nik, nip, npsn, tempat_lahir, tgl_lahir, username, password, role, status_pegawai, pangkat_golongan, nama_satuan_pendidikan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($data as $row) {
            $name = $row['name'] ?? '';
            $username = $row['username'] ?? '';
            
            if (!empty($name) && !empty($username)) {
                $nik = $row['nik'] ?? '';
                $nip = $row['nip'] ?? '';
                
                mysqli_stmt_bind_param($stmt_cek, "sss", $username, $nik, $nip);
                mysqli_stmt_execute($stmt_cek);
                $res_cek = mysqli_stmt_get_result($stmt_cek);
                
                if (mysqli_num_rows($res_cek) > 0) {
                    $skipped[] = "$name (Terdapat konflik Username/NIK/NIP)";
                } else {
                    $npsn = $row['npsn'] ?? '';
                    $nama_satuan = $row['nama_satuan_pendidikan'] ?? '';
                    $hashed_password = password_hash($row['password'], PASSWORD_DEFAULT);
                    
                    mysqli_stmt_bind_param($stmt_insert, "ssssssssssss", $name, $nik, $nip, $npsn, $row['tempat_lahir'], $row['tgl_lahir'], $username, $hashed_password, $row['role'], $row['status_pegawai'], $row['pangkat_golongan'], $nama_satuan);
                    if (mysqli_stmt_execute($stmt_insert)) {
                        $count++;
                    }
                }
            }
        }
        mysqli_stmt_close($stmt_cek);
        mysqli_stmt_close($stmt_insert);
    }

    $keterangan = !empty($skipped) ? "Dilewati: " . implode("; ", $skipped) : "";

    if ($count > 0) {
        echo json_encode(['status' => 'success', 'count' => $count, 'msg' => "$count data berhasil diimport. " . $keterangan]);
    } else {
        echo json_encode(['status' => 'error', 'msg' => $keterangan ? $keterangan : "Tidak ada data valid."]);
    }
    exit;
}

// ==========================================
// 3. BAGIAN PENGATURAN SEKOLAH 
// ==========================================

if ($action == 'get_pengaturan') {
    $npsn_param = $_GET['npsn'] ?? '';
    
    if (!empty($npsn_param)) {
        $stmt = mysqli_prepare($koneksi, "SELECT * FROM pengaturan WHERE npsn=? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $npsn_param);
        mysqli_stmt_execute($stmt);
        $query = mysqli_stmt_get_result($stmt);
    } else {
        $query = mysqli_query($koneksi, "SELECT * FROM pengaturan LIMIT 1");
    }

    if($query && mysqli_num_rows($query) > 0) {
        echo json_encode(mysqli_fetch_assoc($query));
    } else {
        // Return default fallback
        echo json_encode(['nama_sekolah' => 'E-Absensi', 'npsn' => htmlspecialchars($npsn_param), 'alamat' => '', 'telepon' => '', 'email' => '', 'logo' => 'logo.png']);
    }
    exit;
}

if ($action == 'update_pengaturan') {
    $npsn = $_POST['npsn'] ?? '';
    $nama_sekolah = $_POST['nama_sekolah'] ?? '';
    $alamat = $_POST['alamat'] ?? '';
    $telepon = $_POST['telepon'] ?? '';
    $email = $_POST['email'] ?? '';

    $target_file = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        
        // Memeriksa keamanan file gambar
        $file_extension = strtolower(pathinfo($_FILES["logo"]["name"], PATHINFO_EXTENSION));
        // Validasi: Hanya menerima JPG, JPEG, dan PNG (GIF dihapus)
        $valid_extensions = array("jpg", "jpeg", "png");
        
        // Cek bahwa itu adalah gambar menggunakan getimagesize()
        if(in_array($file_extension, $valid_extensions) && getimagesize($_FILES["logo"]["tmp_name"]) !== false) {
            $new_filename = "logo_sekolah_" . time() . "." . $file_extension;
            $target_file = $target_dir . basename($new_filename);
            
            if (!move_uploaded_file($_FILES["logo"]["tmp_name"], $target_file)) {
                $target_file = null;
            }
        }
    }
    
    $stmt_cek = mysqli_prepare($koneksi, "SELECT id, logo FROM pengaturan WHERE npsn=? LIMIT 1");
    mysqli_stmt_bind_param($stmt_cek, "s", $npsn);
    mysqli_stmt_execute($stmt_cek);
    $cek = mysqli_stmt_get_result($stmt_cek);

    if(mysqli_num_rows($cek) == 0) {
        $logo_val = $target_file ? $target_file : 'logo.png';
        $stmt_ins = mysqli_prepare($koneksi, "INSERT INTO pengaturan (nama_sekolah, npsn, alamat, telepon, email, logo) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_ins, "ssssss", $nama_sekolah, $npsn, $alamat, $telepon, $email, $logo_val);
        $q = mysqli_stmt_execute($stmt_ins);
    } else {
        $row = mysqli_fetch_assoc($cek);
        $old_logo = $row['logo'];
        
        if ($target_file && file_exists($old_logo) && $old_logo != 'logo.png') {
            unlink($old_logo);
        }

        if ($target_file) {
            $stmt_upd = mysqli_prepare($koneksi, "UPDATE pengaturan SET nama_sekolah=?, alamat=?, telepon=?, email=?, logo=? WHERE npsn=?");
            mysqli_stmt_bind_param($stmt_upd, "ssssss", $nama_sekolah, $alamat, $telepon, $email, $target_file, $npsn);
        } else {
            $stmt_upd = mysqli_prepare($koneksi, "UPDATE pengaturan SET nama_sekolah=?, alamat=?, telepon=?, email=? WHERE npsn=?");
            mysqli_stmt_bind_param($stmt_upd, "sssss", $nama_sekolah, $alamat, $telepon, $email, $npsn);
        }
        $q = mysqli_stmt_execute($stmt_upd);
    }
    
    $stmt_get = mysqli_prepare($koneksi, "SELECT * FROM pengaturan WHERE npsn=? LIMIT 1");
    mysqli_stmt_bind_param($stmt_get, "s", $npsn);
    mysqli_stmt_execute($stmt_get);
    $newData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_get));
    
    echo json_encode(['status' => $q ? 'success' : 'error', 'data' => $newData]);
    exit;
}

// ==========================================
// 4. BAGIAN ABSENSI SISWA
// ==========================================

if ($action == 'get_absensi') {
    $query = mysqli_query($koneksi, "SELECT * FROM absensi");
    $data = [];
    if($query){
        while($row = mysqli_fetch_assoc($query)) {
            $data[] = $row;
        }
    }
    echo json_encode($data);
    exit;
}

if ($action == 'save_absensi') {
    $absensi_data = json_decode($_POST['data'], true);
    $success = true; $error_msg = '';

    $stmt_cek = mysqli_prepare($koneksi, "SELECT id_absensi FROM absensi WHERE id_siswa=? AND tanggal=?");
    $stmt_upd = mysqli_prepare($koneksi, "UPDATE absensi SET status=? WHERE id_siswa=? AND tanggal=?");
    $stmt_ins = mysqli_prepare($koneksi, "INSERT INTO absensi (id_siswa, tanggal, status) VALUES (?, ?, ?)");

    foreach($absensi_data as $absen) {
        $id_siswa = (int)$absen['id_siswa'];
        $tanggal = $absen['tanggal'];
        $status = $absen['status'];

        mysqli_stmt_bind_param($stmt_cek, "is", $id_siswa, $tanggal);
        mysqli_stmt_execute($stmt_cek);
        if(mysqli_num_rows(mysqli_stmt_get_result($stmt_cek)) > 0) {
            mysqli_stmt_bind_param($stmt_upd, "sis", $status, $id_siswa, $tanggal);
            if(!mysqli_stmt_execute($stmt_upd)) $success = false;
        } else {
            mysqli_stmt_bind_param($stmt_ins, "iss", $id_siswa, $tanggal, $status);
            if(!mysqli_stmt_execute($stmt_ins)) $success = false;
        }
    }

    echo json_encode(['status' => $success ? 'success' : 'error']);
    exit;
}

if ($action == 'reset_absensi') {
    $bulan = $_POST['bulan'] ?? '';
    $kelas = $_POST['kelas'] ?? '';

    if (empty($bulan)) {
        echo json_encode(['status' => 'error', 'msg' => 'Bulan tidak valid']);
        exit;
    }

    $bulan_like = $bulan . '-%';
    
    if ($kelas == 'Semua') {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM absensi WHERE tanggal LIKE ?");
        mysqli_stmt_bind_param($stmt, "s", $bulan_like);
    } else {
        $stmt = mysqli_prepare($koneksi, "DELETE absensi FROM absensi INNER JOIN siswa ON absensi.id_siswa = siswa.id_siswa WHERE absensi.tanggal LIKE ? AND siswa.kelas = ?");
        mysqli_stmt_bind_param($stmt, "ss", $bulan_like, $kelas);
    }

    $q = mysqli_stmt_execute($stmt);
    echo json_encode(['status' => $q ? 'success' : 'error', 'msg' => $q ? 'Berhasil' : 'Gagal mereset data absensi di database.']);
    exit;
}

// FUNGSI RESET ABSENSI SISWA PER-INDIVIDU
if ($action == 'delete_absensi_individu') {
    $id_siswa = (int)$_POST['id_siswa'];
    $tanggal = $_POST['tanggal'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM absensi WHERE id_siswa=? AND tanggal=?");
    mysqli_stmt_bind_param($stmt, "is", $id_siswa, $tanggal);
    $q = mysqli_stmt_execute($stmt);
    echo json_encode(['status' => $q ? 'success' : 'error']);
    mysqli_stmt_close($stmt);
    exit;
}

// ==========================================
// 5. BAGIAN ABSENSI PEGAWAI
// ==========================================

if ($action == 'get_absensi_pegawai') {
    $query = mysqli_query($koneksi, "SELECT * FROM absensi_pegawai");
    $data = [];
    if($query) {
        while($row = mysqli_fetch_assoc($query)) {
            $data[] = $row;
        }
    }
    echo json_encode($data);
    exit;
}

if ($action == 'save_absensi_pegawai') {
    $absensi_data = json_decode($_POST['data'], true);
    $success = true;

    $stmt_cek = mysqli_prepare($koneksi, "SELECT id_absensi FROM absensi_pegawai WHERE id_pegawai=? AND tanggal=?");
    $stmt_upd = mysqli_prepare($koneksi, "UPDATE absensi_pegawai SET status=? WHERE id_pegawai=? AND tanggal=?");
    $stmt_ins = mysqli_prepare($koneksi, "INSERT INTO absensi_pegawai (id_pegawai, tanggal, status) VALUES (?, ?, ?)");

    foreach($absensi_data as $absen) {
        $id_pegawai = (int)$absen['id_pegawai'];
        $tanggal = $absen['tanggal'];
        $status = $absen['status'];

        mysqli_stmt_bind_param($stmt_cek, "is", $id_pegawai, $tanggal);
        mysqli_stmt_execute($stmt_cek);
        if(mysqli_num_rows(mysqli_stmt_get_result($stmt_cek)) > 0) {
            mysqli_stmt_bind_param($stmt_upd, "sis", $status, $id_pegawai, $tanggal);
            if(!mysqli_stmt_execute($stmt_upd)) $success = false;
        } else {
            mysqli_stmt_bind_param($stmt_ins, "iss", $id_pegawai, $tanggal, $status);
            if(!mysqli_stmt_execute($stmt_ins)) $success = false;
        }
    }

    echo json_encode(['status' => $success ? 'success' : 'error']);
    exit;
}

if ($action == 'reset_absensi_pegawai') {
    $bulan = $_POST['bulan'] ?? '';
    if (empty($bulan)) { echo json_encode(['status' => 'error', 'msg' => 'Bulan tidak valid']); exit; }

    $bulan_like = $bulan . '-%';
    $stmt = mysqli_prepare($koneksi, "DELETE FROM absensi_pegawai WHERE tanggal LIKE ?");
    mysqli_stmt_bind_param($stmt, "s", $bulan_like);
    $q = mysqli_stmt_execute($stmt);
    
    echo json_encode(['status' => $q ? 'success' : 'error']);
    exit;
}

// FUNGSI RESET ABSENSI PEGAWAI PER-INDIVIDU
if ($action == 'delete_absensi_pegawai_individu') {
    $id_pegawai = (int)$_POST['id_pegawai'];
    $tanggal = $_POST['tanggal'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM absensi_pegawai WHERE id_pegawai=? AND tanggal=?");
    mysqli_stmt_bind_param($stmt, "is", $id_pegawai, $tanggal);
    $q = mysqli_stmt_execute($stmt);
    echo json_encode(['status' => $q ? 'success' : 'error']);
    mysqli_stmt_close($stmt);
    exit;
}

// ==========================================
// 6. BAGIAN SCAN QR CODE (SISWA & PEGAWAI)
// ==========================================

if ($action == 'scan_qr') {
    $qr_data = $_POST['qr_data'];
    $tanggal = date('Y-m-d'); 

    if (strpos($qr_data, 'PEG-') === 0) {
        $id_pegawai = str_replace('PEG-', '', $qr_data);
        
        $stmt_pegawai = mysqli_prepare($koneksi, "SELECT id, name FROM users WHERE id=? LIMIT 1");
        mysqli_stmt_bind_param($stmt_pegawai, "s", $id_pegawai);
        mysqli_stmt_execute($stmt_pegawai);
        $res_pegawai = mysqli_stmt_get_result($stmt_pegawai);
        
        if (mysqli_num_rows($res_pegawai) > 0) {
            $pegawai = mysqli_fetch_assoc($res_pegawai);
            $id_pegawai_db = $pegawai['id'];
            $nama = htmlspecialchars($pegawai['name']);

            $stmt_absen = mysqli_prepare($koneksi, "SELECT id_absensi FROM absensi_pegawai WHERE id_pegawai=? AND tanggal=?");
            mysqli_stmt_bind_param($stmt_absen, "is", $id_pegawai_db, $tanggal);
            mysqli_stmt_execute($stmt_absen);
            
            if (mysqli_num_rows(mysqli_stmt_get_result($stmt_absen)) > 0) {
                echo json_encode(['status' => 'success', 'msg' => "Pegawai atas nama <b>$nama</b> sudah melakukan absensi hari ini."]);
            } else {
                $stmt_in = mysqli_prepare($koneksi, "INSERT INTO absensi_pegawai (id_pegawai, tanggal, status) VALUES (?, ?, 'Hadir')");
                mysqli_stmt_bind_param($stmt_in, "is", $id_pegawai_db, $tanggal);
                if (mysqli_stmt_execute($stmt_in)) {
                    echo json_encode(['status' => 'success', 'msg' => "Kehadiran Pegawai <b>$nama</b> berhasil dicatat!"]);
                } else {
                    echo json_encode(['status' => 'error', 'msg' => "Terjadi kesalahan saat menyimpan ke database."]);
                }
            }
        } else {
            echo json_encode(['status' => 'error', 'msg' => "Data pegawai tidak ditemukan! Pastikan QR Code valid."]);
        }
        exit;
    }

    if (strpos($qr_data, 'SISWA-') === 0) {
        $qr_data = str_replace('SISWA-', '', $qr_data);
    }

    $stmt_siswa = mysqli_prepare($koneksi, "SELECT id_siswa, nama_lengkap FROM siswa WHERE nisn=? OR id_siswa=? LIMIT 1");
    mysqli_stmt_bind_param($stmt_siswa, "ss", $qr_data, $qr_data);
    mysqli_stmt_execute($stmt_siswa);
    $res_siswa = mysqli_stmt_get_result($stmt_siswa);

    if (mysqli_num_rows($res_siswa) > 0) {
        $siswa = mysqli_fetch_assoc($res_siswa);
        $id_siswa_db = $siswa['id_siswa'];
        $nama = htmlspecialchars($siswa['nama_lengkap']);

        $stmt_absen = mysqli_prepare($koneksi, "SELECT id_absensi FROM absensi WHERE id_siswa=? AND tanggal=?");
        mysqli_stmt_bind_param($stmt_absen, "is", $id_siswa_db, $tanggal);
        mysqli_stmt_execute($stmt_absen);

        if (mysqli_num_rows(mysqli_stmt_get_result($stmt_absen)) > 0) {
            echo json_encode(['status' => 'success', 'msg' => "Siswa atas nama <b>$nama</b> sudah melakukan absensi hari ini."]);
        } else {
            $stmt_in = mysqli_prepare($koneksi, "INSERT INTO absensi (id_siswa, tanggal, status) VALUES (?, ?, 'Hadir')");
            mysqli_stmt_bind_param($stmt_in, "is", $id_siswa_db, $tanggal);
            if (mysqli_stmt_execute($stmt_in)) {
                echo json_encode(['status' => 'success', 'msg' => "Kehadiran <b>$nama</b> berhasil dicatat!"]);
            } else {
                echo json_encode(['status' => 'error', 'msg' => "Terjadi kesalahan saat menyimpan."]);
            }
        }
    } else {
        echo json_encode(['status' => 'error', 'msg' => "Data siswa tidak ditemukan! Pastikan QR Code tersebut terdaftar di sistem."]);
    }
    exit;
}

// ==========================================
// 7. BAGIAN CEK ABSENSI PUBLIK (HALAMAN DEPAN / INDEX)
// ==========================================

if ($action == 'cek_absensi_publik') {
    $keyword = trim($_POST['keyword'] ?? '');
    $is_pegawai = false;
    $is_siswa = false;

    if (strpos($keyword, 'PEG-') === 0) {
        $keyword = str_replace('PEG-', '', $keyword);
        $is_pegawai = true;
    } elseif (strpos($keyword, 'SISWA-') === 0) {
        $keyword = str_replace('SISWA-', '', $keyword);
        $is_siswa = true;
    }

    $found = false;
    $data_user = [];
    $stats = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0];
    $riwayat = [];
    $bulan_ini = date('Y-m');
    $bulan_like = $bulan_ini . '-%';

    if (!$is_pegawai) {
        $stmt_s = mysqli_prepare($koneksi, "SELECT * FROM siswa WHERE id_siswa=? LIMIT 1");
        mysqli_stmt_bind_param($stmt_s, "s", $keyword);
        mysqli_stmt_execute($stmt_s);
        $res_s = mysqli_stmt_get_result($stmt_s);
        
        if (mysqli_num_rows($res_s) > 0) {
            $siswa = mysqli_fetch_assoc($res_s);
            $found = true; $tipe = 'siswa';
            $id_user = $siswa['id_siswa'];
            
            $data_user = ['nama' => $siswa['nama_lengkap'], 'id_nomor' => $siswa['id_siswa'], 'posisi' => $siswa['kelas']];

            $stmt_ab_s = mysqli_prepare($koneksi, "SELECT status, COUNT(*) as total FROM absensi WHERE id_siswa=? AND tanggal LIKE ? GROUP BY status");
            mysqli_stmt_bind_param($stmt_ab_s, "is", $id_user, $bulan_like);
            mysqli_stmt_execute($stmt_ab_s);
            $q_absen = mysqli_stmt_get_result($stmt_ab_s);
            while($r = mysqli_fetch_assoc($q_absen)) { $stats[$r['status']] = (int)$r['total']; }

            $stmt_r_s = mysqli_prepare($koneksi, "SELECT s.id_siswa, s.nama_lengkap, a.tanggal, a.status FROM absensi a INNER JOIN siswa s ON a.id_siswa = s.id_siswa WHERE a.id_siswa=? ORDER BY a.tanggal DESC LIMIT 5");
            mysqli_stmt_bind_param($stmt_r_s, "i", $id_user);
            mysqli_stmt_execute($stmt_r_s);
            $q_riwayat = mysqli_stmt_get_result($stmt_r_s);
            while($r = mysqli_fetch_assoc($q_riwayat)) {
                $riwayat[] = ['id_nomor' => $r['id_siswa'], 'nama' => $r['nama_lengkap'], 'tanggal' => $r['tanggal'], 'status' => $r['status']];
            }
        }
    }

    if (!$found && !$is_siswa) {
        $stmt_p = mysqli_prepare($koneksi, "SELECT * FROM users WHERE id=? LIMIT 1");
        mysqli_stmt_bind_param($stmt_p, "s", $keyword);
        mysqli_stmt_execute($stmt_p);
        $res_p = mysqli_stmt_get_result($stmt_p);
        
        if (mysqli_num_rows($res_p) > 0) {
            $pegawai = mysqli_fetch_assoc($res_p);
            $found = true; $tipe = 'pegawai';
            $id_user = $pegawai['id'];

            $data_user = ['nama' => $pegawai['name'], 'id_nomor' => $pegawai['id'], 'posisi' => $pegawai['role'] === 'Admin' ? 'Kepala Sekolah' : $pegawai['role']];

            $stmt_ab_p = mysqli_prepare($koneksi, "SELECT status, COUNT(*) as total FROM absensi_pegawai WHERE id_pegawai=? AND tanggal LIKE ? GROUP BY status");
            mysqli_stmt_bind_param($stmt_ab_p, "is", $id_user, $bulan_like);
            mysqli_stmt_execute($stmt_ab_p);
            $q_absen = mysqli_stmt_get_result($stmt_ab_p);
            while($r = mysqli_fetch_assoc($q_absen)) { $stats[$r['status']] = (int)$r['total']; }

            $stmt_r_p = mysqli_prepare($koneksi, "SELECT u.id, u.name, a.tanggal, a.status FROM absensi_pegawai a INNER JOIN users u ON a.id_pegawai = u.id WHERE a.id_pegawai=? ORDER BY a.tanggal DESC LIMIT 5");
            mysqli_stmt_bind_param($stmt_r_p, "i", $id_user);
            mysqli_stmt_execute($stmt_r_p);
            $q_riwayat = mysqli_stmt_get_result($stmt_r_p);
            while($r = mysqli_fetch_assoc($q_riwayat)) {
                $riwayat[] = ['id_nomor' => $r['id'], 'nama' => $r['name'], 'tanggal' => $r['tanggal'], 'status' => $r['status']];
            }
        }
    }

    if ($found) {
        echo json_encode(['status' => 'success', 'tipe' => $tipe, 'data_user' => $data_user, 'stats' => $stats, 'riwayat' => $riwayat]);
    } else {
        echo json_encode(['status' => 'error', 'msg' => 'Data tidak ditemukan! Pastikan ID, NISN, atau NIK Siswa/Pegawai yang dimasukkan benar.']);
    }
    exit;
}
?>