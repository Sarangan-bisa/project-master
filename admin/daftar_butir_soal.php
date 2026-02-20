<?php
session_start();
include '../koneksi/koneksi.php';
include '../inc/functions.php';
check_login('admin');
include '../inc/dataadmin.php';

// Pastikan kode_soal ada
if (!isset($_GET['kode_soal'])) {
    header('Location: soal.php');
    exit();
}

$kode_soal = mysqli_real_escape_string($koneksi, $_GET['kode_soal']);

// Ambil data soal
$query_soal = mysqli_query($koneksi, "SELECT * FROM soal WHERE kode_soal='$kode_soal'");
$data_soal = mysqli_fetch_assoc($query_soal);

// Jika soal sudah aktif, tidak bisa diedit
if ($data_soal['status'] == 'Aktif') {
    $_SESSION['warning_message'] = "Soal ini sudah aktif dan tidak bisa diedit!";
    header('Location: soal.php');
    exit();
}

// ==========================
// Fungsi bantu: ambil konten + gambar base64
// ==========================
if (!function_exists('getContentWithImages')) {
    function getContentWithImages($node) {
		$innerHTML = "";
		foreach ($node->childNodes as $child) {
			// Jika node adalah gambar
			if ($child->nodeName === 'img') {
				$src = $child->getAttribute('src');

				// Jika gambar bukan base64, ubah ke base64
				if (strpos($src, 'data:image') === false) {
					$imgData = @file_get_contents($src);
					if ($imgData !== false) {
						$mime = mime_content_type($src);
						$base64 = 'data:' . $mime . ';base64,' . base64_encode($imgData);
						$innerHTML .= '<img src="' . $base64 . '">';
					} else {
						$innerHTML .= '<img src="' . htmlspecialchars($src) . '">';
					}
				} else {
					$innerHTML .= '<img src="' . htmlspecialchars($src) . '">';
				}
			} else {
				// Node teks / element lain
				$childHTML = $node->ownerDocument->saveHTML($child);

				// Hapus class="MsoNormal"
				$childHTML = preg_replace('/class=("|\')?MsoNormal("|\')?/', '', $childHTML);

				// Hapus style inline (opsional, tapi biasanya Word punya banyak style)
				$childHTML = preg_replace('/style=("|\')(.*?)("|\')/', '', $childHTML);

				$innerHTML .= $childHTML;
			}
		}

		// Bersihkan spasi ekstra
		return trim($innerHTML);
	}
}

// ==========================
// Proses import copy-paste
// ==========================
if (isset($_POST['submit_copy'])) {
    $dataSoal = trim($_POST['htmlDataSoal']);
    $tanggal = date('Y-m-d H:i:s');

    if (empty($dataSoal)) {
        $_SESSION['import_error'] = "Textarea kosong, tidak ada data yang diimpor.";
        header("Location: daftar_butir_soal.php?kode_soal=$kode_soal");
        exit();
    }

    // Parsing HTML
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML(mb_convert_encoding($dataSoal, 'HTML-ENTITIES', 'UTF-8'));
    libxml_clear_errors();

    $rows = $dom->getElementsByTagName('tr');

    $successCount = 0;
    $failCount = 0;
    $duplicates = [];

    foreach ($rows as $row) {
        $textRow = strtolower(trim($row->textContent));

        // Skip baris header (mengandung kata kunci)
        if (preg_match('/nomer[_ ]?soal|pertanyaan|pilihan|jawaban/i', $textRow)) {
            continue;
        }

        $cols = $row->getElementsByTagName('td');
        if ($cols->length < 10) continue; // pastikan kolom cukup

        $nomer_soal    = trim($cols->item(0)->textContent);
        $pertanyaan    = getContentWithImages($cols->item(1));
        $tipe_soal     = trim($cols->item(2)->textContent);
        $pilihan_1     = getContentWithImages($cols->item(3));
        $pilihan_2     = getContentWithImages($cols->item(4));
        $pilihan_3     = getContentWithImages($cols->item(5));
        $pilihan_4     = getContentWithImages($cols->item(6));
        $pilihan_5     = getContentWithImages($cols->item(7));
        $jawaban_benar = trim($cols->item(8)->textContent);
        $status_soal   = "aktif";

        // Validasi nomor soal
        if ($nomer_soal === '') continue;

        // Cek duplikat
        $cek = mysqli_query($koneksi, "SELECT id_soal FROM butir_soal WHERE kode_soal='$kode_soal' AND nomer_soal='$nomer_soal'");
        if (mysqli_num_rows($cek) > 0) {
            $failCount++;
            $duplicates[] = $nomer_soal;
            continue;
        }

        // Simpan ke database
        $stmt = $koneksi->prepare("INSERT INTO butir_soal 
            (nomer_soal, kode_soal, pertanyaan, tipe_soal, pilihan_1, pilihan_2, pilihan_3, pilihan_4, pilihan_5, jawaban_benar, status_soal, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param(
            "issssssssss",
            $nomer_soal,
            $kode_soal,
            $pertanyaan,
            $tipe_soal,
            $pilihan_1,
            $pilihan_2,
            $pilihan_3,
            $pilihan_4,
            $pilihan_5,
            $jawaban_benar,
            $status_soal,
            $tanggal
        );

        if ($stmt->execute()) {
            $successCount++;
        } else {
            $failCount++;
        }
    }

    $_SESSION['import_result'] = [
        'successCount' => $successCount,
        'failCount'    => $failCount,
        'duplicates'   => $duplicates
    ];

    header("Location: daftar_butir_soal.php?kode_soal=$kode_soal");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Butir Soal</title>
    <?php include '../inc/css.php'; ?>
    <link href="../assets/summernote/summernote-bs5.css" rel="stylesheet">
    <style>
    .table-wrapper {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .dataTables_paginate {
        display: block;
        text-align: center;
        margin-top: 10px;
    }

    .dataTables_paginate .paginate_button {
        padding: 5px 10px;
        margin: 0 5px;
        background-color: #f4f4f4;
        border: 1px solid #ddd;
        cursor: pointer;
    }

    .dataTables_paginate .paginate_button:hover {
        background-color: #007bff;
        color: white;
    }

    table img {
        max-width: 150px;
        max-height: 150px;
        height: auto;
        object-fit: contain;
    }

    table th,
    table td {
        text-align: left !important;
    }
    </style>
</head>

<body>
    <div class="wrapper">
        <?php include 'sidebar.php'; ?>

        <div class="main">
            <?php include 'navbar.php'; ?>

            <main class="content">
                <div class="container-fluid p-0">
                    <!-- Tampilkan data soal -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Daftar Butir Soal</h5>
                                    <br>
                                    <h2 class=""><strong>Kode Soal:
                                            <?= htmlspecialchars($data_soal['kode_soal']) ?></strong></h2>
                                    <?php
                                $query_butir = mysqli_query($koneksi, "SELECT * FROM butir_soal WHERE kode_soal='$kode_soal' ORDER BY id_soal ASC");
                                $jumlah_pg = 0;
                                $jumlah_pg_kompleks = 0;
                                $jumlah_benar_salah = 0;
                                $jumlah_menjodohkan = 0;
                                $jumlah_uraian = 0;
                                while ($data = mysqli_fetch_assoc($query_butir)) {
                                    switch ($data['tipe_soal']) {
                                        case 'Pilihan Ganda':
                                            $jumlah_pg++;
                                            break;
                                        case 'Pilihan Ganda Kompleks':
                                            $jumlah_pg_kompleks++;
                                            break;
                                        case 'Benar/Salah':
                                            $jumlah_benar_salah++;
                                            break;
                                        case 'Menjodohkan':
                                            $jumlah_menjodohkan++;
                                            break;
                                        case 'Uraian':
                                            $jumlah_uraian++;
                                            break;
                                    }
                                }
                                echo "<p>PG: " . $jumlah_pg . " | PGX: " . $jumlah_pg_kompleks . " | BS: " . $jumlah_benar_salah . " | MJD: " . $jumlah_menjodohkan . " | U: " . $jumlah_uraian . " <p>";
                                ?>
                                    <div class="table-wrapper">
                                        <?php
                                $kode_soal = mysqli_real_escape_string($koneksi, $_GET['kode_soal']);

                                // Cari nomor yang hilang dulu
                                $query_gap = mysqli_query($koneksi, "
                                    SELECT MIN(t1.nomer_soal + 1) AS nomor_lompatan
                                    FROM butir_soal t1
                                    LEFT JOIN butir_soal t2 
                                        ON t2.nomer_soal = t1.nomer_soal + 1 AND t2.kode_soal = '$kode_soal'
                                    WHERE t1.kode_soal = '$kode_soal' AND t2.nomer_soal IS NULL
                                ");
                                
                                $data_gap = mysqli_fetch_assoc($query_gap);
                                $nomor_baru = $data_gap['nomor_lompatan'];
                                
                                // Jika tidak ada gap (misalnya hasilnya NULL), ambil MAX + 1
                                if (!$nomor_baru) {
                                    $query_last = mysqli_query($koneksi, "SELECT MAX(nomer_soal) AS nomor_terakhir FROM butir_soal WHERE kode_soal = '$kode_soal'");
                                    $data = mysqli_fetch_assoc($query_last);
                                    $nomor_terakhir = $data['nomor_terakhir'] ?? 0;
                                    $nomor_baru = $nomor_terakhir + 1;
                                }
                                
                                ?>
                                        <a href="soal.php" class="btn btn btn-outline-secondary">
                                            <i class="fas fa-arrow-left"></i> Bank Soal
                                        </a>
                                        <a href="tambah_butir_soal.php?kode_soal=<?= htmlspecialchars($data_soal['kode_soal']) ?>&nomer_baru=<?= $nomor_baru ?>"
                                            class="btn btn-primary">
                                            <i class="fas fa-plus"></i> Tambah Soal
                                        </a>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                                data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="fas fa-cogs"></i> Aksi
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li>
                                                    <a class="dropdown-item"
                                                        href="preview_soal.php?kode_soal=<?= $kode_soal; ?>">
                                                        <i class="fas fa-eye"></i> Preview
                                                    </a>
                                                </li>
                                                <li style="display:none">
                                                    <a class="dropdown-item"
                                                        href="export_excel.php?kode_soal=<?= urlencode($kode_soal) ?>">
                                                        <i class="fas fa-file-excel"></i> Export Soal Excel
                                                    </a>
                                                </li>
                                                <li style="display:none">
                                                    <a class="dropdown-item" href="#" data-bs-toggle="modal"
                                                        data-bs-target="#modalImportExcel">
                                                        <i class="fas fa-upload"></i> Import Soal Excel
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="#" data-bs-toggle="modal"
                                                        data-bs-target="#modalImportWord">
                                                        <i class="fas fa-upload"></i> Import Soal Word
                                                    </a>
                                                </li>
												<li style="display:none">
                                                    <a class="dropdown-item" href="#" data-bs-toggle="modal"
                                                        data-bs-target="#modalImportCopyPaste">
                                                        <i class="fa-solid fa-copy"></i> Import Soal Copy Paste
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>


                                        <table id="butirsoal" class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>No Soal</th>
                                                    <th>Pertanyaan</th>
                                                    <th>Tipe Soal</th>
                                                    <th>Status</th>
                                                    <th>Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                            $query_butir = mysqli_query($koneksi, "SELECT * FROM butir_soal WHERE kode_soal='$kode_soal' ORDER BY id_soal ASC");
                                            while ($butir = mysqli_fetch_assoc($query_butir)) {
                                                $json_butir = htmlspecialchars(json_encode($butir), ENT_QUOTES, 'UTF-8');
                                                echo "<tr>";
                                                echo "<td>" . htmlspecialchars($butir['nomer_soal']) . "</td>";
                                                echo "<td>$butir[pertanyaan]</td>";
                                                echo "<td>" . htmlspecialchars($butir['tipe_soal']) . "</td>";
                                                echo "<td>" . htmlspecialchars($butir['status_soal']) . "</td>";
                                                echo "<td>
                                                        <a href='edit_butir_soal.php?id_soal=" . htmlspecialchars($butir['id_soal']) . "&kode_soal=" . htmlspecialchars($kode_soal) . "' class='btn btn-sm btn-primary'>
                                                            <i class='fas fa-edit'></i> Edit
                                                        </a>
                                                        <button class='btn btn-sm btn-danger btn-hapus' data-kode=" . htmlspecialchars($butir['id_soal']) . ">
                                                            <i class='fa fa-close'></i> Hapus
                                                        </button>
                                                      </td>";
                                                echo "</tr>";
                                            }
                                            ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
					<!-- Modal Import Excel -->
                    <div class="modal fade" id="modalImportWord" tabindex="-1" aria-labelledby="modalImportWordLabel"
                        aria-hidden="true">
                        <div class="modal-dialog">
                            <form action="import_soalword.php" method="post" enctype="multipart/form-data">
                                <input type="hidden" name="kode_soal" value="<?= $kode_soal; ?>">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="modalImportExcelLabel">Import Soal dari Word</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                            aria-label="Tutup"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label for="file_word" class="form-label">Pilih File Word</label>
                                            <input type="file" class="form-control" name="file_word" id="file_word"
                                                accept=".docx" required>
                                        </div>
                                        <div class="alert alert-info">
                                            <strong>Perhatian!</strong> Gunakan format template yang benar. <br>
                                            <a href="../assets/template_import_soal.docx"
                                                class="btn btn-sm btn-link">Download Template Word</a>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="submit" class="btn btn-primary">Import</button>
                                        <button type="button" class="btn btn-secondary"
                                            data-bs-dismiss="modal">Tutup</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <!-- Modal Import Excel -->
                    <div class="modal fade" id="modalImportExcel" tabindex="-1" aria-labelledby="modalImportExcelLabel"
                        aria-hidden="true">
                        <div class="modal-dialog">
                            <form action="import_soal.php" method="post" enctype="multipart/form-data">
                                <input type="hidden" name="kode_soal" value="<?= $kode_soal; ?>">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="modalImportExcelLabel">Import Soal dari Excel</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                            aria-label="Tutup"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label for="file_excel" class="form-label">Pilih File Excel</label>
                                            <input type="file" class="form-control" name="file_excel" id="file_excel"
                                                accept=".xlsx" required>
                                        </div>
                                        <div class="alert alert-info">
                                            <strong>Perhatian!</strong> Gunakan format template yang benar. <br>
                                            <a href="../assets/template_import_soal.xlsx"
                                                class="btn btn-sm btn-link">Download Template Excel</a>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="submit" class="btn btn-primary">Import</button>
                                        <button type="button" class="btn btn-secondary"
                                            data-bs-dismiss="modal">Tutup</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
					<!-- Modal Import Excel -->
                    <div class="modal fade" id="modalImportCopyPaste" tabindex="-1" aria-labelledby="modalImportCopyPasteLabel"
                        aria-hidden="true">
                        <div class="modal-dialog">
                            <form id="formImportCopyPaste" method="post" enctype="multipart/form-data">
                                <input type="hidden" name="kode_soal" value="<?= $kode_soal; ?>">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="modalImportExcelLabel">Import Soal dari Copy Paste</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                            aria-label="Tutup"></button>
                                    </div>
                                    <div class="modal-body">
										<p>Paste soal di sini:</p>
                                        <textarea id="htmlDataSoal" name="htmlDataSoal"></textarea>
                                    </div>
                                    <div class="modal-footer">
										<input type="hidden" name="submit_copy" value="1">
                                        <button type="submit" class="btn btn-primary">Import</button>
                                        <button type="button" class="btn btn-secondary"
                                            data-bs-dismiss="modal">Tutup</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

            </main>
        </div>
    </div>
    <?php include '../inc/js.php'; ?>

	<script src="../assets/summernote/summernote-bs5.js"></script>
    <script>
    $(document).ready(function() {
        $('#butirsoal').DataTable({
            "paging": true,
            "searching": true,
            order: [
                [0, 'asc']
            ],
            "info": true,
            "lengthChange": true,
            "autoWidth": false,
        });
		
		$('#htmlDataSoal').summernote({
		  height: 300,
		  callbacks: {
			onPaste: function(e) {
			  var bufferText = ((e.originalEvent || e).clipboardData || window.clipboardData).getData('text/html');
			  if(bufferText){
				// Hapus class MsoNormal
				bufferText = bufferText.replace(/class=("|\')?MsoNormal("|\')?/gi, '');
				e.preventDefault();
				$('#htmlDataSoal').summernote('pasteHTML', bufferText);
			  }
			},
			onImageUpload: function(files) {
			  const reader = new FileReader();
			  reader.onload = function(e) {
				$('#htmlDataSoal').summernote('insertImage', e.target.result);
			  };
			  reader.readAsDataURL(files[0]);
			}
		  }
		});
		
		document.getElementById('formImportCopyPaste').addEventListener('submit', function() {
			var htmlContent = $('#htmlDataSoal').summernote('code');
			document.getElementById('htmlDataSoal').value = htmlContent;
		});
    });


    window.onload = function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('success') && urlParams.get('success') === '1') {
            Swal.fire({
                icon: 'success',
                title: 'Data berhasil diperbarui!',
                showConfirmButton: true,
            });

            urlParams.delete('success');
            window.history.replaceState(null, null, window.location.pathname + '?' + urlParams.toString());
        }
    }

    document.querySelectorAll('.btn-hapus').forEach(function(button) {
        button.addEventListener('click', function() {
            const kodeSoal = this.getAttribute('data-kode');

            Swal.fire({
                title: 'Yakin ingin menghapus?',
                text: "Data soal akan dihapus permanen!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, hapus!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'hapus_butir_soal.php?id_soal=' + encodeURIComponent(
                        kodeSoal);
                }
            });
        });
    });
    </script>
    <script>
document.addEventListener("DOMContentLoaded", function() {
    const formImport = document.querySelector('#modalImportExcel form');

    if (formImport) {
        formImport.addEventListener('submit', function(e) {
            Swal.fire({
                title: 'Mengimpor...',
                html: 'Harap tunggu, sistem sedang memproses file.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        });
    }
});
</script>
    <?php
if (isset($_SESSION['import_result'])) {
    $res = $_SESSION['import_result'];
    unset($_SESSION['import_result']);

    $successCount = $res['successCount'];
    $failCount = $res['failCount'];
    $duplicates = $res['duplicates'];

    $pesan = "Import selesai!<br>Berhasil: $successCount<br>Duplikat: $failCount";
    if ($failCount > 0) {
        $pesan .= "<br>Soal duplikat:<br>" . implode(", ", $duplicates);
    }
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            icon: 'info',
            title: 'Hasil Import',
            html: `<?= $pesan ?>`,
            confirmButtonText: 'OK'
        });
    });
    </script>
    <?php
}

if (isset($_SESSION['import_error'])) {
    $error = $_SESSION['import_error'];
    unset($_SESSION['import_error']);
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            icon: 'error',
            title: 'Gagal Import',
            text: '<?= addslashes($error) ?>',
            confirmButtonText: 'OK'
        });
    });
    </script>
    <?php
}
?>
</body>

</html>