<?php
session_start();
require_once 'config.php';

// Cek login admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// ========== PROSES PENGEMBALIAN ==========
if (isset($_GET['kembalikan'])) {
    $id = (int)$_GET['kembalikan'];
    
    $query = mysqli_query($conn, "SELECT * FROM peminjaman WHERE id='$id'");
    $pinjam = mysqli_fetch_assoc($query);
    
    if ($pinjam && $pinjam['status'] == 'dipinjam') {
        $tanggal_kembali = date('Y-m-d');
        $jatuh_tempo = $pinjam['tanggal_jatuh_tempo'];
        
        $denda = 0;
        $hari_terlambat = 0;
        if ($tanggal_kembali > $jatuh_tempo) {
            $selisih = strtotime($tanggal_kembali) - strtotime($jatuh_tempo);
            $hari_terlambat = ceil($selisih / (60 * 60 * 24));
            $denda = $hari_terlambat * 2000;
        }
        
        $update = "UPDATE peminjaman SET 
                    status = 'dikembalikan', 
                    tanggal_kembali = '$tanggal_kembali',
                    denda = '$denda'
                  WHERE id = '$id'";
        
        if (mysqli_query($conn, $update)) {
            mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id = '{$pinjam['buku_id']}'");
            
            if ($denda > 0) {
                $_SESSION['success'] = "Buku dikembalikan! Terlambat $hari_terlambat hari, Denda Rp " . number_format($denda, 0, ',', '.');
            } else {
                $_SESSION['success'] = "Buku berhasil dikembalikan!";
            }
        } else {
            $_SESSION['error'] = "Gagal mengembalikan buku: " . mysqli_error($conn);
        }
    } else {
        $_SESSION['error'] = "Data peminjaman tidak ditemukan atau sudah dikembalikan!";
    }
    
    header("Location: kelola_peminjaman.php");
    exit();
}

// ========== HAPUS PEMINJAMAN ==========
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM peminjaman WHERE id='$id'");
    $_SESSION['success'] = "Data peminjaman dihapus!";
    header("Location: kelola_peminjaman.php");
    exit();
}

// ========== EDIT DENDA ==========
if (isset($_GET['edit_denda'])) {
    $id = (int)$_GET['edit_denda'];
    $denda_baru = (int)$_GET['denda'];
    mysqli_query($conn, "UPDATE peminjaman SET denda = $denda_baru WHERE id = $id");
    $_SESSION['success'] = "Denda berhasil diperbarui!";
    header("Location: kelola_peminjaman.php");
    exit();
}

// ========== FILTER ==========
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'semua';
$where = "";
if ($status_filter == 'dipinjam') $where = "WHERE p.status = 'dipinjam'";
if ($status_filter == 'dikembalikan') $where = "WHERE p.status = 'dikembalikan'";

// ========== STATISTIK ==========
$total_pinjam = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status='dipinjam'"))['total'];
$total_kembali = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status='dikembalikan'"))['total'];
$total_terlambat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status='dipinjam' AND tanggal_jatuh_tempo < CURDATE()"))['total'];
$total_denda_keseluruhan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(denda), 0) as total FROM peminjaman WHERE denda > 0"))['total'];

// ========== AMBIL DATA dengan FAKULTAS, PRODI, dan NIM ==========
$query = mysqli_query($conn, "
    SELECT p.*, u.nama_lengkap, u.nim, u.fakultas, u.prodi, b.judul, b.kode_buku
    FROM peminjaman p
    JOIN users u ON p.user_id = u.id
    JOIN buku b ON p.buku_id = b.id
    $where
    ORDER BY p.tanggal_pinjam DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Peminjaman</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f4f8; padding: 20px; }
        .container { max-width: 1600px; margin: 0 auto; }
        .header { background: white; padding: 15px 20px; border-radius: 12px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        h1 { color: #1e293b; font-size: 24px; }
        .btn-back { background: #6c757d; color: white; padding: 8px 15px; border-radius: 8px; text-decoration: none; }
        
        .stats { display: flex; gap: 20px; margin-bottom: 20px; flex-wrap: wrap; }
        .stat-card { background: white; padding: 15px 25px; border-radius: 12px; text-align: center; flex: 1; min-width: 150px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-left: 4px solid #2563eb; }
        .stat-number { font-size: 28px; font-weight: bold; color: #1e293b; }
        .stat-card.pinjam .stat-number { color: #e67e22; }
        .stat-card.kembali .stat-number { color: #16a34a; }
        .stat-card.terlambat .stat-number { color: #dc2626; }
        .stat-card.denda .stat-number { color: #f59e0b; }
        
        .filter { background: white; padding: 15px 20px; border-radius: 12px; margin-bottom: 20px; display: flex; gap: 15px; align-items: center; flex-wrap: wrap; }
        .filter select { padding: 8px 15px; border-radius: 8px; border: 1px solid #cbd5e1; }
        .filter button { padding: 8px 20px; background: #2563eb; color: white; border: none; border-radius: 8px; cursor: pointer; }
        .filter button:hover { background: #1d4ed8; }
        
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        th { background: #1e293b; color: white; padding: 10px 12px; text-align: left; font-size: 12px; }
        td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; font-size: 12px; }
        tr:hover { background: #f8fafc; }
        
        .status-dipinjam { background: #fef3c7; color: #d97706; padding: 4px 10px; border-radius: 20px; font-size: 12px; display: inline-block; }
        .status-dikembalikan { background: #dcfce7; color: #16a34a; padding: 4px 10px; border-radius: 20px; font-size: 12px; display: inline-block; }
        .status-terlambat { background: #fee2e2; color: #dc2626; padding: 4px 10px; border-radius: 20px; font-size: 12px; display: inline-block; }
        
        .btn-kembali { background: #10b981; color: white; padding: 5px 12px; border-radius: 5px; text-decoration: none; font-size: 12px; display: inline-block; }
        .btn-kembali:hover { background: #059669; }
        .btn-hapus { background: #ef4444; color: white; padding: 5px 12px; border-radius: 5px; text-decoration: none; font-size: 12px; display: inline-block; margin-left: 5px; }
        .btn-hapus:hover { background: #dc2626; }
        .btn-edit-denda { background: #f59e0b; color: white; padding: 5px 10px; border-radius: 5px; text-decoration: none; font-size: 11px; display: inline-block; margin-left: 5px; }
        .btn-edit-denda:hover { background: #d97706; }
        
        .alert { padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #dcfce7; color: #16a34a; border-left: 4px solid #16a34a; }
        .alert-error { background: #fee2e2; color: #dc2626; border-left: 4px solid #dc2626; }
        
        .tgl-kembali { font-family: monospace; }
        .denda-text { font-weight: bold; }
        .denda-positif { color: #dc2626; }
        .denda-nol { color: #16a34a; }
        
        .fakultas-text { font-size: 12px; color: #1e293b; }
        
        @media (max-width: 768px) { 
            th, td { font-size: 10px; padding: 6px; }
            .stats { flex-direction: column; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Kelola Peminjaman</h1>
        <a href="dashboard_admin.php" class="btn-back">Kembali ke Dashboard</a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?= $_SESSION['error'] ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="stats">
        <div class="stat-card pinjam"><h3>Sedang Dipinjam</h3><div class="stat-number"><?= $total_pinjam ?></div></div>
        <div class="stat-card kembali"><h3>Sudah Dikembalikan</h3><div class="stat-number"><?= $total_kembali ?></div></div>
        <div class="stat-card terlambat"><h3>Terlambat</h3><div class="stat-number"><?= $total_terlambat ?></div></div>
        <div class="stat-card denda"><h3>Total Denda</h3><div class="stat-number">Rp <?= number_format($total_denda_keseluruhan, 0, ',', '.') ?></div></div>
    </div>

    <div class="filter">
        <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
            <select name="status">
                <option value="semua" <?= $status_filter == 'semua' ? 'selected' : '' ?>>Semua Status</option>
                <option value="dipinjam" <?= $status_filter == 'dipinjam' ? 'selected' : '' ?>>Sedang Dipinjam</option>
                <option value="dikembalikan" <?= $status_filter == 'dikembalikan' ? 'selected' : '' ?>>Sudah Dikembalikan</option>
            </select>
            <button type="submit">Filter</button>
            <a href="kelola_peminjaman.php" style="padding: 6px 12px; background:#ef4444; color:white; border-radius:5px; text-decoration:none;">Reset</a>
        </form>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>NIM</th>
                    <th>Fakultas</th>
                    <th>Program Studi</th>
                    <th>Judul Buku</th>
                    <th>Kode Buku</th>
                    <th>Tgl Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Tgl Kembali</th>
                    <th>Status</th>
                    <th>Denda</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($query) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($query)): 
                        $is_terlambat = ($row['status'] == 'dipinjam' && $row['tanggal_jatuh_tempo'] < date('Y-m-d'));
                        $denda = (int)$row['denda'];
                        $is_denda = ($denda > 0);
                        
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
                            default: $fakultas_nama = $row['fakultas'] ?? '-';
                        }
                    ?>
                    <tr style="<?= $is_denda ? 'background: #fffbeb;' : '' ?>">
                        <td><?= $row['id'] ?></td>
                        <td><strong><?= htmlspecialchars($row['nama_lengkap']) ?></strong></td>
                        <td><?= htmlspecialchars($row['nim'] ?? '-') ?></td>
                        <td class="fakultas-text"><?= $fakultas_nama ?></td>
                        <td><?= htmlspecialchars($row['prodi'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['judul']) ?></td>
                        <td><?= $row['kode_buku'] ?></td>
                        <td><?= date('d/m/Y', strtotime($row['tanggal_pinjam'])) ?></td>
                        <td>
                            <?= date('d/m/Y', strtotime($row['tanggal_jatuh_tempo'])) ?>
                            <?php if ($is_terlambat): ?>
                                <br><small style="color:#dc2626;">Lewat tempo</small>
                            <?php endif; ?>
                        </td>
                        <td class="tgl-kembali">
                            <?php if ($row['tanggal_kembali']): ?>
                                <?= date('d/m/Y', strtotime($row['tanggal_kembali'])) ?>
                            <?php else: ?>
                                <span style="color:#dc2626;">Belum</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['status'] == 'dikembalikan'): ?>
                                <span class="status-dikembalikan">Dikembalikan</span>
                            <?php elseif ($is_terlambat): ?>
                                <span class="status-terlambat">Terlambat</span>
                            <?php else: ?>
                                <span class="status-dipinjam">Dipinjam</span>
                            <?php endif; ?>
                        </td>
                        <td class="denda-text">
                            <?php if ($denda > 0): ?>
                                <span class="denda-positif">Rp <?= number_format($denda, 0, ',', '.') ?></span>
                                <br>
                                <a href="#" class="btn-edit-denda" onclick="editDenda(<?= $row['id'] ?>, <?= $denda ?>)">Edit</a>
                            <?php else: ?>
                                <span class="denda-nol">Rp 0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['status'] == 'dipinjam'): ?>
                                <a href="?kembalikan=<?= $row['id'] ?>" class="btn-kembali" onclick="return confirm('Kembalikan buku ini?')">Kembalikan</a>
                            <?php endif; ?>
                            <a href="?hapus=<?= $row['id'] ?>" class="btn-hapus" onclick="return confirm('Hapus data ini?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="13" style="text-align:center; padding:40px;">Belum ada data peminjaman</td>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="modalDenda" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; justify-content:center; align-items:center;">
        <div style="background:white; padding:25px; border-radius:15px; width:350px;">
            <h3 style="margin-bottom:15px;">Edit Denda</h3>
            <form method="GET" action="">
                <input type="hidden" name="edit_denda" id="edit_denda_id">
                <div style="margin-bottom:15px;">
                    <label>Nominal Denda (Rp)</label>
                    <input type="number" name="denda" id="edit_denda_nominal" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:8px;">
                </div>
                <div style="display:flex; gap:10px;">
                    <button type="submit" style="background:#f59e0b; color:white; padding:8px 16px; border:none; border-radius:8px; cursor:pointer;">Simpan</button>
                    <button type="button" style="background:#6c757d; color:white; padding:8px 16px; border:none; border-radius:8px; cursor:pointer;" onclick="tutupModal()">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editDenda(id, denda) {
            document.getElementById('edit_denda_id').value = id;
            document.getElementById('edit_denda_nominal').value = denda;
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