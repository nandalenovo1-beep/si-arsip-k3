<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    $_SESSION['flash_message'] = 'ID laporan tidak valid.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: index.php?page=laporan-kegiatan');
    exit;
}
$stmt = $pdo->prepare("SELECT * FROM arsip WHERE id = :id AND jenis_arsip = 'laporan_kegiatan' LIMIT 1");
$stmt->execute(['id' => $id]);
$laporan = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$laporan) {
    $_SESSION['flash_message'] = 'Data laporan kegiatan tidak ditemukan.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: index.php?page=laporan-kegiatan');
    exit;
}
$errors = [];
$nama_kegiatan = trim($_POST['nama_kegiatan'] ?? $laporan['nama_dokumen']);
$tanggal_kegiatan = $_POST['tanggal_kegiatan'] ?? $laporan['tanggal_dokumen'];
$lokasi_kegiatan = trim($_POST['lokasi_kegiatan'] ?? ($laporan['lokasi_kegiatan'] ?? ''));
$penanggung_jawab = trim($_POST['penanggung_jawab'] ?? ($laporan['penanggung_jawab'] ?? ''));
$perihal = trim($_POST['perihal'] ?? ($laporan['perihal'] ?? ''));
$keterangan = trim($_POST['keterangan'] ?? ($laporan['keterangan'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    }
    if ($nama_kegiatan === '') $errors[] = 'Nama kegiatan wajib diisi.';
    if ($tanggal_kegiatan === '') {
        $errors[] = 'Tanggal kegiatan wajib diisi.';
    } else {
        $date = DateTime::createFromFormat('Y-m-d', $tanggal_kegiatan);
        if (!$date || $date->format('Y-m-d') !== $tanggal_kegiatan) $errors[] = 'Format tanggal kegiatan tidak valid.';
    }
    if ($lokasi_kegiatan === '') $errors[] = 'Lokasi kegiatan wajib diisi.';
    if ($penanggung_jawab === '') $errors[] = 'Penanggung jawab wajib diisi.';
    if ($perihal === '') $errors[] = 'Perihal atau hasil kegiatan wajib diisi.';

    $file = $_FILES['dokumen_pdf'] ?? null;
    $hasFile = $file && $file['error'] !== UPLOAD_ERR_NO_FILE;
    if ($hasFile) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Dokumen gagal diunggah. Silakan coba kembali.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Ukuran dokumen maksimal 5 MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            if ($finfo->file($file['tmp_name']) !== 'application/pdf') $errors[] = 'File yang diunggah harus berformat PDF.';
        }
    }

    if (!$errors) {
        $uploadDir = __DIR__ . '/../uploads/laporan-kegiatan/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
            $errors[] = 'Folder penyimpanan dokumen tidak dapat dibuat.';
        }
    }

    if (!$errors) {
        $oldFilePath = $laporan['file_path'] ?? null;
        $oldNamaFile = $laporan['nama_file'] ?? null;
        $newFilePath = $oldFilePath;
        $newNamaFile = $oldNamaFile;
        $newStoredFile = null;

        if ($hasFile) {
            $newStoredFile = 'LPK-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.pdf';
            if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newStoredFile)) {
                $errors[] = 'Dokumen gagal disimpan ke folder upload.';
            } else {
                $newFilePath = 'uploads/laporan-kegiatan/' . $newStoredFile;
                $newNamaFile = basename($file['name']);
            }
        }

        if (!$errors) {
            try {
                $update = $pdo->prepare("
                    UPDATE arsip SET
                        nama_dokumen = :nama_dokumen,
                        tanggal_dokumen = :tanggal_dokumen,
                        lokasi_kegiatan = :lokasi_kegiatan,
                        penanggung_jawab = :penanggung_jawab,
                        perihal = :perihal,
                        keterangan = :keterangan,
                        nama_file = :nama_file,
                        file_path = :file_path
                    WHERE id = :id AND jenis_arsip = 'laporan_kegiatan'
                ");
                $update->execute([
                    'nama_dokumen' => $nama_kegiatan,
                    'tanggal_dokumen' => $tanggal_kegiatan,
                    'lokasi_kegiatan' => $lokasi_kegiatan,
                    'penanggung_jawab' => $penanggung_jawab,
                    'perihal' => $perihal,
                    'keterangan' => $keterangan,
                    'nama_file' => $newNamaFile,
                    'file_path' => $newFilePath,
                    'id' => $id
                ]);

                if ($hasFile && $oldFilePath && $oldFilePath !== $newFilePath) {
                    $oldFullPath = __DIR__ . '/../' . ltrim($oldFilePath, '/\\');
                    if (is_file($oldFullPath)) @unlink($oldFullPath);
                }
                $_SESSION['flash_message'] = 'Laporan kegiatan berhasil diperbarui.';
                $_SESSION['flash_type'] = 'success';
                header('Location: index.php?page=laporan-kegiatan');
                exit;
            } catch (Throwable $e) {
                if ($newStoredFile && is_file($uploadDir . $newStoredFile)) @unlink($uploadDir . $newStoredFile);
                $errors[] = 'Laporan gagal diperbarui. ' . $e->getMessage();
            }
        }
    }
}
?>
<style>
.edit-laporan-page{color:#29415f;padding:28px;background:radial-gradient(ellipse at 94% 8%,rgba(96,165,250,.2),transparent 34%),radial-gradient(ellipse at 5% 95%,rgba(147,197,253,.18),transparent 32%),linear-gradient(145deg,#f7faff,#edf5ff 52%,#f8fbff);min-width:0;font-family:'Poppins',sans-serif}
.edit-laporan-page .page-heading{margin:0 8px 26px}
.edit-laporan-page .page-heading h1{color:#29415f;font-size:29px;line-height:1.3;font-weight:700;letter-spacing:0;margin:0 0 7px}
.edit-laporan-page .page-heading p{color:#8297b4;font-size:15px;margin:0}
.edit-laporan-card{width:100%;background:#fff;border:1px solid #e2ebf6;border-radius:20px;box-shadow:0 8px 28px rgba(35,73,115,.07);overflow:hidden}
.edit-laporan-card-header{display:flex;align-items:center;gap:12px;padding:21px 30px;background:linear-gradient(180deg,#fff,#f8fbff);border-bottom:1px solid #eaf0f7}
.edit-laporan-card-header .header-icon{width:40px;height:40px;flex:0 0 40px;display:flex;align-items:center;justify-content:center;border-radius:13px;background:#eaf3ff;color:#3989ce;font-size:20px}
.edit-laporan-card-header h2{color:#29415f;font-size:18px;font-weight:700;margin:0 0 4px}
.edit-laporan-card-header p{color:#8192a9;font-size:13px;margin:0}
.edit-laporan-card-body{padding:32px 34px}
.edit-laporan-section-title{display:flex;align-items:center;gap:13px;margin-bottom:25px}
.edit-laporan-section-title .section-number{width:40px;height:40px;display:inline-flex;align-items:center;justify-content:center;border-radius:13px;background:#eaf3ff;color:#3989ce;font-size:14px;font-weight:700}
.edit-laporan-section-title h3{color:#29415f;font-size:18px;font-weight:700;margin:0}
.edit-laporan-page .form-label{display:block;color:#536b87;font-size:14px;font-weight:600;margin-bottom:10px}
.edit-laporan-page .form-control{min-height:58px;padding:14px 16px;border:1px solid #dce7f3;border-radius:12px;color:#435b78;font-size:15px;box-shadow:none;background:#fff}
.edit-laporan-page textarea.form-control{min-height:120px;resize:vertical}
.edit-laporan-page .form-control:focus{border-color:#7db5e7;box-shadow:0 0 0 .22rem rgba(57,137,206,.12)}
.edit-laporan-page .form-control::placeholder{color:#9aaabd}
.edit-laporan-help{color:#8799af;font-size:12px;line-height:1.7;margin-top:8px;overflow-wrap:anywhere}
.edit-laporan-actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap;border-top:1px solid #eaf0f7;margin-top:28px;padding-top:28px}
.edit-laporan-page .btn{min-height:48px;padding:10px 18px;border-radius:10px;font-size:15px;font-weight:600}
.edit-laporan-page .btn-primary{background:#3989ce;border-color:#3989ce}
.edit-laporan-page .btn-primary:hover{background:#2d78b8;border-color:#2d78b8}
.edit-laporan-page .alert{border-radius:12px;margin-bottom:20px}
@media(max-width:767.98px){.edit-laporan-page{padding:20px 14px 28px}.edit-laporan-page .page-heading{margin:0 4px 20px}.edit-laporan-page .page-heading h1{font-size:24px}.edit-laporan-page .page-heading p{font-size:14px;line-height:1.6}.edit-laporan-card{border-radius:16px}.edit-laporan-card-header{padding:18px 20px}.edit-laporan-card-body{padding:22px 20px}.edit-laporan-section-title{margin-bottom:22px}.edit-laporan-page .form-control{min-height:54px;padding:12px 14px;font-size:14px}.edit-laporan-page textarea.form-control{min-height:115px}.edit-laporan-actions{margin-top:24px;padding-top:22px}}
@media(max-width:575.98px){.edit-laporan-page{padding:16px 10px 22px}.edit-laporan-page .page-heading{margin:0 4px 20px}.edit-laporan-page .page-heading h1{font-size:22px}.edit-laporan-page .page-heading p{font-size:13px}.edit-laporan-card-body{padding:18px 15px}.edit-laporan-card-header{padding:16px}.edit-laporan-actions{flex-direction:column-reverse;align-items:stretch;gap:10px}.edit-laporan-page .btn{width:100%}}
</style>

<div class="container-fluid edit-laporan-page">
    <div class="page-heading">
        <h1>Edit Laporan Kegiatan</h1>
        <p>Perbarui informasi laporan kegiatan dan dokumen pendukung.</p>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Periksa kembali formulir:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <div class="edit-laporan-card">
        <div class="edit-laporan-card-header">
            <div class="header-icon"><i class="bi bi-file-earmark-text"></i></div>
            <div>
                <h2>Formulir Edit Laporan</h2>
                <p>Perbarui data laporan kegiatan yang sudah tersimpan.</p>
            </div>
        </div>

        <div class="edit-laporan-card-body">
            <div class="edit-laporan-section-title">
                <span class="section-number">01</span>
                <h3>Informasi Kegiatan</h3>
            </div>

            <form method="POST" action="index.php?page=edit-laporan-kegiatan&id=<?= (int)$id; ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <div class="row g-4">
                    <div class="col-lg-8">
                        <label for="nama_kegiatan" class="form-label">Nama Kegiatan <span class="text-danger">*</span></label>
                        <input type="text" id="nama_kegiatan" name="nama_kegiatan" class="form-control" maxlength="255" required value="<?= htmlspecialchars($nama_kegiatan, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Masukkan nama kegiatan">
                    </div>
                    <div class="col-lg-4">
                        <label for="tanggal_kegiatan" class="form-label">Tanggal Kegiatan <span class="text-danger">*</span></label>
                        <input type="date" id="tanggal_kegiatan" name="tanggal_kegiatan" class="form-control" required value="<?= htmlspecialchars($tanggal_kegiatan, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="lokasi_kegiatan" class="form-label">Lokasi Kegiatan <span class="text-danger">*</span></label>
                        <input type="text" id="lokasi_kegiatan" name="lokasi_kegiatan" class="form-control" maxlength="255" required value="<?= htmlspecialchars($lokasi_kegiatan, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Masukkan lokasi kegiatan">
                    </div>
                    <div class="col-md-6">
                        <label for="penanggung_jawab" class="form-label">Penanggung Jawab <span class="text-danger">*</span></label>
                        <input type="text" id="penanggung_jawab" name="penanggung_jawab" class="form-control" maxlength="255" required value="<?= htmlspecialchars($penanggung_jawab, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Masukkan nama penanggung jawab">
                    </div>
                    <div class="col-12">
                        <label for="perihal" class="form-label">Perihal / Hasil Kegiatan <span class="text-danger">*</span></label>
                        <input type="text" id="perihal" name="perihal" class="form-control" maxlength="255" required value="<?= htmlspecialchars($perihal, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Tuliskan ringkasan atau hasil kegiatan">
                    </div>
                    <div class="col-12">
                        <label for="keterangan" class="form-label">Keterangan</label>
                        <textarea id="keterangan" name="keterangan" class="form-control" rows="4" placeholder="Tambahkan keterangan kegiatan (opsional)"><?= htmlspecialchars($keterangan, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                    <div class="col-12">
                        <label for="dokumen_pdf" class="form-label">Ganti Dokumen Pendukung (PDF)</label>
                        <input type="file" id="dokumen_pdf" name="dokumen_pdf" class="form-control" accept="application/pdf,.pdf">
                        <div class="edit-laporan-help">
                            <?php if (!empty($laporan['nama_file'])): ?>
                                Dokumen saat ini: <strong><?= htmlspecialchars($laporan['nama_file'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                            <?php endif; ?>
                            Format PDF, maksimal 5 MB. Kosongkan jika tidak ingin mengganti dokumen.
                        </div>
                    </div>
                </div>

                <div class="edit-laporan-actions">
                    <a href="index.php?page=laporan-kegiatan" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-2"></i>Kembali
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-2"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
