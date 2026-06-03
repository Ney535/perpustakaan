<?php
session_start();
require_once 'config.php';

// Cek apakah sudah login sebagai admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$id = (int)$_GET['id'];
$query = mysqli_query($conn, "SELECT * FROM users WHERE id='$id' AND role='member'");
$data = mysqli_fetch_assoc($query);

if (!$data) {
    echo "<script>alert('Data anggota tidak ditemukan!'); window.location='kelola_member.php';</script>";
    exit();
}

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

if (isset($_POST['update'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $nim = mysqli_real_escape_string($conn, $_POST['nim']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $no_telepon = mysqli_real_escape_string($conn, $_POST['no_telepon']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $fakultas = mysqli_real_escape_string($conn, $_POST['fakultas']);
    $prodi = mysqli_real_escape_string($conn, $_POST['prodi']);
    $password = $_POST['password'];

    if (!empty($password)) {
        $update = mysqli_query($conn, "UPDATE users SET 
            nama_lengkap='$nama', 
            nim='$nim', 
            email='$email', 
            no_telepon='$no_telepon', 
            alamat='$alamat', 
            is_active='$status',
            fakultas='$fakultas',
            prodi='$prodi',
            password='$password'
            WHERE id='$id'");
    } else {
        $update = mysqli_query($conn, "UPDATE users SET 
            nama_lengkap='$nama', 
            nim='$nim', 
            email='$email', 
            no_telepon='$no_telepon', 
            alamat='$alamat', 
            is_active='$status',
            fakultas='$fakultas',
            prodi='$prodi'
            WHERE id='$id'");
    }

    if ($update) {
        mysqli_query($conn, "INSERT INTO log_aktivitas (admin_id, aktivitas, deskripsi) 
            VALUES ('{$_SESSION['admin_id']}', 'Edit Member', 'Mengedit data member: $nama')");
        
        echo "<script>
            alert('✅ Data berhasil diupdate!');
            window.location.href = 'kelola_member.php';
        </script>";
        exit();
    } else {
        echo "<script>
            alert('❌ Gagal update data: " . mysqli_error($conn) . "');
            window.location.href = 'kelola_member.php';
        </script>";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Member - Perpustakaan</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #2563eb;
            min-height: 100vh;
            padding: 40px 20px;
        }

        .container {
            max-width: 650px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .header {
            background: #2563eb;
            padding: 25px 30px;
            text-align: center;
            color: white;
        }

        .header .icon {
            font-size: 50px;
            margin-bottom: 10px;
        }

        .header h2 {
            font-size: 24px;
            margin-bottom: 5px;
        }

        .header p {
            opacity: 0.9;
            font-size: 14px;
        }

        .body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1e293b;
            font-size: 14px;
        }

        .form-group label .required {
            color: #e74c3c;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .note {
            font-size: 11px;
            color: #64748b;
            margin-top: 5px;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        .btn-update {
            flex: 1;
            padding: 14px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-update:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.4);
        }

        .btn-back {
            flex: 1;
            padding: 14px;
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        @media (max-width: 650px) {
            .body {
                padding: 20px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .btn-group {
                flex-direction: column;
            }
        }
    </style>
    <script>
        const prodiData = <?php echo json_encode($prodi_list); ?>;
        
        function updateProdi() {
            var fakultas = document.getElementById('fakultas').value;
            var prodiSelect = document.getElementById('prodi');
            var currentProdi = '<?php echo htmlspecialchars($data['prodi']); ?>';
            
            prodiSelect.innerHTML = '<option value="">-- Pilih Program Studi --</option>';
            if (fakultas && prodiData[fakultas]) {
                prodiData[fakultas].forEach(function(prodi) {
                    var option = document.createElement('option');
                    option.value = prodi;
                    option.textContent = prodi;
                    if (prodi === currentProdi) {
                        option.selected = true;
                    }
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
            <div class="icon">✏️</div>
            <h2>Edit Data Member</h2>
            <p>Perbaharui informasi anggota perpustakaan</p>
        </div>

        <div class="body">
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nama Lengkap <span class="required">*</span></label>
                        <input type="text" name="nama" value="<?= htmlspecialchars($data['nama_lengkap']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>NIM <span class="required">*</span></label>
                        <input type="text" name="nim" value="<?= htmlspecialchars($data['nim']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Email <span class="required">*</span></label>
                    <input type="email" name="email" value="<?= htmlspecialchars($data['email']); ?>" required>
                </div>

                <!-- FAKULTAS & PRODI -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Fakultas</label>
                        <select name="fakultas" id="fakultas" onchange="updateProdi()">
                            <option value="">-- Pilih Fakultas --</option>
                            <?php foreach ($fakultas_list as $key => $nama): ?>
                                <option value="<?= $key ?>" <?= ($data['fakultas'] == $key) ? 'selected' : '' ?>><?= $nama ?></option>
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
                        <label>No. Telepon</label>
                        <input type="tel" name="no_telepon" value="<?= htmlspecialchars($data['no_telepon']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="1" <?= $data['is_active'] == 1 ? 'selected' : ''; ?>>Aktif</option>
                            <option value="0" <?= $data['is_active'] == 0 ? 'selected' : ''; ?>>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" rows="3"><?= htmlspecialchars($data['alamat']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah">
                    <div class="note">Password hanya diubah jika diisi</div>
                </div>

                <div class="btn-group">
                    <button type="submit" name="update" class="btn-update">Simpan Perubahan</button>
                    <a href="kelola_member.php" class="btn-back">Batal</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>