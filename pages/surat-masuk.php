<?php
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$keyword = trim($_GET['cari'] ?? '');
$tanggal_awal = $_GET['tanggal_awal'] ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';

$sql = "SELECT * FROM arsip WHERE jenis_arsip = 'surat_masuk'";
$params = [];

if ($keyword !== '') {
    $sql .= " AND (
        nomor_dokumen LIKE :cari1
        OR nama_dokumen LIKE :cari2
        OR asal_tujuan LIKE :cari3
        OR perihal LIKE :cari4
    )";

    $cari = "%{$keyword}%";
    $params['cari1'] = $cari;
    $params['cari2'] = $cari;
    $params['cari3'] = $cari;
    $params['cari4'] = $cari;
}

// Filter tanggal
if ($tanggal_awal !== '') {
    $sql .= " AND tanggal_dokumen >= :tanggal_awal";
    $params['tanggal_awal'] = $tanggal_awal;
}

if ($tanggal_akhir !== '') {
    $sql .= " AND tanggal_dokumen <= :tanggal_akhir";
    $params['tanggal_akhir'] = $tanggal_akhir;
}

$sql .= " ORDER BY tanggal_dokumen DESC, id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data_surat = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_surat = count($data_surat);

$stmtAktivitas = $pdo->query("
    SELECT id, nama_dokumen, nomor_dokumen, asal_tujuan, created_at
    FROM arsip
    WHERE jenis_arsip = 'surat_masuk'
    ORDER BY created_at DESC, id DESC
    LIMIT 5
");
$aktivitas_terbaru = $stmtAktivitas->fetchAll(PDO::FETCH_ASSOC);

$stmtKategori = $pdo->query("
    SELECT k.nama_kategori, COUNT(a.id) AS jumlah
    FROM kategori_arsip k
    LEFT JOIN arsip a
        ON a.kategori_id = k.id
        AND a.jenis_arsip = 'surat_masuk'
    GROUP BY k.id, k.nama_kategori
    ORDER BY k.nama_kategori ASC
");
$statistik_kategori = $stmtKategori->fetchAll(PDO::FETCH_ASSOC);

$tahun_statistik = date('Y');
$stmtBulanan = $pdo->prepare("
    SELECT MONTH(tanggal_dokumen) AS bulan, COUNT(*) AS jumlah
    FROM arsip
    WHERE jenis_arsip = 'surat_masuk'
      AND YEAR(tanggal_dokumen) = :tahun
    GROUP BY MONTH(tanggal_dokumen)
");
$stmtBulanan->execute(['tahun' => $tahun_statistik]);
$data_bulanan_db = $stmtBulanan->fetchAll(PDO::FETCH_KEY_PAIR);

$nama_bulan = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

$data_grafik = [];
$nilai_maksimum = 0;

foreach ($nama_bulan as $nomor_bulan => $label_bulan) {
    $jumlah_bulan = (int) ($data_bulanan_db[$nomor_bulan] ?? 0);
    $data_grafik[] = [
        'label' => $label_bulan,
        'jumlah' => $jumlah_bulan
    ];
    $nilai_maksimum = max($nilai_maksimum, $jumlah_bulan);
}
?>

<style>


.surat-page {
    padding: 4px 0 24px;
    color: #29415f;
}

.surat-page .page-heading {
    margin-bottom: 22px;
}

.surat-page .page-heading h4 {
    font-size: 22px;
    font-weight: 700;
    margin-bottom: 5px;
}

.surat-page .page-heading p {
    color: #8292a8;
    font-size: 13px;
    margin: 0;
}

.surat-summary {
    background: #fff;
    border: 1px solid #edf1f6;
    border-radius: 12px;
    padding: 19px 22px;
    display: flex;
    align-items: center;
    gap: 16px;
    max-width: 350px;
    min-height: 105px;
    margin-bottom: 22px;
    box-shadow: 0 3px 12px rgba(30, 58, 95, 0.04);
}

.surat-summary .summary-icon {
    width: 52px;
    height: 52px;
    border-radius: 12px;
    background: #e8f2ff;
    color: #3989ce;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
    flex-shrink: 0;
}

.surat-summary .summary-label {
    font-size: 12px;
    color: #8292a8;
    margin-bottom: 4px;
}

.surat-summary .summary-value {
    font-size: 25px;
    font-weight: 700;
    color: #29415f;
    line-height: 1.2;
}

.surat-panel {
    background: #fff;
    border: 1px solid #edf1f6;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(30, 58, 95, 0.04);
    margin-bottom: 22px;
    overflow: hidden;
}

.surat-panel-header {
    padding: 17px 20px;
    border-bottom: 1px solid #edf1f6;
}

.surat-panel-header h6 {
    font-size: 14px;
    font-weight: 700;
    color: #29415f;
    margin: 0;
}

.surat-panel-body {
    padding: 20px;
}

.surat-page .form-label {
    color: #52657e;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
}

.surat-page .form-control {
    min-height: 43px;
    border: 1px solid #e1e8f0;
    border-radius: 8px;
    font-size: 12px;
    color: #29415f;
    box-shadow: none;
}

.surat-page .form-control:focus {
    border-color: #70a9dc;
    box-shadow: 0 0 0 3px rgba(57, 137, 206, 0.10);
}

.surat-page .input-group-text {
    border-color: #e1e8f0;
    background: #f7faff;
    color: #8292a8;
    border-radius: 8px 0 0 8px;
}

.surat-page .input-group .form-control {
    border-radius: 0 8px 8px 0;
}

.surat-page .btn {
    min-height: 42px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    padding: 9px 16px;
}

/* Tabel */
.surat-table {
    min-width: 900px;
    margin-bottom: 0;
}

.surat-table thead th {
    background: #f0f6fc;
    color: #3979ad;
    font-size: 11px;
    font-weight: 700;
    padding: 14px 12px;
    border: none;
    white-space: nowrap;
}

.surat-table tbody td {
    color: #52657e;
    font-size: 12px;
    padding: 14px 12px;
    border-bottom: 1px solid #edf1f6;
    vertical-align: middle;
}

.surat-table tbody tr:last-child td {
    border-bottom: none;
}

.surat-table tbody tr:hover {
    background: #f9fbfe;
}

.surat-table .document-name {
    color: #29415f;
    font-weight: 600;
}

.surat-table .btn-file {
     width: 38px;
     height: 38px;
     display: inline-flex;
     align-items: center;
     justify-content: center;
     padding: 0;
     min-height: 38px;
     border: 0;
     border-radius: 11px;
     font-size: 16px;
     transition: background .2s ease, color .2s ease, transform .2s ease;
}
.surat-page .btn-file-pdf { color: #287db8; background: #eaf3ff; }
.surat-page .btn-file-pdf:hover { color: #fff; background: #287db8; transform: translateY(-1px); }
.archive-actions {
     display: inline-flex;
     align-items: center;
     justify-content: center;
     gap: 7px;
     white-space: nowrap;
}
.surat-page .action-btn {
     width: 38px;
     height: 38px;
     min-height: 38px;
     display: inline-flex;
     align-items: center;
     justify-content: center;
     padding: 0;
     border: 0;
     border-radius: 11px;
     font-size: 16px;
     transition: background .2s ease, color .2s ease, transform .2s ease;
}
.surat-page .action-btn:hover { transform: translateY(-1px); }
.surat-page .action-detail { color: #58748f; background: #edf3f8; }
.surat-page .action-detail:hover { color: #fff; background: #58748f; }
.surat-page .action-edit { color: #287db8; background: #e7f2ff; }
.surat-page .action-edit:hover { color: #fff; background: #287db8; }
.surat-page .action-delete { color: #d94b55; background: #fff0f0; }
.surat-page .action-delete:hover { color: #fff; background: #d94b55; }
.archive-card-actions .action-btn { width: 36px; height: 36px; min-height: 36px; }

.surat-empty {
    padding: 45px 15px !important;
    text-align: center;
}

.surat-empty i {
    font-size: 38px;
    color: #a8b8ca;
    display: block;
    margin-bottom: 12px;
}

.surat-empty h6 {
    color: #52657e;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 5px;
}

.surat-empty p {
    color: #94a3b8;
    font-size: 11px;
    margin: 0;
}

@media (max-width: 768px) {
    .surat-page .page-heading h4 {
        font-size: 19px;
    }

    .surat-summary {
        max-width: 100%;
        min-height: 90px;
        padding: 15px;
    }

    .surat-panel-body {
        padding: 15px;
    }

    .surat-page .search-actions {
        display: flex;
        width: 100%;
    }

    .surat-page .search-actions .btn {
        flex: 1;
    }
}

.archive-desktop { display: block; }
.archive-mobile { display: none; }

@media (max-width: 768px) {
    .archive-desktop { display: none; }

    .archive-mobile {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .archive-card {
        background: #fff;
        border: 1px solid #e5edf6;
        border-radius: 12px;
        padding: 15px;
        box-shadow: 0 3px 10px rgba(30, 58, 95, .05);
    }

    .archive-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 12px;
    }

    .archive-card-title {
        font-size: 13px;
        font-weight: 700;
        color: #29415f;
        margin: 0;
        overflow-wrap: anywhere;
    }

    .archive-card-number {
        font-size: 11px;
        color: #8292a8;
        margin-top: 4px;
        overflow-wrap: anywhere;
    }

    .archive-card-badge {
        background: #e8f2ff;
        color: #3989ce;
        padding: 5px 9px;
        border-radius: 6px;
        font-size: 10px;
        font-weight: 600;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .archive-card-info {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        padding: 12px 0;
        border-top: 1px solid #edf1f6;
        border-bottom: 1px solid #edf1f6;
    }

    .archive-card-label {
        display: block;
        font-size: 10px;
        color: #94a3b8;
        margin-bottom: 4px;
    }

    .archive-card-value {
        font-size: 11px;
        font-weight: 600;
        color: #52657e;
        overflow-wrap: anywhere;
    }

    .archive-card-subject { padding-top: 11px; }

    .archive-card-actions {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        margin-top: 12px;
    }

    .archive-card-actions .btn {
        min-height: 34px;
        font-size: 11px;
    }
}


.surat-page {
    position: relative;
    isolation: isolate;
    overflow: hidden;

    background:
        radial-gradient(
            ellipse at 90% 8%,
            rgba(96, 165, 250, .24),
            transparent 34%
        ),
        radial-gradient(
            ellipse at 5% 95%,
            rgba(147, 197, 253, .22),
            transparent 32%
        ),
        linear-gradient(
            145deg,
            #f7faff 0%,
            #edf5ff 52%,
            #f8fbff 100%
        );
}

.surat-page::before {
    content: "";
    position: absolute;
    z-index: 0;
    pointer-events: none;

    width: 520px;
    height: 520px;
    top: -300px;
    right: -170px;

    border: 2px solid rgba(59, 130, 246, .13);
    border-radius: 50%;

    box-shadow:
        0 0 0 35px rgba(59, 130, 246, .045),
        0 0 0 85px rgba(59, 130, 246, .035),
        0 0 0 145px rgba(59, 130, 246, .025);
}

.surat-page::after {
    content: "";
    position: absolute;
    z-index: 0;
    pointer-events: none;

    width: 420px;
    height: 260px;
    bottom: -180px;
    left: -130px;

    background: linear-gradient(
        135deg,
        rgba(96, 165, 250, .13),
        rgba(191, 219, 254, .02)
    );

    border-radius: 50%;
    transform: rotate(-25deg);
}

.surat-page > * {
    position: relative;
    z-index: 1;
}


.bulk-toolbar {
    display: none;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 12px 15px;
    margin-bottom: 16px;
    background: #f0f6fc;
    border: 1px solid #dceaf8;
    border-radius: 10px;
}
.bulk-toolbar.show { display: flex; }
.bulk-toolbar .bulk-count {
    color: #29415f;
    font-size: 12px;
    font-weight: 700;
}
.archive-select,
#selectAllArchives {
    width: 16px;
    height: 16px;
    cursor: pointer;
    accent-color: #3989ce;
    flex-shrink: 0;
}
.archive-select-wrap {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.archive-card-select {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 12px;
    color: #52657e;
    font-size: 11px;
    font-weight: 600;
}


.surat-insight-grid {
    margin-bottom: 22px;
}
.surat-insight-panel {
    height: 100%;
    background: #fff;
    border: 1px solid #edf1f6;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(30, 58, 95, .04);
    overflow: hidden;
}
.surat-insight-header {
    padding: 15px 17px;
    border-bottom: 1px solid #edf1f6;
}
.surat-insight-header h6 {
    margin: 0;
    color: #29415f;
    font-size: 13px;
    font-weight: 700;
}
.surat-insight-body {
    padding: 15px 17px;
}
.activity-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid #f0f3f7;
}
.activity-item:first-child { padding-top: 0; }
.activity-item:last-child {
    padding-bottom: 0;
    border-bottom: 0;
}
.activity-icon {
    width: 32px;
    height: 32px;
    flex: 0 0 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 9px;
    background: #eaf3ff;
    color: #3989ce;
}
.activity-name {
    color: #29415f;
    font-size: 11px;
    font-weight: 700;
    overflow-wrap: anywhere;
}
.activity-meta {
    color: #8292a8;
    font-size: 10px;
    margin-top: 3px;
}
.category-stat-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid #f0f3f7;
    font-size: 11px;
}
.category-stat-row:first-child { padding-top: 0; }
.category-stat-row:last-child {
    padding-bottom: 0;
    border-bottom: 0;
}
.category-stat-name { color: #52657e; }
.category-stat-value {
    color: #29415f;
    font-weight: 700;
    white-space: nowrap;
}
.month-chart {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 5px;
    height: 155px;
    padding-top: 10px;
}
.month-chart-item {
    flex: 1 1 0;
    min-width: 0;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
}
.month-chart-value {
    color: #52657e;
    font-size: 9px;
    line-height: 1;
}
.month-chart-track {
    width: 100%;
    max-width: 22px;
    height: 105px;
    display: flex;
    align-items: flex-end;
    background: #f0f6fc;
    border-radius: 5px 5px 2px 2px;
    overflow: hidden;
}
.month-chart-bar {
    width: 100%;
    min-height: 0;
    background: linear-gradient(180deg, #58a2e2, #2f78b7);
    border-radius: 5px 5px 2px 2px;
    transition: height .25s ease;
}
.month-chart-label {
    color: #8292a8;
    font-size: 9px;
}
.insight-empty {
    color: #94a3b8;
    font-size: 11px;
    text-align: center;
    padding: 18px 5px;
}
@media (max-width: 768px) {
    .surat-insight-header { padding: 13px 15px; }
    .surat-insight-body { padding: 13px 15px; }
    .month-chart { height: 140px; }
}

</style>

<div class="container-fluid surat-page">

    <?php if (!empty($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['flash_type'] ?? 'success'); ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['flash_message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
        <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <!-- Header halaman -->
    <div class="page-heading d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h4>Surat Masuk</h4>
            <p>Kelola dan pantau arsip surat masuk Bidang K3.</p>
        </div>

        <span class="badge bg-primary-subtle text-primary px-3 py-2">
            <i class="bi bi-envelope-arrow-down me-1"></i>
            <?= $total_surat; ?> Data Surat
        </span>
    </div>

    <!-- Ringkasan -->
    <div class="surat-summary">
        <div class="summary-icon">
            <i class="bi bi-envelope"></i>
        </div>

        <div>
            <div class="summary-label">Total Surat Masuk</div>
            <div class="summary-value"><?= $total_surat; ?></div>
        </div>
    </div>


    <div class="row g-3 surat-insight-grid">
        <div class="col-xl-4 col-lg-5">
            <div class="surat-insight-panel">
                <div class="surat-insight-header">
                    <h6><i class="bi bi-clock-history text-primary me-2"></i>Aktivitas Surat Terbaru</h6>
                </div>
                <div class="surat-insight-body">
                    <?php if (!empty($aktivitas_terbaru)): ?>
                        <?php foreach ($aktivitas_terbaru as $aktivitas): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="bi bi-file-earmark-plus"></i>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="activity-name">
                                        <?= htmlspecialchars($aktivitas['nama_dokumen'] ?? 'Dokumen tanpa nama'); ?>
                                    </div>
                                    <div class="activity-meta">
                                        <?= htmlspecialchars($aktivitas['nomor_dokumen'] ?? '-'); ?>
                                        &middot;
                                        <?= htmlspecialchars($aktivitas['asal_tujuan'] ?? '-'); ?>
                                    </div>
                                    <div class="activity-meta">
                                        <i class="bi bi-calendar3 me-1"></i>
                                        <?= !empty($aktivitas['created_at']) ? date('d-m-Y H:i', strtotime($aktivitas['created_at'])) : '-'; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="insight-empty">
                            <i class="bi bi-inbox d-block fs-4 mb-2"></i>
                            Belum ada aktivitas surat masuk.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-7">
            <div class="surat-insight-panel">
                <div class="surat-insight-header">
                    <h6><i class="bi bi-collection text-primary me-2"></i>Arsip Berdasarkan Kategori</h6>
                </div>
                <div class="surat-insight-body">
                    <?php if (!empty($statistik_kategori)): ?>
                        <?php foreach ($statistik_kategori as $kategori): ?>
                            <div class="category-stat-row">
                                <span class="category-stat-name">
                                    <?= htmlspecialchars($kategori['nama_kategori']); ?>
                                </span>
                                <span class="category-stat-value">
                                    <?= (int) $kategori['jumlah']; ?> surat
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="insight-empty">Data kategori belum tersedia.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-xl-5 col-lg-12">
            <div class="surat-insight-panel">
                <div class="surat-insight-header d-flex justify-content-between align-items-center gap-2">
                    <h6><i class="bi bi-bar-chart-line text-primary me-2"></i>Grafik Surat Masuk</h6>
                    <span class="text-muted" style="font-size:10px;">Tahun <?= htmlspecialchars($tahun_statistik); ?></span>
                </div>
                <div class="surat-insight-body">
                    <div class="month-chart" role="img" aria-label="Grafik jumlah surat masuk per bulan pada tahun <?= htmlspecialchars($tahun_statistik); ?>">
                        <?php foreach ($data_grafik as $bulan_data): ?>
                            <?php
                                $tinggi_bar = $nilai_maksimum > 0
                                    ? (($bulan_data['jumlah'] / $nilai_maksimum) * 100)
                                    : 0;
                            ?>
                            <div class="month-chart-item" title="<?= htmlspecialchars($bulan_data['label']); ?>: <?= (int) $bulan_data['jumlah']; ?> surat">
                                <span class="month-chart-value"><?= (int) $bulan_data['jumlah']; ?></span>
                                <div class="month-chart-track">
                                    <div class="month-chart-bar" style="height: <?= $tinggi_bar; ?>%;"></div>
                                </div>
                                <span class="month-chart-label"><?= htmlspecialchars($bulan_data['label']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-muted mt-2" style="font-size:10px;">
                        Total surat berdasarkan tanggal dokumen pada tahun berjalan.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="surat-panel">

        <div class="surat-panel-header">
            <h6>
                <i class="bi bi-search text-primary me-2"></i>
                Pencarian dan Filter Surat
            </h6>
        </div>

        <div class="surat-panel-body">
            <form method="GET" action="index.php">
                <input type="hidden" name="page" value="surat-masuk">

                <div class="row g-3 align-items-end">

                    <div class="col-lg-5 col-md-12">
                        <label class="form-label">Cari Surat</label>

                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-search"></i>
                            </span>

                            <input
                                type="text"
                                name="cari"
                                class="form-control"
                                placeholder="Nomor, nama, asal, atau perihal..."
                                value="<?= htmlspecialchars($keyword); ?>"
                            >
                        </div>
                    </div>

                    <div class="col-lg-2 col-md-6">
                        <label class="form-label">Dari Tanggal</label>
                        <input
                            type="date"
                            name="tanggal_awal"
                            class="form-control"
                            value="<?= htmlspecialchars($tanggal_awal); ?>"
                        >
                    </div>

                    <div class="col-lg-2 col-md-6">
                        <label class="form-label">Sampai Tanggal</label>
                        <input
                            type="date"
                            name="tanggal_akhir"
                            class="form-control"
                            value="<?= htmlspecialchars($tanggal_akhir); ?>"
                        >
                    </div>

                    <div class="col-lg-3 col-md-12">
                        <div class="search-actions d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search me-1"></i>
                                Cari
                            </button>

                            <a href="index.php?page=surat-masuk"
                               class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>
                                Reset
                            </a>
                        </div>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <div class="surat-panel">

        <div class="surat-panel-header d-flex flex-wrap align-items-center justify-content-between gap-3">
    <h6>
        <i class="bi bi-table text-primary me-2"></i>
        Daftar Arsip Surat Masuk
    </h6>

    <div class="d-flex align-items-center flex-wrap gap-2">
        <span class="text-muted" style="font-size: 11px;">
            <?= $total_surat; ?> data ditemukan
        </span>

        <button type="button" class="btn btn-outline-primary" id="printAllButton">
            <i class="bi bi-printer me-1"></i>
            Cetak Daftar
        </button>

        <a href="index.php?page=tambah-surat-masuk"
           class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>
            Tambah Surat
        </a>
    </div>
</div>

        <div class="surat-panel-body">

            <div class="bulk-toolbar" id="bulkToolbar">
                <div class="d-flex align-items-center gap-2">
                    <span class="bulk-count" id="bulkCount">0 arsip dipilih</span>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-primary" id="printSelectedButton">
                        <i class="bi bi-printer me-1"></i>
                        Cetak Dipilih
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllButton">
                        <i class="bi bi-check2-square me-1"></i>
                        Pilih Semua
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="clearSelectionButton">
                        <i class="bi bi-x-circle me-1"></i>
                        Batal Pilih
                    </button>
                </div>
            </div>

            <div class="table-responsive archive-desktop">

                <table class="table table-hover surat-table">
                    <thead>
                        <tr>
                            <th class="text-center" width="42">
                                <input type="checkbox" id="selectAllArchives" aria-label="Pilih semua arsip">
                            </th>
                            <th width="50">No</th>
                            <th>Nomor Surat</th>
                            <th>Nama Dokumen</th>
                            <th>Tanggal Surat</th>
                            <th>Asal Surat</th>
                            <th>Perihal</th>
                            <th class="text-center">File</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!empty($data_surat)): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($data_surat as $surat): ?>
                                <tr data-archive-id="<?= (int) $surat['id']; ?>">
                                    <td class="text-center">
                                        <input
                                            type="checkbox"
                                            class="archive-select"
                                            value="<?= (int) $surat['id']; ?>"
                                            aria-label="Pilih arsip <?= htmlspecialchars($surat['nama_dokumen'] ?? ''); ?>"
                                        >
                                    </td>
                                    <td><?= $no++; ?></td>

                                    <td>
                                        <?= htmlspecialchars($surat['nomor_dokumen'] ?? '-'); ?>
                                    </td>

                                    <td class="document-name">
                                        <?= htmlspecialchars($surat['nama_dokumen'] ?? '-'); ?>
                                    </td>

                                    <td>
                                        <?= !empty($surat['tanggal_dokumen'])
                                            ? date('d-m-Y', strtotime($surat['tanggal_dokumen']))
                                            : '-'; ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($surat['asal_tujuan'] ?? '-'); ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($surat['perihal'] ?? '-'); ?>
                                    </td>

                                    <td class="text-center">
                                        <?php if (!empty($surat['file_path'])): ?>

                                            <a
                                                href="<?= htmlspecialchars($surat['file_path']); ?>"
                                                target="_blank"
                                                class="btn btn-file btn-file-pdf"
                                                title="Lihat dokumen PDF"
                                            >
                                                <i class="bi bi-file-earmark-pdf"></i>
                                            </a>

                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="text-center">
                                        <div class="archive-actions">
                                        <button
                                            type="button"
                                            class="btn action-btn action-detail btn-detail-surat"
                                            title="Lihat detail surat"
                                            data-kode="<?= htmlspecialchars($surat['kode_arsip'] ?? '-', ENT_QUOTES); ?>"
                                            data-nomor="<?= htmlspecialchars($surat['nomor_dokumen'] ?? '-', ENT_QUOTES); ?>"
                                            data-nama="<?= htmlspecialchars($surat['nama_dokumen'] ?? '-', ENT_QUOTES); ?>"
                                            data-tanggal="<?= htmlspecialchars($surat['tanggal_dokumen'] ?? '', ENT_QUOTES); ?>"
                                            data-diterima="<?= htmlspecialchars($surat['tanggal_diterima'] ?? '', ENT_QUOTES); ?>"
                                            data-asal="<?= htmlspecialchars($surat['asal_tujuan'] ?? '-', ENT_QUOTES); ?>"
                                            data-perihal="<?= htmlspecialchars($surat['perihal'] ?? '-', ENT_QUOTES); ?>"
                                            data-keterangan="<?= htmlspecialchars($surat['keterangan'] ?? '-', ENT_QUOTES); ?>"
                                            data-file="<?= htmlspecialchars($surat['file_path'] ?? '', ENT_QUOTES); ?>"
                                            data-namafile="<?= htmlspecialchars($surat['nama_file'] ?? '', ENT_QUOTES); ?>"
                                        >
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <a
                                            href="index.php?page=edit-surat-masuk&id=<?= (int) $surat['id']; ?>"
                                            class="btn action-btn action-edit"
                                            title="Edit surat masuk"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <form method="POST" action="index.php?page=hapus-surat-masuk" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus arsip surat masuk ini? Data yang dihapus tidak dapat dikembalikan.');">
                                            <input type="hidden" name="id" value="<?= (int) $surat['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES); ?>">
                                            <button type="submit" class="btn action-btn action-delete" title="Hapus surat masuk">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="9" class="surat-empty">
                                    <i class="bi bi-inbox"></i>

                                    <h6>Belum Ada Data Surat Masuk</h6>

                                    <p>
                                        Data surat masuk belum tersedia atau tidak ditemukan.
                                    </p>
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>
                </table>

            </div>

            <div class="archive-mobile">

                <?php if (!empty($data_surat)): ?>

                    <?php foreach ($data_surat as $surat): ?>

                        <div class="archive-card">

                            <label class="archive-card-select">
                                <input
                                    type="checkbox"
                                    class="archive-select"
                                    value="<?= (int) $surat['id']; ?>"
                                    aria-label="Pilih arsip <?= htmlspecialchars($surat['nama_dokumen'] ?? ''); ?>"
                                >
                                Pilih arsip ini
                            </label>

                            <div class="archive-card-header">
                                <div>
                                    <h6 class="archive-card-title">
                                        <?= htmlspecialchars($surat['nama_dokumen'] ?? '-'); ?>
                                    </h6>

                                    <div class="archive-card-number">
                                        <?= htmlspecialchars($surat['nomor_dokumen'] ?? '-'); ?>
                                    </div>
                                </div>

                                <?php if (!empty($surat['file_path'])): ?>
                                    <span class="archive-card-badge">
                                        <i class="bi bi-file-earmark-pdf me-1"></i>
                                        PDF
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="archive-card-info">
                                <div>
                                    <span class="archive-card-label">Tanggal Surat</span>
                                    <div class="archive-card-value">
                                        <?= !empty($surat['tanggal_dokumen'])
                                            ? date('d-m-Y', strtotime($surat['tanggal_dokumen']))
                                            : '-'; ?>
                                    </div>
                                </div>

                                <div>
                                    <span class="archive-card-label">Asal Surat</span>
                                    <div class="archive-card-value">
                                        <?= htmlspecialchars($surat['asal_tujuan'] ?? '-'); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="archive-card-subject">
                                <span class="archive-card-label">Perihal</span>
                                <div class="archive-card-value">
                                    <?= htmlspecialchars($surat['perihal'] ?? '-'); ?>
                                </div>
                            </div>

                            <div class="archive-card-actions">
                                <button
                                    type="button"
                                    class="btn action-btn action-detail btn-detail-surat"
                                    title="Lihat detail surat"
                                    data-kode="<?= htmlspecialchars($surat['kode_arsip'] ?? '-', ENT_QUOTES); ?>"
                                    data-nomor="<?= htmlspecialchars($surat['nomor_dokumen'] ?? '-', ENT_QUOTES); ?>"
                                    data-nama="<?= htmlspecialchars($surat['nama_dokumen'] ?? '-', ENT_QUOTES); ?>"
                                    data-tanggal="<?= htmlspecialchars($surat['tanggal_dokumen'] ?? '', ENT_QUOTES); ?>"
                                    data-diterima="<?= htmlspecialchars($surat['tanggal_diterima'] ?? '', ENT_QUOTES); ?>"
                                    data-asal="<?= htmlspecialchars($surat['asal_tujuan'] ?? '-', ENT_QUOTES); ?>"
                                    data-perihal="<?= htmlspecialchars($surat['perihal'] ?? '-', ENT_QUOTES); ?>"
                                    data-keterangan="<?= htmlspecialchars($surat['keterangan'] ?? '-', ENT_QUOTES); ?>"
                                    data-file="<?= htmlspecialchars($surat['file_path'] ?? '', ENT_QUOTES); ?>"
                                    data-namafile="<?= htmlspecialchars($surat['nama_file'] ?? '', ENT_QUOTES); ?>"
                                >
                                    <i class="bi bi-eye"></i><span class="visually-hidden">Detail</span>
                                </button>
                                <a
                                    href="index.php?page=edit-surat-masuk&id=<?= (int) $surat['id']; ?>"
                                    class="btn action-btn action-edit"
                                    title="Edit surat masuk"
                                >
                                    <i class="bi bi-pencil-square"></i><span class="visually-hidden">Edit</span>
                                </a>
                                <form method="POST" action="index.php?page=hapus-surat-masuk" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus arsip surat masuk ini? Data yang dihapus tidak dapat dikembalikan.');">
                                    <input type="hidden" name="id" value="<?= (int) $surat['id']; ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES); ?>">
                                    <button type="submit" class="btn action-btn action-delete" title="Hapus surat masuk">
                                        <i class="bi bi-trash"></i><span class="visually-hidden">Hapus</span>
                                    </button>
                                </form>
                                <?php if (!empty($surat['file_path'])): ?>
                                    <a href="<?= htmlspecialchars($surat['file_path']); ?>"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-file-earmark-pdf me-1"></i>
                                        Lihat PDF
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">File tidak tersedia</span>
                                <?php endif; ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="archive-card text-center py-4">
                        <i class="bi bi-inbox"
                           style="font-size: 32px; color: #a8b8ca;"></i>
                        <h6 class="mt-2 mb-1"
                            style="font-size: 13px; color: #52657e;">
                            Belum Ada Data Surat Masuk
                        </h6>
                        <p class="mb-0"
                           style="font-size: 11px; color: #94a3b8;">
                            Data surat masuk belum tersedia atau tidak ditemukan.
                        </p>
                    </div>

                <?php endif; ?>

            </div>
        </div>
    </div>

</div>

<div class="modal fade" id="detailSuratModal" tabindex="-1" aria-labelledby="detailSuratModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" id="detailSuratModalLabel">Detail Surat Masuk</h5>
                    <small class="text-muted" id="detailKodeArsip">-</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><small class="text-muted d-block">Nomor Surat</small><strong id="detailNomor">-</strong></div>
                    <div class="col-md-6"><small class="text-muted d-block">Nama Dokumen</small><strong id="detailNama">-</strong></div>
                    <div class="col-md-6"><small class="text-muted d-block">Tanggal Surat</small><span id="detailTanggal">-</span></div>
                    <div class="col-md-6"><small class="text-muted d-block">Tanggal Diterima</small><span id="detailDiterima">-</span></div>
                    <div class="col-md-6"><small class="text-muted d-block">Asal Surat</small><span id="detailAsal">-</span></div>
                    <div class="col-md-6"><small class="text-muted d-block">Perihal</small><span id="detailPerihal">-</span></div>
                    <div class="col-12"><small class="text-muted d-block">Keterangan</small><div id="detailKeterangan" class="text-break">-</div></div>
                </div>
                <div id="detailPreviewWrap" class="border rounded-3 p-2 d-none">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                        <strong class="small"><i class="bi bi-file-earmark-pdf text-danger me-1"></i><span id="detailNamaFile">Dokumen PDF</span></strong>
                        <a href="#" target="_blank" rel="noopener noreferrer" id="detailOpenFile" class="btn btn-sm btn-outline-primary">Buka PDF</a>
                    </div>
                    <iframe id="detailPdfFrame" title="Preview dokumen surat" style="width:100%;height:420px;border:0;border-radius:6px;"></iframe>
                </div>
                <div id="detailNoFile" class="alert alert-light border mb-0 d-none">Dokumen PDF belum tersedia untuk arsip ini.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const detailModalElement = document.getElementById('detailSuratModal');
    const detailModal = detailModalElement && window.bootstrap
        ? new bootstrap.Modal(detailModalElement)
        : null;

    function formatTanggal(value) {
        if (!value) return '-';
        const parts = value.split('-');
        return parts.length === 3 ? `${parts[2]}-${parts[1]}-${parts[0]}` : value;
    }

    document.querySelectorAll('.btn-detail-surat').forEach(button => {
        button.addEventListener('click', function () {
            const data = this.dataset;
            const setText = (id, value) => {
                const element = document.getElementById(id);
                if (element) element.textContent = value || '-';
            };

            setText('detailKodeArsip', data.kode);
            setText('detailNomor', data.nomor);
            setText('detailNama', data.nama);
            setText('detailTanggal', formatTanggal(data.tanggal));
            setText('detailDiterima', formatTanggal(data.diterima));
            setText('detailAsal', data.asal);
            setText('detailPerihal', data.perihal);
            setText('detailKeterangan', data.keterangan);

            const previewWrap = document.getElementById('detailPreviewWrap');
            const noFile = document.getElementById('detailNoFile');
            const frame = document.getElementById('detailPdfFrame');
            const openLink = document.getElementById('detailOpenFile');
            if (data.file) {
                previewWrap.classList.remove('d-none');
                noFile.classList.add('d-none');
                frame.src = data.file;
                openLink.href = data.file;
                setText('detailNamaFile', data.namafile || 'Dokumen PDF');
            } else {
                previewWrap.classList.add('d-none');
                noFile.classList.remove('d-none');
                frame.removeAttribute('src');
                openLink.removeAttribute('href');
            }

            if (detailModal) detailModal.show();
        });
    });

    if (detailModalElement) {
        detailModalElement.addEventListener('hidden.bs.modal', function () {
            const frame = document.getElementById('detailPdfFrame');
            if (frame) frame.removeAttribute('src');
        });
    }

    const toolbar = document.getElementById('bulkToolbar');
    const countLabel = document.getElementById('bulkCount');
    const selectAllCheckbox = document.getElementById('selectAllArchives');
    const selectAllButton = document.getElementById('selectAllButton');
    const clearButton = document.getElementById('clearSelectionButton');
    const printAllButton = document.getElementById('printAllButton');
    const printSelectedButton = document.getElementById('printSelectedButton');
    const selectionBoxes = Array.from(document.querySelectorAll('.archive-select'));
    const archiveRows = Array.from(document.querySelectorAll('.surat-table tbody tr[data-archive-id]'));

    function getSelectedIds() {
        return new Set(selectionBoxes.filter(box => box.checked).map(box => box.value));
    }

    function updateSelection() {
        const selectedCount = getSelectedIds().size;
        const totalCount = new Set(selectionBoxes.map(box => box.value)).size;

        if (countLabel) countLabel.textContent = selectedCount + ' arsip dipilih';
        if (toolbar) toolbar.classList.toggle('show', selectedCount > 0);

        if (selectAllCheckbox) {
            selectAllCheckbox.checked = selectedCount > 0 && selectedCount === totalCount;
            selectAllCheckbox.indeterminate = selectedCount > 0 && selectedCount < totalCount;
        }
    }

    selectionBoxes.forEach(box => {
        box.addEventListener('change', function () {
            selectionBoxes.forEach(otherBox => {
                if (otherBox.value === box.value) otherBox.checked = box.checked;
            });
            updateSelection();
        });
    });

    function selectAll() {
        selectionBoxes.forEach(box => box.checked = true);
        updateSelection();
    }

    function clearSelection() {
        selectionBoxes.forEach(box => box.checked = false);
        updateSelection();
    }

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function () {
            this.checked ? selectAll() : clearSelection();
        });
    }
    if (selectAllButton) selectAllButton.addEventListener('click', selectAll);
    if (clearButton) clearButton.addEventListener('click', clearSelection);

    function printArchives(selectedOnly) {
        const selectedIds = getSelectedIds();
        if (selectedOnly && selectedIds.size === 0) {
            alert('Pilih minimal satu arsip yang ingin dicetak.');
            return;
        }

        const rows = archiveRows.filter(row => !selectedOnly || selectedIds.has(row.dataset.archiveId));
        if (rows.length === 0) {
            alert('Tidak ada data arsip untuk dicetak.');
            return;
        }

        const escapeHtml = value => String(value).replace(/[&<>"']/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[char]));

        const tableRows = rows.map((row, index) => {
            const cells = row.querySelectorAll('td');
            return `<tr>
                <td>${index + 1}</td>
                <td>${escapeHtml(cells[2]?.innerText.trim() || '-')}</td>
                <td>${escapeHtml(cells[3]?.innerText.trim() || '-')}</td>
                <td>${escapeHtml(cells[4]?.innerText.trim() || '-')}</td>
                <td>${escapeHtml(cells[5]?.innerText.trim() || '-')}</td>
                <td>${escapeHtml(cells[6]?.innerText.trim() || '-')}</td>
            </tr>`;
        }).join('');

        const printWindow = window.open('', '_blank', 'width=1000,height=700');
        if (!printWindow) {
            alert('Jendela cetak diblokir browser. Izinkan pop-up untuk situs ini, lalu coba lagi.');
            return;
        }

        printWindow.document.open();
        printWindow.document.write(`<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Arsip Surat Masuk</title>
<style>
body{font-family:Arial,sans-serif;color:#222;padding:24px}h2{margin:0 0 5px;text-align:center;font-size:18px}p{margin:0 0 20px;text-align:center;font-size:12px;color:#555}.meta{font-size:11px;margin-bottom:12px}table{width:100%;border-collapse:collapse;font-size:11px}th,td{border:1px solid #999;padding:8px;text-align:left;vertical-align:top}th{background:#edf4fb}th:first-child,td:first-child{width:35px;text-align:center}.footer{margin-top:18px;font-size:10px;color:#555}@media print{body{padding:0}@page{size:landscape;margin:15mm}}
</style>
</head>
<body>
<h2>DAFTAR ARSIP SURAT MASUK</h2>
<p>Bidang Ketahanan dan Kesejahteraan Keluarga (K3) - DPPKB</p>
<div class="meta">Jumlah arsip: ${rows.length} | Dicetak: ${new Date().toLocaleString('id-ID')}</div>
<table><thead><tr><th>No</th><th>Nomor Surat</th><th>Nama Dokumen</th><th>Tanggal Surat</th><th>Asal Surat</th><th>Perihal</th></tr></thead><tbody>${tableRows}</tbody></table>
<div class="footer">Dokumen ini dicetak dari sistem SI-ARSIP K3.</div>
<script>window.onload=function(){window.focus();window.print();};<\/script>
</body></html>`);
        printWindow.document.close();
    }

    if (printAllButton) printAllButton.addEventListener('click', () => printArchives(false));
    if (printSelectedButton) printSelectedButton.addEventListener('click', () => printArchives(true));

    updateSelection();
});
</script>
