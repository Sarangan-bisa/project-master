<?php
include '../koneksi/koneksi.php';

$pengaturan = mysqli_query($koneksi, "SELECT * FROM pengaturan");
$setting = mysqli_fetch_assoc($pengaturan);

echo json_encode(['menit_kirim' => $setting['menit_kirim']]);
?>
