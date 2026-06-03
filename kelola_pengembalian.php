<?php
session_start();
require_once 'config.php';

// Cek login admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// ========== KONFIRMASI PENGEMBALIAN (SETUJUI) ==========
if (isset($_GET['setujui'])) {
    $id = (int)$_GET['setujui'];
    
    $query = mysqli_query($conn, "SELECT * FROM pengembalian WHERE id = '$id' AND status = 'pending'");
    $pengembalian = mysqli_fetch_assoc($query);
    
    if ($pengembalian) {
        $tanggal_kembali = date('Y-m-d');
        $peminjaman_id = $pengembalian['peminjaman_id'];
        
        $pinjam = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM peminjaman WHERE id = '$peminjaman_id'"));
        
        $jatuh_tempo = $pinjam['tanggal_jatuh_tempo'];
        $denda = 0;
        $hari_terlambat = 0;
        
        if ($tanggal_kembali > $jatuh_tempo) {
            $selisih = strtotime($tanggal_kembali) - strtotime($jatuh_tempo);
            $hari_terlambat = ceil($selisih / (60 * 60 * 24));
            $denda = $hari_terlambat * 2000;
        }
        
        mysqli_query($conn, "UPDATE pengembalian SET status = 'disetujui', denda = '$denda' WHERE id = '$id'");
        
        mysqli_query($conn, "UPDATE peminjaman SET 
                            status = 'dikembalikan', 
                            tanggal_kembali = '$tanggal_kembali',
                            denda = '$denda'
                            WHERE id = '$peminjaman_id'");
        
        mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id = '{$pinjam['buku_id']}'");
        
        $_SESSION['success'] = "Pengembalian berhasil dikonfirmasi!" . ($denda > 0 ? " Denda: Rp " . number_format($denda, 0, ',', '.') : "");
    } else {
        $_SESSION['error'] = "Data pengembalian tidak ditemukan!";
    }
    header("Location: kelola_pengembalian.php");
    exit();
}

// ========== TOLAK PENGEMBALIAN ==========
if (isset($_GET['tolak'])) {
    $id = (int)$_GET['tolak'];
    
    $update = mysqli_query($conn, "UPDATE pengembalian SET status = 'ditolak' WHERE id = '$id'");
    
    if ($update) {
        $_SESSION['success'] = "Pengajuan pengembalian ditolak!";
    } else {
        $_SESSION['error'] = "Gagal menolak pengembalian!";
    }
    header("Location: kelola_pengembalian.php");
    exit();
}

// ========== HAPUS DATA PENGEMBALIAN ==========
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM pengembalian WHERE id = '$id'");
    $_SESSION['success'] = "Data pengembalian dihapus!";
    header("Location: kelola_pengembalian.php");
    exit();
}

// ========== FILTER STATUS ==========
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'pending';
$where = "";
if ($filter == 'pending') {
    $where = "WHERE peng.status = 'pending'";
} elseif ($filter == 'disetujui') {
    $where = "WHERE peng.status = 'disetujui'";
} elseif ($filter == 'ditolak') {
    $where = "WHERE peng.status = 'ditolak'";
}

// ========== AMBIL DATA PENGEMBALIAN ==========
$query = mysqli_query($conn, "
    SELECT peng.*, 
           u.nama_lengkap as member_nama, u.username, u.nim, u.id as user_id, u.fakultas, u.prodi,
           b.judul, b.kode_buku, b.penulis,
           p.tanggal_pinjam, p.tanggal_jatuh_tempo
    FROM pengembalian peng
    JOIN users u ON peng.user_id = u.id
    JOIN buku b ON peng.buku_id = b.id
    JOIN peminjaman p ON peng.peminjaman_id = p.id
    $where
    ORDER BY peng.created_at DESC
");

// ========== STATISTIK ==========
$total_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengembalian WHERE status = 'pending'"))['total'];
$total_disetujui = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengembalian WHERE status = 'disetujui'"))['total'];
$total_ditolak = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengembalian WHERE status = 'ditolak'"))['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengembalian - Admin Perpustakaan</title>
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

        .stat-card.pending .stat-number { color: #f59e0b; }
        .stat-card.disetujui .stat-number { color: #16a34a; }
        .stat-card.ditolak .stat-number { color: #dc2626; }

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

        .status-pending {
            background: #fef3c7;
            color: #d97706;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }

        .status-disetujui {
            background: #dcfce7;
            color: #16a34a;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }

        .status-ditolak {
            background: #fee2e2;
            color: #dc2626;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }

        .btn-setujui {
            background: #10b981;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            display: inline-block;
        }

        .btn-setujui:hover {
            background: #059669;
        }

        .btn-tolak {
            background: #ef4444;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            display: inline-block;
            margin-left: 5px;
        }

        .btn-tolak:hover {
            background: #dc2626;
        }

        .btn-hapus {
            background: #64748b;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            display: inline-block;
            margin-left: 5px;
        }

        .btn-hapus:hover {
            background: #475569;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #64748b;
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
            <h1>Kelola Pengembalian Buku</h1>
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
            <div class="stat-card pending">
                <h3>Menunggu</h3>
                <div class="stat-number"><?= $total_pending ?></div>
            </div>
            <div class="stat-card disetujui">
                <h3>Disetujui</h3>
                <div class="stat-number"><?= $total_disetujui ?></div>
            </div>
            <div class="stat-card ditolak">
                <h3>Ditolak</h3>
                <div class="stat-number"><?= $total_ditolak ?></div>
            </div>
        </div>

        <!-- Filter -->
        <div class="filter">
            <a href="?filter=pending" class="<?= $filter == 'pending' ? 'active' : '' ?>">Menunggu</a>
            <a href="?filter=disetujui" class="<?= $filter == 'disetujui' ? 'active' : '' ?>">Disetujui</a>
            <a href="?filter=ditolak" class="<?= $filter == 'ditolak' ? 'active' : '' ?>">Ditolak</a>
        </div>

        <!-- Tabel -->
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Member</th>
                        <th>Username</th>
                        <th>NIM</th>
                        <th>Fakultas</th>
                        <th>Prodi</th>
                        <th>Judul Buku</th>
                        <th>Kode Buku</th>
                        <th>Tgl Pinjam</th>
                        <th>Jatuh Tempo</th>
                        <th>Tgl Pengajuan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($query) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($query)): 
                            $is_terlambat = $row['tanggal_jatuh_tempo'] < date('Y-m-d');
                            
                            // Format Fakultas
                            $fakultas_nama = '';
                            switch($row['fakultas']) {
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
                        <tr>
                            <td><?= $row['id'] ?></td>
                            <td><strong><?= htmlspecialchars($row['member_nama']) ?></strong></td>
                            <td><?= htmlspecialchars($row['username']) ?></td>
                            <td><?= htmlspecialchars($row['nim'] ?? '-') ?></td>
                            <td><?= $fakultas_nama ?></td>
                            <td><?= htmlspecialchars($row['prodi'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['judul']) ?></td>
                            <td><?= $row['kode_buku'] ?></td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal_pinjam'])) ?></td>
                            <td style="<?= $is_terlambat ? 'color:#dc2626; font-weight:bold;' : '' ?>">
                                <?= date('d/m/Y', strtotime($row['tanggal_jatuh_tempo'])) ?>
                                <?php if ($is_terlambat): ?>
                                    <br><small style="color:#dc2626;">Terlambat</small>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                            <td>
                                <?php if ($row['status'] == 'pending'): ?>
                                    <span class="status-pending">Menunggu</span>
                                <?php elseif ($row['status'] == 'disetujui'): ?>
                                    <span class="status-disetujui">Disetujui</span>
                                <?php else: ?>
                                    <span class="status-ditolak">Ditolak</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['status'] == 'pending'): ?>
                                    <a href="?setujui=<?= $row['id'] ?>" class="btn-setujui" onclick="return confirm('Setujui pengembalian buku ini?')">Setujui</a>
                                    <a href="?tolak=<?= $row['id'] ?>" class="btn-tolak" onclick="return confirm('Tolak pengembalian buku ini?')">Tolak</a>
                                <?php else: ?>
                                    <a href="?hapus=<?= $row['id'] ?>" class="btn-hapus" onclick="return confirm('Hapus data pengembalian ini?')">Hapus</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="13" class="empty-state">Tidak ada data pengembalian</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>