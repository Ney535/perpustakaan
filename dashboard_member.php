<?php
session_start();
require_once 'config.php';

// Cek apakah sudah login sebagai member
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'member') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_nama = $_SESSION['nama_lengkap'] ?? 'Member';
$user_username = $_SESSION['username'] ?? 'member';

// Query total denda yang belum dibayar
$query_denda = "SELECT COALESCE(SUM(denda), 0) as total_denda 
                FROM peminjaman 
                WHERE user_id = '$user_id' AND status = 'dipinjam' AND denda > 0";
$result_denda = mysqli_query($conn, $query_denda);
$total_denda = mysqli_fetch_assoc($result_denda)['total_denda'] ?? 0;

// Query buku yang sedang dipinjam
$query_pinjam = "SELECT p.*, b.judul, b.penulis, b.kode_buku 
                 FROM peminjaman p
                 JOIN buku b ON p.buku_id = b.id
                 WHERE p.user_id = '$user_id' AND p.status = 'dipinjam'
                 ORDER BY p.tanggal_pinjam DESC";
$result_pinjam = mysqli_query($conn, $query_pinjam);

// Query riwayat peminjaman (sudah dikembalikan)
$query_riwayat = "SELECT p.*, b.judul, b.penulis, b.kode_buku 
                  FROM peminjaman p
                  JOIN buku b ON p.buku_id = b.id
                  WHERE p.user_id = '$user_id' AND p.status = 'dikembalikan'
                  ORDER BY p.tanggal_kembali DESC
                  LIMIT 10";
$result_riwayat = mysqli_query($conn, $query_riwayat);

// Hitung statistik
$total_dipinjam = mysqli_num_rows($result_pinjam);
$total_riwayat = mysqli_num_rows($result_riwayat);

// Hitung buku yang terlambat
$today = date('Y-m-d');
$query_terlambat = "SELECT COUNT(*) as total 
                    FROM peminjaman 
                    WHERE user_id = '$user_id' 
                    AND status = 'dipinjam' 
                    AND tanggal_jatuh_tempo < '$today'";
$result_terlambat = mysqli_query($conn, $query_terlambat);
$total_terlambat = mysqli_fetch_assoc($result_terlambat)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Member - Perpustakaan</title>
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

        /* Hamburger Menu Button */
        .hamburger {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            background: #2563eb;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 8px;
            cursor: pointer;
            z-index: 101;
            font-size: 20px;
        }

        .hamburger:hover {
            background: #1d4ed8;
        }

        /* Overlay untuk mobile */
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 99;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 260px;
            height: 100%;
            background: #2563eb;
            color: white;
            transition: all 0.3s;
            z-index: 100;
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .sidebar-header .logo {
            font-size: 32px;
        }

        .sidebar-header h3 {
            margin-top: 10px;
            font-size: 18px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 12px 25px;
            color: rgba(255,255,255,0.85);
            text-decoration: none;
            transition: all 0.3s;
            gap: 10px;
        }

        .sidebar-menu li a:hover {
            background: #1d4ed8;
            color: white;
            padding-left: 30px;
        }

        .sidebar-menu li.active a {
            background: #1d4ed8;
            border-left: 4px solid white;
            color: white;
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 20px;
            transition: all 0.3s;
        }

        /* Navbar */
        .navbar {
            background: white;
            padding: 15px 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .navbar h1 {
            font-size: 20px;
            color: #1e293b;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-name {
            color: #1e293b;
            font-weight: 600;
        }

        .btn-logout {
            background: #ef4444;
            color: white;
            padding: 8px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.3s;
        }

        .btn-logout:hover {
            background: #dc2626;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: transform 0.3s;
            border-left: 4px solid #2563eb;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .stat-info h3 {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 8px;
        }

        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #1e293b;
        }

        .stat-icon {
            font-size: 35px;
            opacity: 0.4;
        }

        /* Alert Denda */
        .fine-alert {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .fine-alert .fine-text {
            font-weight: 600;
            color: #b45309;
        }

        .pay-btn {
            background: #f59e0b;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            color: white;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
        }

        .pay-btn:hover {
            background: #d97706;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
        }

        .card-header h3 {
            color: #1e293b;
            font-size: 18px;
            font-weight: 600;
        }

        .btn-add {
            background: #2563eb;
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            transition: background 0.3s;
        }

        .btn-add:hover {
            background: #1d4ed8;
        }

        /* Book Grid */
        .book-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .book-card {
            background: #f8fafc;
            border-radius: 12px;
            padding: 18px;
            transition: transform 0.2s;
            border: 1px solid #e2e8f0;
        }

        .book-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .book-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 5px;
            color: #1e293b;
        }

        .book-author {
            color: #64748b;
            font-size: 0.8rem;
            margin-bottom: 10px;
        }

        .book-meta {
            display: flex;
            justify-content: space-between;
            margin: 12px 0;
            font-size: 0.75rem;
        }

        .due-date {
            color: #f59e0b;
            font-weight: 500;
        }

        .overdue {
            color: #ef4444;
            font-weight: 600;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-badge.borrowed {
            background: #fef3c7;
            color: #b45309;
        }

        .btn-return {
            background: #2563eb;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            font-weight: 600;
            margin-top: 8px;
            transition: background 0.3s;
        }

        .btn-return:hover {
            background: #1d4ed8;
        }

        /* Tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th,
        .data-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        .data-table th {
            background: #f8fafc;
            color: #1e293b;
            font-weight: 600;
        }

        .data-table tr:hover {
            background: #f8fafc;
        }

        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-tepat {
            background: #dcfce7;
            color: #16a34a;
        }

        .badge-terlambat {
            background: #fee2e2;
            color: #dc2626;
        }

        /* Mobile Styles */
        @media (max-width: 768px) {
            .hamburger {
                display: block;
            }
            
            .sidebar {
                left: -260px;
            }
            
            .sidebar.show {
                left: 0;
            }
            
            .main-content {
                margin-left: 0;
                padding-top: 60px;
            }
            
            .overlay.show {
                display: block;
            }
            
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 15px;
            }
            
            .stat-card {
                padding: 15px;
            }
            
            .stat-number {
                font-size: 22px;
            }
            
            .book-grid {
                grid-template-columns: 1fr;
            }
            
            .data-table th,
            .data-table td {
                padding: 8px 10px;
                font-size: 12px;
            }
            
            .card-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <!-- Hamburger Menu Button -->
    <button class="hamburger" onclick="toggleSidebar()">☰</button>
    
    <!-- Overlay -->
    <div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo">📚</div>
            <h3>Member Area</h3>
            <p style="font-size: 12px; opacity: 0.8;">Perpustakaan Digital</p>
        </div>
        <ul class="sidebar-menu">
            <li class="active">
                <a href="dashboard_member.php">
                    <span>📊</span> Dashboard
                </a>
            </li>
            <li>
                <a href="daftar_buku.php">
                    <span>📖</span> Daftar Buku
                </a>
            </li>
            <li>
                <a href="riwayat_peminjaman.php">
                    <span>📜</span> Riwayat Peminjaman
                </a>
            </li>
            <li>
                <a href="profil_member.php">
                    <span>👤</span> Profil
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="navbar">
            <h1>Dashboard Member</h1>
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($user_nama); ?></span>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Sedang Dipinjam</h3>
                    <div class="stat-number"><?php echo $total_dipinjam; ?></div>
                </div>
                <div class="stat-icon">📖</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Riwayat Peminjaman</h3>
                    <div class="stat-number"><?php echo $total_riwayat; ?></div>
                </div>
                <div class="stat-icon">📜</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Buku Terlambat</h3>
                    <div class="stat-number"><?php echo $total_terlambat; ?></div>
                </div>
                <div class="stat-icon">⏰</div>
            </div>
        </div>

        <!-- Alert Denda -->
        <?php if ($total_denda > 0): ?>
        <div class="fine-alert" id="fineAlert">
            <span class="fine-text">⚠️ Anda memiliki denda sebesar Rp <?php echo number_format($total_denda, 0, ',', '.'); ?>. Segera lunasi untuk meminjam kembali.</span>
            <button class="pay-btn" onclick="window.location.href='bayar_denda.php'">Bayar Denda</button>
        </div>
        <?php endif; ?>

        <!-- Buku yang Sedang Dipinjam -->
        <div class="card">
            <div class="card-header">
                <h3>Buku yang Sedang Dipinjam</h3>
                <a href="daftar_buku.php" class="btn-add">+ Pinjam Buku</a>
            </div>
            <?php if ($total_dipinjam > 0): ?>
            <div class="book-grid">
                <?php while($pinjam = mysqli_fetch_assoc($result_pinjam)): 
                    $jatuh_tempo = $pinjam['tanggal_jatuh_tempo'];
                    $is_overdue = ($jatuh_tempo < $today);
                    ?>
                <div class="book-card">
                    <div class="book-title"><?php echo htmlspecialchars($pinjam['judul']); ?></div>
                    <div class="book-author"><?php echo htmlspecialchars($pinjam['penulis']); ?></div>
                    <div class="book-meta">
                        <span>Pinjam: <?php echo date('d/m/Y', strtotime($pinjam['tanggal_pinjam'])); ?></span>
                        <span class="<?php echo $is_overdue ? 'overdue' : 'due-date'; ?>">
                            Jatuh tempo: <?php echo date('d/m/Y', strtotime($jatuh_tempo)); ?>
                            <?php if($is_overdue): ?> (Terlambat) <?php endif; ?>
                        </span>
                    </div>
                    <div class="book-meta">
                        <span class="status-badge borrowed">Dipinjam</span>
                        <?php if($pinjam['denda'] > 0): ?>
                        <span style="color:#ef4444; font-size:12px;">Denda: Rp <?php echo number_format($pinjam['denda'], 0, ',', '.'); ?></span>
                        <?php endif; ?>
                    </div>
                    <button class="btn-return" onclick="returnBook(<?php echo $pinjam['id']; ?>)">Kembalikan Buku</button>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p style="text-align: center; padding: 30px;">Tidak ada buku yang sedang dipinjam.</p>
            <?php endif; ?>
        </div>

        <!-- Riwayat Peminjaman -->
        <div class="card">
            <div class="card-header">
                <h3>Riwayat Peminjaman Terakhir</h3>
                <a href="riwayat_peminjaman.php" class="btn-add">Lihat Semua</a>
            </div>
            <?php if ($total_riwayat > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode Buku</th>
                        <th>Judul Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Tanggal Kembali</th>
                        <th>Denda</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($result_riwayat, 0);
                    while($riwayat = mysqli_fetch_assoc($result_riwayat)): 
                        $status_class = ($riwayat['denda'] > 0) ? 'badge-terlambat' : 'badge-tepat';
                        $status_text = ($riwayat['denda'] > 0) ? 'Terlambat' : 'Tepat Waktu';
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($riwayat['kode_buku']); ?></td>
                        <td><?php echo htmlspecialchars($riwayat['judul']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($riwayat['tanggal_pinjam'])); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($riwayat['tanggal_kembali'])); ?></td>
                        <td>Rp <?php echo number_format($riwayat['denda'], 0, ',', '.'); ?></td>
                        <td><span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            <table>
            <?php else: ?>
            <p style="text-align: center; padding: 30px;">Belum ada riwayat peminjaman.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }
        
        function returnBook(peminjamanId) {
            if(confirm('Apakah Anda yakin ingin mengembalikan buku ini?')) {
                window.location.href = 'proses_kembali.php?id=' + peminjamanId;
            }
        }
        
        // Tutup sidebar saat resize ke desktop
        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            if (window.innerWidth > 768) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            }
        });
    </script>
</body>
</html>