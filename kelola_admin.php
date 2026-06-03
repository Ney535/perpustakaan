<?php
session_start();
require_once 'config.php';

// Cek apakah sudah login sebagai admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Ambil keyword pencarian
$keyword = isset($_GET['search']) ? trim($_GET['search']) : '';

// Query dengan pencarian
if (!empty($keyword)) {
    $keyword = mysqli_real_escape_string($conn, $keyword);
    $admin_query = "SELECT * FROM admin 
                    WHERE username LIKE '%$keyword%' 
                    OR nama_lengkap LIKE '%$keyword%' 
                    OR email LIKE '%$keyword%' 
                    OR nik LIKE '%$keyword%'
                    ORDER BY id ASC";
} else {
    $admin_query = "SELECT * FROM admin ORDER BY id ASC";
}

$admin_result = mysqli_query($conn, $admin_query);
$total_admin = mysqli_num_rows($admin_result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Admin - Perpustakaan</title>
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

        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            flex-wrap: wrap;
            gap: 15px;
        }

        .header h1 {
            color: #1e293b;
            font-size: 24px;
        }

        .header h1 small {
            font-size: 14px;
            color: #64748b;
            font-weight: normal;
        }

        .btn-add {
            background: #2563eb;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-block;
        }

        .btn-add:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }

        .btn-back {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            margin-left: 10px;
            transition: all 0.3s;
            display: inline-block;
        }

        .btn-back:hover {
            background: #5a6268;
        }

        .btn-reset {
            background: #ef4444;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-block;
        }

        .btn-reset:hover {
            background: #dc2626;
        }

        .search-box {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-box input {
            padding: 10px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            width: 280px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .search-box input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
        }

        .search-box button {
            background: #2563eb;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .search-box button:hover {
            background: #1d4ed8;
        }

        .info-pencarian {
            background: #e0f2fe;
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 14px;
            color: #0369a1;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        th {
            background: #1e293b;
            color: white;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
        }

        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        tr:hover {
            background: #f8fafc;
        }

        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .badge-active {
            background: #dcfce7;
            color: #16a34a;
        }

        .badge-inactive {
            background: #fee2e2;
            color: #dc2626;
        }

        .badge-current {
            background: #e0e7ff;
            color: #4f46e5;
            font-size: 10px;
            padding: 2px 8px;
            margin-left: 5px;
        }

        .btn-edit {
            background: #3b82f6;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            margin-right: 5px;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-edit:hover {
            background: #2563eb;
        }

        .btn-delete {
            background: #ef4444;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-delete:hover {
            background: #dc2626;
        }

        .btn-disabled {
            background: #cbd5e1;
            color: #64748b;
            padding: 5px 12px;
            border-radius: 5px;
            font-size: 12px;
            display: inline-block;
            cursor: not-allowed;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #64748b;
        }

        .empty-state a {
            color: #2563eb;
            text-decoration: none;
        }

        .empty-state a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }

            table {
                font-size: 12px;
            }

            th, td {
                padding: 8px 10px;
            }

            .header {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box {
                justify-content: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                Kelola Admin 
                <small>(Total: <?php echo $total_admin; ?> admin)</small>
            </h1>
            <div class="search-box">
                <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <input type="text" 
                           name="search" 
                           placeholder="Cari username, nama, email, atau NIK..." 
                           value="<?php echo htmlspecialchars($keyword); ?>">
                    <button type="submit">Cari</button>
                    <?php if (!empty($keyword)): ?>
                        <a href="kelola_admin.php" class="btn-reset">Reset</a>
                    <?php endif; ?>
                </form>
                <div>
                    <a href="tambah_admin.php" class="btn-add">+ Tambah Admin</a>
                    <a href="dashboard_admin.php" class="btn-back">← Kembali ke Dashboard</a>
                </div>
            </div>
        </div>

        <?php if (!empty($keyword)): ?>
            <div class="info-pencarian">
                Menampilkan hasil pencarian untuk: <strong><?php echo htmlspecialchars($keyword); ?></strong>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Username</th>
                        <th>NIK</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>No. Telepon</th>
                        <th>Jabatan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($admin_result) > 0): ?>
                        <?php $no = 1; while ($admin = mysqli_fetch_assoc($admin_result)): 
                            $is_current_admin = ($admin['id'] == $_SESSION['admin_id']);
                        ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <?php echo htmlspecialchars($admin['username']); ?>
                                    <?php if ($is_current_admin): ?>
                                        <span class="badge badge-current">(Anda)</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($admin['nik'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($admin['nama_lengkap']); ?></td>
                                <td><?php echo htmlspecialchars($admin['email'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($admin['no_telepon'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($admin['jabatan'] ?? 'Petugas'); ?></td>
                                <td>
                                    <?php if ($admin['is_active'] == 1): ?>
                                        <span class="badge badge-active">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge badge-inactive">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="edit_admin.php?id=<?php echo $admin['id']; ?>" class="btn-edit">Edit</a>
                                    <?php if ($is_current_admin): ?>
                                        <span class="btn-disabled">Hapus</span>
                                    <?php else: ?>
                                        <a href="hapus_admin.php?id=<?php echo $admin['id']; ?>" 
                                           class="btn-delete" 
                                           onclick="return confirm('Yakin ingin menghapus admin <?php echo addslashes($admin['nama_lengkap']); ?>?')">
                                            Hapus
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="empty-state">
                                <?php if (!empty($keyword)): ?>
                                    Tidak ada admin dengan kata kunci "<strong><?php echo htmlspecialchars($keyword); ?></strong>"
                                <?php else: ?>
                                    Belum ada data admin. <a href="tambah_admin.php">Tambah admin sekarang</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>