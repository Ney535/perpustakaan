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

// ========== TAMPILKAN PESAN SESSION ==========
$success_msg = $_SESSION['success'] ?? '';
$error_msg = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// ========== AMBIL DATA PROFIL MEMBER ==========
$query = "SELECT * FROM users WHERE id = $user_id AND role = 'member'";
$result = mysqli_query($conn, $query);
$member = mysqli_fetch_assoc($result);

if (!$member) {
    $_SESSION['error'] = "Data member tidak ditemukan!";
    header("Location: dashboard_member.php");
    exit();
}

// ========== HITUNG STATISTIK ==========
$query_pinjam = "SELECT COUNT(*) as total FROM peminjaman WHERE user_id = $user_id AND status = 'dipinjam'";
$result_pinjam = mysqli_query($conn, $query_pinjam);
$total_dipinjam = mysqli_fetch_assoc($result_pinjam)['total'];

$query_riwayat = "SELECT COUNT(*) as total FROM peminjaman WHERE user_id = $user_id AND status = 'dikembalikan'";
$result_riwayat = mysqli_query($conn, $query_riwayat);
$total_riwayat = mysqli_fetch_assoc($result_riwayat)['total'];

$query_denda = "SELECT SUM(denda) as total FROM peminjaman WHERE user_id = $user_id AND denda > 0";
$result_denda = mysqli_query($conn, $query_denda);
$total_denda = mysqli_fetch_assoc($result_denda)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Member - Perpustakaan</title>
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
            overflow-y: auto;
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

        /* Dropdown */
        .sidebar-menu li.has-dropdown > a::after {
            content: "▼";
            margin-left: auto;
            font-size: 10px;
            transition: transform 0.3s;
        }

        .sidebar-menu li.has-dropdown.open > a::after {
            transform: rotate(180deg);
        }

        .dropdown-menu {
            list-style: none;
            padding-left: 45px;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
            background: rgba(0,0,0,0.2);
        }

        .sidebar-menu li.open .dropdown-menu {
            max-height: 300px;
        }

        .dropdown-menu li a {
            padding: 10px 25px;
            font-size: 14px;
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 20px;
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
        }

        .btn-logout:hover {
            background: #dc2626;
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        .close-alert {
            cursor: pointer;
            font-weight: bold;
            font-size: 18px;
        }

        /* Profile Card */
        .profile-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .profile-header {
            background: #2563eb;
            padding: 30px;
            text-align: center;
            color: white;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 48px;
            font-weight: bold;
            color: #2563eb;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .profile-name {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .profile-role {
            font-size: 14px;
            opacity: 0.9;
        }

        .profile-body {
            padding: 30px;
        }

        .info-group {
            display: flex;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
        }

        .info-label {
            width: 150px;
            font-weight: 600;
            color: #64748b;
        }

        .info-value {
            flex: 1;
            color: #1e293b;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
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
            opacity: 0.3;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .btn-edit, .btn-password {
            display: inline-block;
            padding: 12px 25px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }

        .btn-edit {
            background: #2563eb;
            color: white;
        }

        .btn-edit:hover {
            background: #1d4ed8;
        }

        .btn-password {
            background: #f59e0b;
            color: white;
        }

        .btn-password:hover {
            background: #d97706;
        }

        /* Mobile Toggle */
        .mobile-toggle {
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

        @media (max-width: 768px) {
            .mobile-toggle {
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
            .info-group {
                flex-direction: column;
            }
            .info-label {
                width: 100%;
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <button class="mobile-toggle" onclick="toggleSidebar()">☰</button>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo">📚</div>
            <h3>Member Area</h3>
            <p style="font-size: 12px;">Perpustakaan Digital</p>
        </div>
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard_member.php">Dashboard</a>
            </li>
            <li class="has-dropdown" id="dropdownBuku">
                <a href="javascript:void(0)" onclick="toggleDropdown('dropdownBuku')">
                    Daftar Buku <span class="dropdown-icon">▼</span>
                </a>
                <ul class="dropdown-menu">
                    <li><a href="daftar_buku.php">Semua Buku</a></li>
                </ul>
            </li>
            <li class="has-dropdown" id="dropdownRiwayat">
                <a href="javascript:void(0)" onclick="toggleDropdown('dropdownRiwayat')">
                    Riwayat Saya <span class="dropdown-icon">▼</span>
                </a>
                <ul class="dropdown-menu">
                    <li><a href="riwayat_peminjaman.php">Riwayat Peminjaman</a></li>
                </ul>
            </li>
            <li class="has-dropdown active" id="dropdownProfil">
                <a href="javascript:void(0)" onclick="toggleDropdown('dropdownProfil')">
                    Profil Saya <span class="dropdown-icon">▼</span>
                </a>
                <ul class="dropdown-menu">
                    <li><a href="profil_member.php">Lihat Profil</a></li>
                    <li><a href="edit_profil.php">Edit Profil</a></li>
                    <li><a href="ganti_password.php">Ganti Password</a></li>
                </ul>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="navbar">
            <h1>Profil Saya</h1>
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($user_nama); ?></span>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if ($success_msg): ?>
        <div class="alert alert-success">
            <span><?php echo $success_msg; ?></span>
            <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
        </div>
        <?php endif; ?>

        <?php if ($error_msg): ?>
        <div class="alert alert-error">
            <span><?php echo $error_msg; ?></span>
            <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
        </div>
        <?php endif; ?>

        <!-- Profile Card -->
        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php
                    $firstLetter = strtoupper(substr($member['nama_lengkap'], 0, 1));
                    echo $firstLetter;
                    ?>
                </div>
                <div class="profile-name"><?php echo htmlspecialchars($member['nama_lengkap']); ?></div>
                <div class="profile-role">Member Perpustakaan</div>
            </div>
            <div class="profile-body">
                <div class="info-group">
                    <div class="info-label">ID Member</div>
                    <div class="info-value"><?php echo htmlspecialchars($member['id']); ?></div>
                </div>
                <div class="info-group">
                    <div class="info-label">Username</div>
                    <div class="info-value"><?php echo htmlspecialchars($member['username']); ?></div>
                </div>
                <div class="info-group">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?php echo htmlspecialchars($member['email']); ?></div>
                </div>
                <div class="info-group">
                    <div class="info-label">Bergabung Sejak</div>
                    <div class="info-value"><?php echo date('d F Y', strtotime($member['created_at'] ?? $member['tanggal_daftar'] ?? date('Y-m-d'))); ?></div>
                </div>
                
                <div class="action-buttons">
                    <a href="edit_profil.php" class="btn-edit">Edit Profil</a>
                    <a href="ganti_password.php" class="btn-password">Ganti Password</a>
                </div>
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
                    <h3>Total Denda</h3>
                    <div class="stat-number">Rp <?php echo number_format($total_denda, 0, ',', '.'); ?></div>
                </div>
                <div class="stat-icon">💰</div>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        function toggleDropdown(id) {
            const element = document.getElementById(id);
            if (element) {
                element.classList.toggle('open');
            }
        }

        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.querySelector('.mobile-toggle');
            if (window.innerWidth <= 768) {
                if (sidebar && toggleBtn && !sidebar.contains(event.target) && !toggleBtn.contains(event.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });

        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    if (alert) alert.style.display = 'none';
                }, 5000);
            });
        }, 100);
    </script>
</body>
</html>