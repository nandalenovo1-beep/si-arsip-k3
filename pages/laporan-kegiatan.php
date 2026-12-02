<?php
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$keyword = trim($_GET['cari'] ?? '');
$tanggal_awal = $_GET['tanggal_awal'] ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';

$sql = "SELECT * FROM arsip WHERE jenis_arsip = 'laporan_kegiatan'";
$params = [];

if ($keyword !== '') {
    $sql .= " AND (
        nama_dokumen LIKE :cari1
        OR perihal LIKE :cari2
        OR lokasi_kegiatan LIKE :cari3
        OR penanggung_jawab LIKE :cari4
    )";
    $cari = "%{$keyword}%";
    $params = [
        'cari1' => $cari,
        'cari2' => $cari,
        'cari3' => $cari,
        'cari4' => $cari
    ];
}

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
$data_laporan = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_laporan = count($data_laporan);

$tahunGrafik = (int) date('Y');
$rekapBulanan = array_fill(1, 12, 0);
$stmtGrafik = $pdo->prepare("
    SELECT MONTH(tanggal_dokumen) AS bulan, COUNT(*) AS total
    FROM arsip
    WHERE jenis_arsip = 'laporan_kegiatan'
      AND YEAR(tanggal_dokumen) = :tahun
    GROUP BY MONTH(tanggal_dokumen)
");
$stmtGrafik->execute(['tahun' => $tahunGrafik]);
foreach ($stmtGrafik->fetchAll(PDO::FETCH_ASSOC) as $barisGrafik) {
    $rekapBulanan[(int) $barisGrafik['bulan']] = (int) $barisGrafik['total'];
}
$jumlahGrafikBulanan = array_sum($rekapBulanan);
$labelBulanGrafik = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

$stmtTerbaru = $pdo->query("
    SELECT id, nama_dokumen, tanggal_dokumen, lokasi_kegiatan, created_at
    FROM arsip
    WHERE jenis_arsip = 'laporan_kegiatan'
    ORDER BY created_at DESC, id DESC
    LIMIT 5
");
$laporan_terbaru = $stmtTerbaru->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.laporan-page {
    padding: 4px 0 24px;
    color: #29415f;
    position: relative;
    isolation: isolate;
    background:
        radial-gradient(ellipse at 90% 8%, rgba(96,165,250,.22), transparent 34%),
        radial-gradient(ellipse at 5% 95%, rgba(147,197,253,.20), transparent 32%),
        linear-gradient(145deg,#f7faff 0%,#edf5ff 52%,#f8fbff 100%);
}
.laporan-page::before {
    content:"";
    position:absolute;
    z-index:0;
    pointer-events:none;
    width:520px;height:520px;top:-300px;right:-170px;
    border:2px solid rgba(59,130,246,.13);
    border-radius:50%;
    box-shadow:0 0 0 35px rgba(59,130,246,.045),0 0 0 85px rgba(59,130,246,.035),0 0 0 145px rgba(59,130,246,.025);
}
.laporan-page > * { position:relative; z-index:1; }
.laporan-page .page-heading { margin:0 15px 22px; }
.laporan-page .page-heading h4 { font-size:22px;font-weight:700;margin-bottom:5px;color:#29415f; }
.laporan-page .page-heading p { color:#8292a8;font-size:13px;margin:0; }
.laporan-summary {
    background:#fff;border:1px solid #edf1f6;border-radius:12px;
    padding:19px 22px;display:flex;align-items:center;gap:16px;
    max-width:350px;min-height:105px;margin-bottom:22px;
    box-shadow:0 3px 12px rgba(30,58,95,.04);
}
.laporan-summary-icon {
    width:52px;height:52px;border-radius:12px;background:#e8f2ff;color:#3989ce;
    display:flex;align-items:center;justify-content:center;font-size:23px;flex-shrink:0;
}
.laporan-summary-label {font-size:12px;color:#8292a8;margin-bottom:4px;}
.laporan-summary-value {font-size:25px;font-weight:700;color:#29415f;line-height:1.2;}
.laporan-panel {
    background:#fff;border:1px solid #edf1f6;border-radius:12px;
    box-shadow:0 3px 12px rgba(30,58,95,.04);margin-bottom:22px;overflow:hidden;
}
.laporan-panel-header {padding:17px 20px;border-bottom:1px solid #edf1f6;}
.laporan-panel-header h6 {font-size:14px;font-weight:700;color:#29415f;margin:0;}
.laporan-panel-body {padding:20px;}
.laporan-page .form-label {color:#52657e;font-size:12px;font-weight:600;margin-bottom:8px;}
.laporan-page .form-control {
    min-height:43px;border:1px solid #e1e8f0;border-radius:8px;
    font-size:12px;color:#29415f;box-shadow:none;
}
.laporan-page .form-control:focus {border-color:#70a9dc;box-shadow:0 0 0 3px rgba(57,137,206,.10);}
.laporan-page .btn {min-height:42px;border-radius:8px;font-size:12px;font-weight:600;padding:9px 16px;}
.laporan-table {width:100%;min-width:950px;margin-bottom:0;}
.laporan-table thead th {background:#f0f6fc;color:#3979ad;font-size:11px;font-weight:700;padding:14px 12px;border:0;white-space:nowrap;}
.laporan-table tbody td {color:#52657e;font-size:12px;padding:14px 12px;border-bottom:1px solid #edf1f6;vertical-align:middle;}
.laporan-table tbody tr:last-child td {border-bottom:0;}
.laporan-table tbody tr:hover {background:#f9fbfe;}
.laporan-document-name {color:#29415f;font-weight:600;}
.laporan-file-btn,.laporan-action-btn {
    width:36px;height:36px;min-height:36px;display:inline-flex;align-items:center;justify-content:center;
    padding:0;border:0;border-radius:10px;font-size:15px;text-decoration:none;
}
.laporan-file-btn {background:#eaf3ff;color:#287db8;}
.laporan-action-btn.detail {background:#edf3f8;color:#58748f;}
.laporan-action-btn.edit {background:#e7f2ff;color:#287db8;}
.laporan-action-btn.delete {background:#fff0f0;color:#d94b55;}
.laporan-actions {display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:nowrap;}
.laporan-empty {padding:45px 15px!important;text-align:center;}
.laporan-empty i {font-size:38px;color:#a8b8ca;display:block;margin-bottom:12px;}
.laporan-empty h6 {color:#52657e;font-size:13px;font-weight:700;margin-bottom:5px;}
.laporan-empty p {color:#94a3b8;font-size:11px;margin:0;}
.laporan-activity-item {display:flex;align-items:flex-start;gap:10px;padding:10px 0;border-bottom:1px solid #f0f3f7;}
.laporan-activity-item:first-child {padding-top:0;}
.laporan-activity-item:last-child {padding-bottom:0;border-bottom:0;}
.laporan-activity-icon {width:32px;height:32px;flex:0 0 32px;display:flex;align-items:center;justify-content:center;border-radius:9px;background:#eaf3ff;color:#3989ce;}
.laporan-activity-name {color:#29415f;font-size:11px;font-weight:700;overflow-wrap:anywhere;}
.laporan-activity-meta {color:#8292a8;font-size:10px;margin-top:3px;}
.laporan-mobile {display:none;}
@media(max-width:768px) {
    .laporan-page .page-heading h4 {font-size:19px;}
    .laporan-summary {max-width:100%;min-height:90px;padding:15px;}
    .laporan-panel-body {padding:15px;}
    .laporan-mobile {display:flex;flex-direction:column;gap:12px;}
    .laporan-desktop {display:none;}
    .laporan-card {background:#fff;border:1px solid #e5edf6;border-radius:12px;padding:15px;box-shadow:0 3px 10px rgba(30,58,95,.05);}
    .laporan-card-title {font-size:13px;font-weight:700;color:#29415f;margin:0;overflow-wrap:anywhere;}
    .laporan-card-info {display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:12px 0;margin-top:10px;border-top:1px solid #edf1f6;border-bottom:1px solid #edf1f6;}
    .laporan-card-label {display:block;font-size:10px;color:#94a3b8;margin-bottom:4px;}
    .laporan-card-value {font-size:11px;font-weight:600;color:#52657e;overflow-wrap:anywhere;}
    .laporan-card-actions {display:flex;justify-content:flex-end;align-items:center;gap:8px;margin-top:12px;flex-wrap:wrap;}
    .laporan-page .search-actions {display:flex;width:100%;}
    .laporan-page .search-actions .btn {flex:1;}
}

.laporan-overview-row { align-items: stretch; }
.laporan-overview-row > [class*="col-"] { display:flex; }
.laporan-overview-row .laporan-panel { width:100%; min-height:285px; margin-bottom:0; }
.laporan-overview-row .laporan-panel-body { min-height:225px; padding:16px; }
.laporan-chart-panel-body { display:flex; flex-direction:column; align-items:center; justify-content:center; }
.laporan-chart-content { width:100%; display:flex; align-items:center; justify-content:center; gap:24px; }
.laporan-chart-wrap { position:relative; width:170px; height:170px; flex:0 0 170px; margin:0; }
.laporan-chart-legend { display:grid; grid-template-columns:repeat(3, minmax(58px, 1fr)); gap:10px 14px; max-width:270px; }
.laporan-chart-legend-item { display:flex; align-items:center; gap:6px; min-width:0; color:#718096; font-size:10px; white-space:nowrap; }
.laporan-chart-legend-dot { width:8px; height:8px; flex:0 0 8px; border-radius:50%; }
.laporan-chart-note { color:#8292a8; font-size:11px; text-align:center; margin:9px 0 0; }
@media(max-width:900px) {
    .laporan-chart-content { gap:16px; }
    .laporan-chart-wrap { width:155px; height:155px; flex-basis:155px; }
    .laporan-chart-legend { grid-template-columns:repeat(3, minmax(48px, 1fr)); gap:9px 8px; }
}
@media(max-width:768px) {
    .laporan-overview-row { row-gap:14px !important; }
    .laporan-overview-row .laporan-panel { min-height:0; }
    .laporan-overview-row .laporan-panel-body { min-height:0; }
    .laporan-chart-content { flex-direction:column; gap:14px; }
    .laporan-chart-wrap { width:170px; height:170px; flex-basis:170px; }
    .laporan-chart-legend { grid-template-columns:repeat(4, minmax(48px, 1fr)); max-width:100%; gap:9px 12px; }
}

</style>

<div class="container-fluid laporan-page">
    <?php if (!empty($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['flash_type'] ?? 'success'); ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['flash_message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
        <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <div class="page-heading d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h4>Laporan Kegiatan</h4>
            <p>Kelola dan pantau dokumentasi kegiatan Bidang K3.</p>
        </div>
        <a href="index.php?page=tambah-laporan-kegiatan" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah Laporan
        </a>
    </div>

    <div class="laporan-summary">
        <div class="laporan-summary-icon"><i class="bi bi-file-earmark-text"></i></div>
        <div>
            <div class="laporan-summary-label">Total Laporan Kegiatan</div>
            <div class="laporan-summary-value"><?= number_format($total_laporan, 0, ',', '.'); ?></div>
        </div>
    </div>

    <div class="row g-3 mb-3 laporan-overview-row">
        <div class="col-xl-5 col-lg-5">
            <div class="laporan-panel h-100">
                <div class="laporan-panel-header">
                    <h6><i class="bi bi-clock-history text-primary me-2"></i>Aktivitas Laporan Terbaru</h6>
                </div>
                <div class="laporan-panel-body">
                    <?php if ($laporan_terbaru): ?>
                        <?php foreach ($laporan_terbaru as $item): ?>
                            <div class="laporan-activity-item">
                                <div class="laporan-activity-icon"><i class="bi bi-file-earmark-check"></i></div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="laporan-activity-name"><?= htmlspecialchars($item['nama_dokumen'] ?? 'Laporan tanpa nama'); ?></div>
                                    <div class="laporan-activity-meta">
                                        <?= htmlspecialchars($item['lokasi_kegiatan'] ?? '-'); ?>
                                        &middot;
                                        <?= !empty($item['tanggal_dokumen']) ? date('d-m-Y', strtotime($item['tanggal_dokumen'])) : '-'; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-muted text-center small py-3">Belum ada laporan kegiatan.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-xl-7 col-lg-7">
            <div class="laporan-panel h-100">
                <div class="laporan-panel-header d-flex justify-content-between align-items-center gap-2">
                    <h6><i class="bi bi-pie-chart-fill text-primary me-2"></i>Grafik Laporan Kegiatan</h6>
                    <small class="text-muted">Tahun <?= $tahunGrafik; ?></small>
                </div>
                <div class="laporan-panel-body laporan-chart-panel-body">
                    <div class="laporan-chart-content">
                        <div class="laporan-chart-wrap">
                            <canvas id="grafikLaporanBulanan" aria-label="Grafik lingkaran jumlah laporan kegiatan per bulan" role="img"></canvas>
                        </div>
                        <div id="legendaLaporanBulanan" class="laporan-chart-legend" aria-label="Legenda bulan"></div>
                    </div>
                    <p class="laporan-chart-note">Distribusi jumlah laporan kegiatan berdasarkan bulan pada tahun <?= $tahunGrafik; ?>.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="laporan-panel">
        <div class="laporan-panel-header">
            <h6><i class="bi bi-search text-primary me-2"></i>Pencarian dan Filter Laporan</h6>
        </div>
        <div class="laporan-panel-body">
            <form method="GET" action="index.php">
                <input type="hidden" name="page" value="laporan-kegiatan">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-6 col-md-12">
                        <label class="form-label">Cari Laporan</label>
                        <input type="text" name="cari" class="form-control" placeholder="Nama kegiatan, lokasi, penanggung jawab, atau perihal..." value="<?= htmlspecialchars($keyword); ?>">
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label">Dari Tanggal</label>
                        <input type="date" name="tanggal_awal" class="form-control" value="<?= htmlspecialchars($tanggal_awal); ?>">
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label">Sampai Tanggal</label>
                        <input type="date" name="tanggal_akhir" class="form-control" value="<?= htmlspecialchars($tanggal_akhir); ?>">
                    </div>
                    <div class="col-lg-2 col-md-12">
                        <div class="search-actions d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Filter</button>
                            <a href="index.php?page=laporan-kegiatan" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="laporan-panel">
        <div class="laporan-panel-header d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h6><i class="bi bi-table text-primary me-2"></i>Daftar Laporan Kegiatan</h6>
                <small class="text-muted"><?= count($data_laporan); ?> data ditemukan</small>
            </div>
            <button type="button" class="btn btn-outline-primary" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>Cetak
            </button>
        </div>
        <div class="laporan-panel-body">
            <div class="table-responsive laporan-desktop">
                <table class="table table-hover laporan-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Kegiatan</th>
                            <th>Tanggal</th>
                            <th>Lokasi</th>
                            <th>Penanggung Jawab</th>
                            <th>File</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($data_laporan): ?>
                        <?php $no = 1; foreach ($data_laporan as $laporan): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td class="laporan-document-name"><?= htmlspecialchars($laporan['nama_dokumen'] ?? '-'); ?></td>
                                <td><?= !empty($laporan['tanggal_dokumen']) ? date('d-m-Y', strtotime($laporan['tanggal_dokumen'])) : '-'; ?></td>
                                <td><?= htmlspecialchars($laporan['lokasi_kegiatan'] ?? '-'); ?></td>
                                <td><?= htmlspecialchars($laporan['penanggung_jawab'] ?? '-'); ?></td>
                                <td class="text-center">
                                    <?php if (!empty($laporan['file_path'])): ?>
                                        <a href="<?= htmlspecialchars($laporan['file_path']); ?>" target="_blank" rel="noopener noreferrer" class="laporan-file-btn" title="Buka PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                    <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="laporan-actions">
                                        <button type="button" class="laporan-action-btn detail btn-detail-laporan"
                                            data-kode="<?= htmlspecialchars($laporan['kode_arsip'] ?? '-', ENT_QUOTES); ?>"
                                            data-nama="<?= htmlspecialchars($laporan['nama_dokumen'] ?? '-', ENT_QUOTES); ?>"
                                            data-tanggal="<?= htmlspecialchars($laporan['tanggal_dokumen'] ?? '', ENT_QUOTES); ?>"
                                            data-lokasi="<?= htmlspecialchars($laporan['lokasi_kegiatan'] ?? '-', ENT_QUOTES); ?>"
                                            data-pj="<?= htmlspecialchars($laporan['penanggung_jawab'] ?? '-', ENT_QUOTES); ?>"
                                            data-perihal="<?= htmlspecialchars($laporan['perihal'] ?? '-', ENT_QUOTES); ?>"
                                            data-keterangan="<?= htmlspecialchars($laporan['keterangan'] ?? '-', ENT_QUOTES); ?>"
                                            data-file="<?= htmlspecialchars($laporan['file_path'] ?? '', ENT_QUOTES); ?>"
                                            data-namafile="<?= htmlspecialchars($laporan['nama_file'] ?? '', ENT_QUOTES); ?>"
                                            title="Detail"><i class="bi bi-eye"></i></button>
                                        <a href="index.php?page=edit-laporan-kegiatan&id=<?= (int)$laporan['id']; ?>" class="laporan-action-btn edit" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                        <form method="POST" action="index.php?page=hapus-laporan-kegiatan" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus laporan kegiatan ini?');">
                                            <input type="hidden" name="id" value="<?= (int)$laporan['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES); ?>">
                                            <button type="submit" class="laporan-action-btn delete" title="Hapus"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="laporan-empty">
                            <i class="bi bi-inbox"></i><h6>Belum Ada Laporan Kegiatan</h6>
                            <p>Data laporan kegiatan belum tersedia atau tidak ditemukan.</p>
                        </td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="laporan-mobile">
                <?php if ($data_laporan): ?>
                    <?php foreach ($data_laporan as $laporan): ?>
                        <div class="laporan-card">
                            <h6 class="laporan-card-title"><?= htmlspecialchars($laporan['nama_dokumen'] ?? '-'); ?></h6>
                            <div class="laporan-card-info">
                                <div><span class="laporan-card-label">Tanggal</span><div class="laporan-card-value"><?= !empty($laporan['tanggal_dokumen']) ? date('d-m-Y', strtotime($laporan['tanggal_dokumen'])) : '-'; ?></div></div>
                                <div><span class="laporan-card-label">Lokasi</span><div class="laporan-card-value"><?= htmlspecialchars($laporan['lokasi_kegiatan'] ?? '-'); ?></div></div>
                                <div><span class="laporan-card-label">Penanggung Jawab</span><div class="laporan-card-value"><?= htmlspecialchars($laporan['penanggung_jawab'] ?? '-'); ?></div></div>
                                <div><span class="laporan-card-label">Perihal</span><div class="laporan-card-value"><?= htmlspecialchars($laporan['perihal'] ?? '-'); ?></div></div>
                            </div>
                            <div class="laporan-card-actions">
                                <button type="button" class="laporan-action-btn detail btn-detail-laporan"
                                    data-kode="<?= htmlspecialchars($laporan['kode_arsip'] ?? '-', ENT_QUOTES); ?>"
                                    data-nama="<?= htmlspecialchars($laporan['nama_dokumen'] ?? '-', ENT_QUOTES); ?>"
                                    data-tanggal="<?= htmlspecialchars($laporan['tanggal_dokumen'] ?? '', ENT_QUOTES); ?>"
                                    data-lokasi="<?= htmlspecialchars($laporan['lokasi_kegiatan'] ?? '-', ENT_QUOTES); ?>"
                                    data-pj="<?= htmlspecialchars($laporan['penanggung_jawab'] ?? '-', ENT_QUOTES); ?>"
                                    data-perihal="<?= htmlspecialchars($laporan['perihal'] ?? '-', ENT_QUOTES); ?>"
                                    data-keterangan="<?= htmlspecialchars($laporan['keterangan'] ?? '-', ENT_QUOTES); ?>"
                                    data-file="<?= htmlspecialchars($laporan['file_path'] ?? '', ENT_QUOTES); ?>"
                                    data-namafile="<?= htmlspecialchars($laporan['nama_file'] ?? '', ENT_QUOTES); ?>"
                                    title="Detail"><i class="bi bi-eye"></i></button>
                                <a href="index.php?page=edit-laporan-kegiatan&id=<?= (int)$laporan['id']; ?>" class="laporan-action-btn edit" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                <form method="POST" action="index.php?page=hapus-laporan-kegiatan" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus laporan kegiatan ini?');">
                                    <input type="hidden" name="id" value="<?= (int)$laporan['id']; ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES); ?>">
                                    <button type="submit" class="laporan-action-btn delete" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                                <?php if (!empty($laporan['file_path'])): ?>
                                    <a href="<?= htmlspecialchars($laporan['file_path']); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="laporan-card text-center text-muted small py-4">Belum ada laporan kegiatan.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="detailLaporanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <div><h5 class="modal-title fw-bold">Detail Laporan Kegiatan</h5><small class="text-muted" id="detailLaporanKode">-</small></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><small class="text-muted d-block">Nama Kegiatan</small><strong id="detailLaporanNama">-</strong></div>
                    <div class="col-md-6"><small class="text-muted d-block">Tanggal Kegiatan</small><span id="detailLaporanTanggal">-</span></div>
                    <div class="col-md-6"><small class="text-muted d-block">Lokasi</small><span id="detailLaporanLokasi">-</span></div>
                    <div class="col-md-6"><small class="text-muted d-block">Penanggung Jawab</small><span id="detailLaporanPJ">-</span></div>
                    <div class="col-12"><small class="text-muted d-block">Perihal</small><span id="detailLaporanPerihal">-</span></div>
                    <div class="col-12"><small class="text-muted d-block">Keterangan</small><div id="detailLaporanKeterangan" class="text-break">-</div></div>
                </div>
                <div id="detailLaporanPreview" class="border rounded-3 p-2 d-none">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                        <strong class="small"><i class="bi bi-file-earmark-pdf text-danger me-1"></i><span id="detailLaporanNamaFile">Dokumen PDF</span></strong>
                        <a href="#" target="_blank" rel="noopener noreferrer" id="detailLaporanOpenFile" class="btn btn-sm btn-outline-primary">Buka PDF</a>
                    </div>
                    <iframe id="detailLaporanFrame" title="Preview laporan kegiatan" style="width:100%;height:420px;border:0;border-radius:6px;"></iframe>
                </div>
                <div id="detailLaporanNoFile" class="alert alert-light border mb-0 d-none">File PDF belum tersedia.</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chartCanvas = document.getElementById('grafikLaporanBulanan');
    if (chartCanvas && window.Chart) {
        const nilaiBulanan = <?= json_encode(array_values($rekapBulanan)); ?>;
        const totalBulanan = <?= (int) $jumlahGrafikBulanan; ?>;
        const labelBulan = <?= json_encode($labelBulanGrafik); ?>;
        const adaData = totalBulanan > 0;

        const teksTengah = {
            id: 'teksTengahLaporan',
            afterDraw(chart) {
                const area = chart.chartArea;
                if (!area) return;
                const ctx = chart.ctx;
                const x = (area.left + area.right) / 2;
                const y = (area.top + area.bottom) / 2;
                ctx.save();
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillStyle = '#8292a8';
                ctx.font = '12px Poppins, sans-serif';
                ctx.fillText(adaData ? 'Total Laporan' : 'Belum ada data', x, y - 10);
                if (adaData) {
                    ctx.fillStyle = '#29415f';
                    ctx.font = '700 23px Poppins, sans-serif';
                    ctx.fillText(String(totalBulanan), x, y + 15);
                }
                ctx.restore();
            }
        };

        const warnaBulan = ['#3989ce','#54a5dc','#69b9d5','#65c3b1','#7bc98c','#a8cf72','#e0c45d','#e9a65b','#e58b75','#d982a5','#a78bdb','#8298d1'];
        const legenda = document.getElementById('legendaLaporanBulanan');
        if (legenda && adaData) {
            legenda.innerHTML = labelBulan.map((label, index) => `
                <div class="laporan-chart-legend-item">
                    <span class="laporan-chart-legend-dot" style="background:${warnaBulan[index]}"></span>
                    <span>${label}</span>
                </div>
            `).join('');
        }

        new Chart(chartCanvas, {
            type: 'doughnut',
            data: {
                labels: adaData ? labelBulan : ['Belum ada data'],
                datasets: [{
                    data: adaData ? nilaiBulanan : [1],
                    backgroundColor: adaData ? warnaBulan : ['#e8eef5'],
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    hoverOffset: adaData ? 7 : 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                radius: '88%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        enabled: adaData,
                        callbacks: {
                            label: context => ` ${context.label}: ${context.parsed} laporan`
                        }
                    }
                }
            },
            plugins: [teksTengah]
        });
    }


    const modalElement = document.getElementById('detailLaporanModal');
    const modal = modalElement && window.bootstrap ? new bootstrap.Modal(modalElement) : null;
    const setText = (id, value) => {
        const element = document.getElementById(id);
        if (element) element.textContent = value || '-';
    };
    const formatDate = value => {
        if (!value) return '-';
        const parts = value.split('-');
        return parts.length === 3 ? `${parts[2]}-${parts[1]}-${parts[0]}` : value;
    };

    document.querySelectorAll('.btn-detail-laporan').forEach(button => {
        button.addEventListener('click', function () {
            const data = this.dataset;
            setText('detailLaporanKode', data.kode);
            setText('detailLaporanNama', data.nama);
            setText('detailLaporanTanggal', formatDate(data.tanggal));
            setText('detailLaporanLokasi', data.lokasi);
            setText('detailLaporanPJ', data.pj);
            setText('detailLaporanPerihal', data.perihal);
            setText('detailLaporanKeterangan', data.keterangan);

            const preview = document.getElementById('detailLaporanPreview');
            const noFile = document.getElementById('detailLaporanNoFile');
            const frame = document.getElementById('detailLaporanFrame');
            const open = document.getElementById('detailLaporanOpenFile');
            if (data.file) {
                preview.classList.remove('d-none');
                noFile.classList.add('d-none');
                frame.src = data.file;
                open.href = data.file;
                setText('detailLaporanNamaFile', data.namafile || 'Dokumen PDF');
            } else {
                preview.classList.add('d-none');
                noFile.classList.remove('d-none');
                frame.removeAttribute('src');
                open.removeAttribute('href');
            }
            if (modal) modal.show();
        });
    });

    if (modalElement) {
        modalElement.addEventListener('hidden.bs.modal', function () {
            document.getElementById('detailLaporanFrame')?.removeAttribute('src');
        });
    }
});
</script>
