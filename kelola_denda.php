<?php
session_start();
require_once 'config.php';

// Cek login admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// ========== PROSES EDIT DENDA ==========
if (isset($_POST['edit_denda'])) {
    $id = (int)$_POST['id'];
    $denda_baru = (int)$_POST['denda'];
    
    $update = mysqli_query($conn, "UPDATE peminjaman SET denda = '$denda_baru' WHERE id = '$id'");
    
    if ($update) {
        $_SESSION['success'] = "Denda berhasil diperbarui!";
    } else {
        $_SESSION['error'] = "Gagal memperbarui denda!";
    }
    header("Location: kelola_denda.php");
    exit();
}

// ========== HAPUS DENDA (SET 0) ==========
if (isset($_GET['hapus_denda'])) {
    $id = (int)$_GET['hapus_denda'];
    
    $update = mysqli_query($conn, "UPDATE peminjaman SET denda = 0 WHERE id = '$id'");
    
    if ($update) {
        $_SESSION['success'] = "Denda berhasil dihapus (diubah menjadi Rp 0)!";
    } else {
        $_SESSION['error'] = "Gagal menghapus denda!";
    }
    header("Location: kelola_denda.php");
    exit();
}

// ========== LUNASI DENDA ==========
if (isset($_GET['lunasi'])) {
    $id = (int)$_GET['lunasi'];
    
    $query = mysqli_query($conn, "SELECT p.*, u.nama_lengkap, b.judul 
                                  FROM peminjaman p
                                  JOIN users u ON p.user_id = u.id
                                  JOIN buku b ON p.buku_id = b.id
                                  WHERE p.id = '$id'");
    $denda_data = mysqli_fetch_assoc($query);
    
    if ($denda_data && $denda_data['denda'] > 0) {
        $update = mysqli_query($conn, "UPDATE peminjaman SET denda = 0, status_pembayaran = 'lunas' WHERE id = '$id'");
        
        if ($update) {
            $admin_id = $_SESSION['admin_id'];
            $jumlah = $denda_data['denda'];
            mysqli_query($conn, "INSERT INTO pembayaran_denda (peminjaman_id, user_id, jumlah, admin_id, tanggal_bayar, status) 
                                VALUES ('$id', '{$denda_data['user_id']}', '$jumlah', '$admin_id', CURDATE(), 'lunas')");
            
            $_SESSION['success'] = "Pembayaran denda Rp " . number_format($jumlah, 0, ',', '.') . " berhasil! Member: " . $denda_data['nama_lengkap'];
        } else {
            $_SESSION['error'] = "Gagal memproses pembayaran denda!";
        }
    } else {
        $_SESSION['error'] = "Data denda tidak ditemukan atau sudah lunas!";
    }
    header("Location: kelola_denda.php");
    exit();
}

// ========== FILTER ==========
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'semua';
$where = "";
if ($filter == 'belum_bayar') {
    $where = "WHERE p.denda > 0";
} elseif ($filter == 'lunas') {
    $where = "WHERE p.denda = 0 AND p.status = 'dikembalikan'";
}

// ========== AMBIL DATA DENDA ==========
$query = mysqli_query($conn, "
    SELECT p.id, p.denda, p.status, p.tanggal_pinjam, p.tanggal_kembali,
           u.id as user_id, u.nama_lengkap, u.username, u.nim, u.fakultas, u.prodi,
           b.judul, b.kode_buku
    FROM peminjaman p
    JOIN users u ON p.user_id = u.id
    JOIN buku b ON p.buku_id = b.id
    $where
    ORDER BY p.tanggal_pinjam DESC
");

// ========== STATISTIK ==========
$total_denda = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(denda), 0) as total FROM peminjaman"))['total'];
$total_belum_bayar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE denda > 0"))['total'];
$total_sudah_bayar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE denda = 0"))['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Denda - Admin Perpustakaan</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f4f8;
            padding: 20px;
        }

        .container {
            max-width: 1500px;
            margin: 0 auto;
        }

        /* Header */
        .header {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .header h1 {
            color: #1e293b;
            font-size: 24px;
        }

        .btn-back {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: #5a6268;
        }

        /* Statistik */
        .stats {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .stat-card {
            background: white;
            padding: 15px 25px;
            border-radius: 12px;
            text-align: center;
            flex: 1;
            min-width: 150px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            border-left: 4px solid #2563eb;
        }

        .stat-card h3 {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 8px;
        }

        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #1e293b;
        }

        .stat-card.total .stat-number { color: #2563eb; }
        .stat-card.belum .stat-number { color: #dc2626; }
        .stat-card.sudah .stat-number { color: #16a34a; }

        /* Filter */
        .filter {
            background: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter a {
            padding: 8px 20px;
            border-radius: 8px;
            text-decoration: none;
            background: #f1f5f9;
            color: #1e293b;
            transition: 0.3s;
        }

        .filter a.active {
            background: #2563eb;
            color: white;
        }

        .filter a:hover:not(.active) {
            background: #e2e8f0;
        }

        /* Alert */
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #dcfce7;
            color: #16a34a;
            border-left: 4px solid #16a34a;
        }

        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            border-left: 4px solid #dc2626;
        }

        /* Table */
        .table-wrapper {
            overflow-x: auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #1e293b;
            color: white;
            padding: 10px 12px;
            text-align: left;
            font-size: 12px;
        }

        td {
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 12px;
        }

        tr:hover {
            background: #f8fafc;
        }

        .denda-positif {
            color: #dc2626;
            font-weight: bold;
        }

        .denda-nol {
            color: #16a34a;
        }

        .badge-belum {
            background: #fee2e2;
            color: #dc2626;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }

        .badge-lunas {
            background: #dcfce7;
            color: #16a34a;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }

        .btn-edit {
            background: #f59e0b;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            display: inline-block;
        }

        .btn-edit:hover {
            background: #d97706;
        }

        .btn-lunasi {
            background: #10b981;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            display: inline-block;
            margin-left: 5px;
        }

        .btn-lunasi:hover {
            background: #059669;
        }

        .btn-hapus {
            background: #ef4444;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            display: inline-block;
            margin-left: 5px;
        }

        .btn-hapus:hover {
            background: #dc2626;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #64748b;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: white;
            padding: 25px;
            border-radius: 15px;
            width: 400px;
        }

        .modal-content h3 {
            margin-bottom: 15px;
            color: #1e293b;
        }

        .modal-content input {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            margin: 10px 0;
        }

        .modal-content button {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
        }

        .btn-save {
            background: #2563eb;
            color: white;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            margin-left: 10px;
        }

        @media (max-width: 768px) {
            th, td {
                padding: 6px 8px;
                font-size: 10px;
            }
            .stats {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>Kelola Denda</h1>
            <a href="dashboard_admin.php" class="btn-back">Kembali ke Dashboard</a>
        </div>

        <!-- Alert -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- Statistik -->
        <div class="stats">
            <div class="stat-card total">
                <h3>Total Denda</h3>
                <div class="stat-number">Rp <?= number_format($total_denda, 0, ',', '.') ?></div>
            </div>
            <div class="stat-card belum">
                <h3>Belum Bayar</h3>
                <div class="stat-number"><?= $total_belum_bayar ?></div>
            </div>
            <div class="stat-card sudah">
                <h3>Sudah Bayar</h3>
                <div class="stat-number"><?= $total_sudah_bayar ?></div>
            </div>
        </div>

        <!-- Filter -->
        <div class="filter">
            <a href="?filter=semua" class="<?= $filter == 'semua' ? 'active' : '' ?>">Semua</a>
            <a href="?filter=belum_bayar" class="<?= $filter == 'belum_bayar' ? 'active' : '' ?>">Belum Bayar</a>
            <a href="?filter=lunas" class="<?= $filter == 'lunas' ? 'active' : '' ?>">Sudah Lunas</a>
        </div>

        <!-- Tabel -->
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Member</th>
                        <th>Username</th>
                        <th>NIM</th>
                        <th>Fakultas</th>
                        <th>Program Studi</th>
                        <th>Judul Buku</th>
                        <th>Kode Buku</th>
                        <th>Tgl Pinjam</th>
                        <th>Tgl Kembali</th>
                        <th>Denda</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($query) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($query)): 
                            $denda = (int)$row['denda'];
                            $is_belum = ($denda > 0);
                            
                            // Format fakultas
                            $fakultas = $row['fakultas'] ?? '';
                            $fakultas_nama = '';
                            switch($fakultas) {
                                case 'FT': $fakultas_nama = 'Teknik'; break;
                                case 'FE': $fakultas_nama = 'Ekonomi'; break;
                                case 'FK': $fakultas_nama = 'Kedokteran'; break;
                                case 'FH': $fakultas_nama = 'Hukum'; break;
                                case 'FISIP': $fakultas_nama = 'FISIP'; break;
                                case 'FKIP': $fakultas_nama = 'FKIP'; break;
                                case 'FA': $fakultas_nama = 'Agama'; break;
                                case 'FIB': $fakultas_nama = 'Ilmu Budaya'; break;
                                default: $fakultas_nama = '-';
                            }
                        ?>
                            <tr style="<?= $is_belum ? 'background: #fffbeb;' : '' ?>">
                                <td><?= $row['id'] ?></td>
                                <td><strong><?= htmlspecialchars($row['nama_lengkap']) ?></strong></td>
                                <td><?= htmlspecialchars($row['username']) ?></td>
                                <td><?= htmlspecialchars($row['nim'] ?? '-') ?></td>
                                <td><?= $fakultas_nama ?></td>
                                <td><?= htmlspecialchars($row['prodi'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($row['judul']) ?></td>
                                <td><?= $row['kode_buku'] ?></td>
                                <td><?= date('d/m/Y', strtotime($row['tanggal_pinjam'])) ?></td>
                                <td><?= $row['tanggal_kembali'] ? date('d/m/Y', strtotime($row['tanggal_kembali'])) : '-' ?></td>
                                <td class="<?= $denda > 0 ? 'denda-positif' : 'denda-nol' ?>">
                                    Rp <?= number_format($denda, 0, ',', '.') ?>
                                </td>
                                <td>
                                    <?php if ($denda > 0): ?>
                                        <span class="badge-belum">Belum Bayar</span>
                                    <?php else: ?>
                                        <span class="badge-lunas">Lunas</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="#" class="btn-edit" onclick="editDenda(<?= $row['id'] ?>, <?= $denda ?>)">Edit</a>
                                    <?php if ($denda > 0): ?>
                                        <a href="?lunasi=<?= $row['id'] ?>" class="btn-lunasi" onclick="return confirm('Konfirmasi pembayaran denda?')">Lunasi</a>
                                        <a href="?hapus_denda=<?= $row['id'] ?>" class="btn-hapus" onclick="return confirm('Hapus denda?')">Hapus</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="13" class="empty-state">Tidak ada data denda</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Edit Denda -->
    <div id="modalDenda" class="modal">
        <div class="modal-content">
            <h3>Edit Denda</h3>
            <form method="POST">
                <input type="hidden" name="id" id="edit_id">
                <label>Nominal Denda (Rp)</label>
                <input type="number" name="denda" id="edit_denda" required>
                <div style="margin-top: 20px;">
                    <button type="submit" name="edit_denda" class="btn-save">Simpan</button>
                    <button type="button" class="btn-cancel" onclick="tutupModal()">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editDenda(id, denda) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_denda').value = denda;
            document.getElementById('modalDenda').style.display = 'flex';
        }
        
        function tutupModal() {
            document.getElementById('modalDenda').style.display = 'none';
        }
        
        window.onclick = function(event) {
            var modal = document.getElementById('modalDenda');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>