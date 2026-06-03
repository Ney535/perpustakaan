<?php
session_start();
require_once 'config.php';

$query = "SELECT id, judul, gambar FROM buku";
$result = mysqli_query($conn, $query);

echo "<h2>Cek Data Gambar di Database</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Judul</th><th>Path Gambar</th><th>File Exist</th><th>Preview</th></tr>";

while ($row = mysqli_fetch_assoc($result)) {
    $path = $row['gambar'];
    $exist = (!empty($path) && file_exists($path)) ? '✅ Ya' : '❌ Tidak';
    
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['judul']}</td>";
    echo "<td>{$path}</td>";
    echo "<td>{$exist}</td>";
    echo "<td>";
    if (!empty($path) && file_exists($path)) {
        echo "<img src='{$path}' width='50' height='50' style='object-fit:cover;'>";
    } else {
        echo "Tidak ada gambar";
    }
    echo "</td>";
    echo "</tr>";
}
echo "</table>";
?>