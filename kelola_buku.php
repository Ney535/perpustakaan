<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$keyword = isset($_GET['search']) ? trim($_GET['search']) : '';

if (!empty($keyword)) {
    $keyword = mysqli_real_escape_string($conn, $keyword);
    $buku_query = "SELECT * FROM buku 
                   WHERE judul LIKE '%$keyword%' 
                   OR penulis LIKE '%$keyword%' 
                   OR kode_buku LIKE '%$keyword%' 
                   ORDER BY id DESC";
} else {
    $buku_query = "SELECT * FROM buku ORDER BY id DESC";
}

$buku_result = mysqli_query($conn, $buku_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Buku - Admin Perpustakaan</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f4f8; }
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .header { background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .header h1 { color: #1e293b; font-size: 24px; }
        .btn-add { background: #2563eb; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; transition: all 0.3s; }
        .btn-add:hover { background: #1d4ed8; transform: translateY(-2px); }
        .btn-back { background: #6c757d; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; margin-left: 10px; transition: all 0.3s; }
        .btn-back:hover { background: #5a6268; }
        .btn-reset { background: #ef4444; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; transition: all 0.3s; }
        .btn-reset:hover { background: #dc2626; }
        .search-box { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .search-box input { padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; width: 280px; font-size: 14px; }
        .search-box input:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37,99,235,0.2); }
        .search-box button { background: #2563eb; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; transition: all 0.3s; }
        .search-box button:hover { background: #1d4ed8; }
        .info-pencarian { background: #e0f2fe; padding: 10px 15px; border-radius: 8px; margin-bottom: 15px; font-size: 14px; color: #0369a1; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        th { background: #1e293b; color: white; padding: 10px 12px; text-align: left; font-weight: 600; font-size: 12px; }
        td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #e2e8f0; font-size: 12px; }
        tr:hover { background: #f8fafc; }
        .badge-stok { background: #dcfce7; color: #16a34a; padding: 4px 8px; border-radius: 20px; font-size: 11px; display: inline-block; }
        .badge-stok-habis { background: #fee2e2; color: #dc2626; padding: 4px 8px; border-radius: 20px; font-size: 11px; display: inline-block; }
        .btn-edit { background: #3b82f6; color: white; padding: 5px 12px; border-radius: 5px; text-decoration: none; font-size: 11px; margin-right: 5px; display: inline-block; transition: all 0.3s; }
        .btn-edit:hover { background: #2563eb; }
        .btn-delete { background: #ef4444; color: white; padding: 5px 12px; border-radius: 5px; text-decoration: none; font-size: 11px; display: inline-block; transition: all 0.3s; }
        .btn-delete:hover { background: #dc2626; }
        .empty-state { text-align: center; padding: 40px; color: #64748b; }
        .empty-state a { color: #2563eb; text-decoration: none; }
        .gambar-thumb { width: 45px; height: 45px; object-fit: cover; border-radius: 8px; background: #f1f5f9; }
        @media (max-width: 768px) {
            .container { padding: 10px; }
            table { font-size: 11px; }
            th, td { padding: 6px 8px; }
            .header { flex-direction: column; align-items: stretch; }
            .search-box { justify-content: flex-start; }
            .gambar-thumb { width: 35px; height: 35px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Kelola Buku</h1>
            <div class="search-box">
                <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <input type="text" name="search" placeholder="Cari judul, penulis, atau kode buku..." value="<?php echo htmlspecialchars($keyword); ?>">
                    <button type="submit">Cari</button>
                    <?php if (!empty($keyword)): ?>
                        <a href="kelola_buku.php" class="btn-reset">Reset</a>
                    <?php endif; ?>
                </form>
                <div>
                    <a href="tambah_buku.php" class="btn-add">+ Tambah Buku</a>
                    <a href="dashboard_admin.php" class="btn-back">Kembali</a>
                </div>
            </div>
        </div>

        <?php if (!empty($keyword)): ?>
            <div class="info-pencarian">Menampilkan hasil pencarian untuk: <strong><?php echo htmlspecialchars($keyword); ?></strong></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Gambar</th>
                        <th>Kode Buku</th>
                        <th>Judul</th>
                        <th>Penulis</th>
                        <th>Penerbit</th>
                        <th>Tahun</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($buku_result) > 0): ?>
                        <?php $no = 1; while ($buku = mysqli_fetch_assoc($buku_result)): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td style="text-align: center;">
                                    <?php 
                                    $path_gambar = $buku['gambar'] ?? '';
                                    // Cek apakah path gambar ada dan file benar-benar ada
                                    if (!empty($path_gambar) && file_exists($path_gambar)): 
                                    ?>
                                        <img src="<?= htmlspecialchars($path_gambar) ?>" class="gambar-thumb" alt="Gambar">
                                    <?php else: ?>
                                        <span style="font-size: 24px;">📘</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($buku['kode_buku']); ?></td>
                                <td><?php echo htmlspecialchars($buku['judul']); ?></td>
                                <td><?php echo htmlspecialchars($buku['penulis']); ?></td>
                                <td><?php echo htmlspecialchars($buku['penerbit'] ?? '-'); ?></td>
                                <td><?php echo $buku['tahun_terbit'] ?? '-'; ?></td>
                                <td><?php echo htmlspecialchars($buku['kategori'] ?? '-'); ?></td>
                                <td>
                                    <?php if ($buku['stok'] > 0): ?>
                                        <span class="badge-stok"><?php echo $buku['stok']; ?> tersisa</span>
                                    <?php else: ?>
                                        <span class="badge-stok-habis">Habis</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="edit_buku.php?id=<?php echo $buku['id']; ?>" class="btn-edit">Edit</a>
                                    <a href="hapus_buku.php?id=<?php echo $buku['id']; ?>" class="btn-delete" onclick="return confirm('Yakin ingin menghapus buku <?php echo addslashes($buku['judul']); ?>?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="empty-state">
                                <?php if (!empty($keyword)): ?>
                                    Tidak ada buku dengan kata kunci "<strong><?php echo htmlspecialchars($keyword); ?></strong>"
                                <?php else: ?>
                                    Belum ada data buku. <a href="tambah_buku.php">Tambah buku sekarang</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>