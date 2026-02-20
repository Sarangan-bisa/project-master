<?php
session_start();
include '../koneksi/koneksi.php';
include '../inc/functions.php';
check_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Hapus data siswa
    if (mysqli_query($koneksi, "DELETE FROM siswa")) {
        $_SESSION['success'] = 'Siswa berhasil dihapus.';
    } else {
        $_SESSION['error'] = 'Gagal menghapus siswa: ' . mysqli_error($koneksi);
    }

    header('Location: siswa.php');
    exit;
} else {
    header('Location: siswa.php');
    exit;
}
