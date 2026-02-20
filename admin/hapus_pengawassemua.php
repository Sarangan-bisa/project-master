<?php
session_start();
include '../koneksi/koneksi.php';
include '../inc/functions.php';
check_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (mysqli_query($koneksi, "DELETE FROM pengawas")) {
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
