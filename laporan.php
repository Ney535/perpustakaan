<?php
session_start();
require_once 'config.php';

// Pastikan hanya Admin yang bisa akses
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Ambil filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'semua';
$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');
$minggu_ke = isset($_GET['minggu_ke']) ? (int)$_GET['minggu_ke'] : date('W');

// Bangun query berdasarkan filter
$where = "";
$judul_filter = "Semua Data";

if ($filter == 'mingguan') {
    $start_of_week = date('Y-m-d', strtotime($tahun . 'W' . str_pad($minggu_ke, 2, '0', STR_PAD_LEFT)));
    $end_of_week = date('Y-m-d', strtotime($start_of_week . ' +6 days'));
    $where = "WHERE p.tanggal_pinjam BETWEEN '$start_of_week' AND '$end_of_week'";
    $judul_filter = "Minggu ke-$minggu_ke Tahun $tahun ($start_of_week s/d $end_of_week)";
} elseif ($filter == 'bulanan') {
    $where = "WHERE MONTH(p.tanggal_pinjam) = $bulan AND YEAR(p.tanggal_pinjam) = $tahun";
    $nama_bulan = date('F', mktime(0, 0, 0, $bulan, 1));
    $judul_filter = "Bulan $nama_bulan Tahun $tahun";
}

// Ambil data detail transaksi dengan tambahan fakultas, prodi, dan NIM
$query_laporan = "SELECT p.*, u.nama_lengkap, u.nim, u.fakultas, u.prodi, b.judul, b.kode_buku 
                  FROM peminjaman p 
                  JOIN users u ON p.user_id = u.id 
                  JOIN buku b ON p.buku_id = b.id 
                  $where
                  ORDER BY p.tanggal_pinjam DESC";
$laporan = mysqli_query($conn, $query_laporan);

// Debug: cek apakah query berhasil
if (!$laporan) {
    echo "Error query: " . mysqli_error($conn);
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Perpustakaan</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f4f8;
        }

        .navbar {
            background: white;
            padding: 15px 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .navbar-brand {
            font-size: 20px;
            font-weight: bold;
            color: #1e293b;
        }

        .navbar-menu a {
            color: #1e293b;
            text-decoration: none;
            margin-left: 15px;
            padding: 8px 15px;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .navbar-menu a:hover {
            background: #e2e8f0;
        }

        .btn-print {
            background: #2563eb;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            margin-left: 10px;
        }

        .btn-print:hover {
            background: #1d4ed8;
        }

        .main-content {
            max-width: 1500px;
            margin: 0 auto;
            padding: 20px;
        }

        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .filter-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .filter-group label {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
        }

        .filter-group select {
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            background: white;
        }

        .btn-filter {
            background: #2563eb;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            cursor: pointer;
        }

        .btn-filter:hover {
            background: #1d4ed8;
        }

        .btn-reset {
            background: #ef4444;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .card-header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }

        .card-header h2 {
            color: #1e293b;
            font-size: 22px;
            margin-bottom: 5px;
        }

        .card-header p {
            color: #64748b;
            font-size: 14px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .data-table th,
        .data-table td {
            padding: 8px 10px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        .data-table th {
            background: #f8fafc;
            color: #1e293b;
            font-weight: 600;
            font-size: 12px;
        }

        .data-table td {
            font-size: 11px;
        }

        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }

        .badge-dipinjam {
            background: #fef3c7;
            color: #d97706;
        }

        .badge-dikembalikan {
            background: #dcfce7;
            color: #16a34a;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #64748b;
        }

        .fakultas-text {
            font-size: 11px;
            color: #64748b;
        }

        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            .navbar, .filter-section {
                display: none;
            }
            .main-content {
                padding: 0;
                margin: 0;
            }
            .card {
                box-shadow: none;
                padding: 0;
            }
            .data-table th {
                background: #e2e8f0;
            }
        }

        @media (max-width: 768px) {
            .data-table th, .data-table td {
                padding: 4px 6px;
                font-size: 9px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">Laporan Perpustakaan</div>
        <div class="navbar-menu">
            <a href="dashboard_admin.php">Dashboard</a>
            <a href="kelola_buku.php">Buku</a>
            <button onclick="window.print()" class="btn-print">Cetak Laporan</button>
            <a href="logout.php" style="color: #ef4444;">Logout</a>
        </div>
    </nav>

    <div class="main-content">
        <!-- Filter -->
        <div class="filter-section">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>Filter Laporan</label>
                    <select name="filter" onchange="this.form.submit()">
                        <option value="semua" <?= $filter == 'semua' ? 'selected' : '' ?>>Semua Data</option>
                        <option value="mingguan" <?= $filter == 'mingguan' ? 'selected' : '' ?>>Mingguan</option>
                        <option value="bulanan" <?= $filter == 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                    </select>
                </div>

                <?php if ($filter == 'mingguan'): ?>
                <div class="filter-group">
                    <label>Tahun</label>
                    <select name="tahun">
                        <?php for($y = 2023; $y <= date('Y'); $y++): ?>
                            <option value="<?= $y ?>" <?= $tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Minggu ke-</label>
                    <select name="minggu_ke">
                        <?php for($w = 1; $w <= 52; $w++): ?>
                            <option value="<?= $w ?>" <?= $minggu_ke == $w ? 'selected' : '' ?>>Minggu ke-<?= $w ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <button type="submit" class="btn-filter">Tampilkan</button>
                </div>
                <?php endif; ?>

                <?php if ($filter == 'bulanan'): ?>
                <div class="filter-group">
                    <label>Bulan</label>
                    <select name="bulan">
                        <option value="1" <?= $bulan == 1 ? 'selected' : '' ?>>Januari</option>
                        <option value="2" <?= $bulan == 2 ? 'selected' : '' ?>>Februari</option>
                        <option value="3" <?= $bulan == 3 ? 'selected' : '' ?>>Maret</option>
                        <option value="4" <?= $bulan == 4 ? 'selected' : '' ?>>April</option>
                        <option value="5" <?= $bulan == 5 ? 'selected' : '' ?>>Mei</option>
                        <option value="6" <?= $bulan == 6 ? 'selected' : '' ?>>Juni</option>
                        <option value="7" <?= $bulan == 7 ? 'selected' : '' ?>>Juli</option>
                        <option value="8" <?= $bulan == 8 ? 'selected' : '' ?>>Agustus</option>
                        <option value="9" <?= $bulan == 9 ? 'selected' : '' ?>>September</option>
                        <option value="10" <?= $bulan == 10 ? 'selected' : '' ?>>Oktober</option>
                        <option value="11" <?= $bulan == 11 ? 'selected' : '' ?>>November</option>
                        <option value="12" <?= $bulan == 12 ? 'selected' : '' ?>>Desember</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Tahun</label>
                    <select name="tahun">
                        <?php for($y = 2023; $y <= date('Y'); $y++): ?>
                            <option value="<?= $y ?>" <?= $tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <button type="submit" class="btn-filter">Tampilkan</button>
                </div>
                <?php endif; ?>

                <?php if ($filter != 'semua'): ?>
                <div class="filter-group">
                    <a href="laporan.php" class="btn-reset">Reset</a>
                </div>
                <?php endif; ?>
            </form>
        </div>

        <!-- Tabel Laporan -->
        <div class="card">
            <div class="card-header">
                <h2>LAPORAN TRANSAKSI PEMINJAMAN</h2>
                <p><?= $judul_filter ?></p>
                <p>Tanggal Cetak: <?= date('d/m/Y H:i:s') ?></p>
            </div>

            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Member</th>
                            <th>NIM</th>
                            <th>Fakultas</th>
                            <th>Program Studi</th>
                            <th>Judul Buku</th>
                            <th>Kode Buku</th>
                            <th>Tgl Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th>Tgl Kembali</th>
                            <th>Denda</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($laporan) > 0): ?>
                            <?php $no = 1; while($row = mysqli_fetch_assoc($laporan)): ?>
                                <?php
                                $status_class = ($row['status'] == 'dipinjam') ? 'badge-dipinjam' : 'badge-dikembalikan';
                                $status_text = ($row['status'] == 'dipinjam') ? 'Dipinjam' : 'Dikembalikan';
                                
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
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($row['nim'] ?? '-') ?></td>
                                    <td class="fakultas-text"><?= $fakultas_nama ?></td>
                                    <td><?= htmlspecialchars($row['prodi'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($row['judul']) ?></td>
                                    <td><?= htmlspecialchars($row['kode_buku']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($row['tanggal_pinjam'])) ?></td>
                                    <td><?= date('d/m/Y', strtotime($row['tanggal_jatuh_tempo'])) ?></td>
                                    <td><?= $row['tanggal_kembali'] ? date('d/m/Y', strtotime($row['tanggal_kembali'])) : '-' ?></td>
                                    <td>
                                        <?php if ($row['denda'] > 0): ?>
                                            Rp <?= number_format($row['denda'], 0, ',', '.') ?>
                                        <?php else: ?>
                                            Rp 0
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?= $status_class ?>"><?= $status_text ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="12" style="text-align:center; padding:40px;">Tidak ada data transaksi</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>