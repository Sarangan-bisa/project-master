<?php
session_start();
include '../koneksi/koneksi.php';
include '../inc/functions.php';
require_once '../assets/phpqrcode/qrlib.php';
include '../inc/dataadmin.php';
check_login('admin');

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
$logoPath = '../assets/images/kemdikbud.png';
$logoData = base64_encode(file_get_contents($logoPath));
$logoSrc = 'data:image/png;base64,' . $logoData;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Hadir</title>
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
                            <div class="card mb-4">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="card-title mb-0">Form Berita Acara dan Daftar Hadir</h5>
                                    <button class="btn btn-sm btn-outline-secondary" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#formCetak" aria-expanded="false"
                                        aria-controls="formCetak">
                                        Tampilkan Form
                                    </button>
                                </div>
                                <div class="card-body collapse" id="formCetak">
                                    <form method="POST">
                                        <div class="row mb-3">
                                            <div class="col-md-6 mt-3">
                                                <label for="ruang" class="form-label">Ruang Ujian</label>
                                                <select name="ruang" id="ruang" class="form-control" required>
                                                    <option value="" selected disabled>Pilih Ruang</option>
                                                    <?php
                                                    $ruangQuery = mysqli_query($koneksi, "SELECT * FROM ruang");
                                                    while ($ruang = mysqli_fetch_assoc($ruangQuery)) {
                                                        echo "<option value='{$ruang['id']}'>Ruang {$ruang['id']}</option>";
                                                    }
                                                    ?>
                                                </select>
                                            </div>
                                            <div class="col-md-6 mt-3">
                                                <label for="kelas" class="form-label">Tingkat Kelas</label>
                                                <select name="kelas" id="kelas" class="form-control" required>
                                                    <option value="" selected disabled>Pilih Tingkat</option>
                                                    <?php
                                                    $kelasQuery = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM siswa ORDER BY kelas ASC");
                                                    while ($k = mysqli_fetch_assoc($kelasQuery)) {
                                                        echo "<option value='{$k['kelas']}'>{$k['kelas']}</option>";
                                                    }
                                                    ?>
                                                </select>
                                            </div>
                                            <div class="col-md-6 mt-3">
                                                <label for="nama_ujian" class="form-label">Nama Ujian</label>
                                                <input type="text" name="nama_ujian" id="nama_ujian"
                                                    class="form-control" required>
                                            </div>
                                            <div class="col-md-6 mt-3">
                                                <label for="nama_sekolah" class="form-label">Nama Sekolah</label>
                                                <input type="text" name="nama_sekolah" id="nama_sekolah"
                                                    class="form-control" required>
                                            </div>
                                            <div class="col-md-12 mt-3">
                                                <button type="submit" name="tampilkan"
                                                    class="btn btn-secondary w-100">Tampilkan</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <?php if (isset($_POST['tampilkan'])): ?>
                            <?php
                                $ruang = htmlspecialchars($_POST['ruang']);
                                $kelas = htmlspecialchars($_POST['kelas']);
                                $nama_ujian = mysqli_real_escape_string($koneksi, htmlspecialchars($_POST['nama_ujian']));
                                $nama_sekolah = mysqli_real_escape_string($koneksi, htmlspecialchars($_POST['nama_sekolah']));

                                $siswaQuery = mysqli_query($koneksi, "SELECT * FROM siswa WHERE ruang='$ruang' AND kelas='$kelas' ORDER BY username ASC");

                                $tanggal_hari_ini = date('d-m-Y');
                                ?>
                            <div class="card">
                                <div class="card-header d-flex justify-content-between">
                                    <div>
                                        <button onclick="exportPDF()" class="btn btn-danger btn-sm me-2" style="display:none"><i
                                                class="fas fa-file-pdf"></i> Export PDF</button>
                                        <button onclick="printDiv()" class="btn btn-secondary btn-sm"><i
                                                class="fas fa-print"></i> Cetak</button>

                                    </div>
                                </div>

                                <div class="card-body" id="canvas_div_pdf">
									<div class="row">
										<div class="col-12 col-print mb-3">
											<div style="text-align:center">
												<h3 style="margin-bottom: 5px;text-align: center;">BERITA ACARA</h3>
												<h4 style="margin-bottom: 5px;text-align: center;">
													<?= strtoupper($nama_ujian) ?></h4>
												<h4 style="margin-bottom: 0;text-align: center;">
													<?= strtoupper($nama_sekolah) ?></h4>
											</div>
											<hr style="border-top: 4px double black;">
											<div id="isiBA">
											<div class="col-12">Pada hari ini ............................... , tanggal ........................................................, telah dilaksanakan <?= strtoupper($nama_ujian) ?> di <?= strtoupper($nama_sekolah) ?> dengan rincian:</div>
											<div class="row mt-3 mb-3">
											<div class="col-3">Ruang</div><div class="col-1" style="text-align:right">:</div><div class="col-7" style="border-bottom:1px dotted black"><?= $ruang ?></div>
											<div class="col-3">Kelas / Rombel</div><div class="col-1" style="text-align:right">:</div><div class="col-7" style="border-bottom:1px dotted black"><?= $kelas ?></div>
											<div class="col-3">Jam Ke-</div><div class="col-1" style="text-align:right">:</div><div class="col-7" style="border-bottom:1px dotted black"></div>
											<div class="col-3">Mata Pelajaran</div><div class="col-1" style="text-align:right">:</div><div class="col-7" style="border-bottom:1px dotted black"></div>
											<div class="col-3">Jumlah Peserta</div><div class="col-1" style="text-align:right">:</div><div class="col-7" style="border-bottom:1px dotted black"></div>
											<div class="col-3">Jumlah Hadir</div><div class="col-1" style="text-align:right">:</div><div class="col-7" style="border-bottom:1px dotted black"></div>
											<div class="col-3">Jumlah Tidak</div><div class="col-1" style="text-align:right">:</div><div class="col-7" style="border-bottom:1px dotted black"></div>
											<div class="col-3">Yaitu Nomor</div><div class="col-1" style="text-align:right">:</div><div class="col-7" style="border-bottom:1px dotted black"></div>
											<div class="col-3 mt-2 pt-3"></div><div class="col-1" style="text-align:right"></div><div class="col-7 mt-2 pt-3" style="border-bottom:1px dotted black"> </div>
											<div class="col-3 mt-2 pt-3"></div><div class="col-1" style="text-align:right"></div><div class="col-7 mt-2 pt-3" style="border-bottom:1px dotted black"> </div>
											<div class="col-3">Catatan Pelaksanaan</div><div class="col-1" style="text-align:right">:</div><div class="col-7" style="border-bottom:1px dotted black"></div>
											</div>
											<div class="mt-3">Demikian berita acara ini dibuat dibuat dengan sebenar-benarnya, untuk digunakan sebagaimana mestinya.</div>

											<div class="mt-5">
												<table class="table" style="width: 100%;border: 0px;">
													<tr>
														<td style='height: 80px; width: 50%; vertical-align: bottom;border: 0px;'>
															<div>Pengawas 1</div>
															<div style='margin-top: 40px;'>............................</div>
															<div style='margin-top: 0px;'>NIP ...................</div>
														</td>
														<td style='height: 80px; width: 50%; vertical-align: bottom;border: 0px;'>
															<div>Pengawas 2</div>
															<div style='margin-top: 40px;'>............................</div>
															<div style='margin-top: 0px;'>NIP ...................</div>
														</td>
													</tr>
												</table>
												</div>
											</div>
										</div>
										
										<div class="col-12 col-print mb-3">
											<div id="kananatas" class="row mb-2" style="display:none">											
												<div class="col-5 ms-auto" style="border:2px solid black;font-size:16px;text-align:center;">Ruang <?= $ruang ?> | Jam Ke .... </div>							
											</div>											
											<h4 id="jdl" class="text-center" style='display:none'>DAFTAR HADIR</h4>
											<table id="dataSiswa" class="table table-bordered mt-2">
												<thead class="table-dark">
													<tr>
														<th style="width: 5%;">No</th>
														<th>Nama Siswa</th>
														<th>Username</th>
														<th>Kelas</th>
														<th style="width: 25%;">Tanda Tangan</th>
													</tr>
												</thead>
												<tbody>
													<?php
													$no = 1;
													while ($siswa = mysqli_fetch_assoc($siswaQuery)) {
														$tengah = ($no % 2 == 0) ? 'text-center' : '';
														echo "<tr>
																<td>{$no}</td>
																<td>{$siswa['nama_siswa']}</td>
																<td>{$siswa['username']}</td>
																<td>{$siswa['rombelok']}</td>
																<td class='{$tengah}'>{$no}.</td>
															</tr>";
														$no++;
													}
													?>
												</tbody>
											</table>

										</div>
									  </div>
                                    <p id="bwh" class="text-center" style="font-size:9px;color:white;"><span id="encr"></span> | Mod By Tugas Enteng</p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <?php include '../inc/js.php'; ?>
    <script src="../assets/html2pdf.js/dist/html2pdf.bundle.min.js"></script>
    <style>
    @media print {
        body,
        html {
            margin: 0;
            padding: 0;
			background: white;
        }
		@page {
		  size: landscape;
		  margin: 10mm;
		}
		.wrapper, .main, .content{
			margin: 0;
            padding: 0;
			width: 100%;
			background: white;
			border:0px;
		}
		.col-print {
		  width: 50% !important;
		  float: left !important;
		  display: block !important;
		}
		.footer, #bwh{color:white;display:none !important}
		#kananatas, #jdl{display:block !important}
		.navbar, .card-header {
            display: none !important;
        }
		.card,
        .card-body {
			margin:0px !important;
			padding:0px !important;
            box-shadow: none !important;
            border: none !important;
			width:100%;
        }
		.btn,
        .btn * {
            display: none !important;
        }
		#dataSiswa td,
		#dataSiswa th {
			padding-top: 2px !important;
			padding-bottom: 2px !important;
			padding-left: 4px !important;
			padding-right: 4px !important;
			color: black;
		}
		#dataSiswa th {
			text-align:center !important;
			background:lightgray !important;
		}

		#dataSiswa {
			border-collapse: collapse !important;
			font-size: 12px !important;
			line-height: 2 !important;
		}
		#isiBA{
			font-size: 12px !important;
		}
		
        #canvas_div_pdf td,
        #canvas_div_pdf th {
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
		#canvas_div_pdf,
        #canvas_div_pdf * {
            visibility: visible !important;
        }

        #canvas_div_pdf {
			width: 100% !important;
			padding: 0.1in !important;
			box-sizing: border-box !important;
			margin: 0 !important;
		}

        #canvas_div_pdf table {
            width: 100%;
        }
    }
    </style>
    <script>
    function printDiv() {
        window.print();
    }

    function exportPDF() {
        var element = document.getElementById('canvas_div_pdf');
        var images = element.getElementsByTagName('img');
        var totalImages = images.length;
        var imagesLoaded = 0;

        if (totalImages === 0) generatePDF();
        else {
            for (var i = 0; i < totalImages; i++) {
                if (images[i].complete) {
                    imagesLoaded++;
                    if (imagesLoaded === totalImages) generatePDF();
                } else {
                    images[i].addEventListener('load', function() {
                        imagesLoaded++;
                        if (imagesLoaded === totalImages) generatePDF();
                    });
                }
            }
        }

        function generatePDF() {
            html2pdf().set({
                margin: [0.3, 0.5, 0.5, 0.5], // top, left, bottom, right in inches
                filename: 'Daftar Hadir_Ruang <?= $ruang ?>_Kelas <?= $kelas ?>.pdf',
                image: {
                    type: 'jpeg',
                    quality: 1
                },
                html2canvas: {
                    scale: 2,
                    logging: true
                },
                jsPDF: {
                    unit: 'in',
                    format: 'a4',
                    orientation: 'portrait'
                }
            }).from(element).save();
        }
    }
    </script>

</body>

</html>