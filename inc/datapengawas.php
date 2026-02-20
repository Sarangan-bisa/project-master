<?php
$id_pengawas = $_SESSION['pengawas_id']; // Ambil ID admin dari session
if (!$id_pengawas) {
    header("Location: login.php");
    exit;
}
// Query untuk mengambil data admin berdasarkan ID
$query = "SELECT * FROM pengawas WHERE id = ?";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "i", $id_pengawas);
if (mysqli_stmt_execute($stmt)) {
    $result = mysqli_stmt_get_result($stmt);
    if ($pengawas = mysqli_fetch_assoc($result)) {
        $nama_pengawas = $pengawas['nama']; // Ambil nama admin
        $id_saya = $pengawas['id']; // Ambil id admin
        $username_pengawas = $pengawas['username']; // Ambil id admin
    } else {
        echo "Admin tidak ditemukan.";
        exit;
    }
} else {
    echo "Error executing query.";
    exit;
}
?>