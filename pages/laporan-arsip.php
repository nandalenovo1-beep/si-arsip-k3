<?php
if (!isset($pdo) || !($pdo instanceof PDO)) {
    echo '<div class="alert alert-danger m-3">Koneksi database tidak tersedia.</div>';
    return;
}

if (!function_exists('laporan_arsip_h')) {
    function laporan_arsip_h($value): string {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

$jenisOptions = [
    'surat_masuk' => 'Surat Masuk',
    'surat_keluar' => 'Surat Keluar',
    'laporan_kegiatan' => 'Laporan Kegiatan'
];

$filterJenis = trim((string)($_GET['jenis'] ?? ''));
$filterKategori = trim((string)($_GET['kategori'] ?? ''));
$tanggalMulai = trim((string)($_GET['tanggal_mulai'] ?? ''));
$tanggalAkhir = trim((string)($_GET['tanggal_akhir'] ?? ''));

if (!array_key_exists($filterJenis, $jenisOptions)) {
    $filterJenis = '';
}

$validDate = static function ($date): bool {
    if ($date === '') return true;
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
};

if (!$validDate($tanggalMulai)) $tanggalMulai = '';
if (!$validDate($tanggalAkhir)) $tanggalAkhir = '';
if ($tanggalMulai && $tanggalAkhir && $tanggalMulai > $tanggalAkhir) {
    $tmp = $tanggalMulai;
    $tanggalMulai = $tanggalAkhir;
    $tanggalAkhir = $tmp;
}

$kategoriList = [];
try {
    $kategoriStmt = $pdo->query("SELECT id, nama_kategori FROM kategori_arsip ORDER BY nama_kategori ASC");
    $kategoriList = $kategoriStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $kategoriList = [];
}

$where = [];
$params = [];

if ($filterJenis !== '') {
    $where[] = 'a.jenis_arsip = :jenis';
    $params[':jenis'] = $filterJenis;
}
if ($filterKategori !== '' && ctype_digit($filterKategori)) {
    $where[] = 'a.kategori_id = :kategori';
    $params[':kategori'] = (int)$filterKategori;
}
if ($tanggalMulai !== '') {
    $where[] = 'a.tanggal_dokumen >= :tanggal_mulai';
    $params[':tanggal_mulai'] = $tanggalMulai;
}
if ($tanggalAkhir !== '') {
    $where[] = 'a.tanggal_dokumen <= :tanggal_akhir';
    $params[':tanggal_akhir'] = $tanggalAkhir;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$labelJenisSql = "CASE
    WHEN a.jenis_arsip = 'surat_masuk' THEN 'Surat Masuk'
    WHEN a.jenis_arsip = 'surat_keluar' THEN 'Surat Keluar'
    WHEN a.jenis_arsip = 'laporan_kegiatan' THEN 'Laporan Kegiatan'
    ELSE a.jenis_arsip END";

$summarySql = "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN a.jenis_arsip = 'surat_masuk' THEN 1 ELSE 0 END) AS surat_masuk,
        SUM(CASE WHEN a.jenis_arsip = 'surat_keluar' THEN 1 ELSE 0 END) AS surat_keluar,
        SUM(CASE WHEN a.jenis_arsip = 'laporan_kegiatan' THEN 1 ELSE 0 END) AS laporan_kegiatan
    FROM arsip a
    $whereSql
";
$summaryStmt = $pdo->prepare($summarySql);
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch(PDO::FETCH_ASSOC) ?: [];

$totalArsip = (int)($summary['total'] ?? 0);
$totalMasuk = (int)($summary['surat_masuk'] ?? 0);
$totalKeluar = (int)($summary['surat_keluar'] ?? 0);
$totalLaporan = (int)($summary['laporan_kegiatan'] ?? 0);

$dataSql = "
    SELECT a.id, a.kode_arsip, a.nama_dokumen, a.nomor_dokumen,
           a.jenis_arsip, k.nama_kategori, a.tanggal_dokumen,
           a.tanggal_diterima, a.asal_tujuan, a.perihal,
           a.lokasi_kegiatan, a.penanggung_jawab
    FROM arsip a
    LEFT JOIN kategori_arsip k ON k.id = a.kategori_id
    $whereSql
    ORDER BY a.tanggal_dokumen DESC, a.id DESC
";

if (($_GET['export'] ?? '') === 'csv') {
    $exportStmt = $pdo->prepare($dataSql);
    $exportStmt->execute($params);
    $filename = 'laporan-arsip-' . date('Ymd-His') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, [
        'No', 'Kode Arsip', 'Nama Dokumen', 'Nomor Dokumen',
        'Jenis Arsip', 'Kategori', 'Tanggal Dokumen',
        'Asal / Tujuan', 'Perihal', 'Lokasi Kegiatan', 'Penanggung Jawab'
    ], ';');

    $no = 1;
    while ($row = $exportStmt->fetch(PDO::FETCH_ASSOC)) {
        $jenisLabel = $jenisOptions[$row['jenis_arsip']] ?? (string)$row['jenis_arsip'];
        $csv = [
            $no++, $row['kode_arsip'], $row['nama_dokumen'],
            $row['nomor_dokumen'], $jenisLabel,
            $row['nama_kategori'] ?: 'Tanpa kategori',
            $row['tanggal_dokumen'], $row['asal_tujuan'],
            $row['perihal'], $row['lokasi_kegiatan'], $row['penanggung_jawab']
        ];
        foreach ($csv as &$cell) {
            $cell = (string)($cell ?? '');
            if (preg_match('/^[=+\-@\t\r]/', $cell)) $cell = "'" . $cell;
        }
        unset($cell);
        fputcsv($out, $csv, ';');
    }
    fclose($out);
    exit;
}

$dataStmt = $pdo->prepare($dataSql);
$dataStmt->execute($params);
$rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

$monthlyCounts = [];
$typeCounts = [
    'Surat Masuk' => $totalMasuk,
    'Surat Keluar' => $totalKeluar,
    'Laporan Kegiatan' => $totalLaporan
];
$categoryCounts = [];
foreach ($rows as $reportRow) {
    $monthKey = !empty($reportRow['tanggal_dokumen'])
        ? date('Y-m', strtotime($reportRow['tanggal_dokumen']))
        : 'Tanggal tidak tersedia';
    $monthLabel = $monthKey === 'Tanggal tidak tersedia'
        ? $monthKey
        : date('M Y', strtotime($monthKey . '-01'));
    $monthlyCounts[$monthKey] = ($monthlyCounts[$monthKey] ?? 0) + 1;

    $categoryName = trim((string)($reportRow['nama_kategori'] ?? '')) ?: 'Tanpa kategori';
    $categoryCounts[$categoryName] = ($categoryCounts[$categoryName] ?? 0) + 1;
}
ksort($monthlyCounts);
arsort($categoryCounts);
$monthlyLabels = [];
$monthlyValues = [];
foreach ($monthlyCounts as $monthKey => $count) {
    $monthlyLabels[] = $monthKey === 'Tanggal tidak tersedia'
        ? $monthKey
        : date('M Y', strtotime($monthKey . '-01'));
    $monthlyValues[] = (int)$count;
}
$categoryLabels = array_slice(array_keys($categoryCounts), 0, 8);
$categoryValues = array_map('intval', array_slice(array_values($categoryCounts), 0, 8));
$topCategory = $categoryCounts ? (string)array_key_first($categoryCounts) : '—';
$topType = '—';
if ($totalArsip > 0) {
    $maxType = max($typeCounts);
    $topType = (string)array_search($maxType, $typeCounts, true);
}
$periodLabel = 'Semua Periode';
if ($tanggalMulai && $tanggalAkhir) {
    $periodLabel = date('d M Y', strtotime($tanggalMulai)) . ' – ' . date('d M Y', strtotime($tanggalAkhir));
} elseif ($tanggalMulai) {
    $periodLabel = 'Mulai ' . date('d M Y', strtotime($tanggalMulai));
} elseif ($tanggalAkhir) {
    $periodLabel = 'Sampai ' . date('d M Y', strtotime($tanggalAkhir));
}

$exportParams = $_GET;
$exportParams['page'] = 'laporan-arsip';
$exportParams['export'] = 'csv';
$exportUrl = 'index.php?' . http_build_query($exportParams);
?>

<style>
.laporan-arsip-page{padding:24px 28px 32px;color:#29415f;position:relative;isolation:isolate;background:radial-gradient(ellipse at 90% 8%,rgba(96,165,250,.22),transparent 34%),radial-gradient(ellipse at 5% 95%,rgba(147,197,253,.20),transparent 32%),linear-gradient(145deg,#f7faff 0%,#edf5ff 52%,#f8fbff 100%);min-width:0;font-family:'Poppins',sans-serif}
.laporan-arsip-page:before{content:"";position:absolute;z-index:0;pointer-events:none;width:520px;height:520px;top:-300px;right:-170px;border:2px solid rgba(59,130,246,.13);border-radius:50%;box-shadow:0 0 0 35px rgba(59,130,246,.045),0 0 0 85px rgba(59,130,246,.035),0 0 0 145px rgba(59,130,246,.025)}
.laporan-arsip-page>*{position:relative;z-index:1}
.laporan-arsip-page .la-page-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin:0 0 22px;padding:0 15px}
.laporan-arsip-page .la-title{font-size:25px;font-weight:700;margin:0 0 6px;color:#29415f}
.laporan-arsip-page .la-subtitle{font-size:13px;color:#8292a8;margin:0;line-height:1.7}
.laporan-arsip-page .la-panel,.laporan-arsip-page .la-stat{background:#fff;border:1px solid #e5edf6;border-radius:15px;box-shadow:0 7px 24px rgba(35,73,115,.06)}
.laporan-arsip-page .la-panel{overflow:hidden;margin-bottom:20px}
.laporan-arsip-page .la-panel-head{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:17px 22px;border-bottom:1px solid #eaf0f7;background:linear-gradient(180deg,#fff 0%,#fbfdff 100%)}
.laporan-arsip-page .la-panel-title{font-size:15px;font-weight:700;margin:0;color:#29415f;display:flex;align-items:center;gap:10px}
.laporan-arsip-page .la-panel-title i{color:#3989ce;font-size:18px}
.laporan-arsip-page .la-panel-body{padding:22px}
.laporan-arsip-page .la-stat-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:20px}
.laporan-arsip-page .la-stat{padding:18px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;min-width:0;transition:transform .18s ease,box-shadow .18s ease}
.laporan-arsip-page .la-stat:hover{transform:translateY(-2px);box-shadow:0 12px 28px rgba(35,73,115,.10)}
.laporan-arsip-page .la-stat-label{font-size:12px;color:#8292a8;font-weight:600;line-height:1.4}
.laporan-arsip-page .la-stat-value{font-size:26px;font-weight:700;color:#29415f;line-height:1.2;margin-top:5px}
.laporan-arsip-page .la-stat-note{font-size:11px;color:#9aa9bb;margin-top:5px}
.laporan-arsip-page .la-stat-icon{width:46px;height:46px;border-radius:14px;background:#eaf3ff;color:#3989ce;display:flex;align-items:center;justify-content:center;font-size:20px;flex:0 0 46px}
.laporan-arsip-page .la-stat.green .la-stat-icon{background:#e9f8f0;color:#249b64}
.laporan-arsip-page .la-stat.purple .la-stat-icon{background:#f1eaff;color:#8662d6}
.laporan-arsip-page .la-filter-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px}
.laporan-arsip-page .la-field label{display:block;font-size:12px;font-weight:600;color:#52657e;margin-bottom:7px}
.laporan-arsip-page .form-control,.laporan-arsip-page .form-select{min-height:43px;border:1px solid #dfe8f2;border-radius:9px;font-size:13px;color:#425873;box-shadow:none}
.laporan-arsip-page .form-control:focus,.laporan-arsip-page .form-select:focus{border-color:#70a9dc;box-shadow:0 0 0 3px rgba(57,137,206,.11)}

.laporan-arsip-page .la-quick-periods{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:15px}
.laporan-arsip-page .la-quick-label{font-size:11px;color:#8292a8;font-weight:600;margin-right:2px}
.laporan-arsip-page .la-period-btn{border:1px solid #dce8f5;background:#f8fbff;color:#60748d;border-radius:20px;padding:7px 12px;font-size:11px;font-weight:600;cursor:pointer;transition:.15s}
.laporan-arsip-page .la-period-btn:hover,.laporan-arsip-page .la-period-btn.active{background:#e8f3ff;border-color:#9cc9ef;color:#287ebc}
.laporan-arsip-page .la-summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.laporan-arsip-page .la-summary-item{padding:15px 17px;border:1px solid #e7eef7;border-radius:12px;background:linear-gradient(135deg,#fbfdff,#f5f9ff);min-width:0}
.laporan-arsip-page .la-summary-label{font-size:11px;color:#8798ad;margin-bottom:6px}
.laporan-arsip-page .la-summary-value{font-size:14px;font-weight:700;color:#29415f;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.laporan-arsip-page .la-summary-value.large{font-size:21px}
.laporan-arsip-page .la-chart-grid{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(280px,1fr);gap:16px}
.laporan-arsip-page .la-chart-box{border:1px solid #e7eef7;border-radius:13px;padding:18px;background:#fff;min-width:0}
.laporan-arsip-page .la-chart-title{font-size:13px;font-weight:700;color:#29415f;margin:0 0 4px}
.laporan-arsip-page .la-chart-note{font-size:11px;color:#91a0b4;margin-bottom:14px}
.laporan-arsip-page .la-chart-canvas{position:relative;height:245px}
.laporan-arsip-page .la-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 18px;border-top:1px solid #edf1f6;background:#fbfdff}
.laporan-arsip-page .la-page-info{font-size:11px;color:#8292a8}
.laporan-arsip-page .la-page-controls{display:flex;align-items:center;gap:6px}
.laporan-arsip-page .la-page-btn{min-width:32px;height:32px;padding:0 9px;border:1px solid #dce6f1;border-radius:8px;background:#fff;color:#60748d;font-size:11px;font-weight:600;cursor:pointer}
.laporan-arsip-page .la-page-btn.active{background:#398fca;border-color:#398fca;color:#fff}
.laporan-arsip-page .la-page-btn:disabled{opacity:.45;cursor:not-allowed}
.laporan-arsip-page .la-table thead th{position:sticky;top:0;z-index:2}
.laporan-arsip-page .la-table td.la-date-cell{white-space:nowrap;min-width:105px}
.laporan-arsip-page .la-table td.la-origin-cell{min-width:140px;max-width:240px;overflow-wrap:anywhere}
.laporan-arsip-page .la-table td.la-subject-cell{min-width:150px;max-width:240px;overflow-wrap:anywhere}

.laporan-arsip-page .la-filter-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:17px;flex-wrap:wrap}
.laporan-arsip-page .la-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;border-radius:9px;padding:10px 15px;font-size:12px;font-weight:600;text-decoration:none;border:1px solid transparent;cursor:pointer;white-space:nowrap}
.laporan-arsip-page .la-btn-primary{background:#398fca;color:#fff;border-color:#398fca}
.laporan-arsip-page .la-btn-primary:hover{background:#287db8;color:#fff}
.laporan-arsip-page .la-btn-light{background:#fff;color:#6c7d91;border-color:#d6e0eb}
.laporan-arsip-page .la-btn-light:hover{background:#f7faff}
.laporan-arsip-page .la-btn-export{background:#edf6ff;color:#287ebc;border-color:#d4e7f8}
.laporan-arsip-page .la-btn-export:hover{background:#dceeff;color:#176da9}
.laporan-arsip-page .la-count{display:inline-flex;align-items:center;gap:6px;font-size:11px;font-weight:600;color:#60748d;background:#f2f7fd;border:1px solid #e5edf6;border-radius:20px;padding:7px 11px;white-space:nowrap}
.laporan-arsip-page .la-result-head-main{display:flex;align-items:center;gap:12px;min-width:0}
.laporan-arsip-page .la-result-icon{width:38px;height:38px;border-radius:11px;background:#eaf3ff;color:#3989ce;display:flex;align-items:center;justify-content:center;font-size:18px;flex:0 0 38px}
.laporan-arsip-page .la-result-subtitle{font-size:11px;color:#91a0b4;margin-top:3px}
.laporan-arsip-page .la-result-actions{display:flex;align-items:center;gap:9px;flex-shrink:0}
.laporan-arsip-page .la-table-wrap{overflow-x:auto}
.laporan-arsip-page .la-table{width:100%;margin:0;vertical-align:middle}
.laporan-arsip-page .la-table th{background:#f7faff;color:#8292a8;font-size:10px;text-transform:uppercase;letter-spacing:.035em;padding:14px 16px;white-space:nowrap;border-bottom:1px solid #e5edf6}
.laporan-arsip-page .la-table td{padding:16px;font-size:12px;color:#52657e;border-color:#edf1f6;vertical-align:middle}
.laporan-arsip-page .la-table tbody tr{transition:background .15s ease}
.laporan-arsip-page .la-table tbody tr:hover td{background:#f7fbff}
.laporan-arsip-page .la-table tbody tr:last-child td{border-bottom:0}
.laporan-arsip-page .la-doc-name{font-weight:700;color:#29415f;font-size:13px;line-height:1.45}
.laporan-arsip-page .la-doc-code{font-size:11px;color:#91a0b4;margin-top:5px;line-height:1.45}
.laporan-arsip-page .la-type-pill{display:inline-flex;border-radius:20px;padding:6px 9px;background:#edf5ff;color:#3989ce;font-size:10px;font-weight:700;white-space:nowrap}
.laporan-arsip-page .la-category-pill{display:inline-flex;border-radius:20px;padding:5px 9px;background:#f2f5f9;color:#60748d;font-size:11px;white-space:nowrap}
.laporan-arsip-page .la-empty{text-align:center;padding:50px 20px;color:#8292a8}
.laporan-arsip-page .la-empty i{font-size:36px;color:#b5c8dc;display:block;margin-bottom:12px}
.laporan-arsip-page .la-empty strong{display:block;color:#60748d;font-size:13px;margin-bottom:5px}
.laporan-arsip-page .la-empty span{font-size:11px}
.laporan-arsip-page .la-footer{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:13px 20px;border-top:1px solid #edf1f6;background:#fbfdff;color:#91a0b4;font-size:11px}
@media(max-width:1100px){.laporan-arsip-page .la-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.laporan-arsip-page .la-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.laporan-arsip-page .la-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.laporan-arsip-page .la-chart-grid{grid-template-columns:1fr}}
@media(max-width:768px){.laporan-arsip-page{padding:18px 14px 24px}.laporan-arsip-page .la-page-heading{padding:0 3px}.laporan-arsip-page .la-title{font-size:20px}.laporan-arsip-page .la-panel-head{padding:15px 16px}.laporan-arsip-page .la-panel-body{padding:16px}}
@media(max-width:576px){.laporan-arsip-page .la-stat-grid{grid-template-columns:1fr 1fr;gap:10px}.laporan-arsip-page .la-summary-grid{grid-template-columns:1fr 1fr}.laporan-arsip-page .la-summary-item{padding:12px}.laporan-arsip-page .la-summary-value{font-size:12px}.laporan-arsip-page .la-chart-canvas{height:220px}.laporan-arsip-page .la-quick-periods{gap:6px}.laporan-arsip-page .la-period-btn{padding:6px 9px}.laporan-arsip-page .la-stat{padding:14px}.laporan-arsip-page .la-stat-icon{width:38px;height:38px;flex-basis:38px;font-size:17px}.laporan-arsip-page .la-stat-value{font-size:22px}.laporan-arsip-page .la-stat-label{font-size:11px}.laporan-arsip-page .la-filter-grid{grid-template-columns:1fr}.laporan-arsip-page .la-result-subtitle{display:none}.laporan-arsip-page .la-result-actions{gap:6px;flex-wrap:wrap;justify-content:flex-end}.laporan-arsip-page .la-btn{padding:8px 10px;font-size:11px}.laporan-arsip-page .la-footer{padding:12px 15px}}

 @media(max-width:576px){
   .laporan-arsip-page{overflow-x:hidden}
   .laporan-arsip-page .la-panel-head{display:flex;flex-direction:column;align-items:stretch;gap:10px}
   .laporan-arsip-page .la-result-head-main{width:100%;gap:9px}
   .laporan-arsip-page .la-result-icon{width:32px;height:32px;flex-basis:32px;font-size:15px}
   .laporan-arsip-page .la-result-head-main>div:last-child{min-width:0;flex:1}
   .laporan-arsip-page .la-result-head-main .la-panel-title{font-size:13px;white-space:nowrap;line-height:1.25;letter-spacing:-.15px}
   .laporan-arsip-page .la-result-subtitle{display:none}
   .laporan-arsip-page .la-result-actions{width:100%;display:flex;align-items:center;justify-content:flex-start;gap:6px;flex-wrap:nowrap}
   .laporan-arsip-page .la-result-actions .la-count{font-size:10px;padding:7px 8px}
   .laporan-arsip-page .la-result-actions .la-btn{font-size:10px;padding:8px 9px;gap:5px}
   .laporan-arsip-page .la-table-wrap{overflow-x:hidden;width:100%}
   .laporan-arsip-page .la-table{display:block;width:100%;table-layout:fixed}
   .laporan-arsip-page .la-table thead{display:none}
   .laporan-arsip-page .la-table tbody{display:block;width:100%}
   .laporan-arsip-page .la-table tbody tr{display:block;width:100%;padding:9px 12px;border-bottom:1px solid #e8eef6;background:#fff}
   .laporan-arsip-page .la-table tbody tr:nth-child(even){background:#f8fbff}
   .laporan-arsip-page .la-table tbody td{display:grid;grid-template-columns:82px minmax(0,1fr);align-items:start;gap:8px;width:100%;min-width:0;max-width:none;padding:7px 0!important;border:0!important;font-size:11px;overflow-wrap:anywhere;word-break:break-word}
   .laporan-arsip-page .la-table tbody td:before{content:attr(data-label);font-size:10px;font-weight:600;color:#8a9bb0;line-height:1.5}
   .laporan-arsip-page .la-table tbody td[data-label="No."]{display:none}
   .laporan-arsip-page .la-table tbody td[data-label="Dokumen"]{display:block;padding-bottom:9px!important;margin-bottom:4px;border-bottom:1px dashed #e4edf6!important}
   .laporan-arsip-page .la-table tbody td[data-label="Dokumen"]:before{content:"Dokumen";display:block;font-size:10px;font-weight:600;color:#8a9bb0;margin-bottom:4px}
   .laporan-arsip-page .la-table td.la-date-cell{white-space:normal;min-width:0}
   .laporan-arsip-page .la-table td.la-origin-cell,.laporan-arsip-page .la-table td.la-subject-cell{min-width:0;max-width:none}
   .laporan-arsip-page .la-type-pill,.laporan-arsip-page .la-category-pill{white-space:normal;justify-self:start;max-width:100%}
   .laporan-arsip-page .la-pagination{padding:11px 12px}
   .laporan-arsip-page .la-page-info{font-size:10px}
   .laporan-arsip-page .la-footer{font-size:10px;gap:6px}
 }

@media screen {
 .laporan-arsip-page .la-table-wrap{overflow:visible!important}
 .laporan-arsip-page .la-table{display:block!important;width:100%!important;border-collapse:separate!important;border-spacing:0!important}
 .laporan-arsip-page .la-table thead{display:none!important}
 .laporan-arsip-page .la-table tbody{
   display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;
   width:100%;padding:16px;background:#f7faff
 }
 .laporan-arsip-page .la-table tbody tr{
   display:flex!important;flex-direction:column;width:100%;min-width:0;
   padding:15px 17px!important;border:1px solid #e3edf8!important;border-radius:15px;
   background:linear-gradient(145deg,#fff 0%,#fbfdff 100%)!important;
   box-shadow:0 5px 16px rgba(45,105,160,.06);transition:box-shadow .18s ease,transform .18s ease
 }
 .laporan-arsip-page .la-table tbody tr:hover{
   box-shadow:0 9px 22px rgba(45,105,160,.11);transform:translateY(-1px)
 }
 .laporan-arsip-page .la-table tbody td{
   display:grid!important;grid-template-columns:100px minmax(0,1fr);gap:10px;
   align-items:start;width:100%;min-width:0;max-width:none;
   padding:7px 0!important;border:0!important;background:transparent!important;
   font-size:12px;line-height:1.5;overflow-wrap:anywhere;word-break:break-word
 }
 .laporan-arsip-page .la-table tbody td:before{
   content:attr(data-label);display:block;color:#8a9bb0;font-size:10px;
   font-weight:700;letter-spacing:.2px;line-height:1.6
 }
 .laporan-arsip-page .la-table tbody td[data-label="No."]{display:none!important}
 .laporan-arsip-page .la-table tbody td[data-label="Dokumen"]{
   display:block!important;padding:0 0 11px!important;margin:0 0 7px;
   border-bottom:1px solid #edf2f8!important
 }
 .laporan-arsip-page .la-table tbody td[data-label="Dokumen"]:before{
   content:"";display:none
 }
 .laporan-arsip-page .la-doc-name{font-size:14px;line-height:1.4;color:#29415f}
 .laporan-arsip-page .la-doc-code{font-size:10px;margin-top:5px;overflow-wrap:anywhere}
 .laporan-arsip-page .la-type-pill,.laporan-arsip-page .la-category-pill{
   white-space:normal;justify-self:start;max-width:100%;font-size:10px
 }
 .laporan-arsip-page .la-table td.la-date-cell,
 .laporan-arsip-page .la-table td.la-origin-cell,
 .laporan-arsip-page .la-table td.la-subject-cell{min-width:0;max-width:none;white-space:normal}
}
@media screen and (max-width:700px){
 .laporan-arsip-page .la-table tbody{grid-template-columns:minmax(0,1fr);gap:10px;padding:12px}
 .laporan-arsip-page .la-table tbody tr{padding:13px 14px!important;border-radius:13px}
 .laporan-arsip-page .la-table tbody td{grid-template-columns:86px minmax(0,1fr);font-size:11px;gap:8px}
 .laporan-arsip-page .la-table tbody td[data-label="Dokumen"]{padding-bottom:9px!important}
 .laporan-arsip-page .la-doc-name{font-size:13px}
}
@media print{body *{visibility:hidden!important}.laporan-arsip-page,.laporan-arsip-page *{visibility:visible!important}.laporan-arsip-page{position:absolute;left:0;top:0;width:100%;background:#fff!important;padding:0}.laporan-arsip-page:before{display:none}.laporan-arsip-page .la-filter-panel,.laporan-arsip-page .la-no-print{display:none!important}.laporan-arsip-page .la-panel,.laporan-arsip-page .la-stat{box-shadow:none!important;break-inside:avoid} .laporan-arsip-page .la-table th,.laporan-arsip-page .la-table td{font-size:9px!important;padding:7px!important}.laporan-arsip-page .la-pagination{display:none!important}.laporan-arsip-page .la-table tbody tr{display:table-row!important}.laporan-arsip-page .la-page-heading{margin-bottom:12px}}
</style>

<div class="container-fluid laporan-arsip-page">
    <div class="la-page-heading">
        <div>
            <h1 class="la-title">Laporan Arsip</h1>
            <p class="la-subtitle">Rekapitulasi dan pemantauan arsip digital Bidang K3 DPPKB.</p>
        </div>
    </div>

    <div class="la-stat-grid">
        <div class="la-stat">
            <div><div class="la-stat-label">Total Arsip</div><div class="la-stat-value"><?= number_format($totalArsip) ?></div><div class="la-stat-note">Sesuai filter laporan</div></div>
            <div class="la-stat-icon"><i class="bi bi-archive"></i></div>
        </div>
        <div class="la-stat">
            <div><div class="la-stat-label">Surat Masuk</div><div class="la-stat-value"><?= number_format($totalMasuk) ?></div><div class="la-stat-note">Dokumen diterima</div></div>
            <div class="la-stat-icon"><i class="bi bi-envelope-arrow-down"></i></div>
        </div>
        <div class="la-stat green">
            <div><div class="la-stat-label">Surat Keluar</div><div class="la-stat-value"><?= number_format($totalKeluar) ?></div><div class="la-stat-note">Dokumen diterbitkan</div></div>
            <div class="la-stat-icon"><i class="bi bi-envelope-arrow-up"></i></div>
        </div>
        <div class="la-stat purple">
            <div><div class="la-stat-label">Laporan Kegiatan</div><div class="la-stat-value"><?= number_format($totalLaporan) ?></div><div class="la-stat-note">Dokumentasi kegiatan</div></div>
            <div class="la-stat-icon"><i class="bi bi-file-earmark-bar-graph"></i></div>
        </div>
    </div>

    <div class="la-panel la-filter-panel">
        <div class="la-panel-head">
            <h2 class="la-panel-title"><i class="bi bi-sliders"></i> Filter Laporan</h2>
            <span class="text-secondary small">Pilih periode dan jenis arsip</span>
        </div>
        <div class="la-panel-body">
            <form method="GET" action="index.php">
                <input type="hidden" name="page" value="laporan-arsip">
                <div class="la-filter-grid">
                    <div class="la-field">
                        <label for="la-jenis">Jenis Arsip</label>
                        <select class="form-select" id="la-jenis" name="jenis">
                            <option value="">Semua Jenis</option>
                            <?php foreach ($jenisOptions as $value => $label): ?>
                                <option value="<?= laporan_arsip_h($value) ?>" <?= $filterJenis === $value ? 'selected' : '' ?>><?= laporan_arsip_h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="la-field">
                        <label for="la-kategori">Kategori</label>
                        <select class="form-select" id="la-kategori" name="kategori">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($kategoriList as $kategori): ?>
                                <option value="<?= (int)$kategori['id'] ?>" <?= $filterKategori === (string)$kategori['id'] ? 'selected' : '' ?>><?= laporan_arsip_h($kategori['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="la-field">
                        <label for="la-mulai">Tanggal Mulai</label>
                        <input class="form-control" type="date" id="la-mulai" name="tanggal_mulai" value="<?= laporan_arsip_h($tanggalMulai) ?>">
                    </div>
                    <div class="la-field">
                        <label for="la-akhir">Tanggal Akhir</label>
                        <input class="form-control" type="date" id="la-akhir" name="tanggal_akhir" value="<?= laporan_arsip_h($tanggalAkhir) ?>">
                    </div>
                </div>
                <div class="la-quick-periods la-no-print">
                    <span class="la-quick-label">Periode cepat:</span>
                    <button class="la-period-btn" type="button" data-quick-period="today">Hari Ini</button>
                    <button class="la-period-btn" type="button" data-quick-period="7days">7 Hari</button>
                    <button class="la-period-btn" type="button" data-quick-period="month">Bulan Ini</button>
                    <button class="la-period-btn" type="button" data-quick-period="lastmonth">Bulan Lalu</button>
                    <button class="la-period-btn" type="button" data-quick-period="year">Tahun Ini</button>
                    <button class="la-period-btn" type="button" data-quick-period="all">Semua</button>
                </div>
                <div class="la-filter-actions">
                    <a class="la-btn la-btn-light" href="index.php?page=laporan-arsip"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
                    <button class="la-btn la-btn-primary" type="submit"><i class="bi bi-filter"></i> Terapkan Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="la-panel">
        <div class="la-panel-head">
            <h2 class="la-panel-title"><i class="bi bi-card-checklist"></i> Ringkasan Laporan</h2>
            <span class="text-secondary small"><?= laporan_arsip_h($periodLabel) ?></span>
        </div>
        <div class="la-panel-body">
            <div class="la-summary-grid">
                <div class="la-summary-item"><div class="la-summary-label">Total Dokumen</div><div class="la-summary-value large"><?= number_format($totalArsip) ?> arsip</div></div>
                <div class="la-summary-item"><div class="la-summary-label">Jenis Arsip Terbanyak</div><div class="la-summary-value"><?= laporan_arsip_h($topType) ?></div></div>
                <div class="la-summary-item"><div class="la-summary-label">Kategori Terbanyak</div><div class="la-summary-value"><?= laporan_arsip_h($topCategory) ?></div></div>
                <div class="la-summary-item"><div class="la-summary-label">Rentang Laporan</div><div class="la-summary-value"><?= laporan_arsip_h($periodLabel) ?></div></div>
            </div>
        </div>
    </div>

    <div class="la-panel">
        <div class="la-panel-head">
            <h2 class="la-panel-title"><i class="bi bi-bar-chart-line"></i> Grafik Rekap Arsip</h2>
            <span class="text-secondary small">Grafik mengikuti filter laporan</span>
        </div>
        <div class="la-panel-body">
            <div class="la-chart-grid">
                <div class="la-chart-box">
                    <h3 class="la-chart-title">Arsip per Bulan</h3>
                    <div class="la-chart-note">Jumlah dokumen berdasarkan tanggal dokumen</div>
                    <div class="la-chart-canvas"><canvas id="laMonthlyChart" aria-label="Grafik jumlah arsip per bulan"></canvas></div>
                </div>
                <div class="la-chart-box">
                    <h3 class="la-chart-title">Arsip Berdasarkan Jenis</h3>
                    <div class="la-chart-note">Komposisi surat masuk, surat keluar, dan laporan kegiatan</div>
                    <div class="la-chart-canvas"><canvas id="laTypeChart" aria-label="Grafik komposisi jenis arsip"></canvas></div>
                </div>
            </div>
        </div>
    </div>

    <div class="la-panel">
        <div class="la-panel-head">
            <div class="la-result-head-main">
                <div class="la-result-icon"><i class="bi bi-folder2-open"></i></div>
                <div>
                    <h2 class="la-panel-title">Rincian Laporan Arsip</h2>
                    <div class="la-result-subtitle">Rekap dokumen sesuai jenis, kategori, dan periode yang dipilih</div>
                </div>
            </div>
            <div class="la-result-actions la-no-print">
                <span class="la-count"><i class="bi bi-files"></i><?= number_format($totalArsip) ?> arsip</span>
                <button type="button" class="la-btn la-btn-light" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
                <a class="la-btn la-btn-export" href="<?= laporan_arsip_h($exportUrl) ?>"><i class="bi bi-file-earmark-spreadsheet"></i> Export Excel</a>
            </div>
        </div>
        <?php if (!$rows): ?>
            <div class="la-empty">
                <i class="bi bi-folder2-open"></i>
                <strong>Belum ada arsip yang sesuai</strong>
                <span>Coba ubah jenis arsip, kategori, atau periode tanggal.</span>
            </div>
        <?php else: ?>
            <div class="la-table-wrap">
                <table class="table la-table">
                    <thead>
                        <tr>
                            <th style="width:55px">No.</th>
                            <th>Dokumen</th>
                            <th>Jenis</th>
                            <th>Kategori</th>
                            <th>Tanggal</th>
                            <th>Asal / Tujuan</th>
                            <th>Perihal</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $index => $row): ?>
                        <tr>
                            <td data-label="No."><?= $index + 1 ?></td>
                            <td data-label="Dokumen">
                                <div class="la-doc-name"><?= laporan_arsip_h($row['nama_dokumen']) ?></div>
                                <div class="la-doc-code"><?= laporan_arsip_h($row['kode_arsip']) ?><?= !empty($row['nomor_dokumen']) ? ' · ' . laporan_arsip_h($row['nomor_dokumen']) : '' ?></div>
                            </td>
                            <td data-label="Jenis"><span class="la-type-pill"><?= laporan_arsip_h($jenisOptions[$row['jenis_arsip']] ?? $row['jenis_arsip']) ?></span></td>
                            <td data-label="Kategori"><span class="la-category-pill"><?= laporan_arsip_h($row['nama_kategori'] ?: 'Tanpa kategori') ?></span></td>
                            <td data-label="Tanggal" class="la-date-cell"><?= !empty($row['tanggal_dokumen']) ? date('d-m-Y', strtotime($row['tanggal_dokumen'])) : '-' ?></td>
                            <td data-label="Asal / Tujuan" class="la-origin-cell"><?= laporan_arsip_h($row['asal_tujuan'] ?: '-') ?></td>
                            <td data-label="Perihal" class="la-subject-cell"><?= laporan_arsip_h($row['perihal'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="la-pagination la-no-print" id="laPagination">
                <div class="la-page-info" id="laPageInfo">Menampilkan data</div>
                <div class="la-page-controls" id="laPageControls"></div>
            </div>
            <div class="la-footer">
                <span><i class="bi bi-info-circle me-1"></i>Menampilkan <?= number_format(count($rows)) ?> arsip sesuai filter.</span>
                <span>Dicetak: <?= date('d-m-Y H:i') ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function(){
    const root = document.querySelector('.laporan-arsip-page');
    if (!root) return;

    const form = root.querySelector('.la-filter-panel form');
    const startInput = root.querySelector('#la-mulai');
    const endInput = root.querySelector('#la-akhir');
    const pad = n => String(n).padStart(2, '0');
    const formatDate = d => d.getFullYear() + '-' + pad(d.getMonth()+1) + '-' + pad(d.getDate());
    root.querySelectorAll('[data-quick-period]').forEach(button => {
        button.addEventListener('click', function(){
            const now = new Date();
            let start = null, end = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            const mode = this.dataset.quickPeriod;
            if (mode === 'today') start = new Date(end);
            if (mode === '7days') { start = new Date(end); start.setDate(start.getDate()-6); }
            if (mode === 'month') start = new Date(now.getFullYear(), now.getMonth(), 1);
            if (mode === 'lastmonth') {
                start = new Date(now.getFullYear(), now.getMonth()-1, 1);
                end = new Date(now.getFullYear(), now.getMonth(), 0);
            }
            if (mode === 'year') start = new Date(now.getFullYear(), 0, 1);
            if (mode === 'all') { startInput.value = ''; endInput.value = ''; }
            else { startInput.value = formatDate(start); endInput.value = formatDate(end); }
            form.requestSubmit();
        });
    });

    const monthlyLabels = <?= json_encode($monthlyLabels, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
    const monthlyValues = <?= json_encode($monthlyValues) ?>;
    const typeLabels = <?= json_encode(array_keys($typeCounts), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
    const typeValues = <?= json_encode(array_values($typeCounts)) ?>;
    if (window.Chart) {
        const monthlyCanvas = root.querySelector('#laMonthlyChart');
        const typeCanvas = root.querySelector('#laTypeChart');
        if (monthlyCanvas) new Chart(monthlyCanvas, {
            type:'bar',
            data:{labels:monthlyLabels,datasets:[{
                label:'Jumlah Arsip',
                data:monthlyValues,
                backgroundColor:context=>{
                    const chart=context.chart;
                    const area=chart.chartArea;
                    if (!area) return '#438FC8';
                    const gradient=chart.ctx.createLinearGradient(0,area.top,0,area.bottom);
                    gradient.addColorStop(0,'#1687D4');
                    gradient.addColorStop(1,'#6EB6E2');
                    return gradient;
                },
                hoverBackgroundColor:'#1687D4',
                borderColor:'#2F78B7',
                hoverBorderColor:'#1687D4',
                borderWidth:1,
                borderRadius:{topLeft:8,topRight:8,bottomLeft:2,bottomRight:2},
                maxBarThickness:38
            }]},
            options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{callbacks:{label:ctx=>ctx.parsed.y+' arsip'}}},scales:{x:{grid:{display:false},ticks:{color:'#8292a8',maxRotation:45,minRotation:0}},y:{beginAtZero:true,ticks:{precision:0,color:'#8292a8'},grid:{color:'rgba(222,233,245,.7)'}}}}
        });
        if (typeCanvas) new Chart(typeCanvas, {
            type:'doughnut',
            data:{labels:typeLabels,datasets:[{data:typeValues,backgroundColor:['#398fca','#e9a044','#8c6bd9'],borderColor:'#fff',borderWidth:3,hoverOffset:5}]},
            options:{responsive:true,maintainAspectRatio:false,cutout:'66%',plugins:{legend:{position:'bottom',labels:{usePointStyle:true,pointStyle:'circle',padding:14,color:'#60748d',font:{size:11}}},tooltip:{callbacks:{label:ctx=>ctx.label+': '+ctx.parsed+' arsip'}}}}
        });
    }

    const table = root.querySelector('.la-table');
    if (!table) return;
    const bodyRows = Array.from(table.querySelectorAll('tbody tr'));
    const pageSize = 10;
    const pagination = root.querySelector('#laPagination');
    const info = root.querySelector('#laPageInfo');
    const controls = root.querySelector('#laPageControls');
    let currentPage = 1;
    const totalPages = Math.max(1, Math.ceil(bodyRows.length/pageSize));
    function makeButton(label, page, disabled, active){
        const btn = document.createElement('button');
        btn.type='button'; btn.className='la-page-btn'+(active?' active':'');
        btn.textContent=label; btn.disabled=!!disabled;
        btn.addEventListener('click',()=>{currentPage=page;renderPage();});
        return btn;
    }
    function renderPage(){
        bodyRows.forEach((row,index)=>{
            row.style.display = (index >= (currentPage-1)*pageSize && index < currentPage*pageSize) ? '' : 'none';
        });
        if (info) info.textContent = bodyRows.length
            ? 'Menampilkan '+((currentPage-1)*pageSize+1)+'–'+Math.min(currentPage*pageSize,bodyRows.length)+' dari '+bodyRows.length+' arsip'
            : 'Tidak ada data untuk ditampilkan';
        if (controls) {
            controls.replaceChildren();
            controls.appendChild(makeButton('‹',Math.max(1,currentPage-1),currentPage===1,false));
            let pages = [];
            if (totalPages <= 5) pages = Array.from({length:totalPages},(_,i)=>i+1);
            else {
                const first = Math.max(1,Math.min(currentPage-2,totalPages-4));
                pages = Array.from({length:5},(_,i)=>first+i);
            }
            pages.forEach(p=>controls.appendChild(makeButton(String(p),p,false,p===currentPage)));
            controls.appendChild(makeButton('›',Math.min(totalPages,currentPage+1),currentPage===totalPages,false));
        }
        if (pagination) pagination.style.display = bodyRows.length > pageSize ? '' : 'none';
    }
    renderPage();
})();
</script>
