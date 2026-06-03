<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$id = (int)$_GET['id'];
$buku = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM buku WHERE id = $id"));

if (!$buku) {
    header("Location: kelola_buku.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $penerbit = mysqli_real_escape_string($conn, $_POST['penerbit']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $stok = (int)$_POST['stok'];
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    
    // Update gambar
    $gambar = $buku['gambar'];
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        // Hapus gambar lama
        if (!empty($buku['gambar']) && file_exists($buku['gambar'])) {
            unlink($buku['gambar']);
        }
        
        $target_dir = "uploads/buku/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $gambar = $target_dir . time() . '_' . rand(100, 999) . '.' . $file_extension;
        move_uploaded_file($_FILES['gambar']['tmp_name'], $gambar);
    }
    
    $update = "UPDATE buku SET judul='$judul', penerbit='$penerbit', kategori='$kategori', stok=$stok, deskripsi='$deskripsi', gambar='$gambar' WHERE id=$id";
    
    if (mysqli_query($conn, $update)) {
        $_SESSION['success'] = "Buku berhasil diupdate!";
        header("Location: kelola_buku.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Buku - Perpustakaan</title>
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
        .card-header .icon { font-size: 40px; margin-bottom: 10px; }
        .card-header h1 { font-size: 24px; margin-bottom: 5px; }
        .card-header p { opacity: 0.9; font-size: 14px; }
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
        .form-group input:focus, 
        .form-group select:focus, 
        .form-group textarea:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        textarea { resize: vertical; min-height: 100px; }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .btn-submit { 
            background: #2563eb;
            color: white; 
            border: none; 
            padding: 12px 25px; 
            border-radius: 10px; 
            cursor: pointer; 
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s;
        }
        .btn-submit:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.4);
        }
        .btn-cancel { 
            background: #6c757d;
            color: white; 
            padding: 12px 25px; 
            border-radius: 10px; 
            text-decoration: none; 
            display: inline-block;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-cancel:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
        .current-img { 
            max-width: 150px; 
            border-radius: 10px; 
            margin-top: 10px;
            border: 2px solid #e2e8f0;
            padding: 5px;
        }
        .preview-img { 
            margin-top: 10px; 
            max-width: 150px; 
            border-radius: 10px;
            border: 2px solid #2563eb;
            padding: 5px;
        }
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
        .note {
            font-size: 12px;
            color: #64748b;
            margin-top: 5px;
        }
        @media (max-width: 550px) {
            .card-body { padding: 20px; }
            .form-row { grid-template-columns: 1fr; gap: 0; }
            .btn-group { flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <div class="icon">✏️</div>
                <h1>Edit Buku</h1>
                <p>Perbaharui informasi buku di perpustakaan</p>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Judul Buku</label>
                        <input type="text" name="judul" value="<?= htmlspecialchars($buku['judul']) ?>" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Penerbit</label>
                            <input type="text" name="penerbit" value="<?= htmlspecialchars($buku['penerbit'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Kategori</label>
                            <select name="kategori">
                                <option value="">-- Pilih --</option>
                                <option value="Fiksi" <?= $buku['kategori'] == 'Fiksi' ? 'selected' : '' ?>>Fiksi</option>
                                <option value="Novel" <?= $buku['kategori'] == 'Novel' ? 'selected' : '' ?>>Novel</option>
                                <option value="Komik" <?= $buku['kategori'] == 'Komik' ? 'selected' : '' ?>>Komik</option>
                                <option value="Teknologi" <?= $buku['kategori'] == 'Teknologi' ? 'selected' : '' ?>>Teknologi</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Stok</label>
                            <input type="number" name="stok" min="0" value="<?= $buku['stok'] ?>">
                        </div>
                        <div class="form-group">
                            <!-- placeholder -->
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Gambar Saat Ini</label>
                        <?php if (!empty($buku['gambar']) && file_exists($buku['gambar'])): ?>
                            <img src="<?= $buku['gambar'] ?>" class="current-img">
                        <?php else: ?>
                            <p class="note">Tidak ada gambar</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label>Ganti Gambar</label>
                        <input type="file" name="gambar" accept="image/*" onchange="previewImage(this)">
                        <img id="preview" class="preview-img" style="display: none;">
                        <div class="note">Format: JPG, PNG, GIF. Maks 2MB</div>
                    </div>
                    
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="deskripsi" rows="4" placeholder="Deskripsi singkat tentang buku..."><?= htmlspecialchars($buku['deskripsi'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="btn-group">
                        <button type="submit" class="btn-submit">Simpan Perubahan</button>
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