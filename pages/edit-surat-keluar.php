<?php
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    echo '<div class="container-fluid py-4"><div class="alert alert-warning">ID arsip tidak valid.</div><a href="index.php?page=surat-keluar" class="btn btn-secondary">Kembali</a></div>';
    return;
}

$stmt = $pdo->prepare("
    SELECT *
    FROM arsip
    WHERE id = :id AND jenis_arsip = 'surat_keluar'
    LIMIT 1
");
$stmt->execute(['id' => $id]);
$surat = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$surat) {
    echo '<div class="container-fluid py-4"><div class="alert alert-warning">Data surat keluar tidak ditemukan.</div><a href="index.php?page=surat-keluar" class="btn btn-secondary">Kembali</a></div>';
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
                $uploadDir = __DIR__ . '/../uploads/surat-keluar/';

                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                    $errors[] = 'Folder penyimpanan file tidak dapat dibuat.';
                } else {
                    $nama_file_baru = 'surat-keluar-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.pdf';
                    $tujuanFile = $uploadDir . $nama_file_baru;

                    if (move_uploaded_file($file['tmp_name'], $tujuanFile)) {
                        $file_path_baru = 'uploads/surat-keluar/' . $nama_file_baru;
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
                WHERE id = :id AND jenis_arsip = 'surat_keluar'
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
                if (strpos($oldRelative, 'uploads/surat-keluar/') === 0) {
                    $oldFile = realpath(__DIR__ . '/../' . $oldRelative);
                    $uploadRoot = realpath(__DIR__ . '/../uploads/surat-keluar');
                    if ($oldFile && $uploadRoot && strpos($oldFile, $uploadRoot . DIRECTORY_SEPARATOR) === 0 && is_file($oldFile)) {
                        @unlink($oldFile);
                    }
                }
            }

            header('Location: index.php?page=surat-keluar&status=updated');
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
.edit-surat-keluar-page{padding:28px;color:#29415f;background:radial-gradient(ellipse at 94% 8%,rgba(96,165,250,.2),transparent 34%),radial-gradient(ellipse at 5% 95%,rgba(147,197,253,.18),transparent 32%),linear-gradient(145deg,#f7faff,#edf5ff 52%,#f8fbff);min-width:0;font-family:'Poppins',sans-serif}
.edit-surat-keluar-page .esk-heading{margin:0 8px 26px}
.edit-surat-keluar-page .esk-title{font-size:29px;line-height:1.3;font-weight:700;margin:0 0 7px;color:#29415f}
.edit-surat-keluar-page .esk-subtitle{color:#8297b4;font-size:15px;margin:0}
.edit-surat-keluar-page .esk-card{background:#fff;border:1px solid #e2ebf6;border-radius:20px;box-shadow:0 8px 28px rgba(35,73,115,.07);overflow:hidden}
.edit-surat-keluar-page .esk-card-head{display:flex;align-items:center;gap:12px;padding:21px 30px;background:linear-gradient(180deg,#fff,#f8fbff);border-bottom:1px solid #eaf0f7;font-size:18px;font-weight:700;color:#29415f}
.edit-surat-keluar-page .esk-card-head i{color:#1677ff;font-size:20px}
.edit-surat-keluar-page .esk-card-body{padding:32px 34px}
.edit-surat-keluar-page .esk-section{display:flex;align-items:center;gap:13px;margin-bottom:25px}
.edit-surat-keluar-page .esk-number{display:inline-flex;align-items:center;justify-content:center;min-width:40px;height:40px;border-radius:13px;background:#eaf3ff;color:#3989ce;font-size:14px;font-weight:700}
.edit-surat-keluar-page .esk-section-title{font-size:18px;font-weight:700;color:#29415f;margin:0}
.edit-surat-keluar-page .esk-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px 20px}
.edit-surat-keluar-page .esk-field{min-width:0}
.edit-surat-keluar-page .esk-field.full{grid-column:1/-1}
.edit-surat-keluar-page .form-label{display:block;color:#536b87;font-size:14px;font-weight:600;margin-bottom:10px}
.edit-surat-keluar-page .form-control,.edit-surat-keluar-page .form-select{width:100%;min-height:58px;border:1px solid #dce7f3;border-radius:12px;padding:14px 16px;color:#435b78;font-size:15px;background:#fff;box-shadow:none}
.edit-surat-keluar-page textarea.form-control{min-height:120px;resize:vertical}
.edit-surat-keluar-page .form-control:focus,.edit-surat-keluar-page .form-select:focus{border-color:#7db5e7;box-shadow:0 0 0 .22rem rgba(57,137,206,.12)}
.edit-surat-keluar-page .form-text,.edit-surat-keluar-page .small{color:#8297b4;font-size:13px}
.edit-surat-keluar-page .esk-divider{border:0;border-top:1px solid #eaf0f7;margin:28px 0;opacity:1}
.edit-surat-keluar-page .esk-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:30px}
.edit-surat-keluar-page .esk-primary{min-height:48px;border-radius:10px;background:#3989ce;border-color:#3989ce;color:#fff;padding:10px 18px;font-weight:600}
.edit-surat-keluar-page .esk-primary:hover{background:#2877b9;border-color:#2877b9;color:#fff}
.edit-surat-keluar-page .esk-back{min-height:48px;border-radius:10px;border:1px solid #d6e0eb;background:#fff;color:#6f829a;padding:10px 18px;font-weight:600}
.edit-surat-keluar-page .alert{border-radius:12px}
@media(max-width:767.98px){.edit-surat-keluar-page{padding:20px 14px 28px}.edit-surat-keluar-page .esk-title{font-size:24px}.edit-surat-keluar-page .esk-card-head{padding:18px 20px}.edit-surat-keluar-page .esk-card-body{padding:22px 20px}.edit-surat-keluar-page .esk-grid{grid-template-columns:1fr;gap:18px}.edit-surat-keluar-page .esk-field.full{grid-column:auto}}
@media(max-width:575.98px){.edit-surat-keluar-page{padding:16px 10px 22px}.edit-surat-keluar-page .esk-heading{margin:0 4px 20px}.edit-surat-keluar-page .esk-title{font-size:22px}.edit-surat-keluar-page .esk-subtitle{font-size:13px}.edit-surat-keluar-page .esk-card{border-radius:15px}.edit-surat-keluar-page .esk-card-body{padding:18px 15px}.edit-surat-keluar-page .form-control,.edit-surat-keluar-page .form-select{min-height:52px}.edit-surat-keluar-page .esk-actions .btn{width:100%}}
</style>

<div class="edit-surat-keluar-page">
    <div class="esk-heading">
        <h1 class="esk-title">Edit Surat Keluar</h1>
        <p class="esk-subtitle">Perbarui informasi arsip surat keluar.</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger mb-4">
            <strong><i class="bi bi-exclamation-circle me-2"></i>Periksa kembali data berikut:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <section class="esk-card">
        <div class="esk-card-head"><i class="bi bi-pencil-square"></i> Formulir Edit Surat Keluar</div>
        <div class="esk-card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="esk-section">
                    <span class="esk-number">01</span>
                    <h2 class="esk-section-title">Informasi Surat</h2>
                </div>

                <div class="esk-grid">
                    <div class="esk-field">
                        <label class="form-label" for="nomor_dokumen">Nomor Surat <span class="text-danger">*</span></label>
                        <input type="text" id="nomor_dokumen" name="nomor_dokumen" class="form-control" required
                               value="<?= htmlspecialchars($surat['nomor_dokumen'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="esk-field">
                        <label class="form-label" for="nama_dokumen">Nama Dokumen <span class="text-danger">*</span></label>
                        <input type="text" id="nama_dokumen" name="nama_dokumen" class="form-control" required
                               value="<?= htmlspecialchars($surat['nama_dokumen'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="esk-field">
                        <label class="form-label" for="tanggal_dokumen">Tanggal Surat <span class="text-danger">*</span></label>
                        <input type="date" id="tanggal_dokumen" name="tanggal_dokumen" class="form-control" required
                               value="<?= htmlspecialchars($surat['tanggal_dokumen'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="esk-field">
                        <label class="form-label" for="tanggal_diterima">Tanggal Dikirim</label>
                        <input type="date" id="tanggal_diterima" name="tanggal_diterima" class="form-control"
                               value="<?= htmlspecialchars($surat['tanggal_diterima'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="esk-field">
                        <label class="form-label" for="kategori_id">Kategori Arsip <span class="text-danger">*</span></label>
                        <select id="kategori_id" name="kategori_id" class="form-select" required>
                            <option value="">Pilih kategori</option>
                            <?php foreach ($kategori_arsip as $kategori): ?>
                                <option value="<?= (int) $kategori['id']; ?>"
                                    <?= (int) ($surat['kategori_id'] ?? 0) === (int) $kategori['id'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($kategori['nama_kategori'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="esk-field">
                        <label class="form-label" for="asal_tujuan">Tujuan Surat</label>
                        <input type="text" id="asal_tujuan" name="asal_tujuan" class="form-control"
                               value="<?= htmlspecialchars($surat['asal_tujuan'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="esk-field full">
                        <label class="form-label" for="perihal">Perihal</label>
                        <input type="text" id="perihal" name="perihal" class="form-control"
                               value="<?= htmlspecialchars($surat['perihal'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="esk-field full">
                        <label class="form-label" for="keterangan">Keterangan</label>
                        <textarea id="keterangan" name="keterangan" class="form-control" rows="4"><?= htmlspecialchars($surat['keterangan'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                    <div class="esk-field full">
                        <label class="form-label" for="file_pdf">Ganti File PDF (Opsional)</label>
                        <?php if (!empty($surat['file_path'])): ?>
                            <div class="mb-3 p-3 rounded-3" style="background:#f4f8fd;border:1px solid #e2ebf6;">
                                <div class="small mb-1">File PDF saat ini</div>
                                <a href="<?= htmlspecialchars($surat['file_path'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none fw-semibold">
                                    <i class="bi bi-file-earmark-pdf text-danger me-1"></i>
                                    <?= htmlspecialchars($surat['nama_file'] ?: 'Lihat dokumen PDF', ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="form-text mb-2">Belum ada file PDF yang tersimpan.</div>
                        <?php endif; ?>
                        <input type="file" id="file_pdf" name="file_pdf" class="form-control" accept="application/pdf,.pdf">
                        <div class="form-text mt-2">Format PDF, maksimal 5 MB. Kosongkan jika tidak ingin mengganti file lama.</div>
                    </div>
                </div>

                <hr class="esk-divider">
                <div class="esk-actions">
                    <button type="submit" class="btn esk-primary"><i class="bi bi-check2-circle me-2"></i>Simpan Perubahan</button>
                    <a href="index.php?page=surat-keluar" class="btn esk-back"><i class="bi bi-arrow-left me-2"></i>Kembali</a>
                </div>
            </form>
        </div>
    </section>
</div>
