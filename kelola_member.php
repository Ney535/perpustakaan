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

// Query dengan pencarian (sudah termasuk fakultas dan prodi)
if (!empty($keyword)) {
    $keyword = mysqli_real_escape_string($conn, $keyword);
    $member_query = "SELECT * FROM users 
                     WHERE role = 'member' 
                     AND (username LIKE '%$keyword%' 
                     OR nama_lengkap LIKE '%$keyword%' 
                     OR email LIKE '%$keyword%' 
                     OR nim LIKE '%$keyword%'
                     OR fakultas LIKE '%$keyword%'
                     OR prodi LIKE '%$keyword%') 
                     ORDER BY id DESC";
} else {
    $member_query = "SELECT * FROM users WHERE role = 'member' ORDER BY id DESC";
}

$member_result = mysqli_query($conn, $member_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Member - Admin Perpustakaan</title>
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
            max-width: 1450px;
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

        .btn-add {
            background: #2563eb;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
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
            width: 320px;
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
            font-size: 13px;
        }

        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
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

        .fakultas-text {
            font-size: 12px;
            color: #1e293b;
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }

            table {
                font-size: 11px;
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
            <h1>Kelola Member</h1>
            <div class="search-box">
                <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <input type="text" 
                           name="search" 
                           placeholder="Cari username, nama, email, NIM, fakultas, prodi..." 
                           value="<?php echo htmlspecialchars($keyword); ?>">
                    <button type="submit">Cari</button>
                    <?php if (!empty($keyword)): ?>
                        <a href="kelola_member.php" class="btn-reset">Reset</a>
                    <?php endif; ?>
                </form>
                <div>
                    <a href="tambah_member.php" class="btn-add">+ Tambah Member</a>
                    <a href="dashboard_admin.php" class="btn-back">Kembali ke Dashboard</a>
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
                        <th>NIM</th>
                        <th>Nama Lengkap</th>
                        <th>Fakultas</th>
                        <th>Program Studi</th>
                        <th>Email</th>
                        <th>No. Telepon</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($member_result) > 0): ?>
                        <?php $no = 1; while ($member = mysqli_fetch_assoc($member_result)): 
                            // Format Fakultas
                            $fakultas_nama = '';
                            switch($member['fakultas']) {
                                case 'FT': $fakultas_nama = 'Fakultas Teknik'; break;
                                case 'FE': $fakultas_nama = 'Fakultas Ekonomi'; break;
                                case 'FK': $fakultas_nama = 'Fakultas Kedokteran'; break;
                                case 'FH': $fakultas_nama = 'Fakultas Hukum'; break;
                                case 'FISIP': $fakultas_nama = 'Fakultas Ilmu Sosial & Politik'; break;
                                case 'FKIP': $fakultas_nama = 'Fakultas Keguruan & Ilmu Pendidikan'; break;
                                case 'FA': $fakultas_nama = 'Fakultas Agama'; break;
                                case 'FIB': $fakultas_nama = 'Fakultas Ilmu Budaya'; break;
                                default: $fakultas_nama = $member['fakultas'] ?? '-';
                            }
                        ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo htmlspecialchars($member['username']); ?></td>
                                <td><?php echo htmlspecialchars($member['nim'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($member['nama_lengkap']); ?></td>
                                <td class="fakultas-text"><?php echo $fakultas_nama; ?></td>
                                <td><?php echo htmlspecialchars($member['prodi'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($member['email'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($member['no_telepon'] ?? '-'); ?></td>
                                <td>
                                    <?php if ($member['is_active'] == 1): ?>
                                        <span class="badge badge-active">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge badge-inactive">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="edit_member.php?id=<?php echo $member['id']; ?>" class="btn-edit">Edit</a>
                                    <a href="hapus_member.php?id=<?php echo $member['id']; ?>" 
                                       class="btn-delete" 
                                       onclick="return confirm('Yakin ingin menghapus member <?php echo addslashes($member['nama_lengkap']); ?>?')">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="empty-state">
                                <?php if (!empty($keyword)): ?>
                                    Tidak ada member dengan kata kunci "<strong><?php echo htmlspecialchars($keyword); ?></strong>"
                                <?php else: ?>
                                    Belum ada data member. <a href="tambah_member.php">Tambah member sekarang</a>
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