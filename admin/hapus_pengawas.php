<?php
session_start();
include '../koneksi/koneksi.php';
include '../inc/functions.php';
check_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];

    // Cek apakah data ada
    $data = mysqli_query($koneksi, "SELECT * FROM pengawas WHERE id = '$id'");
    if (mysqli_num_rows($data) == 0) {
        $_SESSION['error'] = 'Data pengawas tidak ditemukan.';
        header('Location: pengawas.php');
        exit;
    }

    // Hapus data
    if (mysqli_query($koneksi, "DELETE FROM pengawas WHERE id = '$id'")) {
        $_SESSION['success'] = 'Pengawas berhasil dihapus.';
    } else {
        $_SESSION['error'] = 'Gagal menghapus pengawas: ' . mysqli_error($koneksi);
    }

    header('Location: pengawas.php');
    exit;
} else {
    header('Location: pengawas.php');
    exit;
}
