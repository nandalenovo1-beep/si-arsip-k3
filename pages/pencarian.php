<?php
if (!isset($pdo) || !($pdo instanceof PDO)) {
    require_once __DIR__ . '/../config/database.php';
}

function pencarian_h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function pencarian_tanggal($value): string {
    if (empty($value) || $value === '0000-00-00') return '-';
    $timestamp = strtotime((string)$value);
    return $timestamp ? date('d-m-Y', $timestamp) : pencarian_h($value);
}

$keyword = trim((string)($_GET['q'] ?? ''));
$jenis = trim((string)($_GET['jenis'] ?? ''));
$kategoriId = (int)($_GET['kategori'] ?? 0);
$tanggalMulai = trim((string)($_GET['mulai'] ?? ''));
$tanggalAkhir = trim((string)($_GET['akhir'] ?? ''));

$jenisValid = ['surat_masuk', 'surat_keluar', 'laporan_kegiatan'];
if (!in_array($jenis, $jenisValid, true)) $jenis = '';
if ($tanggalMulai !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai)) $tanggalMulai = '';
if ($tanggalAkhir !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAkhir)) $tanggalAkhir = '';

$kategoriList = $pdo->query("SELECT id, nama_kategori FROM kategori_arsip ORDER BY nama_kategori ASC")->fetchAll(PDO::FETCH_ASSOC);

$where = [];
$params = [];

if ($keyword !== '') {
    $where[] = "(a.kode_arsip LIKE :q1 OR a.nama_dokumen LIKE :q2 OR a.nomor_dokumen LIKE :q3 OR a.perihal LIKE :q4 OR a.asal_tujuan LIKE :q5)";
    $like = '%' . $keyword . '%';
    $params['q1'] = $like;
    $params['q2'] = $like;
    $params['q3'] = $like;
    $params['q4'] = $like;
    $params['q5'] = $like;
}
if ($jenis !== '') {
    $where[] = "a.jenis_arsip = :jenis";
    $params['jenis'] = $jenis;
}
if ($kategoriId > 0) {
    $where[] = "a.kategori_id = :kategori";
    $params['kategori'] = $kategoriId;
}
if ($tanggalMulai !== '') {
    $where[] = "a.tanggal_dokumen >= :mulai";
    $params['mulai'] = $tanggalMulai;
}
if ($tanggalAkhir !== '') {
    $where[] = "a.tanggal_dokumen <= :akhir";
    $params['akhir'] = $tanggalAkhir;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$summaryStmt = $pdo->query("
    SELECT COUNT(*) AS total,
        SUM(CASE WHEN jenis_arsip = 'surat_masuk' THEN 1 ELSE 0 END) AS surat_masuk,
        SUM(CASE WHEN jenis_arsip = 'surat_keluar' THEN 1 ELSE 0 END) AS surat_keluar,
        SUM(CASE WHEN jenis_arsip = 'laporan_kegiatan' THEN 1 ELSE 0 END) AS laporan_kegiatan
    FROM arsip
");
$summaryCounts = $summaryStmt->fetch(PDO::FETCH_ASSOC) ?: [];
$totalSemuaArsip = (int)($summaryCounts['total'] ?? 0);
$totalSuratMasuk = (int)($summaryCounts['surat_masuk'] ?? 0);
$totalSuratKeluar = (int)($summaryCounts['surat_keluar'] ?? 0);
$totalLaporanKegiatan = (int)($summaryCounts['laporan_kegiatan'] ?? 0);

// Export CSV kompatibel Excel, mengikuti filter aktif dan mencakup semua hasil.
if (($_GET['export'] ?? '') === 'csv') {
    $exportSql = "
        SELECT a.kode_arsip, a.nama_dokumen, a.nomor_dokumen, a.jenis_arsip,
               k.nama_kategori, a.tanggal_dokumen, a.asal_tujuan, a.perihal
        FROM arsip a
        LEFT JOIN kategori_arsip k ON k.id = a.kategori_id
        $whereSql
        ORDER BY a.tanggal_dokumen DESC, a.id DESC
    ";
    $exportStmt = $pdo->prepare($exportSql);
    $exportStmt->execute($params);
    $filename = 'hasil-pencarian-arsip-' . date('Ymd-His') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Kode Arsip', 'Nama Dokumen', 'Nomor Dokumen', 'Jenis Arsip', 'Kategori', 'Tanggal Dokumen', 'Asal / Tujuan', 'Perihal'], ';');
    $jenisExportLabel = ['surat_masuk' => 'Surat Masuk', 'surat_keluar' => 'Surat Keluar', 'laporan_kegiatan' => 'Laporan Kegiatan'];
    while ($row = $exportStmt->fetch(PDO::FETCH_ASSOC)) {
        $csvRow = [
            $row['kode_arsip'] ?? '',
            $row['nama_dokumen'] ?? '',
            $row['nomor_dokumen'] ?? '',
            $jenisExportLabel[$row['jenis_arsip']] ?? ucfirst(str_replace('_', ' ', (string)$row['jenis_arsip'])),
            $row['nama_kategori'] ?? 'Tanpa kategori',
            $row['tanggal_dokumen'] ?? '',
            $row['asal_tujuan'] ?? '',
            $row['perihal'] ?? ''
        ];
        foreach ($csvRow as &$cell) {
            $cell = (string)$cell;
            if (preg_match('/^[=+@\-\t\r]/', $cell)) $cell = "'" . $cell;
        }
        unset($cell);
        fputcsv($output, $csvRow, ';');
    }
    fclose($output);
    exit;
}
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM arsip a $whereSql");
$countStmt->execute($params);
$totalHasil = (int)$countStmt->fetchColumn();

$perHalaman = 10;
$totalHalaman = max(1, (int)ceil($totalHasil / $perHalaman));
$halaman = max(1, (int)($_GET['hal'] ?? 1));
$halaman = min($halaman, $totalHalaman);
$offset = ($halaman - 1) * $perHalaman;

$sql = "
    SELECT a.*, k.nama_kategori
    FROM arsip a
    LEFT JOIN kategori_arsip k ON k.id = a.kategori_id
    $whereSql
    ORDER BY a.tanggal_dokumen DESC, a.id DESC
    LIMIT $perHalaman OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$hasilArsip = $stmt->fetchAll(PDO::FETCH_ASSOC);

$jenisLabel = [
    'surat_masuk' => 'Surat Masuk',
    'surat_keluar' => 'Surat Keluar',
    'laporan_kegiatan' => 'Laporan Kegiatan'
];

$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/' : '/si-arsip-k3/';
function pencarian_url_file($path, $baseUrl): string {
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('~^https?://~i', $path)) return $path;
    return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
}

$queryAktif = $_GET;
$queryAktif['page'] = 'pencarian';
unset($queryAktif['hal']);
function pencarian_url_halaman($page, $queryAktif): string {
    $queryAktif['hal'] = $page;
    return '?' . http_build_query($queryAktif);
}
?>

<style>
.pencarian-page{padding:24px 28px 32px;color:#29415f;position:relative;isolation:isolate;background:radial-gradient(ellipse at 90% 8%,rgba(96,165,250,.22),transparent 34%),radial-gradient(ellipse at 5% 95%,rgba(147,197,253,.20),transparent 32%),linear-gradient(145deg,#f7faff 0%,#edf5ff 52%,#f8fbff 100%);min-width:0}
.pencarian-page::before{content:"";position:absolute;z-index:0;pointer-events:none;width:520px;height:520px;top:-300px;right:-170px;border:2px solid rgba(59,130,246,.13);border-radius:50%;box-shadow:0 0 0 35px rgba(59,130,246,.045),0 0 0 85px rgba(59,130,246,.035),0 0 0 145px rgba(59,130,246,.025)}
.pencarian-page>*{position:relative;z-index:1}
.pencarian-page .page-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin:0 0 22px;padding:0 15px}
.pencarian-page .page-heading h4{margin:0 0 6px;font-size:25px;font-weight:700;color:#29415f}
.pencarian-page .page-heading p{margin:0;color:#8292a8;font-size:13px}
.pencarian-page .search-panel,.pencarian-page .result-panel,.pencarian-page .summary-card{background:#fff;border:1px solid #e5edf6;border-radius:15px;box-shadow:0 7px 24px rgba(35,73,115,.06)}
.pencarian-page .search-panel{padding:20px;margin-bottom:20px}
.pencarian-page .form-label{font-size:12px;font-weight:600;color:#52657e;margin-bottom:7px}
.pencarian-page .form-control,.pencarian-page .form-select{min-height:43px;border:1px solid #dfe8f2;border-radius:9px;font-size:13px;box-shadow:none}
.pencarian-page .form-control:focus,.pencarian-page .form-select:focus{border-color:#70a9dc;box-shadow:0 0 0 3px rgba(57,137,206,.11)}
.pencarian-page .btn{border-radius:9px;font-size:12px;font-weight:600}
.pencarian-page .summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:20px}
.pencarian-page .summary-card{padding:18px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;min-width:0;transition:transform .18s ease,box-shadow .18s ease}
.pencarian-page .summary-card:hover{transform:translateY(-2px);box-shadow:0 12px 28px rgba(35,73,115,.10)}
.pencarian-page .summary-card-content{min-width:0}
.pencarian-page .summary-label{font-size:12px;color:#8292a8;font-weight:600;line-height:1.4}
.pencarian-page .summary-number{font-size:26px;font-weight:700;color:#29415f;margin-top:5px;line-height:1.2}
.pencarian-page .summary-note{font-size:11px;color:#9aa9bb;margin-top:5px}
.pencarian-page .summary-icon{width:46px;height:46px;flex:0 0 46px;border-radius:14px;background:#eaf3ff;color:#3989ce;display:flex;align-items:center;justify-content:center;font-size:20px}
.pencarian-page .summary-card.green .summary-icon{background:#e9f8f0;color:#249b64}
.pencarian-page .summary-card.purple .summary-icon{background:#f1eaff;color:#8662d6}
.pencarian-page .result-panel{overflow:hidden}
.pencarian-page .panel-heading{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:17px 22px;border-bottom:1px solid #eaf0f7;background:linear-gradient(180deg,#fff 0%,#fbfdff 100%)}
.pencarian-page .result-heading-main{display:flex;align-items:center;gap:12px;min-width:0}
.pencarian-page .result-heading-icon{width:38px;height:38px;border-radius:11px;background:#eaf3ff;color:#3989ce;display:flex;align-items:center;justify-content:center;font-size:18px;flex:0 0 38px}
.pencarian-page .panel-heading h6{margin:0;font-size:15px;font-weight:700;color:#29415f}
.pencarian-page .result-subtitle{font-size:11px;color:#91a0b4;margin-top:3px}
.pencarian-page .result-heading-actions{display:flex;align-items:center;gap:10px;flex-shrink:0}
.pencarian-page .result-count{display:inline-flex;align-items:center;gap:6px;background:#f2f7fd;color:#60748d;border:1px solid #e5edf6;border-radius:20px;padding:7px 11px;font-size:11px;font-weight:600;white-space:nowrap}
.pencarian-page .export-btn{display:inline-flex;align-items:center;gap:7px;padding:9px 13px;border:1px solid #d4e7f8;background:#edf6ff;color:#287ebc;border-radius:9px;font-size:11px;font-weight:700;text-decoration:none;white-space:nowrap;transition:background .15s ease,border-color .15s ease}
.pencarian-page .export-btn:hover{background:#dceeff;border-color:#a9d1f3;color:#176da9}
.pencarian-page .table th{padding:14px 16px;background:#f7faff;color:#8292a8;border-bottom:1px solid #e5edf6;font-size:10px;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap}
.pencarian-page .table td{padding:16px;color:#52657e;border-color:#edf1f6;font-size:12px;vertical-align:middle}
.pencarian-page .table tbody tr{transition:background .15s ease}
.pencarian-page .table tbody tr:hover td{background:#f7fbff}
.pencarian-page .table tbody tr:last-child td{border-bottom:0}
.pencarian-page .doc-name{font-weight:700;color:#29415f;font-size:13px;line-height:1.45}
.pencarian-page .doc-code{font-size:11px;color:#91a0b4;margin-top:5px;line-height:1.45}
.pencarian-page .result-footer{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:13px 20px;border-top:1px solid #edf1f6;background:#fbfdff}
.pencarian-page .result-footer-note{font-size:11px;color:#91a0b4}
.pencarian-page .table .btn{width:34px;height:34px;display:inline-flex;align-items:center;justify-content:center;padding:0;border-radius:9px}
@media(max-width:1100px){.pencarian-page .summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:576px){.pencarian-page .summary-grid{grid-template-columns:1fr 1fr;gap:10px}.pencarian-page .summary-card{padding:14px}.pencarian-page .summary-icon{width:38px;height:38px;flex-basis:38px;font-size:17px}.pencarian-page .summary-number{font-size:22px}.pencarian-page .summary-label{font-size:11px}.pencarian-page .panel-heading{padding:14px 15px;align-items:flex-start}.pencarian-page .result-heading-actions{flex-direction:column;align-items:flex-end;gap:6px}.pencarian-page .result-heading-icon{width:34px;height:34px;flex-basis:34px}.pencarian-page .result-subtitle{display:none}.pencarian-page .export-btn{padding:7px 9px;font-size:10px}.pencarian-page .result-footer{padding:12px 15px}}

.pencarian-page .panel-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:18px 22px;border-bottom:1px solid #eaf0f7}
.pencarian-page .panel-heading h6{margin:0;font-size:15px;font-weight:700;color:#29415f}
.pencarian-page .table{margin:0;vertical-align:middle}
.pencarian-page .table th{padding:13px 14px;background:#f7faff;color:#8292a8;border-bottom:1px solid #eaf0f7;font-size:11px;text-transform:uppercase;white-space:nowrap}
.pencarian-page .table td{padding:14px;color:#52657e;border-color:#edf1f6;font-size:12px}
.pencarian-page .doc-name{font-weight:700;color:#29415f;font-size:13px}
.pencarian-page .doc-code{font-size:11px;color:#91a0b4;margin-top:4px}
.pencarian-page .type-badge{display:inline-block;padding:6px 9px;border-radius:20px;background:#edf5ff;color:#3989ce;font-size:10px;font-weight:700;white-space:nowrap}
.pencarian-page .category-badge{display:inline-block;padding:5px 9px;border-radius:20px;background:#f2f5f9;color:#60748d;font-size:11px}
.pencarian-page .empty-state{padding:50px 20px;text-align:center;color:#8292a8}
.pencarian-page .empty-state i{display:block;font-size:36px;color:#b5c8dc;margin-bottom:12px}
.pencarian-page .mobile-result{display:none}
.pencarian-page .pagination .page-link{border-radius:8px;margin:0 3px;color:#3989ce;border-color:#e2eaf4;font-size:12px}
.pencarian-page .pagination .active .page-link{background:#3989ce;border-color:#3989ce;color:#fff}
@media(max-width:768px){.pencarian-page{padding:18px 14px 24px}.pencarian-page .page-heading{padding:0 3px}.pencarian-page .page-heading h4{font-size:20px}.pencarian-page .search-panel{padding:16px}.pencarian-page .desktop-result{display:none}.pencarian-page .mobile-result{display:block}.pencarian-page .mobile-archive-card{border:1px solid #e5edf6;border-radius:12px;padding:15px;margin:12px;background:#fff}.pencarian-page .panel-heading{padding:15px 16px}}
</style>

<div class="container-fluid pencarian-page">
    <div class="page-heading">
        <div>
            <h4>Pencarian Arsip</h4>
            <p>Temukan surat masuk, surat keluar, dan laporan kegiatan Bidang K3.</p>
        </div>
    </div>

    <div class="summary-grid">
        <div class="summary-card">
            <div class="summary-card-content">
                <div class="summary-label">Total Arsip</div>
                <div class="summary-number"><?= number_format($totalSemuaArsip) ?></div>
                <div class="summary-note">Seluruh dokumen tersimpan</div>
            </div>
            <div class="summary-icon"><i class="bi bi-archive"></i></div>
        </div>
        <div class="summary-card">
            <div class="summary-card-content">
                <div class="summary-label">Surat Masuk</div>
                <div class="summary-number"><?= number_format($totalSuratMasuk) ?></div>
                <div class="summary-note">Dokumen diterima</div>
            </div>
            <div class="summary-icon"><i class="bi bi-envelope-arrow-down"></i></div>
        </div>
        <div class="summary-card green">
            <div class="summary-card-content">
                <div class="summary-label">Surat Keluar</div>
                <div class="summary-number"><?= number_format($totalSuratKeluar) ?></div>
                <div class="summary-note">Dokumen diterbitkan</div>
            </div>
            <div class="summary-icon"><i class="bi bi-envelope-arrow-up"></i></div>
        </div>
        <div class="summary-card purple">
            <div class="summary-card-content">
                <div class="summary-label">Laporan Kegiatan</div>
                <div class="summary-number"><?= number_format($totalLaporanKegiatan) ?></div>
                <div class="summary-note">Dokumentasi kegiatan</div>
            </div>
            <div class="summary-icon"><i class="bi bi-file-earmark-bar-graph"></i></div>
        </div>
    </div>

    <form class="search-panel" method="GET" action="<?= pencarian_h($baseUrl . 'index.php') ?>">
        <input type="hidden" name="page" value="pencarian">
        <div class="row g-3">
            <div class="col-lg-4">
                <label class="form-label">Kata Kunci</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-secondary"></i></span>
                    <input type="text" name="q" class="form-control border-start-0" value="<?= pencarian_h($keyword) ?>" placeholder="Kode, nama, nomor, perihal...">
                </div>
            </div>
            <div class="col-md-6 col-lg-2">
                <label class="form-label">Jenis Arsip</label>
                <select name="jenis" class="form-select">
                    <option value="">Semua Jenis</option>
                    <?php foreach ($jenisLabel as $value=>$label): ?>
                        <option value="<?= pencarian_h($value) ?>" <?= $jenis===$value?'selected':'' ?>><?= pencarian_h($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 col-lg-2">
                <label class="form-label">Kategori</label>
                <select name="kategori" class="form-select">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($kategoriList as $kat): ?>
                        <option value="<?= (int)$kat['id'] ?>" <?= $kategoriId===(int)$kat['id']?'selected':'' ?>><?= pencarian_h($kat['nama_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 col-lg-2">
                <label class="form-label">Tanggal Mulai</label>
                <input type="date" name="mulai" class="form-control" value="<?= pencarian_h($tanggalMulai) ?>">
            </div>
            <div class="col-md-6 col-lg-2">
                <label class="form-label">Tanggal Akhir</label>
                <input type="date" name="akhir" class="form-control" value="<?= pencarian_h($tanggalAkhir) ?>">
            </div>
            <div class="col-12 d-flex flex-wrap gap-2 justify-content-end">
                <a href="<?= pencarian_h($baseUrl . 'index.php?page=pencarian') ?>" class="btn btn-outline-secondary px-3"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-search me-1"></i>Cari Arsip</button>
            </div>
        </div>
    </form>

    <div class="result-panel">
        <div class="panel-heading">
            <div class="result-heading-main">
                <div class="result-heading-icon"><i class="bi bi-folder2-open"></i></div>
                <div>
                    <h6>Hasil Pencarian</h6>
                    <div class="result-subtitle">Daftar arsip berdasarkan kata kunci dan filter yang dipilih</div>
                </div>
            </div>
            <div class="result-heading-actions">
                <span class="result-count"><i class="bi bi-files"></i><?= number_format($totalHasil) ?> data</span>
                <?php
                    $exportQuery = $_GET;
                    $exportQuery['page'] = 'pencarian';
                    $exportQuery['export'] = 'csv';
                    unset($exportQuery['hal']);
                    $exportUrl = $baseUrl . 'index.php?' . http_build_query($exportQuery);
                ?>
                <a class="export-btn" href="<?= pencarian_h($exportUrl) ?>" title="Unduh seluruh hasil pencarian dalam format CSV yang dapat dibuka di Excel">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Export Excel
                </a>
            </div>
        </div>

        <?php if (!$hasilArsip): ?>
            <div class="empty-state">
                <i class="bi bi-folder-x"></i>
                <div class="fw-semibold text-dark mb-1">Arsip tidak ditemukan</div>
                <div class="small">Coba ubah kata kunci atau filter pencarian.</div>
            </div>
        <?php else: ?>
            <div class="table-responsive desktop-result">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th style="width:55px">No.</th>
                            <th>Dokumen</th>
                            <th>Jenis</th>
                            <th>Kategori</th>
                            <th>Tanggal</th>
                            <th>Asal / Tujuan</th>
                            <th style="width:105px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($hasilArsip as $i=>$arsip): ?>
                        <?php $fileUrl = pencarian_url_file($arsip['file_path'] ?? '', $baseUrl); ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td>
                                <div class="doc-name"><?= pencarian_h($arsip['nama_dokumen'] ?: ($arsip['perihal'] ?: 'Dokumen tanpa nama')) ?></div>
                                <div class="doc-code"><?= pencarian_h($arsip['kode_arsip']) ?><?= !empty($arsip['nomor_dokumen'])?' · '.pencarian_h($arsip['nomor_dokumen']):'' ?></div>
                            </td>
                            <td><span class="type-badge"><?= pencarian_h($jenisLabel[$arsip['jenis_arsip']] ?? ucfirst(str_replace('_',' ',$arsip['jenis_arsip']))) ?></span></td>
                            <td><span class="category-badge"><?= pencarian_h($arsip['nama_kategori'] ?? 'Tanpa kategori') ?></span></td>
                            <td><?= pencarian_tanggal($arsip['tanggal_dokumen'] ?? '') ?></td>
                            <td><?= pencarian_h($arsip['asal_tujuan'] ?? '-') ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="openArsipDetailModal('detailArsip<?= (int)$arsip['id'] ?>')" title="Detail"><i class="bi bi-eye"></i></button>
                                    <?php if ($fileUrl !== ''): ?>
                                        <a href="<?= pencarian_h($fileUrl) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-danger" title="Buka PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mobile-result">
                <?php foreach ($hasilArsip as $i=>$arsip): ?>
                    <?php $fileUrl = pencarian_url_file($arsip['file_path'] ?? '', $baseUrl); ?>
                    <div class="mobile-archive-card">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="type-badge"><?= pencarian_h($jenisLabel[$arsip['jenis_arsip']] ?? ucfirst(str_replace('_',' ',$arsip['jenis_arsip']))) ?></span>
                            <span class="small text-secondary"><?= pencarian_tanggal($arsip['tanggal_dokumen'] ?? '') ?></span>
                        </div>
                        <div class="doc-name"><?= pencarian_h($arsip['nama_dokumen'] ?: ($arsip['perihal'] ?: 'Dokumen tanpa nama')) ?></div>
                        <div class="doc-code"><?= pencarian_h($arsip['kode_arsip']) ?></div>
                        <div class="small text-secondary mt-2"><?= pencarian_h($arsip['nama_kategori'] ?? 'Tanpa kategori') ?></div>
                        <div class="d-flex gap-2 mt-3">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="openArsipDetailModal('detailArsip<?= (int)$arsip['id'] ?>')"><i class="bi bi-eye me-1"></i>Detail</button>
                            <?php if ($fileUrl !== ''): ?><a href="<?= pencarian_h($fileUrl) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i>Buka PDF</a><?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="result-footer">
                <span class="result-footer-note"><i class="bi bi-info-circle me-1"></i>
                    Menampilkan <?= number_format($offset + 1) ?>–<?= number_format(min($offset + $perHalaman, $totalHasil)) ?> dari <?= number_format($totalHasil) ?> arsip
                </span>
                <span class="result-footer-note">Diurutkan berdasarkan tanggal dokumen terbaru</span>
            </div>

            <?php foreach ($hasilArsip as $arsip): ?>
                <?php $fileUrl = pencarian_url_file($arsip['file_path'] ?? '', $baseUrl); ?>
                <div class="modal fade" id="detailArsip<?= (int)$arsip['id'] ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content border-0 rounded-4 overflow-hidden">
                            <div class="modal-header bg-light">
                                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-file-earmark-text text-primary me-2"></i>Detail Arsip</h5>
                                <button type="button" class="btn-close" aria-label="Tutup" onclick="closeArsipDetailModal(this)"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="row g-3">
                                    <div class="col-md-6"><div class="small text-secondary">Kode Arsip</div><div class="fw-semibold"><?= pencarian_h($arsip['kode_arsip']) ?></div></div>
                                    <div class="col-md-6"><div class="small text-secondary">Jenis Arsip</div><div class="fw-semibold"><?= pencarian_h($jenisLabel[$arsip['jenis_arsip']] ?? $arsip['jenis_arsip']) ?></div></div>
                                    <div class="col-md-6"><div class="small text-secondary">Nama Dokumen</div><div class="fw-semibold"><?= pencarian_h($arsip['nama_dokumen'] ?? '-') ?></div></div>
                                    <div class="col-md-6"><div class="small text-secondary">Nomor Dokumen</div><div class="fw-semibold"><?= pencarian_h($arsip['nomor_dokumen'] ?? '-') ?></div></div>
                                    <div class="col-md-6"><div class="small text-secondary">Kategori</div><div class="fw-semibold"><?= pencarian_h($arsip['nama_kategori'] ?? '-') ?></div></div>
                                    <div class="col-md-6"><div class="small text-secondary">Tanggal Dokumen</div><div class="fw-semibold"><?= pencarian_tanggal($arsip['tanggal_dokumen'] ?? '') ?></div></div>
                                    <div class="col-md-6"><div class="small text-secondary">Asal / Tujuan</div><div class="fw-semibold"><?= pencarian_h($arsip['asal_tujuan'] ?? '-') ?></div></div>
                                    <div class="col-md-6"><div class="small text-secondary">Perihal</div><div class="fw-semibold"><?= pencarian_h($arsip['perihal'] ?? '-') ?></div></div>
                                    <?php if (!empty($arsip['lokasi_kegiatan'])): ?><div class="col-md-6"><div class="small text-secondary">Lokasi Kegiatan</div><div class="fw-semibold"><?= pencarian_h($arsip['lokasi_kegiatan']) ?></div></div><?php endif; ?>
                                    <?php if (!empty($arsip['penanggung_jawab'])): ?><div class="col-md-6"><div class="small text-secondary">Penanggung Jawab</div><div class="fw-semibold"><?= pencarian_h($arsip['penanggung_jawab']) ?></div></div><?php endif; ?>
                                    <?php if (!empty($arsip['keterangan'])): ?><div class="col-12"><div class="small text-secondary">Keterangan</div><div class="fw-semibold"><?= nl2br(pencarian_h($arsip['keterangan'])) ?></div></div><?php endif; ?>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <?php if ($fileUrl !== ''): ?><a href="<?= pencarian_h($fileUrl) ?>" target="_blank" rel="noopener" class="btn btn-danger"><i class="bi bi-file-earmark-pdf me-1"></i>Buka File PDF</a><?php endif; ?>
                                <button type="button" class="btn btn-outline-secondary" onclick="closeArsipDetailModal(this)">Tutup</button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if ($totalHalaman > 1): ?>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 border-top">
                    <small class="text-secondary">Menampilkan <?= $offset+1 ?>–<?= min($offset+$perHalaman,$totalHasil) ?> dari <?= $totalHasil ?> arsip</small>
                    <nav aria-label="Navigasi halaman">
                        <ul class="pagination mb-0">
                            <li class="page-item <?= $halaman<=1?'disabled':'' ?>"><a class="page-link" href="<?= pencarian_h(pencarian_url_halaman(max(1,$halaman-1),$queryAktif)) ?>">‹</a></li>
                            <?php for ($p=max(1,$halaman-2);$p<=min($totalHalaman,$halaman+2);$p++): ?>
                                <li class="page-item <?= $p===$halaman?'active':'' ?>"><a class="page-link" href="<?= pencarian_h(pencarian_url_halaman($p,$queryAktif)) ?>"><?= $p ?></a></li>
                            <?php endfor; ?>
                            <li class="page-item <?= $halaman>=$totalHalaman?'disabled':'' ?>"><a class="page-link" href="<?= pencarian_h(pencarian_url_halaman(min($totalHalaman,$halaman+1),$queryAktif)) ?>">›</a></li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>


<style>ody.archive-detail-open{overflow:hidden!important}
.modal.archive-detail-manual{position:fixed!important;inset:0!important;z-index:20000!important;display:none;overflow-x:hidden;overflow-y:auto;padding:24px 12px!important;background:transparent!important}
.modal.archive-detail-manual.is-visible{display:flex!important;align-items:center;justify-content:center}
.modal.archive-detail-manual .modal-dialog{position:relative;z-index:20002!important;width:min(100%,900px);margin:auto!important;pointer-events:auto!important}
.archive-detail-manual-backdrop{position:fixed!important;inset:0!important;z-index:19999!important;background:rgba(20,32,48,.48)!important;opacity:1!important}
</style>
<script>
(function(){
 window.openArsipDetailModal=function(id){
  var modal=document.getElementById(id); if(!modal)return;
  if(modal.parentNode!==document.body)document.body.appendChild(modal);
  modal.classList.add('archive-detail-manual','is-visible'); modal.classList.remove('fade');
  modal.style.display='flex'; modal.setAttribute('aria-hidden','false'); modal.setAttribute('aria-modal','true'); modal.setAttribute('role','dialog');
  if(!document.getElementById('archiveDetailManualBackdrop')){
   var b=document.createElement('div'); b.id='archiveDetailManualBackdrop'; b.className='archive-detail-manual-backdrop';
   b.addEventListener('click',function(){window.closeArsipDetailModal();}); document.body.appendChild(b);
  }
  document.body.classList.add('archive-detail-open');
 };
 window.closeArsipDetailModal=function(trigger){
  var modal=trigger&&trigger.closest?trigger.closest('.archive-detail-manual'):document.querySelector('.archive-detail-manual.is-visible');
  if(modal){modal.classList.remove('is-visible','show');modal.style.display='none';modal.setAttribute('aria-hidden','true');modal.removeAttribute('aria-modal');}
  var b=document.getElementById('archiveDetailManualBackdrop');if(b)b.remove();
  document.body.classList.remove('archive-detail-open','modal-open');
  document.body.style.removeProperty('overflow');document.body.style.removeProperty('padding-right');
 };
 document.addEventListener('keydown',function(e){if(e.key==='Escape')window.closeArsipDetailModal();});
})();
</script>

