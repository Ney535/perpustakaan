<?php
session_start();
require_once 'config.php';

// Cek login member
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'member') {
    $_SESSION['error'] = "Harap login terlebih dahulu!";
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$peminjaman_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($peminjaman_id <= 0) {
    $_SESSION['error'] = "ID peminjaman tidak valid!";
    header("Location: riwayat_peminjaman.php");
    exit();
}

// Ambil data peminjaman
$query = "SELECT p.*, b.judul, b.stok, b.id as buku_id 
          FROM peminjaman p 
          JOIN buku b ON p.buku_id = b.id 
          WHERE p.id = $peminjaman_id AND p.user_id = $user_id AND p.status = 'dipinjam'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    $_SESSION['error'] = "Data peminjaman tidak ditemukan atau sudah dikembalikan!";
    header("Location: riwayat_peminjaman.php");
    exit();
}

$pinjam = mysqli_fetch_assoc($result);
$buku_id = $pinjam['buku_id'];

// Cek apakah sudah pernah mengajukan pengembalian
$query_cek = "SELECT * FROM pengembalian WHERE peminjaman_id = $peminjaman_id";
$cek_result = mysqli_query($conn, $query_cek);

if (mysqli_num_rows($cek_result) > 0) {
    $_SESSION['error'] = "Anda sudah mengajukan pengembalian untuk buku ini! Menunggu konfirmasi admin.";
    header("Location: riwayat_peminjaman.php");
    exit();
}

// ========== AJUKAN PENGEMBALIAN (BUKAN LANGSUNG KEMBALI) ==========
$tanggal_pengajuan = date('Y-m-d');

// Insert ke tabel pengembalian dengan status 'pending'
$query_insert = "INSERT INTO pengembalian (peminjaman_id, user_id, buku_id, tanggal_kembali, status) 
                 VALUES ('$peminjaman_id', '$user_id', '$buku_id', '$tanggal_pengajuan', 'pending')";

if (mysqli_query($conn, $query_insert)) {
    // TIDAK update status peminjaman! (masih 'dipinjam')
    // TIDAK update stok buku! (stok belum kembali)
    
    $_SESSION['success'] = "📦 Pengajuan pengembalian buku \"" . $pinjam['judul'] . "\" berhasil!<br>
                            ⏳ Status: Menunggu konfirmasi dari admin.";
} else {
    $_SESSION['error'] = "Gagal mengajukan pengembalian: " . mysqli_error($conn);
}

header("Location: riwayat_peminjaman.php");
exit();
?>