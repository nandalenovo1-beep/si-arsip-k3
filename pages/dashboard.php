<?php
require_once __DIR__ . '/../config/database.php';


$totalArsip = (int) $pdo->query(
    "SELECT COUNT(*) FROM arsip"
)->fetchColumn();

$totalMasuk = (int) $pdo->query(
    "SELECT COUNT(*) FROM arsip WHERE jenis_arsip = 'surat_masuk'"
)->fetchColumn();

$totalKeluar = (int) $pdo->query(
    "SELECT COUNT(*) FROM arsip WHERE jenis_arsip = 'surat_keluar'"
)->fetchColumn();

$totalLaporan = (int) $pdo->query(
    "SELECT COUNT(*) FROM arsip WHERE jenis_arsip = 'laporan_kegiatan'"
)->fetchColumn();


$stmt = $pdo->query("
    SELECT
        kode_arsip,
        nama_dokumen,
        jenis_arsip,
        tanggal_dokumen,
        asal_tujuan
    FROM arsip
    ORDER BY created_at DESC
    LIMIT 5
");

$arsipTerbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);


$stmtBulanan = $pdo->query("
    SELECT
        MONTH(tanggal_dokumen) AS bulan,
        SUM(jenis_arsip = 'surat_masuk') AS surat_masuk,
        SUM(jenis_arsip = 'surat_keluar') AS surat_keluar,
        SUM(jenis_arsip = 'laporan_kegiatan') AS laporan_kegiatan
    FROM arsip
    WHERE tanggal_dokumen IS NOT NULL
      AND YEAR(tanggal_dokumen) = YEAR(CURDATE())
    GROUP BY MONTH(tanggal_dokumen)
    ORDER BY MONTH(tanggal_dokumen)
");

$dataBulananDb = $stmtBulanan->fetchAll(PDO::FETCH_ASSOC);

$statistikBulanan = array_fill(1, 12, [
    'surat_masuk' => 0,
    'surat_keluar' => 0,
    'laporan_kegiatan' => 0
]);

foreach ($dataBulananDb as $row) {
    $bulan = (int) $row['bulan'];

    $statistikBulanan[$bulan] = [
        'surat_masuk' => (int) $row['surat_masuk'],
        'surat_keluar' => (int) $row['surat_keluar'],
        'laporan_kegiatan' => (int) $row['laporan_kegiatan']
    ];
}



$stmtJenis = $pdo->query("
    SELECT jenis_arsip, COUNT(*) AS total
    FROM arsip
    GROUP BY jenis_arsip
");

$distribusiJenis = $stmtJenis->fetchAll(PDO::FETCH_KEY_PAIR);



$labelBulan = [
    'Januari', 'Februari', 'Maret', 'April',
    'Mei', 'Juni', 'Juli', 'Agustus',
    'September', 'Oktober', 'November', 'Desember'
];

$dataSuratMasuk = [];
$dataSuratKeluar = [];
$dataLaporan = [];

for ($i = 1; $i <= 12; $i++) {
    $dataSuratMasuk[] = $statistikBulanan[$i]['surat_masuk'];
    $dataSuratKeluar[] = $statistikBulanan[$i]['surat_keluar'];
    $dataLaporan[] = $statistikBulanan[$i]['laporan_kegiatan'];
}

$jumlahJenis = [
    (int) ($distribusiJenis['surat_masuk'] ?? 0),
    (int) ($distribusiJenis['surat_keluar'] ?? 0),
    (int) ($distribusiJenis['laporan_kegiatan'] ?? 0)
];

$belumAdaJenis = array_sum($jumlahJenis) === 0;

$labelJenis = $belumAdaJenis
    ? ['Belum ada data']
    : ['Surat Masuk', 'Surat Keluar', 'Laporan Kegiatan'];

$dataJenisChart = $belumAdaJenis
    ? [1]
    : $jumlahJenis;

$warnaJenis = $belumAdaJenis
    ? ['#E5EAF0']
    : ['#438FC8', '#E5A04D', '#8063C7'];

$nama = htmlspecialchars($_SESSION['user']['nama'] ?? 'Pengguna');
?>

<main class="page-content">

    <section class="welcome-card">
        <h3>Selamat Datang, <?= $nama ?>!</h3>
        <p>
            Selamat bekerja di Sistem Informasi Pengarsipan Digital
            Bidang K3 DPPKB. Kelola arsip secara mudah, cepat,
            dan terorganisir.
        </p>
    </section>


    <h5 class="section-title">Ringkasan Arsip</h5>

    <div class="row g-3">

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon"
                     style="background:#eaf5ee;color:#176b43;">
                    <i class="bi bi-archive"></i>
                </div>
                <div class="stat-label">Total Arsip</div>
                <div class="stat-number"><?= $totalArsip ?></div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon"
                     style="background:#e9f2ff;color:#3975bd;">
                    <i class="bi bi-envelope-arrow-down"></i>
                </div>
                <div class="stat-label">Surat Masuk</div>
                <div class="stat-number"><?= $totalMasuk ?></div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon"
                     style="background:#fff2e5;color:#d88731;">
                    <i class="bi bi-envelope-arrow-up"></i>
                </div>
                <div class="stat-label">Surat Keluar</div>
                <div class="stat-number"><?= $totalKeluar ?></div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon"
                     style="background:#f1edff;color:#8063c7;">
                    <i class="bi bi-file-earmark-text"></i>
                </div>
                <div class="stat-label">Laporan Kegiatan</div>
                <div class="stat-number"><?= $totalLaporan ?></div>
            </div>
        </div>

    </div>


    <div class="row g-3 dashboard-chart-row">

        <div class="col-12 col-lg-8">
            <section class="content-card chart-card">

                <h5 class="section-title">
                    Statistik Arsip Bulanan
                </h5>

                <p class="chart-description">
                    Jumlah arsip per bulan tahun <?= date('Y') ?>.
                </p>

                <div class="chart-container chart-bar-container">
                    <canvas id="diagramBulanan"></canvas>
                </div>

            </section>
        </div>


        <div class="col-12 col-lg-4">
            <section class="content-card chart-card">

                <h5 class="section-title">
                    Distribusi Jenis Arsip
                </h5>

                <p class="chart-description">
                    Jumlah arsip berdasarkan jenis.
                </p>

                <div class="chart-container chart-doughnut-container">
                    <canvas id="diagramJenis"></canvas>
                </div>

            </section>
        </div>

    </div>


   
<section class="content-card recent-archive-card">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="section-title mb-0">Arsip Terbaru</h5>

        <a href="index.php?page=pencarian"
           class="text-success text-decoration-none small">
            Lihat Semua <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <?php if (count($arsipTerbaru) > 0): ?>

        <div class="table-responsive archive-desktop">
            <table class="table table-hover mb-0">

                <thead>
                    <tr>
                        <th>Kode Arsip</th>
                        <th>Nama Dokumen</th>
                        <th>Jenis</th>
                        <th>Tanggal</th>
                        <th>Asal / Tujuan</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($arsipTerbaru as $arsip): ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars($arsip['kode_arsip']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($arsip['nama_dokumen']) ?>
                            </td>

                            <td>
                                <?php
                                $jenis = [
                                    'surat_masuk' => 'Surat Masuk',
                                    'surat_keluar' => 'Surat Keluar',
                                    'laporan_kegiatan' => 'Laporan Kegiatan'
                                ];
                                ?>

                                <span class="badge-status">
                                    <?= $jenis[$arsip['jenis_arsip']] ?? 'Lainnya' ?>
                                </span>
                            </td>

                            <td>
                                <?= date(
                                    'd-m-Y',
                                    strtotime($arsip['tanggal_dokumen'])
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($arsip['asal_tujuan'] ?? '-') ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>


        <div class="archive-mobile">

            <?php foreach ($arsipTerbaru as $arsip): ?>

                <div class="archive-mobile-item">

                    <div class="archive-mobile-header">
                        <span class="archive-mobile-code">
                            <i class="bi bi-file-earmark-text"></i>
                            <?= htmlspecialchars($arsip['kode_arsip']) ?>
                        </span>

                        <span class="archive-mobile-date">
                            <?= date(
                                'd-m-Y',
                                strtotime($arsip['tanggal_dokumen'])
                            ) ?>
                        </span>
                    </div>

                    <div class="archive-mobile-name">
                        <?= htmlspecialchars($arsip['nama_dokumen']) ?>
                    </div>

                    <div class="archive-mobile-detail">
                        <span>Jenis Arsip</span>
                        <strong>
                            <?= $jenis[$arsip['jenis_arsip']] ?? 'Lainnya' ?>
                        </strong>
                    </div>

                    <div class="archive-mobile-detail">
                        <span>Asal / Tujuan</span>
                        <strong>
                            <?= htmlspecialchars($arsip['asal_tujuan'] ?? '-') ?>
                        </strong>
                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="archive-empty">
            <i class="bi bi-folder2-open"></i>
            <p>Belum ada arsip yang tersimpan.</p>
        </div>

    <?php endif; ?>

</section>

</main>


<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const labelBulan = <?= json_encode($labelBulan) ?>;
    const dataSuratMasuk = <?= json_encode($dataSuratMasuk) ?>;
    const dataSuratKeluar = <?= json_encode($dataSuratKeluar) ?>;
    const dataLaporan = <?= json_encode($dataLaporan) ?>;

    const labelJenis = <?= json_encode($labelJenis) ?>;
    const dataJenisChart = <?= json_encode($dataJenisChart) ?>;
    const warnaJenis = <?= json_encode($warnaJenis) ?>;



    const canvasBulanan = document.getElementById('diagramBulanan');

    if (canvasBulanan) {
        new Chart(canvasBulanan, {
            type: 'bar',

            data: {
                labels: labelBulan,

                datasets: [
                    {
                        label: 'Surat Masuk',
                        data: dataSuratMasuk,
                        backgroundColor: '#438FC8',
                        borderRadius: 4,
                        maxBarThickness: 22
                    },
                    {
                        label: 'Surat Keluar',
                        data: dataSuratKeluar,
                        backgroundColor: '#E5A04D',
                        borderRadius: 4,
                        maxBarThickness: 22
                    },
                    {
                        label: 'Laporan Kegiatan',
                        data: dataLaporan,
                        backgroundColor: '#8063C7',
                        borderRadius: 4,
                        maxBarThickness: 22
                    }
                ]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                interaction: {
                    intersect: false,
                    mode: 'index'
                },

                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 12,
                            font: {
                                family: 'Poppins',
                                size: 10
                            }
                        }
                    }
                },

                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            maxRotation: 40,
                            minRotation: 0,
                            autoSkip: true,
                            font: {
                                family: 'Poppins',
                                size: 9
                            }
                        }
                    },

                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            font: {
                                family: 'Poppins',
                                size: 10
                            }
                        }
                    }
                }
            }
        });
    }


    const canvasJenis = document.getElementById('diagramJenis');

    if (canvasJenis) {
        new Chart(canvasJenis, {
            type: 'doughnut',

            data: {
                labels: labelJenis,

                datasets: [{
                    data: dataJenisChart,
                    backgroundColor: warnaJenis,
                    borderWidth: 3,
                    borderColor: '#ffffff',
                    hoverOffset: 5
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',

                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 12,
                            font: {
                                family: 'Poppins',
                                size: 10
                            }
                        }
                    },

                    tooltip: {
                        enabled: <?= $belumAdaJenis ? 'false' : 'true' ?>
                    }
                }
            }
        });
    }

});
</script>
