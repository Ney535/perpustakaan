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

// ========== KONFIGURASI PAGINATION ==========
$limit = 9;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// ========== FILTER PENCARIAN ==========
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$kategori = isset($_GET['kategori']) ? mysqli_real_escape_string($conn, $_GET['kategori']) : '';

// ========== QUERY DASAR ==========
$where = "WHERE 1=1";
if (!empty($search)) {
    $where .= " AND (judul LIKE '%$search%' OR penulis LIKE '%$search%' OR kode_buku LIKE '%$search%')";
}
if (!empty($kategori)) {
    $where .= " AND kategori = '$kategori'";
}

// ========== AMBIL TOTAL BUKU ==========
$count_query = "SELECT COUNT(*) as total FROM buku $where";
$count_result = mysqli_query($conn, $count_query);
$total_rows = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_rows / $limit);

// ========== AMBIL DATA BUKU ==========
$query = "SELECT * FROM buku $where ORDER BY id DESC LIMIT $offset, $limit";
$result = mysqli_query($conn, $query);

// ========== AMBIL DAFTAR KATEGORI UNIK ==========
$kategori_query = "SELECT DISTINCT kategori FROM buku WHERE kategori IS NOT NULL AND kategori != ''";
$kategori_result = mysqli_query($conn, $kategori_query);

// ========== CEK JUMLAH PINJAMAN AKTIF MEMBER ==========
$query_pinjam_aktif = "SELECT COUNT(*) as total FROM peminjaman WHERE user_id = $user_id AND status = 'dipinjam'";
$result_pinjam_aktif = mysqli_query($conn, $query_pinjam_aktif);
$total_pinjam_aktif = mysqli_fetch_assoc($result_pinjam_aktif)['total'];
$max_pinjam = 3;
$bisa_pinjam = ($total_pinjam_aktif < $max_pinjam);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Buku - Perpustakaan</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f0f4f8;
        }
        
        .sidebar {
            position: fixed; left: 0; top: 0; width: 260px; height: 100%;
            background: #2563eb;
            color: white;
            transition: all 0.3s; z-index: 100; overflow-y: auto;
        }
        .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.2); }
        .sidebar-header .logo { font-size: 40px; }
        .sidebar-header h3 { margin-top: 10px; font-size: 18px; }
        .sidebar-menu { list-style: none; padding: 20px 0; }
        .sidebar-menu li a {
            display: flex; align-items: center; padding: 12px 25px;
            color: rgba(255,255,255,0.85); text-decoration: none; transition: all 0.3s; gap: 10px;
        }
        .sidebar-menu li a:hover { background: #1d4ed8; color: white; padding-left: 30px; }
        .sidebar-menu li.active a { background: #1d4ed8; border-left: 4px solid white; color: white; }
        
        .sidebar-menu li.has-dropdown > a::after { content: "▼"; margin-left: auto; font-size: 10px; transition: transform 0.3s; }
        .sidebar-menu li.has-dropdown.open > a::after { transform: rotate(180deg); }
        .dropdown-menu {
            list-style: none; padding-left: 45px; max-height: 0; overflow: hidden;
            transition: max-height 0.3s ease-out; background: rgba(0,0,0,0.2);
        }
        .sidebar-menu li.open .dropdown-menu { max-height: 300px; }
        .dropdown-menu li a { padding: 10px 25px; font-size: 14px; }
        
        .main-content { margin-left: 260px; padding: 20px; }
        .navbar {
            background: white; padding: 15px 25px; border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex;
            justify-content: space-between; align-items: center; margin-bottom: 20px;
        }
        .navbar h1 { font-size: 20px; color: #1e293b; }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .user-name { color: #1e293b; font-weight: 600; }
        .btn-logout { background: #ef4444; color: white; padding: 8px 15px; border-radius: 8px; text-decoration: none; font-size: 14px; }
        .btn-logout:hover { background: #dc2626; }
        
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .alert-success { background: #dcfce7; color: #16a34a; border-left: 4px solid #16a34a; }
        .alert-error { background: #fee2e2; color: #dc2626; border-left: 4px solid #dc2626; }
        .close-alert { cursor: pointer; font-weight: bold; font-size: 18px; }
        
        .info-box { background: #e0f2fe; padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 10px; color: #0369a1; }
        .info-box .pinjam-count { font-weight: bold; color: #2563eb; }
        
        .search-section { background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; }
        .search-form { display: flex; gap: 15px; flex-wrap: wrap; }
        .search-input { flex: 2; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 10px; }
        .filter-select { flex: 1; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 10px; }
        .btn-search { background: #2563eb; color: white; border: none; padding: 12px 25px; border-radius: 10px; cursor: pointer; }
        .btn-search:hover { background: #1d4ed8; }
        .btn-reset { background: #64748b; color: white; border: none; padding: 12px 25px; border-radius: 10px; text-decoration: none; display: inline-block; text-align: center; }
        
        .book-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; margin-bottom: 30px; }
        .book-card { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .book-card:hover { transform: translateY(-5px); }
        .book-cover { height: 200px; overflow: hidden; position: relative; background: #f1f5f9; display: flex; align-items: center; justify-content: center; }
        .book-cover img { width: 100%; height: 100%; object-fit: cover; }
        .book-cover .no-image { font-size: 50px; color: #94a3b8; }
        .book-info { padding: 20px; }
        .book-title { font-size: 1rem; font-weight: bold; margin-bottom: 5px; color: #1e293b; }
        .book-author { color: #64748b; font-size: 0.8rem; margin-bottom: 10px; }
        .book-details { margin: 12px 0; font-size: 0.75rem; }
        .book-details div { margin-bottom: 5px; display: flex; justify-content: space-between; }
        .stock { padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: bold; display: inline-block; }
        .stock-available { background: #dcfce7; color: #16a34a; }
        .stock-out { background: #fee2e2; color: #dc2626; }
        
        .btn-borrow {
            display: inline-block; background: #2563eb; color: white; border: none;
            padding: 10px 15px; border-radius: 10px; cursor: pointer; width: 100%;
            font-weight: bold; margin-top: 10px; transition: background 0.3s;
            text-align: center; text-decoration: none;
        }
        .btn-borrow:hover:not(:disabled) { background: #1d4ed8; color: white; }
        .btn-borrow:disabled { background: #cbd5e1; color: #64748b; cursor: not-allowed; }
        
        .pagination { display: flex; justify-content: center; gap: 10px; margin-top: 20px; flex-wrap: wrap; }
        .pagination a, .pagination span { padding: 10px 15px; border-radius: 8px; text-decoration: none; color: #2563eb; background: white; }
        .pagination a:hover { background: #2563eb; color: white; }
        .pagination .active { background: #2563eb; color: white; }
        
        .no-results { text-align: center; padding: 50px; background: white; border-radius: 12px; }
        .mobile-toggle { display: none; position: fixed; top: 15px; left: 15px; background: #2563eb; color: white; border: none; padding: 10px 15px; border-radius: 8px; cursor: pointer; z-index: 101; font-size: 20px; }
        
        @media (max-width: 768px) {
            .mobile-toggle { display: block; }
            .sidebar { left: -260px; }
            .sidebar.show { left: 0; }
            .main-content { margin-left: 0; padding-top: 60px; }
            .search-form { flex-direction: column; }
        }
    </style>
</head>
<body>
    <button class="mobile-toggle" onclick="toggleSidebar()">☰</button>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo">📚</div>
            <h3>Member Area</h3>
            <p style="font-size: 12px;">Perpustakaan Digital</p>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard_member.php">Dashboard</a></li>
            <li class="has-dropdown active" id="dropdownBuku">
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

    <div class="main-content">
        <div class="navbar">
            <h1>Daftar Buku</h1>
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($user_nama); ?></span>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>

        <?php if ($success_msg): ?>
        <div class="alert alert-success"><span><?php echo $success_msg; ?></span><span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span></div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
        <div class="alert alert-error"><span><?php echo $error_msg; ?></span><span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span></div>
        <?php endif; ?>

        <div class="info-box">
            <div>Status Peminjaman: <span class="pinjam-count"><?php echo $total_pinjam_aktif; ?>/<?php echo $max_pinjam; ?></span> buku</div>
            <?php if (!$bisa_pinjam): ?><div style="color:#dc2626;">Batas maksimal 3 buku!</div><?php endif; ?>
        </div>

        <div class="search-section">
            <form method="GET" action="" class="search-form">
                <input type="text" name="search" class="search-input" placeholder="Cari buku..." value="<?php echo htmlspecialchars($search); ?>">
                <select name="kategori" class="filter-select">
                    <option value="">Semua Kategori</option>
                    <?php mysqli_data_seek($kategori_result, 0);
                    while($kat = mysqli_fetch_assoc($kategori_result)): ?>
                    <option value="<?php echo htmlspecialchars($kat['kategori']); ?>" <?php echo ($kategori == $kat['kategori']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($kat['kategori']); ?></option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" class="btn-search">Cari</button>
                <a href="daftar_buku.php" class="btn-reset">Reset</a>
            </form>
        </div>

        <?php if (mysqli_num_rows($result) > 0): ?>
        <div class="book-grid">
            <?php while($buku = mysqli_fetch_assoc($result)): ?>
            <div class="book-card">
                <!-- TAMPILAN GAMBAR -->
                <div class="book-cover">
                    <?php 
                    $gambar_path = $buku['gambar'] ?? '';
                    if (!empty($gambar_path) && file_exists($gambar_path)): 
                    ?>
                        <img src="<?= $gambar_path ?>" alt="<?= htmlspecialchars($buku['judul']) ?>">
                    <?php else: ?>
                        <div class="no-image">📘</div>
                    <?php endif; ?>
                </div>
                <div class="book-info">
                    <div class="book-title"><?php echo htmlspecialchars($buku['judul']); ?></div>
                    <div class="book-author"><?php echo htmlspecialchars($buku['penulis']); ?></div>
                    <div class="book-details">
                        <div><span class="label">Kode:</span><span class="value"><?php echo htmlspecialchars($buku['kode_buku']); ?></span></div>
                        <div><span class="label">Kategori:</span><span class="value"><?php echo htmlspecialchars($buku['kategori'] ?? '-'); ?></span></div>
                        <div><span class="label">Stok:</span><span class="value"><span class="stock <?php echo ($buku['stok'] > 0) ? 'stock-available' : 'stock-out'; ?>"><?php echo $buku['stok']; ?> tersisa</span></span></div>
                    </div>
                    <?php if ($buku['stok'] > 0 && $bisa_pinjam): ?>
                        <a href="proses_pinjam.php?id=<?php echo $buku['id']; ?>" class="btn-borrow" onclick="return confirm('Pinjam buku <?php echo htmlspecialchars($buku['judul']); ?>?')">Pinjam Buku</a>
                    <?php else: ?>
                        <button class="btn-borrow" disabled><?php echo ($buku['stok'] <= 0) ? 'Stok Habis' : 'Batas Maksimal'; ?></button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?><a href="?page=<?php echo ($page-1); ?>&search=<?php echo urlencode($search); ?>&kategori=<?php echo urlencode($kategori); ?>">Sebelumnya</a><?php endif; ?>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == $page): ?><span class="active"><?php echo $i; ?></span><?php else: ?><a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&kategori=<?php echo urlencode($kategori); ?>"><?php echo $i; ?></a><?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?><a href="?page=<?php echo ($page+1); ?>&search=<?php echo urlencode($search); ?>&kategori=<?php echo urlencode($kategori); ?>">Selanjutnya</a><?php endif; ?>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="no-results"><div style="font-size:50px;">📭</div><h2>Buku tidak ditemukan</h2><a href="daftar_buku.php" style="display:inline-block; margin-top:20px; background:#2563eb; color:white; padding:10px 20px; border-radius:8px; text-decoration:none;">Lihat Semua Buku</a></div>
        <?php endif; ?>
    </div>

    <script>
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('show'); }
        function toggleDropdown(id) { const el = document.getElementById(id); if (el) el.classList.toggle('open'); }
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar'), toggleBtn = document.querySelector('.mobile-toggle');
            if (window.innerWidth <= 768 && sidebar && toggleBtn && !sidebar.contains(e.target) && !toggleBtn.contains(e.target)) sidebar.classList.remove('show');
        });
        setTimeout(() => { document.querySelectorAll('.alert').forEach(a => { setTimeout(() => { if (a) a.style.display = 'none'; }, 5000); }); }, 100);
    </script>
</body>
</html>