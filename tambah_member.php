<?php
session_start();
require_once 'config.php';

// Cek apakah admin sudah login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php"); 
    exit();
}

$error = '';
$success = '';

// Data Fakultas dan Prodi
$fakultas_list = [
    'FT' => 'Fakultas Teknik',
    'FE' => 'Fakultas Ekonomi',
    'FK' => 'Fakultas Kedokteran',
    'FH' => 'Fakultas Hukum',
    'FISIP' => 'Fakultas Ilmu Sosial & Politik',
    'FKIP' => 'Fakultas Keguruan & Ilmu Pendidikan',
    'FA' => 'Fakultas Agama',
    'FIB' => 'Fakultas Ilmu Budaya'
];

$prodi_list = [
    'FT' => ['Teknik Informatika', 'Teknik Sipil', 'Teknik Elektro', 'Teknik Mesin', 'Sistem Informasi'],
    'FE' => ['Manajemen', 'Akuntansi', 'Ekonomi Pembangunan', 'Bisnis Digital'],
    'FK' => ['Pendidikan Dokter', 'Keperawatan', 'Farmasi', 'Kesehatan Masyarakat'],
    'FH' => ['Ilmu Hukum'],
    'FISIP' => ['Ilmu Komunikasi', 'Sosiologi', 'Administrasi Publik', 'Hubungan Internasional'],
    'FKIP' => ['Pendidikan Matematika', 'Pendidikan Bahasa Inggris', 'Bimbingan Konseling'],
    'FA' => ['Perbankan Syariah', 'Hukum Keluarga', 'Komunikasi Penyiaran Islam'],
    'FIB' => ['Sastra Inggris', 'Sejarah', 'Antropologi']
];

if (isset($_POST['simpan'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $nim = mysqli_real_escape_string($conn, $_POST['nim']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $no_telepon = mysqli_real_escape_string($conn, $_POST['no_telepon']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $fakultas = mysqli_real_escape_string($conn, $_POST['fakultas']);
    $prodi = mysqli_real_escape_string($conn, $_POST['prodi']);
    
    if (empty($username) || empty($password) || empty($nama_lengkap) || empty($nim)) {
        $error = "Field dengan tanda bintang (*) tidak boleh kosong!";
    } elseif ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak cocok!";
    } else {
        $cek = mysqli_query($conn, "SELECT id FROM users WHERE username='$username' OR nim='$nim'");
        if (mysqli_num_rows($cek) > 0) {
            $error = "Username atau NIM sudah digunakan!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $query = "INSERT INTO users (username, password, role, nim, nama_lengkap, email, no_telepon, alamat, is_active, fakultas, prodi) 
                      VALUES ('$username', '$hashed_password', 'member', '$nim', '$nama_lengkap', '$email', '$no_telepon', '$alamat', '$is_active', '$fakultas', '$prodi')";
            
            if (mysqli_query($conn, $query)) {
                $success = "✅ Member baru berhasil ditambahkan!";
                echo "<script>
                    setTimeout(function(){ 
                        window.location.href='kelola_member.php'; 
                    }, 1500);
                </script>";
            } else {
                $error = "Error Database: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Member - Sistem Perpustakaan</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; padding: 40px 20px; }
        .container { max-width: 700px; margin: 0 auto; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background: linear-gradient(135deg, #4A90E2, #5C6BC0); padding: 25px; color: white; text-align: center; }
        .body { padding: 30px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
        .form-group input, .form-group select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; }
        .btn-primary { width: 100%; padding: 12px; background: #10B981; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: bold; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-error { background: #fee2e2; color: #dc2626; border-left: 4px solid #dc2626; }
        .alert-success { background: #d1fae5; color: #059669; border-left: 4px solid #10b981; }
        .note { font-size: 12px; color: #666; margin-top: 5px; }
        @media (max-width: 550px) {
            .form-row { grid-template-columns: 1fr; gap: 0; }
        }
    </style>
    <script>
        const prodiData = <?php echo json_encode($prodi_list); ?>;
        
        function updateProdi() {
            var fakultas = document.getElementById('fakultas').value;
            var prodiSelect = document.getElementById('prodi');
            prodiSelect.innerHTML = '<option value="">-- Pilih Program Studi --</option>';
            if (fakultas && prodiData[fakultas]) {
                prodiData[fakultas].forEach(function(prodi) {
                    var option = document.createElement('option');
                    option.value = prodi;
                    option.textContent = prodi;
                    prodiSelect.appendChild(option);
                });
                prodiSelect.disabled = false;
            } else {
                prodiSelect.disabled = true;
            }
        }
        
        window.onload = function() {
            updateProdi();
        }
    </script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>➕ Tambah Member</h1>
            <p>Pastikan data mahasiswa sudah benar</p>
        </div>
        <div class="body">
            <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Username *</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>NIM *</label>
                        <input type="text" name="nim" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label>Konfirmasi Password *</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" required>
                </div>
                
                <!-- FAKULTAS & PRODI -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Fakultas</label>
                        <select name="fakultas" id="fakultas" onchange="updateProdi()">
                            <option value="">-- Pilih Fakultas --</option>
                            <?php foreach ($fakultas_list as $key => $nama): ?>
                                <option value="<?= $key ?>"><?= $nama ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Program Studi</label>
                        <select name="prodi" id="prodi" disabled>
                            <option value="">-- Pilih Program Studi --</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email">
                    </div>
                    <div class="form-group">
                        <label>No. Telepon</label>
                        <input type="text" name="no_telepon">
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" rows="2"></textarea>
                </div>
                <div style="margin-bottom: 20px;">
                    <input type="checkbox" name="is_active" checked> Aktifkan akun member
                </div>
                <button type="submit" name="simpan" class="btn-primary">💾 Simpan Data Member</button>
                <a href="kelola_member.php" style="display:block; text-align:center; margin-top:15px; color:#666; text-decoration:none;">⬅️ Kembali</a>
            </form>
        </div>
    </div>
</body>
</html>