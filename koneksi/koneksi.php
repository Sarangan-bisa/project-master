<?php
date_default_timezone_set('Asia/Jakarta');

// 							(nama host, username, password, namadatabase)
$koneksi = mysqli_connect('localhost', 'root', '', 'cbttka');
$key = 'cbteschool@#12345';

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>
