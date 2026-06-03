<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Buat folder jika belum ada
$target_dir = "uploads/buku/";
if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true);
}

// Fungsi untuk generate kode buku otomatis dengan format BK020, BK021, BK022, ...
function generateKodeBuku($conn) {
    // Ambil kode terakhir dengan format BKxxx
    $query = "SELECT kode_buku FROM buku WHERE kode_buku LIKE 'BK%' ORDER BY id DESC LIMIT 1";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $last_kode = $row['kode_buku'];
        // Ambil angka 3 digit di belakang (mulai dari karakter ke-3)
        $angka = (int)substr($last_kode, 2);
        $angka++;
    } else {
        // Belum ada, mulai dari 20 (agar jadi BK020)
        $angka = 20;
    }
    
    // Format dengan 3 digit (020, 021, ...)
    return 'BK' . str_pad($angka, 3, '0', STR_PAD_LEFT);
}

// Generate kode awal untuk ditampilkan di form
$generated_kode = generateKodeBuku($conn);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Gunakan kode dari hidden field
    $kode_buku = mysqli_real_escape_string($conn, $_POST['kode_buku_hidden']);
    
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $penulis = mysqli_real_escape_string($conn, $_POST['penulis']);
    $penerbit = mysqli_real_escape_string($conn, $_POST['penerbit']);
    $tahun_terbit = (int)$_POST['tahun_terbit'];
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $stok = (int)$_POST['stok'];
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    
    // Upload gambar ke folder
    $gambar = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $file_extension = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed)) {
            $nama_file = time() . '_' . rand(100, 999) . '.' . $file_extension;
            $gambar = $target_dir . $nama_file;
            move_uploaded_file($_FILES['gambar']['tmp_name'], $gambar);
        } else {
            $_SESSION['error'] = "Format gambar tidak didukung!";
        }
    }
    
    $query = "INSERT INTO buku (kode_buku, judul, penulis, penerbit, tahun_terbit, kategori, stok, deskripsi, gambar) 
              VALUES ('$kode_buku', '$judul', '$penulis', '$penerbit', '$tahun_terbit', '$kategori', '$stok', '$deskripsi', '$gambar')";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Buku berhasil ditambahkan! Kode buku: $kode_buku";
        header("Location: kelola_buku.php");
        exit();
    } else {
        $error = "Gagal: " . mysqli_error($conn);
        // Generate ulang kode jika terjadi error (misal duplikat)
        $generated_kode = generateKodeBuku($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Buku - Admin Perpustakaan</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #2563eb; 
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container { max-width: 800px; margin: 0 auto; }
        .card { 
            background: white; 
            border-radius: 20px; 
            overflow: hidden; 
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            animation: fadeIn 0.5s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .card-header { 
            background: #2563eb; 
            color: white; 
            padding: 25px 30px;
            text-align: center;
        }
        .card-header h1 { font-size: 24px; margin-bottom: 5px; }
        .card-header p { font-size: 14px; opacity: 0.9; }
        .card-body { padding: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 600; 
            color: #1e293b;
            font-size: 14px;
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
        .form-group input:read-only {
            background-color: #f1f5f9;
            cursor: default;
        }
        textarea { resize: vertical; min-height: 100px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .btn-submit { 
            background: #2563eb; 
            color: white; 
            border: none; 
            padding: 12px 30px; 
            border-radius: 10px; 
            cursor: pointer; 
            font-weight: bold; 
            font-size: 16px;
            transition: all 0.3s;
        }
        .btn-submit:hover { 
            background: #1d4ed8; 
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37,99,235,0.4);
        }
        .btn-cancel { 
            background: #6c757d; 
            color: white; 
            padding: 12px 30px; 
            border-radius: 10px; 
            text-decoration: none; 
            display: inline-block; 
            margin-left: 10px;
            font-weight: bold;
            transition: all 0.3s;
        }
        .btn-cancel:hover { background: #5a6268; transform: translateY(-2px); }
        .preview-img { 
            margin-top: 10px; 
            max-width: 150px; 
            border-radius: 10px; 
            border: 2px solid #2563eb; 
            padding: 5px;
            background: #f8fafc;
        }
        .alert { padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-error { background: #fee2e2; color: #dc2626; border-left: 4px solid #dc2626; }
        .btn-group { display: flex; gap: 15px; margin-top: 25px; }
        .note { font-size: 12px; color: #64748b; margin-top: 5px; }
        @media (max-width: 550px) {
            .card-body { padding: 20px; }
            .form-row { grid-template-columns: 1fr; gap: 0; }
            .btn-group { flex-direction: column; }
            .btn-cancel { margin-left: 0; margin-top: 10px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h1>Tambah Buku Baru</h1>
                <p>Kode buku akan dibuat otomatis: BK020, BK021, BK022, ...</p>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?= $error ?></div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="kode_buku_hidden" value="<?= htmlspecialchars($generated_kode) ?>">
                    
                    <div class="form-group">
                        <label>Kode Buku</label>
                        <input type="text" name="kode_buku_display" value="<?= htmlspecialchars($generated_kode) ?>" readonly>
                        <div class="note">Kode buku otomatis (tidak dapat diubah).</div>
                    </div>
                    
                    <div class="form-group">
                        <label>Judul Buku</label>
                        <input type="text" name="judul" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Penulis</label>
                            <input type="text" name="penulis" required>
                        </div>
                        <div class="form-group">
                            <label>Penerbit</label>
                            <input type="text" name="penerbit">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tahun Terbit</label>
                            <input type="number" name="tahun_terbit" min="1900" max="2026">
                        </div>
                        <div class="form-group">
                            <label>Kategori</label>
                            <select name="kategori">
                                <option value="">-- Pilih --</option>
                                <option value="Fiksi">Fiksi</option>
                                <option value="Non Fiksi">Non Fiksi</option>
                                <option value="Novel">Novel</option>
                                <option value="Komik">Komik</option>
                                <option value="Pendidikan">Pendidikan</option>
                                <option value="Teknologi">Teknologi</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Stok</label>
                            <input type="number" name="stok" min="0" required>
                        </div>
                        <div class="form-group">
                            <!-- placeholder -->
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Gambar Sampul</label>
                        <input type="file" name="gambar" accept="image/*" onchange="previewImage(this)">
                        <img id="preview" class="preview-img" style="display: none;">
                        <div class="note">Format: JPG, PNG, GIF, WEBP | Maks 2MB</div>
                    </div>
                    
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="deskripsi" rows="4" placeholder="Deskripsi singkat tentang buku..."></textarea>
                    </div>
                    
                    <div class="btn-group">
                        <button type="submit" class="btn-submit">Simpan</button>
                        <a href="kelola_buku.php" class="btn-cancel">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function previewImage(input) {
            var preview = document.getElementById('preview');
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>