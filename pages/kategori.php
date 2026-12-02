<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$error = '';
$success = '';
$modalMode = 'tambah';
$modalName = '';
$modalId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_kategori'])) {
    $aksi = $_POST['aksi_kategori'];
    try {
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            throw new RuntimeException('Permintaan tidak valid. Muat ulang halaman.');
        }

        if ($aksi === 'tambah' || $aksi === 'edit') {
            $nama = trim($_POST['nama_kategori'] ?? '');
            $id = (int)($_POST['id_kategori'] ?? 0);
            if ($nama === '') throw new RuntimeException('Nama kategori wajib diisi.');
            if (mb_strlen($nama) > 100) throw new RuntimeException('Nama kategori maksimal 100 karakter.');

            $sql = "SELECT id FROM kategori_arsip WHERE LOWER(nama_kategori)=LOWER(:nama)";
            if ($aksi === 'edit') $sql .= " AND id <> :id";
            $sql .= " LIMIT 1";
            $cek = $pdo->prepare($sql);
            $params = ['nama' => $nama];
            if ($aksi === 'edit') $params['id'] = $id;
            $cek->execute($params);
            if ($cek->fetch()) throw new RuntimeException('Nama kategori sudah tersedia.');

            if ($aksi === 'tambah') {
                $stmt = $pdo->prepare("INSERT INTO kategori_arsip (nama_kategori) VALUES (:nama)");
                $stmt->execute(['nama' => $nama]);
                $success = 'Kategori berhasil ditambahkan.';
            } else {
                if ($id < 1) throw new RuntimeException('Kategori tidak valid.');
                $stmt = $pdo->prepare("UPDATE kategori_arsip SET nama_kategori=:nama WHERE id=:id");
                $stmt->execute(['nama' => $nama, 'id' => $id]);
                $success = 'Kategori berhasil diperbarui.';
            }
        } elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id_kategori'] ?? 0);
            if ($id < 1) throw new RuntimeException('Kategori tidak valid.');
            $cek = $pdo->prepare("SELECT COUNT(*) FROM arsip WHERE kategori_id=:id");
            $cek->execute(['id' => $id]);
            $count = (int)$cek->fetchColumn();
            if ($count > 0) throw new RuntimeException("Kategori masih digunakan oleh {$count} arsip dan tidak dapat dihapus.");
            $del = $pdo->prepare("DELETE FROM kategori_arsip WHERE id=:id");
            $del->execute(['id' => $id]);
            if (!$del->rowCount()) throw new RuntimeException('Kategori tidak ditemukan.');
            $success = 'Kategori berhasil dihapus.';
        } else {
            throw new RuntimeException('Aksi tidak dikenal.');
        }
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
        if (in_array($aksi, ['tambah','edit'], true)) {
            $modalMode = $aksi;
            $modalName = trim($_POST['nama_kategori'] ?? '');
            $modalId = (string)($_POST['id_kategori'] ?? '');
        }
    } catch (Throwable $e) {
        error_log('Kategori Arsip: '.$e->getMessage());
        $error = 'Terjadi kesalahan saat menyimpan kategori. Periksa database.';
    }
}

$stmt = $pdo->query("
    SELECT k.id, k.nama_kategori, COUNT(a.id) AS jumlah_arsip
    FROM kategori_arsip k
    LEFT JOIN arsip a ON a.kategori_id=k.id
    GROUP BY k.id,k.nama_kategori
    ORDER BY k.id
");
$kategori = $stmt->fetchAll(PDO::FETCH_ASSOC);
$totalKategori = count($kategori);
$totalArsip = array_sum(array_map(fn($r)=>(int)$r['jumlah_arsip'], $kategori));
$totalKategoriAktif = count(array_filter($kategori, fn($r)=>(int)$r['jumlah_arsip'] > 0));
?>

<style>
.kategori-page {
    padding: 4px 28px 24px;
    color: #29415f;
    position: relative;
    isolation: isolate;
    background:
        radial-gradient(ellipse at 90% 8%, rgba(96,165,250,.22), transparent 34%),
        radial-gradient(ellipse at 5% 95%, rgba(147,197,253,.20), transparent 32%),
        linear-gradient(145deg,#f7faff 0%,#edf5ff 52%,#f8fbff 100%);
    min-width: 0;
}
.kategori-page::before {
    content: "";
    position: absolute;
    z-index: 0;
    pointer-events: none;
    width: 520px;
    height: 520px;
    top: -300px;
    right: -170px;
    border: 2px solid rgba(59,130,246,.13);
    border-radius: 50%;
    box-shadow:
        0 0 0 35px rgba(59,130,246,.045),
        0 0 0 85px rgba(59,130,246,.035),
        0 0 0 145px rgba(59,130,246,.025);
}
.kategori-page > * { position: relative; z-index: 1; }
.kategori-page .page-heading{margin:0 0 22px;padding:0 15px}
.kategori-page .page-heading h4{margin:0 0 6px;color:#29415f;font-size:25px;font-weight:700}
.kategori-page .page-heading p{margin:0;color:#8292a8;font-size:13px}
.kategori-page .stat-card,.kategori-page .main-panel{background:#fff;border:1px solid #e5edf6;border-radius:14px;box-shadow:0 7px 24px rgba(35,73,115,.06)}
.kategori-page .stat-card{padding:20px 22px;height:100%}
.kategori-page .stat-label{font-size:12px;color:#8292a8;font-weight:600;margin-bottom:8px}
.kategori-page .stat-value{font-size:27px;font-weight:700;color:#29415f}
.kategori-page .stat-icon{width:46px;height:46px;display:flex;align-items:center;justify-content:center;border-radius:12px;background:#eaf3ff;color:#3989ce;font-size:20px}
.kategori-page .panel-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:18px 22px;border-bottom:1px solid #eaf0f7}
.kategori-page .panel-heading h6{margin:0;color:#29415f;font-size:15px;font-weight:700}
.kategori-page .panel-body{padding:22px}
.kategori-page .table{margin:0;vertical-align:middle}
.kategori-page .table th{padding:13px 14px;background:#f7faff;color:#8292a8;border-bottom:1px solid #eaf0f7;font-size:11px;text-transform:uppercase;white-space:nowrap}
.kategori-page .table td{padding:15px 14px;color:#52657e;border-color:#edf1f6;font-size:13px}
.kategori-page .name{color:#29415f;font-weight:600}
.kategori-page .count{display:inline-block;padding:5px 10px;border-radius:20px;background:#edf5ff;color:#3989ce;font-size:12px;font-weight:700}
.kategori-page .btn{border-radius:8px;font-size:12px;font-weight:600}
.kategori-page .modal-content{border:0;border-radius:14px;overflow:hidden}
.kategori-page .modal-header{background:#f7faff;border-bottom:1px solid #eaf0f7}
.kategori-page .modal-title{font-size:16px;font-weight:700;color:#29415f}
.kategori-page .modal-body{padding:22px}
.kategori-page .form-label{font-size:12px;font-weight:600;color:#52657e}
.kategori-page .form-control{min-height:45px;border:1px solid #dfe8f2;border-radius:9px;font-size:13px;box-shadow:none}
.kategori-page .form-control:focus{border-color:#70a9dc;box-shadow:0 0 0 3px rgba(57,137,206,.11)}
.kategori-page .alert{font-size:13px;border-radius:10px}
.kategori-page .category-toolbar{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:20px}
.kategori-page .category-search{position:relative;flex:1;max-width:360px}
.kategori-page .category-search i{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#8da0b7}
.kategori-page .category-search input{padding-left:40px;min-height:42px;border:1px solid #e2eaf4;border-radius:10px;background:#fbfdff;font-size:13px}
.kategori-page .category-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.kategori-page .category-card{position:relative;overflow:hidden;padding:20px;border:1px solid #e6edf6;border-radius:15px;background:linear-gradient(145deg,#fff,#fbfdff);transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease;min-width:0}

.kategori-page .category-card:hover{transform:translateY(-3px);box-shadow:0 12px 26px rgba(38,78,120,.09);border-color:#cfe2f7}
.kategori-page .category-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}
.kategori-page .category-symbol{width:46px;height:46px;display:flex;align-items:center;justify-content:center;border-radius:13px;background:#eaf3ff;color:#3687ca;font-size:21px;flex-shrink:0}
.kategori-page .category-card:nth-child(4n+2) .category-symbol{background:#eaf8f0;color:#2e9a68}
.kategori-page .category-card:nth-child(4n+3) .category-symbol{background:#fff4e5;color:#d88b2d}
.kategori-page .category-card:nth-child(4n+4) .category-symbol{background:#f2edff;color:#8264ce}
.kategori-page .category-card .category-actions{display:flex;gap:6px}
.kategori-page .category-card .category-actions .btn{width:33px;height:33px;display:inline-flex;align-items:center;justify-content:center;padding:0}
.kategori-page .category-card .category-status{width:fit-content;padding:6px 9px;border-radius:20px;background:#eef9f3;color:#2e9466}
.kategori-page .category-card .category-status.unused{background:#f2f5f9;color:#8292a8}
.kategori-page .category-card .category-name{margin:18px 0 5px;font-size:15px;font-weight:700;color:#29415f;overflow-wrap:anywhere}
.kategori-page .category-card .category-caption{font-size:12px;color:#91a0b4}
.kategori-page .category-card .category-count{font-size:24px;font-weight:700;color:#29415f;line-height:1.2;margin-top:16px}
.kategori-page .category-card .category-count small{font-size:12px;font-weight:500;color:#8292a8;margin-left:4px}
.kategori-page .category-card .progress{height:6px;margin-top:13px;border-radius:8px;background:#edf3fa}
.kategori-page .category-card .progress-bar{border-radius:8px;background:linear-gradient(90deg,#3989ce,#70b5ed)}
.kategori-page .category-card .category-status{display:flex;align-items:center;gap:6px;font-size:11px;color:#8292a8;margin-top:10px}
.kategori-page .category-card .category-status .status-dot{width:6px;height:6px;border-radius:50%;background:#38a979}
.kategori-page .category-card .category-status.unused .status-dot{background:#c2cbd6}
.kategori-page .category-empty{grid-column:1/-1;padding:48px 20px;text-align:center;border:1px dashed #d7e3f0;border-radius:14px;color:#8292a8;background:#fbfdff}
@media(max-width:768px){.kategori-page .category-grid{grid-template-columns:1fr}.kategori-page .category-card{padding:17px}.kategori-page .category-toolbar{align-items:stretch}.kategori-page .category-search{max-width:none}}
@media(max-width:768px){.kategori-page{padding:18px 14px 24px}.kategori-page .page-heading{padding:0 3px;margin-bottom:18px}.kategori-page .page-heading h4{font-size:20px}.kategori-page .stat-card{padding:16px}.kategori-page .stat-value{font-size:23px}.kategori-page .panel-heading{padding:15px 16px;align-items:flex-start;flex-direction:column}.kategori-page .panel-heading .btn{width:100%}.kategori-page .panel-body{padding:14px}.kategori-page .table th,.kategori-page .table td{padding:12px 10px}}
</style>

<div class="container-fluid kategori-page">
    <div class="page-heading d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div><h4>Kategori Arsip</h4><p>Kelola kategori untuk mengelompokkan arsip Bidang K3.</p></div>
        <button class="btn btn-primary px-3 py-2" type="button" data-bs-toggle="modal" data-bs-target="#modalKategoriTambah"><i class="bi bi-plus-lg me-1"></i>Tambah Kategori</button>
    </div>

    <?php if ($success): ?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success,ENT_QUOTES,'UTF-8') ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error,ENT_QUOTES,'UTF-8') ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-4"><div class="stat-card d-flex justify-content-between align-items-center"><div><div class="stat-label">Total Kategori</div><div class="stat-value"><?= number_format($totalKategori) ?></div></div><div class="stat-icon"><i class="bi bi-folder2-open"></i></div></div></div>
        <div class="col-sm-6 col-xl-4"><div class="stat-card d-flex justify-content-between align-items-center"><div><div class="stat-label">Arsip Berkategori</div><div class="stat-value"><?= number_format($totalArsip) ?></div></div><div class="stat-icon"><i class="bi bi-collection"></i></div></div></div>
        <div class="col-sm-6 col-xl-4"><div class="stat-card d-flex justify-content-between align-items-center"><div><div class="stat-label">Kategori Aktif</div><div class="stat-value"><?= number_format($totalKategoriAktif) ?></div></div><div class="stat-icon" style="background:#eaf8f0;color:#2e9a68"><i class="bi bi-folder-check"></i></div></div></div>
    </div>

    <div class="main-panel">
        <div class="panel-heading">
            <h6><i class="bi bi-grid-1x2-fill text-primary me-2"></i>Daftar Kategori Arsip</h6>
            <span class="text-secondary small"><span id="kategoriVisibleCount"><?= number_format($totalKategori) ?></span> kategori terdaftar</span>
        </div>
        <div class="panel-body">
            <div class="category-toolbar">
                <div class="category-search"><i class="bi bi-search"></i><input type="search" class="form-control" id="searchKategori" placeholder="Cari nama kategori..." aria-label="Cari kategori"></div>
                <div class="small text-secondary"><i class="bi bi-info-circle me-1"></i>Kategori yang digunakan tidak dapat dihapus.</div>
            </div>
            <div class="category-grid" id="categoryGrid">
            <?php if (!$kategori): ?>
                <div class="category-empty"><i class="bi bi-folder-plus fs-1 d-block mb-3"></i><strong class="d-block mb-1">Belum ada kategori</strong><span class="small">Tambahkan kategori pertama untuk mulai mengelompokkan arsip.</span></div>
            <?php else: ?>
                <?php foreach ($kategori as $i=>$row):
                    $jumlah=(int)$row['jumlah_arsip'];
                    $persen=$totalArsip>0?min(100,round(($jumlah/$totalArsip)*100)):0;
                    $namaKategoriIcon=mb_strtolower($row['nama_kategori']);
                    $ikonKategori='bi-folder2-open';
                    if (str_contains($namaKategoriIcon,'administrasi')) $ikonKategori='bi-file-earmark-text';
                    elseif (str_contains($namaKategoriIcon,'program')) $ikonKategori='bi-calendar-check';
                    elseif (str_contains($namaKategoriIcon,'kegiatan')) $ikonKategori='bi-people';
                    elseif (str_contains($namaKategoriIcon,'laporan')) $ikonKategori='bi-bar-chart-line';
                    elseif (str_contains($namaKategoriIcon,'surat masuk')) $ikonKategori='bi-envelope-arrow-down';
                    elseif (str_contains($namaKategoriIcon,'surat keluar')) $ikonKategori='bi-envelope-arrow-up';
                ?>
                    <article class="category-card" data-category-name="<?= htmlspecialchars(mb_strtolower($row['nama_kategori']),ENT_QUOTES,'UTF-8') ?>">
                        <div class="category-card-top">
                            <div class="category-symbol"><i class="bi <?= htmlspecialchars($ikonKategori,ENT_QUOTES,'UTF-8') ?>"></i></div>
                            <div class="category-actions">
                                <button type="button" class="btn btn-sm btn-outline-primary" title="Edit kategori" data-bs-toggle="modal" data-bs-target="#modalKategoriEdit" data-id="<?= (int)$row['id'] ?>" data-nama="<?= htmlspecialchars($row['nama_kategori'],ENT_QUOTES,'UTF-8') ?>"><i class="bi bi-pencil-square"></i></button>
                                <form method="POST" onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8') ?>">
                                    <input type="hidden" name="aksi_kategori" value="hapus"><input type="hidden" name="id_kategori" value="<?= (int)$row['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus kategori" <?= $jumlah>0?'disabled':'' ?>><i class="bi bi-trash3"></i></button>
                                </form>
                            </div>
                        </div>
                        <div class="category-name"><?= htmlspecialchars($row['nama_kategori'],ENT_QUOTES,'UTF-8') ?></div>
                        <div class="category-caption">Kategori pengarsipan bidang K3</div>
                        <div class="category-count"><?= number_format($jumlah) ?><small>arsip</small></div>
                        <div class="progress" role="progressbar" aria-label="Persentase arsip kategori" aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:<?= $persen ?>%"></div></div>
                        <div class="category-status <?= $jumlah===0?'unused':'' ?>"><span class="status-dot"></span><?= $jumlah>0?'Sedang digunakan':'Belum digunakan' ?></div>
                    </article>
                <?php endforeach; ?>
                <div class="category-empty d-none" id="kategoriNoResult"><i class="bi bi-search fs-1 d-block mb-3"></i><strong class="d-block mb-1">Kategori tidak ditemukan</strong><span class="small">Coba gunakan kata kunci lain.</span></div>
            <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalKategoriTambah" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
<form method="POST"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="aksi_kategori" value="tambah">
<div class="modal-header"><h5 class="modal-title"><i class="bi bi-folder-plus text-primary me-2"></i>Tambah Kategori</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body"><label for="nama_kategori_tambah" class="form-label">Nama Kategori *</label><input id="nama_kategori_tambah" name="nama_kategori" class="form-control" maxlength="100" required placeholder="Contoh: Surat Keputusan"></div>
<div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Kategori</button></div>
</form></div></div></div>

<div class="modal fade" id="modalKategoriEdit" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
<form method="POST"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="aksi_kategori" value="edit"><input type="hidden" id="id_kategori_edit" name="id_kategori">
<div class="modal-header"><h5 class="modal-title"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Kategori</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body"><label for="nama_kategori_edit" class="form-label">Nama Kategori *</label><input id="nama_kategori_edit" name="nama_kategori" class="form-control" maxlength="100" required></div>
<div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button></div>
</form></div></div></div>

<script>
document.addEventListener('DOMContentLoaded',function(){
    const searchInput=document.getElementById('searchKategori');
    const categoryCards=[...document.querySelectorAll('.category-card')];
    const noResult=document.getElementById('kategoriNoResult');
    const visibleCount=document.getElementById('kategoriVisibleCount');
    if(searchInput){searchInput.addEventListener('input',function(){
        const term=this.value.trim().toLocaleLowerCase();let visible=0;
        categoryCards.forEach(card=>{const show=card.dataset.categoryName.includes(term);card.classList.toggle('d-none',!show);if(show)visible++;});
        if(noResult)noResult.classList.toggle('d-none',visible!==0);
        if(visibleCount)visibleCount.textContent=visible;
    });}
    const modal=document.getElementById('modalKategoriEdit');
    if(modal) modal.addEventListener('show.bs.modal',function(e){
        const btn=e.relatedTarget;
        if(!btn)return;
        document.getElementById('id_kategori_edit').value=btn.getAttribute('data-id')||'';
        document.getElementById('nama_kategori_edit').value=btn.getAttribute('data-nama')||'';
    });
    <?php if ($error && in_array($modalMode,['tambah','edit'],true)): ?>
    const target=document.getElementById('modalKategori<?= $modalMode==='edit'?'Edit':'Tambah' ?>');
    if(target&&window.bootstrap){
        bootstrap.Modal.getOrCreateInstance(target).show();
        <?php if($modalMode==='edit'): ?>
        document.getElementById('id_kategori_edit').value=<?= json_encode($modalId) ?>;
        document.getElementById('nama_kategori_edit').value=<?= json_encode($modalName) ?>;
        <?php else: ?>
        document.getElementById('nama_kategori_tambah').value=<?= json_encode($modalName) ?>;
        <?php endif; ?>
    }
    <?php endif; ?>
});
</script>
