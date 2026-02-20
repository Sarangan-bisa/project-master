<?php
session_start();
include '../koneksi/koneksi.php';
include '../inc/functions.php';
include '../inc/dataadmin.php';
check_login('admin');

if (isset($_POST['submit'])) {
    $nama = htmlspecialchars($_POST['nama']);
    $tingkat = htmlspecialchars($_POST['tingkat']);
    $rombel = htmlspecialchars($_POST['rombel']);

    // Cek apakah username sudah ada
    $cek = mysqli_query($koneksi, "SELECT * FROM rombel WHERE nama = '$nama'");
    if (mysqli_num_rows($cek) > 0) {
        $_SESSION['error'] = 'Nama sudah digunakan.';
        header('Location: rombel.php');
        exit;
    }

    // Simpan ke database
    $query = "INSERT INTO rombel (nama, tingkat, rombel)
              VALUES ('$nama', '$tingkat', '$rombel')";
    mysqli_query($koneksi, $query);

    $_SESSION['success'] = 'Berhasil menambahkan rombel.';
        header('Location: rombel.php');
        exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Rombel</title>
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
                                    <h5 class="card-title mb-0">Tambah Rombel</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label class="form-label">Nama Tampilan Rombel</label>
                                            <input type="text" name="nama" class="form-control" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Tingkat</label>
                                            <input type="number" name="tingkat" class="form-control" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Rombel</label>
                                            <input type="text" name="rombel" class="form-control" required>
                                        </div>
                                        
                                        <button type="submit" name="submit" class="btn btn-success">
                                            <i class="fas fa-save"></i> Simpan
                                        </button>
                                        <a href="rombel.php" class="btn btn-secondary">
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
