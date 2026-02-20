<?php
session_start();
include '../koneksi/koneksi.php';
include '../inc/functions.php';
check_login('admin');
include '../inc/dataadmin.php';

$id = $_GET['id'];
$data = mysqli_query($koneksi, "SELECT * FROM pengawas WHERE id = '$id'");
$pengawas = mysqli_fetch_assoc($data);

if (!$pengawas) {
    echo "
    <script src='../assets/js/sweetalert.js'></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Error!',
                text: 'Data pengawas tidak ditemukan.',
                icon: 'error',
                confirmButtonText: 'Kembali'
            }).then(() => {
                window.location.href = 'pengawas.php';
            });
        });
    </script>";
    exit;
}

if (isset($_POST['submit'])) {
    $nama = htmlspecialchars($_POST['nama']);
    $username = htmlspecialchars($_POST['username']);
    $password = $_POST['password']; // Tidak disanitasi karena akan dienkripsi
    $kode = $_POST['kode'];

    // Cek jika username berubah dan sudah dipakai user lain
    if ($username != $pengawas['username']) {
        $cek = mysqli_query($koneksi, "SELECT * FROM pengawas WHERE username = '$username'");
        if (mysqli_num_rows($cek) > 0) {
            echo "
            <script src='../assets/js/sweetalert.js'></script>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: 'Gagal!',
                        text: 'Username sudah digunakan!',
                        icon: 'error',
                        confirmButtonText: 'Kembali'
                    }).then(() => {
                        window.location.href = 'edit_pengawas.php?id=$id';
                    });
                });
            </script>";
            exit;
        }
    }

    // Enkripsi password jika diisi, jika tidak tetap pakai password lama
    if (!empty($password)) {
        //include '../inc/encrypt.php';
        //$iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($method));
        //$encrypted = openssl_encrypt($password, $method, $rahasia, 0, $iv);
        //$final = base64_encode($iv . $encrypted);
        $final = $password; // Tanpa Enkripsi
    } else {
        $final = $pengawas['password']; // Tetap gunakan password lama
    }
	
	if (!empty($kode)) {
        $kode = $kode;
    } else {
        $kode = $pengawas['kode'];
    }

    // Update data
    $update = "UPDATE pengawas SET 
        nama = '$nama',
        username = '$username',
        password = '$final',
        kode = '$kode'
        WHERE id = '$id'";

    mysqli_query($koneksi, $update);

    echo "
    <script src='../assets/js/sweetalert.js'></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Berhasil!',
                text: 'Data berhasil diupdate!',
                icon: 'success',
                confirmButtonText: 'OK'
            }).then(() => {
                window.location.href = 'pengawas.php';
            });
        });
    </script>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pengawas</title>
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
                                    <h5 class="card-title mb-0">Edit Pengawas</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label class="form-label">Nama Pengawas</label>
                                            <input type="text" name="nama" class="form-control" value="<?= $pengawas['nama'] ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Username</label>
                                            <input type="text" name="username" class="form-control" value="<?= $pengawas['username'] ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Password <small>(Kosongkan jika tidak diubah)</small></label>
                                            <input type="text" name="password" class="form-control">
                                        </div>
										<div class="mb-3">
											<label class="form-label">Kode Pengawas</label>
											<input type="text" name="kode" class="form-control" value="<?= $pengawas['kode'] ?>">
										</div>
                                        <button type="submit" name="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Update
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