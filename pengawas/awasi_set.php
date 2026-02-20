<?php
include '../koneksi/koneksi.php';
include '../inc/functions.php';
check_login('pengawas');

$data = json_decode(file_get_contents('php://input'), true);
$idRuang = $data['id'];
$pengawas = $data['pengawas'];
$usernamePengawas = $data['username'];

$pengawasColumn = ($pengawas == 1) ? 'pengawas 1' : 'pengawas 2';

$query = "UPDATE ruang SET $pengawasColumn = $usernamePengawas WHERE id = $idRuang";

$success = mysqli_query($koneksi, $query);

if ($success) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal']);
}
?>
