<?php
// Koneksi ke database
include 'koneksi/koneksi.php';

// Baca input JSON
$data = json_decode(file_get_contents('php://input'), true);

// Ambil data dari permintaan
$idRuang = $data['id'];

// Hapus pengawas dari ruang
$query = "UPDATE ruang SET pengawas_1 = NULL, pengawas_2 = NULL WHERE id = ?";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, 'i', $idRuang);
$success = mysqli_stmt_execute($stmt);

// Kirim respons JSON
echo json_encode(['success' => $success]);
?>
