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

// ========== FILTER STATUS ==========
$filter_status = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : 'semua';

// ========== KONFIGURASI PAGINATION ==========
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// ========== QUERY DASAR dengan JOIN ke pengembalian ==========
$where = "WHERE p.user_id = $user_id";
if ($filter_status == 'dipinjam') {
    $where .= " AND p.status = 'dipinjam'";
} elseif ($filter_status == 'dikembalikan') {
    $where .= " AND p.status = 'dikembalikan'";
}

// ========== AMBIL TOTAL DATA ==========
$count_query = "SELECT COUNT(*) as total FROM peminjaman p $where";
$count_result = mysqli_query($conn, $count_query);
$total_rows = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_rows / $limit);

// ========== AMBIL DATA RIWAYAT dengan status pengembalian ==========
$query = "SELECT p.*, b.judul, b.penulis, b.kode_buku, b.penerbit,
                 peng.status as status_pengembalian
          FROM peminjaman p
          JOIN buku b ON p.buku_id = b.id
          LEFT JOIN pengembalian peng ON p.id = peng.peminjaman_id
          $where 
          ORDER BY p.tanggal_pinjam DESC 
          LIMIT $offset, $limit";
$result = mysqli_query($conn, $query);

// ========== HITUNG STATISTIK ==========
$query_stat = "SELECT 
                    SUM(CASE WHEN status = 'dipinjam' THEN 1 ELSE 0 END) as sedang_dipinjam,
                    SUM(CASE WHEN status = 'dikembalikan' THEN 1 ELSE 0 END) as sudah_dikembalikan,
                    SUM(denda) as total_denda
               FROM peminjaman 
               WHERE user_id = $user_id";
$result_stat = mysqli_query($conn, $query_stat);
$stats = mysqli_fetch_assoc($result_stat);
$sedang_dipinjam = $stats['sedang_dipinjam'] ?? 0;
$sudah_dikembalikan = $stats['sudah_dikembalikan'] ?? 0;
$total_denda = $stats['total_denda'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Peminjaman - Perpustakaan</title>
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

        /* Filter Buttons */
        .filter-section {
            background: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 8px 20px;
            border-radius: 25px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
            background: #f1f5f9;
            color: #1e293b;
        }

        .filter-btn.active {
            background: #2563eb;
            color: white;
        }

        .filter-btn:hover:not(.active) {
            background: #e2e8f0;
        }

        /* Table */
        .table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th,
        .data-table td {
            padding: 15px;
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

        /* Status Badge */
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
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

        .btn-kembali {
            background: #2563eb;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-kembali:hover {
            background: #1d4ed8;
        }

        .status-pending {
            background: #e0f2fe;
            color: #0369a1;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
            padding: 20px;
        }

        .pagination a, .pagination span {
            padding: 8px 14px;
            border-radius: 8px;
            text-decoration: none;
            color: #2563eb;
            background: white;
            transition: all 0.3s;
        }

        .pagination a:hover {
            background: #2563eb;
            color: white;
        }

        .pagination .active {
            background: #2563eb;
            color: white;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px;
        }

        .empty-state .icon {
            font-size: 60px;
            margin-bottom: 15px;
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
            .data-table th, .data-table td {
                padding: 10px;
                font-size: 12px;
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
            <li class="has-dropdown active" id="dropdownRiwayat">
                <a href="javascript:void(0)" onclick="toggleDropdown('dropdownRiwayat')">
                    Riwayat Saya <span class="dropdown-icon">▼</span>
                </a>
                <ul class="dropdown-menu">
                    <li><a href="riwayat_peminjaman.php">Riwayat Peminjaman</a></li>
                </ul>
            </li>
            <li class="has-dropdown" id="dropdownProfil">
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
            <h1>Riwayat Peminjaman</h1>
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

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Sedang Dipinjam</h3>
                    <div class="stat-number"><?php echo $sedang_dipinjam; ?></div>
                </div>
                <div class="stat-icon">📖</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Sudah Dikembalikan</h3>
                    <div class="stat-number"><?php echo $sudah_dikembalikan; ?></div>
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
        </div>

        <!-- Filter Buttons -->
        <div class="filter-section">
            <a href="?status=semua" class="filter-btn <?php echo ($filter_status == 'semua') ? 'active' : ''; ?>">Semua</a>
            <a href="?status=dipinjam" class="filter-btn <?php echo ($filter_status == 'dipinjam') ? 'active' : ''; ?>">Sedang Dipinjam</a>
            <a href="?status=dikembalikan" class="filter-btn <?php echo ($filter_status == 'dikembalikan') ? 'active' : ''; ?>">Sudah Dikembalikan</a>
        </div>

        <!-- Table Riwayat -->
        <div class="table-container">
            <?php if (mysqli_num_rows($result) > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Buku</th>
                        <th>Judul Buku</th>
                        <th>Penulis</th>
                        <th>Tgl Pinjam</th>
                        <th>Jatuh Tempo</th>
                        <th>Tgl Kembali</th>
                        <th>Denda</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = $offset + 1;
                    $today = date('Y-m-d');
                    while($row = mysqli_fetch_assoc($result)): 
                        $is_overdue = ($row['status'] == 'dipinjam' && $row['tanggal_jatuh_tempo'] < $today);
                        $is_pending = ($row['status_pengembalian'] == 'pending');
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo htmlspecialchars($row['kode_buku']); ?></td>
                        <td><?php echo htmlspecialchars($row['judul']); ?></td>
                        <td><?php echo htmlspecialchars($row['penulis']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></td>
                        <td class="<?php echo $is_overdue ? 'overdue' : ''; ?>">
                            <?php echo date('d/m/Y', strtotime($row['tanggal_jatuh_tempo'])); ?>
                            <?php if($is_overdue): ?>
                                <span style="color:#dc2626;"> (Terlambat)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo $row['tanggal_kembali'] ? date('d/m/Y', strtotime($row['tanggal_kembali'])) : '-'; ?>
                        </td>
                        <td>
                            <?php if($row['denda'] > 0): ?>
                                <span style="color:#dc2626;">Rp <?php echo number_format($row['denda'], 0, ',', '.'); ?></span>
                            <?php else: ?>
                                Rp 0
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($row['status'] == 'dikembalikan'): ?>
                                <span class="badge badge-dikembalikan">Dikembalikan</span>
                            <?php elseif($is_pending): ?>
                                <span class="status-pending">Sedang Menunggu Verifikasi</span>
                            <?php else: ?>
                                <span class="badge badge-dipinjam">Dipinjam</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($row['status'] == 'dipinjam' && !$is_pending): ?>
                                <a href="proses_kembali.php?id=<?php echo $row['id']; ?>" 
                                   class="btn-kembali" 
                                   onclick="return confirm('Ajukan pengembalian buku <?php echo htmlspecialchars($row['judul']); ?>?')">
                                    Kembalikan
                                </a>
                            <?php elseif($is_pending): ?>
                                <span class="status-pending" style="background:#e0f2fe; color:#0369a1; padding:5px 12px; border-radius:20px; font-size:12px; display:inline-block;">
                                    Menunggu Verifikasi
                                </span>
                            <?php else: ?>
                                <span style="color:#999;">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo ($page-1); ?>&status=<?php echo $filter_status; ?>">Sebelumnya</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>&status=<?php echo $filter_status; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo ($page+1); ?>&status=<?php echo $filter_status; ?>">Selanjutnya</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <div class="empty-state">
                <div class="icon">📭</div>
                <h3>Belum Ada Riwayat Peminjaman</h3>
                <p>Anda belum pernah meminjam buku apapun.</p>
                <a href="daftar_buku.php" style="display: inline-block; margin-top: 15px; background: #2563eb; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none;">Pinjam Buku Sekarang</a>
            </div>
            <?php endif; ?>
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