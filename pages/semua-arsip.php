<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$keyword       = trim($_GET['cari'] ?? '');
$jenis_filter  = $_GET['jenis'] ?? '';
$kategori_filter = $_GET['kategori'] ?? '';
$tanggal_awal  = $_GET['tanggal_awal'] ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';
$page_number   = max(1, (int)($_GET['halaman'] ?? 1));
$per_page      = (int)($_GET['per_halaman'] ?? 10);
$allowed_per_page = [10, 25, 50, 100];
if (!in_array($per_page, $allowed_per_page, true)) {
    $per_page = 10;
}

$where = ["1=1"];
$params = [];

if ($keyword !== '') {
    $where[] = "(
        kode_arsip LIKE :cari1
        OR nomor_dokumen LIKE :cari2
        OR nama_dokumen LIKE :cari3
        OR asal_tujuan LIKE :cari4
        OR perihal LIKE :cari5
    )";
    $like = "%{$keyword}%";
    for ($i = 1; $i <= 5; $i++) {
        $params["cari{$i}"] = $like;
    }
}

if (in_array($jenis_filter, ['surat_masuk', 'surat_keluar'], true)) {
    $where[] = "jenis_arsip = :jenis";
    $params['jenis'] = $jenis_filter;
}

if ($kategori_filter !== '' && ctype_digit((string)$kategori_filter)) {
    $where[] = "kategori_id = :kategori";
    $params['kategori'] = (int)$kategori_filter;
}

if ($tanggal_awal !== '') {
    $where[] = "tanggal_dokumen >= :tanggal_awal";
    $params['tanggal_awal'] = $tanggal_awal;
}

if ($tanggal_akhir !== '') {
    $where[] = "tanggal_dokumen <= :tanggal_akhir";
    $params['tanggal_akhir'] = $tanggal_akhir;
}

$where_sql = implode(' AND ', $where);

$total_semua = (int)$pdo->query("SELECT COUNT(*) FROM arsip")->fetchColumn();
$total_masuk = (int)$pdo->query("SELECT COUNT(*) FROM arsip WHERE jenis_arsip = 'surat_masuk'")->fetchColumn();
$total_keluar = (int)$pdo->query("SELECT COUNT(*) FROM arsip WHERE jenis_arsip = 'surat_keluar'")->fetchColumn();
$total_lainnya = max(0, $total_semua - $total_masuk - $total_keluar);

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM arsip WHERE {$where_sql}");
$count_stmt->execute($params);
$total_filtered = (int)$count_stmt->fetchColumn();

$total_pages = max(1, (int)ceil($total_filtered / $per_page));
$page_number = min($page_number, $total_pages);
$offset = ($page_number - 1) * $per_page;

$stmtKategori = $pdo->query("SELECT id, nama_kategori FROM kategori_arsip ORDER BY nama_kategori ASC");
$kategori_list = $stmtKategori->fetchAll(PDO::FETCH_ASSOC);

$sql_data = "
    SELECT a.*, k.nama_kategori
    FROM arsip a
    LEFT JOIN kategori_arsip k ON k.id = a.kategori_id
    WHERE {$where_sql}
    ORDER BY a.tanggal_dokumen DESC, a.id DESC
    LIMIT :limit OFFSET :offset
";
$stmtData = $pdo->prepare($sql_data);
foreach ($params as $key => $value) {
    $stmtData->bindValue(':' . $key, $value);
}
$stmtData->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtData->execute();
$data_arsip = $stmtData->fetchAll(PDO::FETCH_ASSOC);

$tahun_grafik = date('Y');
$stmtGrafik = $pdo->prepare("
    SELECT MONTH(tanggal_dokumen) AS bulan, COUNT(*) AS jumlah
    FROM arsip
    WHERE YEAR(tanggal_dokumen) = :tahun
      AND jenis_arsip IN ('surat_masuk', 'surat_keluar')
    GROUP BY MONTH(tanggal_dokumen)
");
$stmtGrafik->execute(['tahun' => $tahun_grafik]);
$grafik_db = $stmtGrafik->fetchAll(PDO::FETCH_KEY_PAIR);

$bulan_labels = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];
$grafik_data = [];
$grafik_max = 0;
foreach ($bulan_labels as $nomor => $label) {
    $jumlah = (int)($grafik_db[$nomor] ?? 0);
    $grafik_data[] = ['label' => $label, 'jumlah' => $jumlah];
    $grafik_max = max($grafik_max, $jumlah);
}

if (($_GET['export'] ?? '') === 'csv') {
    $stmtExport = $pdo->prepare("
        SELECT a.kode_arsip, a.jenis_arsip, a.nomor_dokumen, a.nama_dokumen,
               k.nama_kategori, a.tanggal_dokumen, a.asal_tujuan, a.perihal
        FROM arsip a
        LEFT JOIN kategori_arsip k ON k.id = a.kategori_id
        WHERE {$where_sql}
        ORDER BY a.tanggal_dokumen DESC, a.id DESC
    ");
    $stmtExport->execute($params);
    $exportRows = $stmtExport->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=semua-arsip-' . date('Ymd-His') . '.csv');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($output, ['Kode Arsip', 'Jenis Arsip', 'Nomor Dokumen', 'Nama Dokumen', 'Kategori', 'Tanggal Dokumen', 'Asal/Tujuan', 'Perihal'], ';');
    foreach ($exportRows as $row) {
        fputcsv($output, [
            $row['kode_arsip'],
            $row['jenis_arsip'] === 'surat_masuk' ? 'Surat Masuk' : 'Surat Keluar',
            $row['nomor_dokumen'],
            $row['nama_dokumen'],
            $row['nama_kategori'],
            $row['tanggal_dokumen'],
            $row['asal_tujuan'],
            $row['perihal']
        ], ';');
    }
    fclose($output);
    exit;
}

function semuaArsipQuery(array $override = []): string {
    $values = [
        'page' => 'semua-arsip',
        'cari' => $_GET['cari'] ?? '',
        'jenis' => $_GET['jenis'] ?? '',
        'kategori' => $_GET['kategori'] ?? '',
        'tanggal_awal' => $_GET['tanggal_awal'] ?? '',
        'tanggal_akhir' => $_GET['tanggal_akhir'] ?? '',
        'per_halaman' => $_GET['per_halaman'] ?? 10,
        'halaman' => $_GET['halaman'] ?? 1
    ];
    $values = array_merge($values, $override);
    return 'index.php?' . http_build_query($values);
}
?>

<style>
.semua-arsip-page {
    padding: 4px 0 28px;
    color: #29415f;
    position: relative;
    isolation: isolate;
    overflow: visible;
    background:
        radial-gradient(ellipse at 92% 5%, rgba(96,165,250,.20), transparent 34%),
        radial-gradient(ellipse at 4% 96%, rgba(147,197,253,.18), transparent 32%),
        linear-gradient(145deg,#f7faff 0%,#edf5ff 52%,#f8fbff 100%);
}
.semua-arsip-page::before {
    content:""; position:absolute; z-index:0; pointer-events:none;
    width:480px;height:480px;top:-290px;right:-160px;
    border:2px solid rgba(59,130,246,.12);border-radius:50%;
    box-shadow:0 0 0 35px rgba(59,130,246,.04),0 0 0 85px rgba(59,130,246,.025);
}
.semua-arsip-page > * { position:relative; z-index:1; }
.sa-heading {
    margin-bottom: 22px;
    position: relative;
    z-index: 20;
}
.sa-heading > div:first-child {
    padding-left: 15px;
}
.sa-heading .dropdown,
.sa-heading .dropdown-menu {
    position: relative;
    z-index: 21;
}
.sa-heading .dropdown-menu {
    position: absolute;
    z-index: 1055;
}
.sa-heading h4 {font-size:22px;font-weight:700;margin:0 0 5px;color:#29415f;}
.sa-heading p {font-size:13px;color:#8292a8;margin:0;}
.sa-stat-card {
    background:#fff;border:1px solid #e8eff7;border-radius:14px;padding:18px;
    display:flex;align-items:center;gap:14px;min-height:104px;height:100%;
    box-shadow:0 4px 14px rgba(30,58,95,.045);
}
.sa-stat-icon {
    width:52px;height:52px;flex:0 0 52px;border-radius:14px;
    display:flex;align-items:center;justify-content:center;font-size:23px;
}
.sa-stat-label {font-size:11px;color:#8292a8;margin-bottom:3px;}
.sa-stat-value {font-size:25px;line-height:1.2;font-weight:700;color:#29415f;}
.sa-stat-blue .sa-stat-icon {background:#e5f2ff;color:#287db8;}
.sa-stat-green .sa-stat-icon {background:#e4f8f1;color:#159b75;}
.sa-stat-orange .sa-stat-icon {background:#fff0df;color:#e58b35;}
.sa-stat-purple .sa-stat-icon {background:#f0eaff;color:#8960d8;}
.sa-panel {
    background:#fff;border:1px solid #e8eff7;border-radius:13px;
    box-shadow:0 4px 14px rgba(30,58,95,.045);margin-bottom:20px;overflow:hidden;
}
.sa-panel-header {padding:16px 19px;border-bottom:1px solid #edf1f6;}
.sa-panel-header h6 {font-size:13px;font-weight:700;color:#29415f;margin:0;}
.sa-panel-body {padding:18px;}
.semua-arsip-page .form-label {font-size:11px;font-weight:600;color:#52657e;margin-bottom:7px;}
.semua-arsip-page .form-control,.semua-arsip-page .form-select {
    min-height:41px;border:1px solid #e1e8f0;border-radius:8px;
    font-size:11px;color:#29415f;box-shadow:none;
}
.semua-arsip-page .form-control:focus,.semua-arsip-page .form-select:focus {
    border-color:#70a9dc;box-shadow:0 0 0 3px rgba(57,137,206,.10);
}
.semua-arsip-page .btn {min-height:39px;border-radius:8px;font-size:11px;font-weight:600;padding:8px 13px;}
.sa-desktop-table {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden !important;
}

.sa-table {
    width: 100%;
    min-width: 0 !important;
    table-layout: fixed;
    margin: 0;
}

.sa-table thead th {
    background: #eff6fd;
    color: #3979ad;
    font-size: 10px;
    font-weight: 700;
    padding: 13px 7px;
    border: 0;
    white-space: normal;
    overflow-wrap: anywhere;
    vertical-align: middle;
}

.sa-table tbody td {
    font-size: 11px;
    color: #52657e;
    padding: 12px 7px;
    border-bottom: 1px solid #edf1f6;
    vertical-align: middle;
    white-space: normal;
    overflow-wrap: anywhere;
    word-break: break-word;
}

/* Lebar setiap kolom */
.sa-table th:nth-child(1),
.sa-table td:nth-child(1) { width: 4%; }

.sa-table th:nth-child(2),
.sa-table td:nth-child(2) { width: 13%; }

.sa-table th:nth-child(3),
.sa-table td:nth-child(3) { width: 10%; }

.sa-table th:nth-child(4),
.sa-table td:nth-child(4) { width: 13%; }

.sa-table th:nth-child(5),
.sa-table td:nth-child(5) { width: 17%; }

.sa-table th:nth-child(6),
.sa-table td:nth-child(6) { width: 10%; }

.sa-table th:nth-child(7),
.sa-table td:nth-child(7) { width: 10%; }

.sa-table th:nth-child(8),
.sa-table td:nth-child(8) { width: 7%; }

.sa-table th:nth-child(9),
.sa-table td:nth-child(9) { width: 16%; }

.sa-table td:nth-child(8),
.sa-table td:nth-child(9) {
    text-align: center;
}

.sa-table .sa-type {
    white-space: normal;
    line-height: 1.35;
}
.sa-table tbody tr:last-child td {border-bottom:0;}
.sa-table tbody tr:hover {background:#f9fbfe;}
.sa-doc-name {font-weight:600;color:#29415f;}
.sa-type {display:inline-block;padding:5px 9px;border-radius:20px;font-size:9px;font-weight:700;white-space:nowrap;}
.sa-type-masuk {background:#e1f7eb;color:#16824d;}
.sa-type-keluar {background:#fff0df;color:#b96a1b;}
.sa-file-btn,.sa-action-btn {
    width:32px;height:32px;min-height:32px!important;padding:0!important;
    display:inline-flex;align-items:center;justify-content:center;border:0;
    border-radius:9px;font-size:14px;
}
.sa-file-btn {background:#eaf3ff;color:#287db8;}
.sa-detail {background:#edf3f8;color:#58748f;}
.sa-edit {background:#e7f2ff;color:#287db8;}
.sa-delete {background:#fff0f0;color:#d94b55;}
.sa-empty {padding:38px 12px!important;text-align:center;color:#94a3b8;font-size:12px;}
.sa-chart {height:145px;display:flex;align-items:flex-end;justify-content:space-between;gap:6px;}
.sa-chart-item {flex:1;min-width:0;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:5px;}
.sa-chart-track {height:105px;width:100%;max-width:24px;background:#eff5fb;border-radius:5px;display:flex;align-items:flex-end;overflow:hidden;}
.sa-chart-bar {width:100%;background:linear-gradient(180deg,#62a9e5,#2f78b7);border-radius:5px 5px 2px 2px;}
.sa-chart-label {font-size:9px;color:#8292a8;}
.sa-chart-number {font-size:9px;color:#52657e;}
.sa-pagination .page-link {font-size:11px;color:#3979ad;border-color:#e1e8f0;}
.sa-pagination .active .page-link {background:#287db8;border-color:#287db8;color:#fff;}
.sa-mobile-card {display:none;}
@media (max-width: 768px) {
    .semua-arsip-page > .row.g-3.mb-4 {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 10px !important;
        margin: 0 0 18px !important;
    }
    .semua-arsip-page > .row.g-3.mb-4 > [class*="col-"] {
        width: auto !important;
        max-width: none !important;
        min-width: 0 !important;
        padding: 0 !important;
        flex: none !important;
    }
    .semua-arsip-page {width:100%;max-width:100%;min-width:0;padding-left:10px;padding-right:10px;}
    .sa-heading {align-items:flex-start !important;}
    .sa-heading h4 {font-size:19px;}
    .sa-heading p {font-size:11px;line-height:1.5;}
    .sa-heading > .dropdown {width:100%;}
    .sa-heading > .dropdown > .btn {width:100%;}
    .sa-stat-card {min-width:0;padding:12px 10px;gap:8px;}
    .sa-stat-icon {width:38px;height:38px;flex:0 0 38px;border-radius:10px;font-size:18px;}
    .sa-stat-label {font-size:10px;}
    .sa-stat-value {font-size:20px;}
    .sa-panel-body {padding:14px;}
    .sa-desktop-table {display:none;}
    .sa-mobile-list {width:100%;min-width:0;}
    .sa-mobile-card {display:block;background:#fff;border:1px solid #e5edf6;border-radius:11px;padding:13px;margin-bottom:10px;min-width:0;}
    .sa-mobile-title {font-size:12px;font-weight:700;color:#29415f;overflow-wrap:anywhere;}
    .sa-mobile-meta {font-size:10px;color:#8292a8;margin-top:4px;overflow-wrap:anywhere;}
    .sa-mobile-grid {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;border-top:1px solid #edf1f6;margin-top:10px;padding-top:10px;}
    .sa-mobile-grid span {display:block;font-size:9px;color:#94a3b8;margin-bottom:3px;}
    .sa-mobile-grid strong {font-size:10px;color:#52657e;overflow-wrap:anywhere;}
    .sa-mobile-actions {display:flex;justify-content:flex-end;gap:7px;margin-top:11px;}
}

@media (max-width: 768px) {

    .sa-heading {
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 14px !important;
        margin-bottom: 22px !important;
        padding: 8px 5px 0 !important;
    }

    .sa-heading > div:first-child {
        padding-left: 5px !important;
        padding-right: 5px !important;
        width: 100%;
    }

    .sa-heading h4 {
        font-size: 20px !important;
        line-height: 1.4 !important;
        margin: 0 0 7px !important;
    }

    .sa-heading p {
        font-size: 11px !important;
        line-height: 1.7 !important;
        margin: 0 !important;
    }

    .sa-heading > .dropdown {
        width: 100%;
        margin-top: 2px;
    }

    .sa-heading > .dropdown > .btn {
        width: 100%;
        min-height: 43px;
        padding: 11px 15px !important;
    }
}

</style>

<div class="container-fluid semua-arsip-page">
    <?php if (!empty($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['flash_type'] ?? 'success'); ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['flash_message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
        <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <div class="sa-heading d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h4>Semua Arsip</h4>
            <p>Kelola seluruh dokumen Surat Masuk dan Surat Keluar Bidang K3.</p>
        </div>
        <div class="dropdown">
            <button class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" type="button">
                <i class="bi bi-plus-lg me-1"></i> Tambah Arsip
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                <li><a class="dropdown-item small" href="index.php?page=tambah-surat-masuk"><i class="bi bi-envelope-arrow-down me-2 text-success"></i>Surat Masuk</a></li>
                <li><a class="dropdown-item small" href="index.php?page=tambah-surat-keluar"><i class="bi bi-envelope-arrow-up me-2 text-warning"></i>Surat Keluar</a></li>
            </ul>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-6 col-xl-3">
            <div class="sa-stat-card sa-stat-blue">
                <div class="sa-stat-icon"><i class="bi bi-files"></i></div>
                <div><div class="sa-stat-label">Total Arsip</div><div class="sa-stat-value"><?= number_format($total_semua, 0, ',', '.'); ?></div></div>
            </div>
        </div>
        <div class="col-6 col-md-6 col-xl-3">
            <div class="sa-stat-card sa-stat-green">
                <div class="sa-stat-icon"><i class="bi bi-envelope-arrow-down"></i></div>
                <div><div class="sa-stat-label">Surat Masuk</div><div class="sa-stat-value"><?= number_format($total_masuk, 0, ',', '.'); ?></div></div>
            </div>
        </div>
        <div class="col-6 col-md-6 col-xl-3">
            <div class="sa-stat-card sa-stat-orange">
                <div class="sa-stat-icon"><i class="bi bi-envelope-arrow-up"></i></div>
                <div><div class="sa-stat-label">Surat Keluar</div><div class="sa-stat-value"><?= number_format($total_keluar, 0, ',', '.'); ?></div></div>
            </div>
        </div>
        <div class="col-6 col-md-6 col-xl-3">
            <div class="sa-stat-card sa-stat-purple">
                <div class="sa-stat-icon"><i class="bi bi-folder2-open"></i></div>
                <div><div class="sa-stat-label">Arsip Lainnya</div><div class="sa-stat-value"><?= number_format($total_lainnya, 0, ',', '.'); ?></div></div>
            </div>
        </div>
    </div>

    <div class="sa-panel">
        <div class="sa-panel-header"><h6><i class="bi bi-funnel text-primary me-2"></i>Pencarian dan Filter Arsip</h6></div>
        <div class="sa-panel-body">
            <form method="GET" action="index.php">
                <input type="hidden" name="page" value="semua-arsip">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-12">
                        <label class="form-label">Kata Kunci</label>
                        <input type="text" name="cari" class="form-control" placeholder="Cari kode, nomor, nama dokumen, asal/tujuan, atau perihal..." value="<?= htmlspecialchars($keyword); ?>">
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label">Jenis Arsip</label>
                        <select name="jenis" class="form-select">
                            <option value="">Semua Jenis Arsip</option>
                            <option value="surat_masuk" <?= $jenis_filter === 'surat_masuk' ? 'selected' : ''; ?>>Surat Masuk</option>
                            <option value="surat_keluar" <?= $jenis_filter === 'surat_keluar' ? 'selected' : ''; ?>>Surat Keluar</option>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label">Kategori</label>
                        <select name="kategori" class="form-select">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($kategori_list as $kategori): ?>
                                <option value="<?= (int)$kategori['id']; ?>" <?= (string)$kategori_filter === (string)$kategori['id'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($kategori['nama_kategori']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label">Dari Tanggal</label>
                        <input type="date" name="tanggal_awal" class="form-control" value="<?= htmlspecialchars($tanggal_awal); ?>">
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label">Sampai Tanggal</label>
                        <input type="date" name="tanggal_akhir" class="form-control" value="<?= htmlspecialchars($tanggal_akhir); ?>">
                    </div>
                    <div class="col-lg-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-search me-1"></i>Filter</button>
                        <a href="index.php?page=semua-arsip" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="sa-panel">
        <div class="sa-panel-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6><i class="bi bi-table text-primary me-2"></i>Daftar Seluruh Arsip</h6>
                <small class="text-muted" style="font-size:10px;">Menampilkan <?= $total_filtered > 0 ? ($offset + 1) : 0; ?>–<?= min($offset + $per_page, $total_filtered); ?> dari <?= $total_filtered; ?> data</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-success" href="<?= htmlspecialchars(semuaArsipQuery(['export' => 'csv', 'halaman' => 1])); ?>">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV
                </a>
                <button type="button" class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button>
                <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(semuaArsipQuery(['halaman' => 1])); ?>"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</a>
            </div>
        </div>
        <div class="sa-panel-body">
            <div class="table-responsive sa-desktop-table">
                <table class="table sa-table align-middle">
                    <thead>
                        <tr>
                            <th width="42">No.</th>
                            <th>Kode Arsip</th>
                            <th>Jenis</th>
                            <th>Nomor Dokumen</th>
                            <th>Nama Dokumen</th>
                            <th>Kategori</th>
                            <th>Tanggal</th>
                            <th class="text-center">File</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($data_arsip)): ?>
                        <?php foreach ($data_arsip as $index => $arsip): ?>
                            <?php
                                $is_masuk = $arsip['jenis_arsip'] === 'surat_masuk';
                                $edit_page = $is_masuk ? 'edit-surat-masuk' : 'edit-surat-keluar';
                                $delete_page = $is_masuk ? 'hapus-surat-masuk' : 'hapus-surat-keluar';
                            ?>
                            <tr>
                                <td><?= $offset + $index + 1; ?></td>
                                <td><strong><?= htmlspecialchars($arsip['kode_arsip'] ?? '-'); ?></strong></td>
                                <td><span class="sa-type <?= $is_masuk ? 'sa-type-masuk' : 'sa-type-keluar'; ?>"><?= $is_masuk ? 'Surat Masuk' : 'Surat Keluar'; ?></span></td>
                                <td><?= htmlspecialchars($arsip['nomor_dokumen'] ?? '-'); ?></td>
                                <td><span class="sa-doc-name"><?= htmlspecialchars($arsip['nama_dokumen'] ?? '-'); ?></span></td>
                                <td><?= htmlspecialchars($arsip['nama_kategori'] ?? '-'); ?></td>
                                <td><?= !empty($arsip['tanggal_dokumen']) ? date('d M Y', strtotime($arsip['tanggal_dokumen'])) : '-'; ?></td>
                                <td class="text-center">
                                    <?php if (!empty($arsip['file_path'])): ?>
                                        <a class="sa-file-btn" href="<?= htmlspecialchars($arsip['file_path']); ?>" target="_blank" rel="noopener" title="Lihat PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="sa-action-btn sa-detail" title="Detail"
                                            data-bs-toggle="modal" data-bs-target="#detailArsipModal"
                                            data-kode="<?= htmlspecialchars($arsip['kode_arsip'] ?? '-', ENT_QUOTES); ?>"
                                            data-jenis="<?= $is_masuk ? 'Surat Masuk' : 'Surat Keluar'; ?>"
                                            data-nomor="<?= htmlspecialchars($arsip['nomor_dokumen'] ?? '-', ENT_QUOTES); ?>"
                                            data-nama="<?= htmlspecialchars($arsip['nama_dokumen'] ?? '-', ENT_QUOTES); ?>"
                                            data-kategori="<?= htmlspecialchars($arsip['nama_kategori'] ?? '-', ENT_QUOTES); ?>"
                                            data-tanggal="<?= !empty($arsip['tanggal_dokumen']) ? date('d-m-Y', strtotime($arsip['tanggal_dokumen'])) : '-'; ?>"
                                            data-asal="<?= htmlspecialchars($arsip['asal_tujuan'] ?? '-', ENT_QUOTES); ?>"
                                            data-perihal="<?= htmlspecialchars($arsip['perihal'] ?? '-', ENT_QUOTES); ?>"
                                            data-keterangan="<?= htmlspecialchars($arsip['keterangan'] ?? '-', ENT_QUOTES); ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <a class="sa-action-btn sa-edit" title="Edit" href="index.php?page=<?= $edit_page; ?>&id=<?= (int)$arsip['id']; ?>"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" action="index.php?page=<?= $delete_page; ?>" onsubmit="return confirm('Yakin ingin menghapus arsip ini?');">
                                            <input type="hidden" name="id" value="<?= (int)$arsip['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">
                                            <button type="submit" class="sa-action-btn sa-delete" title="Hapus"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="9" class="sa-empty"><i class="bi bi-inbox fs-2 d-block mb-2"></i>Tidak ada arsip yang sesuai dengan pencarian.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($data_arsip)): ?>
                <div class="sa-mobile-list">
                    <?php foreach ($data_arsip as $arsip): ?>
                        <?php
                            $is_masuk = $arsip['jenis_arsip'] === 'surat_masuk';
                            $edit_page = $is_masuk ? 'edit-surat-masuk' : 'edit-surat-keluar';
                            $delete_page = $is_masuk ? 'hapus-surat-masuk' : 'hapus-surat-keluar';
                        ?>
                        <div class="sa-mobile-card">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="sa-mobile-title"><?= htmlspecialchars($arsip['nama_dokumen'] ?? '-'); ?></div>
                                <span class="sa-type <?= $is_masuk ? 'sa-type-masuk' : 'sa-type-keluar'; ?>"><?= $is_masuk ? 'Surat Masuk' : 'Surat Keluar'; ?></span>
                            </div>
                            <div class="sa-mobile-meta"><?= htmlspecialchars($arsip['kode_arsip'] ?? '-'); ?> · <?= htmlspecialchars($arsip['nomor_dokumen'] ?? '-'); ?></div>
                            <div class="sa-mobile-grid">
                                <div><span>Kategori</span><strong><?= htmlspecialchars($arsip['nama_kategori'] ?? '-'); ?></strong></div>
                                <div><span>Tanggal</span><strong><?= !empty($arsip['tanggal_dokumen']) ? date('d M Y', strtotime($arsip['tanggal_dokumen'])) : '-'; ?></strong></div>
                            </div>
                            <div class="sa-mobile-actions">
                                <?php if (!empty($arsip['file_path'])): ?><a class="sa-file-btn" href="<?= htmlspecialchars($arsip['file_path']); ?>" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf"></i></a><?php endif; ?>
                                <a class="sa-action-btn sa-edit" href="index.php?page=<?= $edit_page; ?>&id=<?= (int)$arsip['id']; ?>"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="index.php?page=<?= $delete_page; ?>" onsubmit="return confirm('Yakin ingin menghapus arsip ini?');">
                                    <input type="hidden" name="id" value="<?= (int)$arsip['id']; ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">
                                    <button type="submit" class="sa-action-btn sa-delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php elseif (empty($data_arsip)): ?>
                <div class="sa-mobile-card text-center text-muted">Belum ada data arsip.</div>
            <?php endif; ?>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">
                <form method="GET" action="index.php" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="page" value="semua-arsip">
                    <?php foreach (['cari','jenis','kategori','tanggal_awal','tanggal_akhir'] as $field): ?>
                        <input type="hidden" name="<?= $field; ?>" value="<?= htmlspecialchars($_GET[$field] ?? ''); ?>">
                    <?php endforeach; ?>
                    <span class="text-muted" style="font-size:10px;">Tampilkan</span>
                    <select name="per_halaman" class="form-select form-select-sm" style="width:75px;" onchange="this.form.submit()">
                        <?php foreach ($allowed_per_page as $jumlah): ?>
                            <option value="<?= $jumlah; ?>" <?= $per_page === $jumlah ? 'selected' : ''; ?>><?= $jumlah; ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="text-muted" style="font-size:10px;">data</span>
                </form>
                <nav aria-label="Navigasi halaman">
                    <ul class="pagination pagination-sm sa-pagination mb-0">
                        <li class="page-item <?= $page_number <= 1 ? 'disabled' : ''; ?>"><a class="page-link" href="<?= htmlspecialchars(semuaArsipQuery(['halaman' => 1])); ?>">«</a></li>
                        <li class="page-item <?= $page_number <= 1 ? 'disabled' : ''; ?>"><a class="page-link" href="<?= htmlspecialchars(semuaArsipQuery(['halaman' => max(1, $page_number - 1)])); ?>">‹</a></li>
                        <li class="page-item active"><span class="page-link"><?= $page_number; ?> / <?= $total_pages; ?></span></li>
                        <li class="page-item <?= $page_number >= $total_pages ? 'disabled' : ''; ?>"><a class="page-link" href="<?= htmlspecialchars(semuaArsipQuery(['halaman' => min($total_pages, $page_number + 1)])); ?>">›</a></li>
                        <li class="page-item <?= $page_number >= $total_pages ? 'disabled' : ''; ?>"><a class="page-link" href="<?= htmlspecialchars(semuaArsipQuery(['halaman' => $total_pages])); ?>">»</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="sa-panel h-100">
                <div class="sa-panel-header d-flex justify-content-between align-items-center">
                    <h6><i class="bi bi-bar-chart-line text-primary me-2"></i>Grafik Arsip per Bulan</h6>
                    <small class="text-muted" style="font-size:10px;">Tahun <?= htmlspecialchars($tahun_grafik); ?></small>
                </div>
                <div class="sa-panel-body">
                    <div class="sa-chart">
                        <?php foreach ($grafik_data as $item): ?>
                            <?php $tinggi = $grafik_max > 0 ? ($item['jumlah'] / $grafik_max) * 100 : 0; ?>
                            <div class="sa-chart-item" title="<?= htmlspecialchars($item['label']); ?>: <?= $item['jumlah']; ?> arsip">
                                <span class="sa-chart-number"><?= $item['jumlah']; ?></span>
                                <div class="sa-chart-track"><div class="sa-chart-bar" style="height:<?= $tinggi; ?>%;"></div></div>
                                <span class="sa-chart-label"><?= htmlspecialchars($item['label']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="sa-panel h-100">
                <div class="sa-panel-header d-flex justify-content-between align-items-center">
                    <h6><i class="bi bi-pie-chart text-primary me-2"></i>Distribusi Jenis Arsip</h6>
                    <small class="text-muted" style="font-size:10px;">Total <?= number_format($total_semua, 0, ',', '.'); ?></small>
                </div>
                <div class="sa-panel-body d-flex flex-column align-items-center justify-content-center">
                    <?php
                    $donut_masuk = $total_semua > 0 ? ($total_masuk / $total_semua) * 100 : 0;
                    $donut_keluar = $total_semua > 0 ? ($total_keluar / $total_semua) * 100 : 0;
                    $donut_lainnya = $total_semua > 0 ? ($total_lainnya / $total_semua) * 100 : 0;
                    $donut_batas_masuk = $donut_masuk;
                    $donut_batas_keluar = $donut_masuk + $donut_keluar;
                    ?>
                    <div style="width:190px;height:190px;max-width:100%;border-radius:50%;background:conic-gradient(#4695ce 0% <?= $donut_batas_masuk; ?>%, #eea34d <?= $donut_batas_masuk; ?>% <?= $donut_batas_keluar; ?>%, #8062c8 <?= $donut_batas_keluar; ?>% 100%);display:flex;align-items:center;justify-content:center;">
                        <div style="width:112px;height:112px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;box-shadow:0 0 0 1px #edf2f7;">
                            <strong style="font-size:28px;line-height:1.1;color:#2d4665;"><?= number_format($total_semua, 0, ',', '.'); ?></strong>
                            <small class="text-muted" style="font-size:10px;">Total Arsip</small>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-center gap-3 mt-4" style="font-size:11px;">
                        <span class="d-inline-flex align-items-center gap-2"><span style="width:10px;height:10px;border-radius:50%;background:#4695ce;display:inline-block;"></span>Surat Masuk <strong><?= number_format($total_masuk, 0, ',', '.'); ?></strong></span>
                        <span class="d-inline-flex align-items-center gap-2"><span style="width:10px;height:10px;border-radius:50%;background:#eea34d;display:inline-block;"></span>Surat Keluar <strong><?= number_format($total_keluar, 0, ',', '.'); ?></strong></span>
                        <span class="d-inline-flex align-items-center gap-2"><span style="width:10px;height:10px;border-radius:50%;background:#8062c8;display:inline-block;"></span>Arsip Lainnya <strong><?= number_format($total_lainnya, 0, ',', '.'); ?></strong></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="detailArsipModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-file-earmark-text text-primary me-2"></i>Detail Arsip</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3" id="detailArsipContent">
                    <div class="col-md-6"><small class="text-muted">Kode Arsip</small><div class="fw-semibold" id="detailKode">-</div></div>
                    <div class="col-md-6"><small class="text-muted">Jenis Arsip</small><div class="fw-semibold" id="detailJenis">-</div></div>
                    <div class="col-md-6"><small class="text-muted">Nomor Dokumen</small><div class="fw-semibold" id="detailNomor">-</div></div>
                    <div class="col-md-6"><small class="text-muted">Nama Dokumen</small><div class="fw-semibold" id="detailNama">-</div></div>
                    <div class="col-md-6"><small class="text-muted">Kategori</small><div class="fw-semibold" id="detailKategori">-</div></div>
                    <div class="col-md-6"><small class="text-muted">Tanggal Dokumen</small><div class="fw-semibold" id="detailTanggal">-</div></div>
                    <div class="col-md-6"><small class="text-muted">Asal / Tujuan</small><div class="fw-semibold" id="detailAsal">-</div></div>
                    <div class="col-md-6"><small class="text-muted">Perihal</small><div class="fw-semibold" id="detailPerihal">-</div></div>
                    <div class="col-12"><small class="text-muted">Keterangan</small><div class="fw-semibold" id="detailKeterangan">-</div></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('detailArsipModal');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        if (!button) return;
        const fields = {
            'detailKode': 'kode',
            'detailJenis': 'jenis',
            'detailNomor': 'nomor',
            'detailNama': 'nama',
            'detailKategori': 'kategori',
            'detailTanggal': 'tanggal',
            'detailAsal': 'asal',
            'detailPerihal': 'perihal',
            'detailKeterangan': 'keterangan'
        };
        Object.entries(fields).forEach(([elementId, dataName]) => {
            const target = document.getElementById(elementId);
            if (target) target.textContent = button.getAttribute('data-' + dataName) || '-';
        });
    });
});
</script>
