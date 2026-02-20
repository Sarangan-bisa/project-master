<?php
session_start();
include '../koneksi/koneksi.php';
include '../inc/functions.php';
check_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];

    // Cek apakah data ada
    $data = mysqli_query($koneksi, "SELECT * FROM rombel WHERE id = '$id'");
    if (mysqli_num_rows($data) == 0) {
        $_SESSION['error'] = 'Data tidak ditemukan.';
        header('Location: rombel.php');
        exit;
    }

    // Hapus data
    if (mysqli_query($koneksi, "DELETE FROM rombel WHERE id = '$id'")) {
        $_SESSION['success'] = 'Rombel berhasil dihapus.';
    } else {
        $_SESSION['error'] = 'Gagal menghapus rombel: ' . mysqli_error($koneksi);
    }

    header('Location: rombel.php');
    exit;
} else {
    header('Location: rombel.php');
    exit;
}
