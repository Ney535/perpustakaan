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

$error_msg = '';
$success_msg = '';

// Proses ganti password
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password_lama = $_POST['password_lama'];
    $password_baru = $_POST['password_baru'];
    $konfirmasi_password = $_POST['konfirmasi_password'];
    
    // Ambil password dari database
    $query = "SELECT password FROM users WHERE id = $user_id";
    $result = mysqli_query($conn, $query);
    $user = mysqli_fetch_assoc($result);
    
    // Validasi
    $errors = [];
    
    // Cek password lama (karena password disimpan plain text, langsung bandingkan)
    if ($password_lama != $user['password']) {
        $errors[] = "Password lama salah!";
    }
    
    if (strlen($password_baru) < 5) {
        $errors[] = "Password baru minimal 5 karakter!";
    }
    
    if ($password_baru !== $konfirmasi_password) {
        $errors[] = "Konfirmasi password baru tidak cocok!";
    }
    
    if (empty($errors)) {
        // Update password
        $update = "UPDATE users SET password = '$password_baru' WHERE id = $user_id";
        
        if (mysqli_query($conn, $update)) {
            $_SESSION['success'] = "Password berhasil diubah! Silakan login kembali.";
            session_destroy();
            header("Location: login.php");
            exit();
        } else {
            $error_msg = "Gagal mengubah password: " . mysqli_error($conn);
        }
    } else {
        $error_msg = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password - Perpustakaan</title>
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

        /* Alert */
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

        /* Form Card */
        .form-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            max-width: 500px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1e293b;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
        }

        .btn-submit {
            background: #2563eb;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            font-size: 16px;
            width: 100%;
            transition: background 0.3s;
        }

        .btn-submit:hover {
            background: #1d4ed8;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            margin-top: 10px;
            width: 100%;
        }

        .btn-cancel:hover {
            background: #5a6268;
        }

        .note {
            font-size: 12px;
            color: #64748b;
            margin-top: 5px;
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
            .form-card {
                margin: 0 auto;
            }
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

    <div class="main-content">
        <div class="navbar">
            <h1>Ganti Password</h1>
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($user_nama); ?></span>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>

        <?php if ($error_msg): ?>
        <div class="alert alert-error">
            <span><?php echo $error_msg; ?></span>
            <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
        </div>
        <?php endif; ?>

        <?php if ($success_msg): ?>
        <div class="alert alert-success">
            <span><?php echo $success_msg; ?></span>
            <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
        </div>
        <?php endif; ?>

        <div class="form-card">
            <form method="POST" action="">
                <div class="form-group">
                    <label>Password Lama</label>
                    <input type="password" name="password_lama" placeholder="Masukkan password lama" required>
                </div>
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password_baru" placeholder="Minimal 5 karakter" required>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="konfirmasi_password" placeholder="Ulangi password baru" required>
                </div>
                <div class="note">
                    Password minimal 5 karakter. Setelah mengganti password, Anda akan diminta login kembali.
                </div>
                <button type="submit" class="btn-submit">Ganti Password</button>
                <a href="profil_member.php" class="btn-cancel">Batal</a>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        function toggleDropdown(id) {
            const element = document.getElementById(id);
            if (element) element.classList.toggle('open');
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
    </script>
</body>
</html>