<?php
session_start();
include '../koneksi/koneksi.php';
include '../inc/functions.php';
check_login('admin');
include '../inc/dataadmin.php';

$id = $_GET['id'];
$data = mysqli_query($koneksi, "SELECT * FROM rombel WHERE id = '$id'");
$rombel = mysqli_fetch_assoc($data);

if (!$rombel) {
    echo "
    <script src='../assets/js/sweetalert.js'></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Error!',
                text: 'Data tidak ditemukan.',
                icon: 'error',
                confirmButtonText: 'Kembali'
            }).then(() => {
                window.location.href = 'rombel.php';
            });
        });
    </script>";
    exit;
}

if (isset($_POST['submit'])) {
    $nama = htmlspecialchars($_POST['nama']);
    $tingkat = htmlspecialchars($_POST['tingkat']);
    $rmb = htmlspecialchars($_POST['rombel']);

    // Cek jika Nama dan sudah dipakai user lain
    if ($nama != $rombel['nama']) {
        $cek = mysqli_query($koneksi, "SELECT * FROM rombel WHERE nama = '$nama'");
        if (mysqli_num_rows($cek) > 0) {
            echo "
            <script src='../assets/js/sweetalert.js'></script>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: 'Gagal!',
                        text: 'Nama sudah digunakan!',
                        icon: 'error',
                        confirmButtonText: 'Kembali'
                    }).then(() => {
                        window.location.href = 'edit_rombel.php?id=$id';
                    });
                });
            </script>";
            exit;
        }
    }

    if (!empty($tingkat)) {
        $final = $tingkat;
    } else {
        $final = $rombel['tingkat'];
    }
	if (!empty($rmb)) {
        $final2 = $rmb;
    } else {
        $final2 = $rombel['rombel'];
    }

    // Update data
    $update = "UPDATE rombel SET 
        nama = '$nama',
        tingkat = '$final',
        rombel = '$final2'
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
                window.location.href = 'rombel.php';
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
    <title>Edit Rombel</title>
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
                                    <h5 class="card-title mb-0">Edit Rombel</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label class="form-label">Nama Tampilan Rombel</label>
                                            <input type="text" name="nama" class="form-control" value="<?= $rombel['nama'] ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Tingkat</label>
                                            <input type="number" name="tingkat" class="form-control" value="<?= $rombel['tingkat'] ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Rombel</label>
                                            <input type="text" name="rombel" class="form-control" value="<?= $rombel['rombel'] ?>" required>
                                        </div>
                                        
                                        <button type="submit" name="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Update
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