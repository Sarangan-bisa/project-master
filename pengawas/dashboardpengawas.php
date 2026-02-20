<?php
session_start();
include '../koneksi/koneksi.php';
include '../inc/functions.php';
// Cek jika sudah login
check_login('pengawas');
include '../inc/datapengawas.php';
//echo "<script>let usernameku = ".$username_pengawas.";</script>";

// Ambil data statistik dari database
$total_siswa = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM siswa"))['total'];
$total_soal = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM soal"))['total'];
$total_ujian = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM nilai"))['total'];

// Ambil data jumlah siswa ikut ujian per bulan
$rekap_query = mysqli_query($koneksi, "
    SELECT DATE_FORMAT(tanggal_ujian, '%Y-%m') AS bulan, COUNT(*) AS jumlah 
    FROM nilai 
    GROUP BY bulan 
    ORDER BY bulan ASC
");

$rekap_data = [];
while ($row = mysqli_fetch_assoc($rekap_query)) {
    $rekap_data['labels'][] = date('M Y', strtotime($row['bulan'] . '-01'));
    $rekap_data['jumlah'][] = $row['jumlah'];
}
// Ambil 10 kode soal dengan rata-rata tertinggi
$kode_soal_query = mysqli_query($koneksi, "
    SELECT kode_soal, ROUND(AVG(nilai + IFNULL(nilai_uraian, 0)), 2) AS rata_rata 
    FROM nilai 
    GROUP BY kode_soal 
    ORDER BY rata_rata DESC 
    LIMIT 10
");

$kode_soal_data = ['labels' => [], 'rata' => []];
while ($row = mysqli_fetch_assoc($kode_soal_query)) {
    $kode_soal_data['labels'][] = $row['kode_soal'];
    $kode_soal_data['rata'][] = $row['rata_rata'];
}

// Ambil 10 siswa dengan rata-rata nilai akhir tertinggi
$top_siswa_query = mysqli_query($koneksi, "
    SELECT siswa.nama_siswa AS nama, 
           COUNT(*) AS jumlah_ujian,
           ROUND(AVG(nilai + IFNULL(nilai_uraian, 0)), 2) AS rata 
    FROM nilai 
    JOIN siswa ON nilai.id_siswa = siswa.id_siswa 
    GROUP BY nilai.id_siswa 
    ORDER BY rata DESC 
    LIMIT 10
") or die("Query error: " . mysqli_error($koneksi));

$top_siswa_data = ['labels' => [], 'rata' => [], 'ujian' => []];
while ($row = mysqli_fetch_assoc($top_siswa_query)) {
    $top_siswa_data['labels'][] = $row['nama'];
    $top_siswa_data['rata'][] = $row['rata'];
    $top_siswa_data['ujian'][] = $row['jumlah_ujian'];
}
$game = $_GET['game'] ?? 'math_puzzle';
$game2 = $_GET['game'] ?? 'scramble';

// Ambil semua data dari tabel ruang
$query_ruang = "SELECT * FROM ruang";
$result_ruang = mysqli_query($koneksi, $query_ruang);

// Ambil semua data pengawas (misalnya, username dan nama)
$query_pengawas = "SELECT username, nama FROM pengawas";
$result_pengawas = mysqli_query($koneksi, $query_pengawas);
$pengawas = [];
while ($row = mysqli_fetch_assoc($result_pengawas)) {
    $pengawas[$row['username']] = $row;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <?php include '../inc/css.php'; ?>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
	<style>
	#qrcode {
      display: inline-block;  /* Supaya bisa di-center */
      background: white;
      padding: 10px;
    }
	#qrcode img{
		margin:auto
	}
	</style>
</head>

<body>
    <div class="wrapper">
        <?php include 'sidebar.php'; ?>
        <div class="main">
            <?php include 'navbar.php'; ?>
            <!-- Content -->
            <main class="content">
                <div class="container-fluid p-0">
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <div class="row">
                                        
                                        <div class="col-md-12">
											<div class="card shadow border-none border mb-3 position-relative overflow-hidden bg-warning p-2 text-dark text-center">
                                                <div class="card-body p-0">
													Dimodifikasi & Dioptimalkan Oleh TUGAS ENTENG
												</div>
											</div>
                                        </div>
										<h2>Hai <?php echo $nama_pengawas; ?> !</h2>
										<p>Tunjukkan QR Code ini ke murid untuk mengerjakan ujian:</p>
										<div id="qrcode" style="margin:20px auto;"></div>

                                        <!-- Statistik Siswa -->
                                         <div class="col-md-4">
                                            <div class="card shadow border-secondary border mb-3 position-relative overflow-hidden" style="height: 150px;">
                                                <div class="card-body position-relative z-1">
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <div>
                                                            <h5 class="card-title text-dark fw-bold mb-2">Jumlah Siswa</h5>
                                                            <p class="card-text mb-1"><?php echo $total_siswa; ?> siswa terdaftar</p>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- Icon besar di belakang, terpotong oleh card -->
                                                <i class="fa fa-user-circle position-absolute text-secondary" 
                                                style="font-size: 120px; bottom: -30px; right: -30px; opacity: 0.1; z-index: 0;"></i>
                                            </div>
                                        </div>


                                        <!-- Statistik Soal -->
                                         <div class="col-md-4">
                                            <div class="card shadow border-secondary border mb-3 position-relative overflow-hidden" style="height: 150px;">
                                                <div class="card-body">
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <div>
                                                            <h5 class="card-title text-dark fw-bold mb-2">Jumlah Soal
                                                            </h5>
                                                            <p class="card-text mb-1"><?php echo $total_soal; ?> soal tersedia
                                                            </p>
                                                        </div>
                                                        <div class="ms-3">
                                                            <i class="fa fa-pen-to-square position-absolute text-secondary" 
                                                            style="font-size: 120px; bottom: -30px; right: -30px; opacity: 0.1; z-index: 0;"></i>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Statistik Ujian -->
                                         <div class="col-md-4">
                                            <div class="card shadow border-secondary border mb-3 position-relative overflow-hidden" style="height: 150px;">
                                                <div class="card-body">
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <div>
                                                            <h5 class="card-title text-dark fw-bold mb-2">Ujian
                                                            </h5>
                                                            <p class="card-text mb-1"><?php echo $total_ujian; ?> Siswa Selesai
                                                            </p>
                                                        </div>
                                                        <div class="ms-3">
                                                            <i class="fa fa-address-card position-absolute text-secondary" 
                                                            style="font-size: 120px; bottom: -30px; right: -30px; opacity: 0.1; z-index: 0;"></i>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
										
                                        <div class="col-md-12" style="display:none">
											<h2>Daftar Ruang</h2>
											<div class="table-responsive">
											<table class="table table-bordered table-striped">
												<thead>
													<tr>
														<th>Ruang</th>
														<th>Pengawas 1</th>
														<th>Pengawas 2</th>
														<th>Token</th>
														<th>Aksi</th>
													</tr>
												</thead>
												<tbody>
													<?php while ($row = mysqli_fetch_assoc($result_ruang)) : ?>
														<tr>
															<td><?= $row['id'] ?></td>
															<td>
																<?php
																	if (!empty($row['pengawas_1']) && isset($pengawas[$row['pengawas_1']])) {
																		echo $pengawas[$row['pengawas_1']]['username'] . " - " . $pengawas[$row['pengawas_1']]['nama'];
																	} else {
																		echo '<button class="btn btn-primary awasi-btn" onclick="handleAwasiButtonClick(' . $row['id'] . ', 1)">Awasi</button>';
																	}
																?>
															</td>
															<td>
																<?php
																	if (!empty($row['pengawas_2']) && isset($pengawas[$row['pengawas_2']])) {
																		echo $pengawas[$row['pengawas_2']]['username'] . " - " . $pengawas[$row['pengawas_2']]['nama'];
																	} else {
																		echo '<button class="btn btn-primary awasi-btn" onclick="handleAwasiButtonClick(' . $row['id'] . ', 2)">Awasi</button>';
																	}
																?>
															</td>
															<td><?= $row['token'] ?></td>
															<td>
																<!-- Tombol Batal Awasi -->
																<?php if (!empty($row['pengawas_1']) || !empty($row['pengawas_2'])) : ?>
																	<button class="btn btn-primary batal-btn" data-id="<?= $row['id'] ?>">Batal Awasi</button>
																<?php endif; ?>
															</td>
														</tr>
													<?php endwhile; ?>
												</tbody>
											</table>
										</div>
										</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
            </main>
        </div>
    </div>
    <?php include '../inc/js.php'; ?>
    <script src="../assets/js/chart.js"></script>
    <script>
	window.onload = function() {
      const url = "https://cbt.smkn1petarukan.sch.id/siswa"; // URL tujuan QR
      new QRCode(document.getElementById("qrcode"), {
        text: url,
        width: 200,
        height: 200,
        colorDark: "#000000",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
      });
    };
	
    const ctx = document.getElementById('chartRekapUjian').getContext('2d');
    const chartRekapUjian = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($rekap_data['labels']); ?>,
            datasets: [{
                label: 'Jumlah Siswa',
                data: <?php echo json_encode($rekap_data['jumlah']); ?>,
                fill: false,
                borderColor: 'rgba(75, 192, 192, 1)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                tension: 0.4, // Semakin tinggi nilainya (0–1), semakin bergelombang
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            animation: {
                duration: 2000,
                easing: 'easeInOutQuart' // efek animasi gelombang halus
            },
            scales: {
                y: {
                    beginAtZero: true,
                    precision: 0
                }
            }
        }
    });
    // Grafik Statistik Nilai per Kode Soal
    const ctxKode = document.getElementById('chartKodeSoal').getContext('2d');

    // Buat gradient linear (dari kiri ke kanan)
    const gradientBlue = ctxKode.createLinearGradient(0, 0, 400, 0);
    gradientBlue.addColorStop(0, 'rgba(255, 0, 200, 0.6)');
    gradientBlue.addColorStop(1, 'rgba(0, 200, 255, 0.9)');
    const chartKodeSoal = new Chart(ctxKode, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($kode_soal_data['labels']); ?>,
            datasets: [{
                label: 'Rata-rata Nilai',
                data: <?php echo json_encode($kode_soal_data['rata']); ?>,
                backgroundColor: gradientBlue,
                borderWidth: 0,
                borderRadius: 0, // lebih bulat ujung bar
                barThickness: 5 // bar tipis
            }]
        },
        options: {
            indexAxis: 'y', // horizontal
            responsive: true,
            animation: {
                duration: 1200,
                easing: 'easeOutCubic' // animasi smooth modern
            },
            scales: {
                x: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        stepSize: 10
                    },
                    grid: {
                        drawBorder: false,
                        color: 'rgba(0,0,0,0.05)' // grid halus
                    }
                },
                y: {
                    ticks: {
                        autoSkip: false
                    },
                    grid: {
                        display: false // hilangkan garis grid Y
                    }
                }
            },
            plugins: {
                legend: {
                    display: false // buang legend supaya clean
                }
            }
        }
    });

    // Grafik 10 Siswa dengan Rata-rata Nilai Tertinggi
    // Grafik 10 Siswa dengan Rata-rata Nilai Tertinggi (Doughnut Chart)
    const ctxTop = document.getElementById('chartTopSiswa').getContext('2d');
    const chartTopSiswa = new Chart(ctxTop, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($top_siswa_data['labels']); ?>,
            datasets: [{
                label: 'Rata-rata Nilai',
                data: <?php echo json_encode($top_siswa_data['rata']); ?>,
                backgroundColor: [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0',
                    '#9966FF', '#FF9F40', '#00C49F', '#FF6666',
                    '#6699FF', '#FFCC99'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const index = context.dataIndex;
                            const nama = context.label;
                            const nilai = context.dataset.data[index];
                            const jumlahUjian = <?php echo json_encode($top_siswa_data['ujian']); ?>[index];
                            return `${nama}: ${nilai} (Ujian: ${jumlahUjian}x)`;
                        }
                    }
                },
                legend: {
                    position: 'bottom'
                },
                title: {
                    display: true,
                    text: 'Top 10 Siswa (Rata-rata Nilai)'
                }
            },
            animation: {
                animateRotate: true,
                duration: 1500
            }
        }
    });
	
	function handleAwasiButtonClick(idRuang, pengawas) {
		//alert("ID Ruang: " + idRuang);  // Debugging untuk melihat ID ruang
		//alert("Pengawas: " + pengawas);  // Debugging untuk melihat pengawas
		//alert("Pengawas: " + usernameku);  // Debugging untuk melihat pengawas
		us = "<?php echo $username_pengawas; ?>";
		fetch('awasi_set.php', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
			},
			body: JSON.stringify({ id: idRuang, pengawas: pengawas, username: us})
		})
		.then(response => response.text())
		.then(data => {
			console.log(data);
			try {
				const jsonData = JSON.parse(data);  // Coba parsing JSON jika formatnya benar
				if (jsonData.success) {
					location.reload(); // Reload halaman setelah berhasil
				} else {
					alert(jsonData.message);
				}
			} catch (e) {
				console.error("Invalid JSON: ", e);
			}
		})
		.catch(error => {
			console.error('Error:', error);
			alert('Terjadi kesalahan pada permintaan.');
		});
	}


    // Meng-handle tombol "Batal Awasi"
    document.querySelectorAll('.batal-btn').forEach(button => {
        button.addEventListener('click', function() {
            var idRuang = this.getAttribute('data-id');
            
            // Mengirim permintaan untuk menghapus pengawas
            fetch('awasi_batal.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id: idRuang })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload(); // Reload halaman setelah berhasil
                } else {
                    alert('Terjadi kesalahan saat membatalkan pengawasan.');
                }
            });
        });
    });
    </script>
</body>

</html>