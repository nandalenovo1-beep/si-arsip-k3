<?php
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    echo '<div class="container-fluid py-4"><div class="alert alert-warning">ID arsip tidak valid.</div><a href="index.php?page=surat-masuk" class="btn btn-secondary">Kembali</a></div>';
    return;
}

$stmt = $pdo->prepare("
    SELECT *
    FROM arsip
    WHERE id = :id AND jenis_arsip = 'surat_masuk'
    LIMIT 1
");
$stmt->execute(['id' => $id]);
$surat = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$surat) {
    echo '<div class="container-fluid py-4"><div class="alert alert-warning">Data surat masuk tidak ditemukan.</div><a href="index.php?page=surat-masuk" class="btn btn-secondary">Kembali</a></div>';
    return;
}

$stmtKategori = $pdo->query("
    SELECT id, nama_kategori
    FROM kategori_arsip
    ORDER BY nama_kategori ASC
");
$kategori_arsip = $stmtKategori->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomor_dokumen = trim($_POST['nomor_dokumen'] ?? '');
    $nama_dokumen = trim($_POST['nama_dokumen'] ?? '');
    $tanggal_dokumen = trim($_POST['tanggal_dokumen'] ?? '');
    $tanggal_diterima = trim($_POST['tanggal_diterima'] ?? '');
    $kategori_id = filter_input(INPUT_POST, 'kategori_id', FILTER_VALIDATE_INT);
    $asal_tujuan = trim($_POST['asal_tujuan'] ?? '');
    $perihal = trim($_POST['perihal'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($nomor_dokumen === '') $errors[] = 'Nomor surat wajib diisi.';
    if ($nama_dokumen === '') $errors[] = 'Nama dokumen wajib diisi.';
    if ($tanggal_dokumen === '') $errors[] = 'Tanggal surat wajib diisi.';
    if (!$kategori_id || $kategori_id < 1) $errors[] = 'Kategori arsip wajib dipilih.';

    if ($kategori_id) {
        $cekKategori = $pdo->prepare("SELECT COUNT(*) FROM kategori_arsip WHERE id = :id");
        $cekKategori->execute(['id' => $kategori_id]);
        if ((int) $cekKategori->fetchColumn() === 0) {
            $errors[] = 'Kategori arsip yang dipilih tidak ditemukan.';
        }
    }

    $file_path_baru = $surat['file_path'] ?? '';
    $nama_file_baru = $surat['nama_file'] ?? '';
    $file_diunggah = false;

    if (isset($_FILES['file_pdf']) && $_FILES['file_pdf']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['file_pdf'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Unggahan file gagal. Silakan coba kembali.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Ukuran file maksimal 5 MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if ($mime !== 'application/pdf') {
                $errors[] = 'File yang diunggah harus berformat PDF.';
            } else {
                $uploadDir = __DIR__ . '/../uploads/surat-masuk/';

                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                    $errors[] = 'Folder penyimpanan file tidak dapat dibuat.';
                } else {
                    $nama_file_baru = 'surat-masuk-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.pdf';
                    $tujuanFile = $uploadDir . $nama_file_baru;

                    if (move_uploaded_file($file['tmp_name'], $tujuanFile)) {
                        $file_path_baru = 'uploads/surat-masuk/' . $nama_file_baru;
                        $file_diunggah = true;
                    } else {
                        $errors[] = 'File PDF gagal disimpan.';
                    }
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            $stmtUpdate = $pdo->prepare("
                UPDATE arsip
                SET
                    nomor_dokumen = :nomor_dokumen,
                    nama_dokumen = :nama_dokumen,
                    tanggal_dokumen = :tanggal_dokumen,
                    tanggal_diterima = :tanggal_diterima,
                    kategori_id = :kategori_id,
                    asal_tujuan = :asal_tujuan,
                    perihal = :perihal,
                    keterangan = :keterangan,
                    nama_file = :nama_file,
                    file_path = :file_path,
                    updated_at = NOW()
                WHERE id = :id AND jenis_arsip = 'surat_masuk'
            ");

            $stmtUpdate->execute([
                'nomor_dokumen' => $nomor_dokumen,
                'nama_dokumen' => $nama_dokumen,
                'tanggal_dokumen' => $tanggal_dokumen,
                'tanggal_diterima' => $tanggal_diterima !== '' ? $tanggal_diterima : null,
                'kategori_id' => $kategori_id,
                'asal_tujuan' => $asal_tujuan !== '' ? $asal_tujuan : null,
                'perihal' => $perihal !== '' ? $perihal : null,
                'keterangan' => $keterangan !== '' ? $keterangan : null,
                'nama_file' => $nama_file_baru !== '' ? $nama_file_baru : null,
                'file_path' => $file_path_baru !== '' ? $file_path_baru : null,
                'id' => $id
            ]);

            if ($file_diunggah && !empty($surat['file_path'])) {
                $oldRelative = str_replace('\\', '/', $surat['file_path']);
                if (strpos($oldRelative, 'uploads/surat-masuk/') === 0) {
                    $oldFile = realpath(__DIR__ . '/../' . $oldRelative);
                    $uploadRoot = realpath(__DIR__ . '/../uploads/surat-masuk');
                    if ($oldFile && $uploadRoot && strpos($oldFile, $uploadRoot . DIRECTORY_SEPARATOR) === 0 && is_file($oldFile)) {
                        @unlink($oldFile);
                    }
                }
            }

            header('Location: index.php?page=surat-masuk&status=updated');
            exit;
        } catch (PDOException $e) {
            if ($file_diunggah && isset($tujuanFile) && is_file($tujuanFile)) {
                @unlink($tujuanFile);
            }
            $errors[] = 'Perubahan arsip gagal disimpan. Silakan periksa kembali data dan koneksi database.';
        }
    } elseif ($file_diunggah && isset($tujuanFile) && is_file($tujuanFile)) {
        @unlink($tujuanFile);
    }

    $surat = array_merge($surat, [
        'nomor_dokumen' => $nomor_dokumen,
        'nama_dokumen' => $nama_dokumen,
        'tanggal_dokumen' => $tanggal_dokumen,
        'tanggal_diterima' => $tanggal_diterima,
        'kategori_id' => $kategori_id,
        'asal_tujuan' => $asal_tujuan,
        'perihal' => $perihal,
        'keterangan' => $keterangan
    ]);
}
?>

<style>
.edit-surat-page{padding:28px;color:#29415f;background:radial-gradient(ellipse at 94% 8%,rgba(96,165,250,.20),transparent 34%),radial-gradient(ellipse at 5% 95%,rgba(147,197,253,.18),transparent 32%),linear-gradient(145deg,#f7faff,#edf5ff 52%,#f8fbff);min-width:0;font-family:'Poppins',sans-serif}
.edit-surat-page .es-heading{margin:0 8px 26px}.edit-surat-page .es-title{font-size:29px;line-height:1.3;font-weight:700;margin:0 0 7px;color:#29415f}.edit-surat-page .es-subtitle{color:#8297b4;font-size:15px;margin:0}
.edit-surat-page .edit-surat-card{background:#fff;border:1px solid #e2ebf6;border-radius:20px;box-shadow:0 8px 28px rgba(35,73,115,.07);overflow:hidden}
.edit-surat-page .edit-surat-card-header{display:flex;align-items:center;gap:12px;padding:21px 30px;background:linear-gradient(180deg,#fff,#f8fbff);border-bottom:1px solid #eaf0f7;font-size:18px;font-weight:700;color:#29415f}
.edit-surat-page .edit-surat-card-header h5{margin:0;font-size:18px;font-weight:700;color:#29415f}.edit-surat-page .edit-surat-card-header i{color:#1677ff;font-size:20px}
.edit-surat-page .edit-surat-card-body{padding:32px 34px}.edit-surat-page .es-section{display:flex;align-items:center;gap:13px;margin-bottom:25px}.edit-surat-page .es-number{display:inline-flex;align-items:center;justify-content:center;min-width:40px;height:40px;border-radius:13px;background:#eaf3ff;color:#3989ce;font-size:14px;font-weight:700}.edit-surat-page .es-section-title{font-size:18px;font-weight:700;color:#29415f;margin:0}
.edit-surat-page .form-label{color:#536b87;font-size:14px;font-weight:600;margin-bottom:10px}.edit-surat-page .form-control,.edit-surat-page .form-select{min-height:58px;border:1px solid #dce7f3;border-radius:12px;padding:14px 16px;color:#435b78;font-size:15px;background:#fff;box-shadow:none}.edit-surat-page textarea.form-control{min-height:120px}.edit-surat-page .form-control:focus,.edit-surat-page .form-select:focus{border-color:#7db5e7;box-shadow:0 0 0 .22rem rgba(57,137,206,.12)}
.edit-surat-page .form-text,.edit-surat-page .small{color:#8297b4;font-size:12px}.edit-surat-page .es-divider{border:0;border-top:1px solid #eaf0f7;margin:28px 0;opacity:1}.edit-surat-page .es-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:30px}.edit-surat-page .es-actions .btn{min-height:48px;border-radius:10px;padding:10px 18px;font-size:14px;font-weight:600}.edit-surat-page .es-primary{background:#3989ce;border-color:#3989ce;color:#fff}.edit-surat-page .es-primary:hover{background:#2877b9;border-color:#2877b9;color:#fff}.edit-surat-page .es-back{border:1px solid #d6e0eb;background:#fff;color:#6f829a}
@media(max-width:767.98px){.edit-surat-page{padding:20px 14px 28px}.edit-surat-page .es-title{font-size:24px}.edit-surat-page .edit-surat-card-header{padding:18px 20px}.edit-surat-page .edit-surat-card-body{padding:22px 20px}}
@media(max-width:575.98px){.edit-surat-page{padding:16px 10px 22px}.edit-surat-page .es-heading{margin:0 4px 20px}.edit-surat-page .es-title{font-size:22px}.edit-surat-page .es-subtitle{font-size:13px}.edit-surat-page .edit-surat-card{border-radius:15px}.edit-surat-page .edit-surat-card-body{padding:18px 15px}.edit-surat-page .form-control,.edit-surat-page .form-select{min-height:52px}.edit-surat-page .es-actions .btn{width:100%}}
</style>

<div class="container-fluid edit-surat-page">
    <div class="es-heading">
        <h1 class="es-title">Edit Surat Masuk</h1>
        <p class="es-subtitle">Perbarui informasi arsip surat masuk.</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <strong>Periksa kembali data berikut:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="edit-surat-card">
        <div class="edit-surat-card-header">
            <i class="bi bi-pencil-square"></i><h5>Formulir Edit Surat Masuk</h5>
        </div>
        <div class="edit-surat-card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="es-section"><span class="es-number">01</span><h2 class="es-section-title">Informasi Surat</h2></div>
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label">Nomor Surat <span class="text-danger">*</span></label>
                        <input type="text" name="nomor_dokumen" class="form-control" required
                               value="<?= htmlspecialchars($surat['nomor_dokumen'] ?? '', ENT_QUOTES); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nama Dokumen <span class="text-danger">*</span></label>
                        <input type="text" name="nama_dokumen" class="form-control" required
                               value="<?= htmlspecialchars($surat['nama_dokumen'] ?? '', ENT_QUOTES); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tanggal Surat <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_dokumen" class="form-control" required
                               value="<?= htmlspecialchars($surat['tanggal_dokumen'] ?? '', ENT_QUOTES); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tanggal Diterima</label>
                        <input type="date" name="tanggal_diterima" class="form-control"
                               value="<?= htmlspecialchars($surat['tanggal_diterima'] ?? '', ENT_QUOTES); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kategori Arsip <span class="text-danger">*</span></label>
                        <select name="kategori_id" class="form-select" required>
                            <option value="">Pilih kategori</option>
                            <?php foreach ($kategori_arsip as $kategori): ?>
                                <option value="<?= (int) $kategori['id']; ?>"
                                    <?= (int) ($surat['kategori_id'] ?? 0) === (int) $kategori['id'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($kategori['nama_kategori']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Asal Surat</label>
                        <input type="text" name="asal_tujuan" class="form-control"
                               value="<?= htmlspecialchars($surat['asal_tujuan'] ?? '', ENT_QUOTES); ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Perihal</label>
                        <input type="text" name="perihal" class="form-control"
                               value="<?= htmlspecialchars($surat['perihal'] ?? '', ENT_QUOTES); ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="4"><?= htmlspecialchars($surat['keterangan'] ?? ''); ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Ganti File PDF (Opsional)</label>
                        <?php if (!empty($surat['file_path'])): ?>
                            <div class="mb-2 small">
                                File saat ini:
                                <a href="<?= htmlspecialchars($surat['file_path']); ?>" target="_blank" rel="noopener noreferrer">
                                    <i class="bi bi-file-earmark-pdf text-danger me-1"></i>
                                    <?= htmlspecialchars($surat['nama_file'] ?: 'Lihat dokumen PDF'); ?>
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="form-text mb-2">Belum ada file PDF yang tersimpan.</div>
                        <?php endif; ?>
                        <input type="file" name="file_pdf" class="form-control" accept="application/pdf,.pdf">
                        <div class="form-text">Format PDF, maksimal 5 MB. Kosongkan jika tidak ingin mengganti file lama.</div>
                    </div>
                </div>

                <hr class="es-divider">
                <div class="es-actions">
                    <button type="submit" class="btn es-primary"><i class="bi bi-check2-circle me-2"></i>Simpan Perubahan</button>
                    <a href="index.php?page=surat-masuk" class="btn es-back"><i class="bi bi-arrow-left me-2"></i>Kembali</a>
                </div>
            </form>
        </div>
    </div>
</div>
