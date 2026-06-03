<?php
session_start();
require_once 'config.php';

// Cek apakah sudah login sebagai admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Ambil data admin dari session
$admin_nama = $_SESSION['admin_nama'] ?? 'Admin';
$admin_username = $_SESSION['admin_username'] ?? 'admin';

// Ambil statistik
$total_buku = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM buku"))['total'] ?? 0;
$total_member = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role='member'"))['total'] ?? 0;
$total_admin = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM admin"))['total'] ?? 0;
$total_pinjam = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status='dipinjam'"))['total'] ?? 0;
$total_kembali = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status='dikembalikan'"))['total'] ?? 0;

// Ambil statistik denda
$total_denda = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(denda), 0) as total FROM peminjaman WHERE denda > 0"))['total'] ?? 0;
$total_belum_bayar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE denda > 0"))['total'] ?? 0;

// Ambil daftar buku terbaru
$buku_query = "SELECT * FROM buku ORDER BY id DESC LIMIT 5";
$buku_result = mysqli_query($conn, $buku_query);

// Ambil daftar member terbaru
$member_query = "SELECT * FROM users WHERE role='member' ORDER BY id DESC LIMIT 5";
$member_result = mysqli_query($conn, $member_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Perpustakaan</title>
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

        /* Sidebar - Warna Biru Solid */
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
            font-size: 40px;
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
            font-size: 40px;
            opacity: 0.4;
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
            border-bottom: 2px solid #e2e8f0;
        }

        .card-header h3 {
            color: #1e293b;
            font-size: 18px;
        }

        .btn-add {
            background: #2563eb;
            color: white;
            padding: 8px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            transition: background 0.3s;
        }

        .btn-add:hover {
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

        .badge-admin {
            background: #fee2e2;
            color: #dc2626;
        }

        .badge-member {
            background: #dcfce7;
            color: #16a34a;
        }

        .btn-edit {
            background: #3b82f6;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            transition: background 0.3s;
        }

        .btn-edit:hover {
            background: #2563eb;
        }

        .btn-delete {
            background: #ef4444;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            transition: background 0.3s;
        }

        .btn-delete:hover {
            background: #dc2626;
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
            
            .stat-icon {
                font-size: 30px;
            }
            
            .card-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
            
            .data-table th,
            .data-table td {
                padding: 8px 10px;
                font-size: 12px;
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
            <h3>Admin Panel</h3>
            <p style="font-size: 12px; opacity: 0.8;">Perpustakaan Digital</p>
        </div>
        <ul class="sidebar-menu">
            <li class="active">
                <a href="dashboard_admin.php">
                    <span>📊</span> Dashboard
                </a>
            </li>
            <li>
                <a href="kelola_buku.php">
                    <span>📖</span> Kelola Buku
                </a>
            </li>
            <li>
                <a href="kelola_member.php">
                    <span>👥</span> Kelola Member
                </a>
            </li>
            <li>
                <a href="kelola_admin.php">
                    <span>👑</span> Kelola Admin
                </a>
            </li>
            <li>
                <a href="kelola_peminjaman.php">
                    <span>🔄</span> Peminjaman
                </a>
            </li>
            <li>
                <a href="kelola_pengembalian.php">
                    <span>📦</span> Pengembalian
                </a>
            </li>
            <li>
                <a href="kelola_denda.php">
                    <span>💰</span> Kelola Denda
                </a>
            </li>
            <li>
                <a href="laporan.php">
                    <span>📊</span> Laporan
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="navbar">
            <h1>Dashboard Admin</h1>
            <div class="user-info">
                <span class="user-name">👑 <?php echo htmlspecialchars($admin_nama); ?></span>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Buku</h3>
                    <div class="stat-number"><?php echo $total_buku; ?></div>
                </div>
                <div class="stat-icon">📖</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Member</h3>
                    <div class="stat-number"><?php echo $total_member; ?></div>
                </div>
                <div class="stat-icon">👥</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Admin</h3>
                    <div class="stat-number"><?php echo $total_admin; ?></div>
                </div>
                <div class="stat-icon">👑</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Buku Dipinjam</h3>
                    <div class="stat-number"><?php echo $total_pinjam; ?></div>
                </div>
                <div class="stat-icon">📕</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Buku Kembali</h3>
                    <div class="stat-number"><?php echo $total_kembali; ?></div>
                </div>
                <div class="stat-icon">✅</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Denda</h3>
                    <div class="stat-number">Rp <?php echo number_format($total_denda, 0, ',', '.'); ?></div>
                </div>
                <div class="stat-icon">💰</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Denda Belum Bayar</h3>
                    <div class="stat-number"><?php echo $total_belum_bayar; ?></div>
                </div>
                <div class="stat-icon">⚠️</div>
            </div>
        </div>

        <!-- Daftar Buku Terbaru -->
        <div class="card">
            <div class="card-header">
                <h3>📚 Buku Terbaru</h3>
                <a href="kelola_buku.php" class="btn-add">Lihat Semua</a>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kode Buku</th>
                        <th>Judul</th>
                        <th>Pengarang</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($buku_result) > 0): ?>
                        <?php while($buku = mysqli_fetch_assoc($buku_result)): ?>
                        <tr>
                            <td><?php echo $buku['id']; ?></td>
                            <td><?php echo htmlspecialchars($buku['kode_buku']); ?></td>
                            <td><?php echo htmlspecialchars($buku['judul']); ?></td>
                            <td><?php echo htmlspecialchars($buku['penulis']); ?></td>
                            <td><?php echo $buku['stok']; ?></td>
                            <td>
                                <a href="edit_buku.php?id=<?php echo $buku['id']; ?>" class="btn-edit">Edit</a>
                                <a href="hapus_buku.php?id=<?php echo $buku['id']; ?>" class="btn-delete" onclick="return confirm('Yakin hapus?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center;">Belum ada data buku</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Daftar Member Terbaru -->
        <div class="card">
            <div class="card-header">
                <h3>👥 Member Terbaru</h3>
                <a href="kelola_member.php" class="btn-add">Lihat Semua</a>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($member_result) > 0): ?>
                        <?php while($member = mysqli_fetch_assoc($member_result)): ?>
                        <tr>
                            <td><?php echo $member['id']; ?></td>
                            <td><?php echo htmlspecialchars($member['username']); ?></td>
                            <td><?php echo htmlspecialchars($member['nama_lengkap']); ?></td>
                            <td><?php echo htmlspecialchars($member['email']); ?></td>
                            <td><span class="badge badge-member">Member</span></td>
                            <td>
                                <a href="edit_member.php?id=<?php echo $member['id']; ?>" class="btn-edit">Edit</a>
                                <a href="hapus_member.php?id=<?php echo $member['id']; ?>" class="btn-delete" onclick="return confirm('Yakin hapus?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center;">Belum ada data member</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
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