<?php
session_start();
require_once 'config.php';

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Ambil ID buku dari URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    $_SESSION['error'] = "ID buku tidak valid!";
    header("Location: kelola_buku.php");
    exit();
}

// Cek apakah buku dengan ID tersebut ada
$cek = mysqli_query($conn, "SELECT id, judul FROM buku WHERE id = $id");
if (mysqli_num_rows($cek) == 0) {
    $_SESSION['error'] = "Buku tidak ditemukan!";
    header("Location: kelola_buku.php");
    exit();
}

$buku = mysqli_fetch_assoc($cek);

// Hapus gambar dari folder jika ada
if (!empty($buku['gambar']) && file_exists($buku['gambar'])) {
    unlink($buku['gambar']);
}

// Hapus data buku dari database
$query = "DELETE FROM buku WHERE id = $id";
if (mysqli_query($conn, $query)) {
    $_SESSION['success'] = "Buku \"" . htmlspecialchars($buku['judul']) . "\" berhasil dihapus!";
} else {
    $_SESSION['error'] = "Gagal menghapus buku: " . mysqli_error($conn);
}

header("Location: kelola_buku.php");
exit();
?>