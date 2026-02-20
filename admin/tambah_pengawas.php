<?php
session_start();
include '../koneksi/koneksi.php';
include '../inc/functions.php';
include '../inc/dataadmin.php';
check_login('admin');

if (isset($_POST['submit'])) {
    $nama = htmlspecialchars($_POST['nama']);
    $username = htmlspecialchars($_POST['username']);
    $password = $_POST['password'];
    $kode = $_POST['kode'];

    // Cek apakah username sudah ada
    $cek = mysqli_query($koneksi, "SELECT * FROM pengawas WHERE username = '$username'");
    if (mysqli_num_rows($cek) > 0) {
        $_SESSION['error'] = 'Username sudah digunakan.';
        header('Location: pengawas.php');
        exit;
    }

    // Enkripsi password
    //include '../inc/encrypt.php';
    //$iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($method));
    //$encrypted = openssl_encrypt($password, $method, $rahasia, 0, $iv);
    //$final = base64_encode($iv . $encrypted);
    $final = $password;

    // Simpan ke database
    $query = "INSERT INTO pengawas (nama, username, password, kode)
              VALUES ('$nama', '$username', '$final', '$kode')";
    mysqli_query($koneksi, $query);

    $_SESSION['success'] = 'Berhasil menambahkan pengawas.';
        header('Location: pengawas.php');
        exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pengawas</title>
    <?php include '../inc/css.php'; ?>
</head>

<body>
    <div class="wrapper">
        <?php include 'sidebar.php'; ?>
        <div class="main">
            <?php include 'navbar.php'; ?>
            <main class="content">
                <div class="container-fluid p-0">
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Tambah Pengawas</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label class="form-label">Nama Pengawas</label>
                                            <input type="text" name="nama" class="form-control" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Username</label>
                                            <input type="text" name="username" class="form-control" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Password</label>
                                            <input type="text" name="password" class="form-control" required>
                                        </div>
										<div class="mb-3">
                                            <label class="form-label">Kode Pengawas</label>
                                            <input type="text" name="kode" class="form-control">
                                        </div>
                                        
                                        <button type="submit" name="submit" class="btn btn-success">
                                            <i class="fas fa-save"></i> Simpan
                                        </button>
                                        <a href="pengawas.php" class="btn btn-secondary">
                                            <i class="fas fa-arrow-left"></i> Kembali
                                        </a>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>
<?php include '../inc/js.php'; ?>
</body>

</html>
