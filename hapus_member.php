<?php
session_start();
require_once 'config.php';

// Cek login admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    $_SESSION['error'] = "ID member tidak valid!";
    header("Location: kelola_member.php");
    exit();
}

// Jangan hapus admin yang sedang login (tapi admin tidak ada di tabel users, di tabel admin)
// Karena member di tabel users, tidak masalah.

// Cek apakah member dengan ID tersebut ada
$cek = mysqli_query($conn, "SELECT id, nama_lengkap FROM users WHERE id = $id AND role = 'member'");
if (mysqli_num_rows($cek) == 0) {
    $_SESSION['error'] = "Member tidak ditemukan!";
    header("Location: kelola_member.php");
    exit();
}

$member = mysqli_fetch_assoc($cek);

// Hapus member
$query = "DELETE FROM users WHERE id = $id AND role = 'member'";
if (mysqli_query($conn, $query)) {
    $_SESSION['success'] = "Member \"" . htmlspecialchars($member['nama_lengkap']) . "\" berhasil dihapus!";
} else {
    $_SESSION['error'] = "Gagal menghapus member: " . mysqli_error($conn);
}

header("Location: kelola_member.php");
exit();
?>