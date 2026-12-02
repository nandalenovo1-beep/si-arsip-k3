<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

$nama_kegiatan = trim($_POST['nama_kegiatan'] ?? '');
$tanggal_kegiatan = $_POST['tanggal_kegiatan'] ?? date('Y-m-d');
$lokasi_kegiatan = trim($_POST['lokasi_kegiatan'] ?? '');
$penanggung_jawab = trim($_POST['penanggung_jawab'] ?? '');
$perihal = trim($_POST['perihal'] ?? '');
$keterangan = trim($_POST['keterangan'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } elseif (
        $nama_kegiatan === '' ||
        $tanggal_kegiatan === '' ||
        $lokasi_kegiatan === '' ||
        $penanggung_jawab === '' ||
        $perihal === ''
    ) {
        $error = 'Mohon lengkapi seluruh data wajib.';
    } else {
        $tanggalValid = DateTime::createFromFormat('Y-m-d', $tanggal_kegiatan);
        if (!$tanggalValid || $tanggalValid->format('Y-m-d') !== $tanggal_kegiatan) {
            $error = 'Format tanggal kegiatan tidak valid.';
        }
    }

    $file = $_FILES['dokumen_pdf'] ?? null;
    $hasFile = $file && $file['error'] !== UPLOAD_ERR_NO_FILE;

    if ($error === '' && $hasFile) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Dokumen gagal diunggah. Silakan coba kembali.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = 'Ukuran dokumen maksimal 5 MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            if ($finfo->file($file['tmp_name']) !== 'application/pdf') {
                $error = 'File harus berformat PDF.';
            }
        }
    }

    $folderUpload = __DIR__ . '/../uploads/laporan-kegiatan/';

    if ($error === '' && !is_dir($folderUpload) && !mkdir($folderUpload, 0755, true)) {
        $error = 'Folder penyimpanan dokumen tidak dapat dibuat.';
    }

    if ($error === '') {
        $namaFile = null;
        $filePath = null;
        $tujuanFile = null;

        try {
            if ($hasFile) {
                $namaFile = bin2hex(random_bytes(16)) . '.pdf';
                $tujuanFile = $folderUpload . $namaFile;

                if (!move_uploaded_file($file['tmp_name'], $tujuanFile)) {
                    throw new Exception('Gagal menyimpan file PDF.');
                }

                $filePath = 'uploads/laporan-kegiatan/' . $namaFile;
            }

            $created_by = $_SESSION['user']['id'] ?? null;
            if (!$created_by) {
                throw new Exception('Sesi pengguna tidak ditemukan. Silakan login kembali.');
            }

            $kode_arsip = 'LPK-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $stmt = $pdo->prepare("
                INSERT INTO arsip (
                    kode_arsip,
                    jenis_arsip,
                    nama_dokumen,
                    tanggal_dokumen,
                    lokasi_kegiatan,
                    penanggung_jawab,
                    perihal,
                    keterangan,
                    nama_file,
                    file_path,
                    created_by
                ) VALUES (
                    :kode_arsip,
                    'laporan_kegiatan',
                    :nama_dokumen,
                    :tanggal_dokumen,
                    :lokasi_kegiatan,
                    :penanggung_jawab,
                    :perihal,
                    :keterangan,
                    :nama_file,
                    :file_path,
                    :created_by
                )
            ");

            $stmt->execute([
                'kode_arsip' => $kode_arsip,
                'nama_dokumen' => $nama_kegiatan,
                'tanggal_dokumen' => $tanggal_kegiatan,
                'lokasi_kegiatan' => $lokasi_kegiatan,
                'penanggung_jawab' => $penanggung_jawab,
                'perihal' => $perihal,
                'keterangan' => $keterangan,
                'nama_file' => $namaFile,
                'file_path' => $filePath,
                'created_by' => $created_by
            ]);

            $_SESSION['flash_message'] = 'Laporan kegiatan berhasil ditambahkan.';
            $_SESSION['flash_type'] = 'success';
            header('Location: index.php?page=laporan-kegiatan');
            exit;

        } catch (Throwable $e) {
            if (!empty($tujuanFile) && is_file($tujuanFile)) {
                unlink($tujuanFile);
            }

            error_log($e->getMessage());
            $error = 'Laporan kegiatan gagal disimpan. Periksa kembali data dan database.';
        }
    }
}
?>

<style>

.tambah-laporan-page {
    position: relative;
    isolation: isolate;
    min-width: 0;
    padding: 24px 28px 30px;
    color: #29415f;
    background:
        radial-gradient(circle at 96% 3%, rgba(96, 165, 250, .16), transparent 300px),
        radial-gradient(circle at 2% 95%, rgba(147, 197, 253, .13), transparent 280px),
        linear-gradient(145deg, #f7faff 0%, #edf5ff 55%, #f8fbff 100%);
}

/* Judul halaman */
.tambah-laporan-page .page-heading {
    margin: 0 auto 20px;
    max-width: 1180px;
}

.tambah-laporan-page .page-heading h4 {
    margin: 0 0 6px;
    color: #29415f;
    font-size: 25px;
    font-weight: 700;
}

.tambah-laporan-page .page-heading p {
    margin: 0;
    color: #8292a8;
    font-size: 13px;
}

.tambah-laporan-page .laporan-panel {
    width: 100%;
    max-width: 1180px;
    margin: 0 auto 22px;
    overflow: hidden;
    background: #fff;
    border: 1px solid #e5edf6;
    border-radius: 15px;
    box-shadow: 0 8px 28px rgba(35, 73, 115, .07);
}

.tambah-laporan-page .laporan-panel-header {
    padding: 18px 24px;
    background: linear-gradient(110deg, #fff 0%, #f7fbff 100%);
    border-bottom: 1px solid #eaf0f7;
}

.tambah-laporan-page .laporan-panel-header h6 {
    margin: 0;
    color: #29415f;
    font-size: 15px;
    font-weight: 700;
}

.tambah-laporan-page .laporan-panel-body {
    padding: 25px 26px 24px;
}

.tambah-laporan-page .form-section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 18px;
    color: #29415f;
    font-size: 15px;
    font-weight: 700;
}

.tambah-laporan-page .form-section-title .section-number {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    flex: 0 0 30px;
    border-radius: 9px;
    background: #eaf3ff;
    color: #3989ce;
    font-size: 12px;
    font-weight: 700;
}

.tambah-laporan-page .form-section {
    padding: 2px 0 23px;
    margin-bottom: 22px;
    border-bottom: 1px solid #edf1f6;
}

.tambah-laporan-page .form-section:last-of-type {
    padding-bottom: 0;
    margin-bottom: 20px;
    border-bottom: 0;
}

/* Label dan input */
.tambah-laporan-page .form-label {
    display: block;
    margin-bottom: 8px;
    color: #52657e;
    font-size: 12px;
    font-weight: 600;
}

.tambah-laporan-page .form-control {
    width: 100%;
    min-height: 45px;
    border: 1px solid #dfe8f2;
    border-radius: 9px;
    background-color: #fff;
    color: #29415f;
    font-size: 13px;
    box-shadow: none;
}

.tambah-laporan-page textarea.form-control {
    min-height: 105px;
    padding-top: 11px;
    resize: vertical;
}

.tambah-laporan-page .form-control:focus {
    border-color: #70a9dc;
    box-shadow: 0 0 0 3px rgba(57, 137, 206, .11);
}

.tambah-laporan-page .form-control::placeholder {
    color: #a0aec0;
}

.tambah-laporan-page .upload-box {
    padding: 18px;
    border: 1px dashed #a9c9e8;
    border-radius: 12px;
    background: #f7fbff;
}

.tambah-laporan-page .upload-box .upload-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    margin-bottom: 10px;
    border-radius: 11px;
    background: #e5f1ff;
    color: #3989ce;
    font-size: 20px;
}

.tambah-laporan-page .upload-box .form-control {
    background: #fff;
}

.tambah-laporan-page .upload-help {
    display: block;
    margin-top: 8px;
    color: #8292a8;
    font-size: 11px;
}

.tambah-laporan-page .alert {
    max-width: 1180px;
    margin: 0 auto 16px;
    border-radius: 10px;
    font-size: 13px;
}

.tambah-laporan-page .form-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    padding-top: 18px;
    border-top: 1px solid #edf1f6;
}

.tambah-laporan-page .form-actions .btn {
    min-height: 42px;
    padding: 9px 18px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
}

@media (max-width: 768px) {
    .tambah-laporan-page {
        padding: 18px 14px 24px;
    }

    .tambah-laporan-page .page-heading h4 {
        font-size: 20px;
    }

    .tambah-laporan-page .laporan-panel {
        border-radius: 12px;
    }

    .tambah-laporan-page .laporan-panel-header {
        padding: 15px 16px;
    }

    .tambah-laporan-page .laporan-panel-body {
        padding: 18px 16px;
    }

    .tambah-laporan-page .form-section {
        padding-bottom: 18px;
        margin-bottom: 18px;
    }

    .tambah-laporan-page .form-section-title {
        font-size: 14px;
        margin-bottom: 15px;
    }

    .tambah-laporan-page .form-actions {
        flex-direction: column-reverse;
        align-items: stretch;
    }

    .tambah-laporan-page .form-actions .btn {
        width: 100%;
    }
}

@media (max-width: 380px) {
    .tambah-laporan-page {
        padding-right: 10px;
        padding-left: 10px;
    }

    .tambah-laporan-page .laporan-panel-body {
        padding: 15px 12px;
    }
}

.tambah-laporan-page {
    overflow: hidden;
}

.tambah-laporan-page::before {
    content: "";
    position: absolute;
    width: 520px;
    height: 520px;
    top: -300px;
    right: -170px;
    z-index: 0;
    pointer-events: none;
    border: 2px solid rgba(59, 130, 246, .15);
    border-radius: 50%;
    box-shadow:
        0 0 0 35px rgba(59, 130, 246, .07),
        0 0 0 85px rgba(59, 130, 246, .05),
        0 0 0 145px rgba(59, 130, 246, .035);
}

.tambah-laporan-page::after {
    content: "";
    position: absolute;
    width: 350px;
    height: 350px;
    bottom: -230px;
    left: -150px;
    z-index: 0;
    pointer-events: none;
    border: 2px solid rgba(59, 130, 246, .10);
    border-radius: 50%;
    box-shadow:
        0 0 0 30px rgba(59, 130, 246, .05),
        0 0 0 65px rgba(59, 130, 246, .035);
}

.tambah-laporan-page > * {
    position: relative;
    z-index: 1;
}
</style>

<div class="container-fluid tambah-laporan-page">

    <div class="page-heading">
        <h4>Tambah Laporan Kegiatan</h4>
        <p>Masukkan informasi kegiatan dan unggah dokumen pendukung.</p>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle me-2"></i>
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div class="laporan-panel">
        <div class="laporan-panel-header">
            <h6><i class="bi bi-file-earmark-plus text-primary me-2"></i>Formulir Laporan Kegiatan</h6>
        </div>

        <div class="laporan-panel-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <div class="form-section">
                    <h6 class="form-section-title">
                        <span class="section-number">01</span> Informasi Kegiatan
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Kegiatan *</label>
                            <input type="text" name="nama_kegiatan" class="form-control" required maxlength="255"
                                placeholder="Masukkan nama kegiatan"
                                value="<?= htmlspecialchars($nama_kegiatan, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tanggal Kegiatan *</label>
                            <input type="date" name="tanggal_kegiatan" class="form-control" required
                                value="<?= htmlspecialchars($tanggal_kegiatan, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h6 class="form-section-title">
                        <span class="section-number">02</span> Detail Kegiatan
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Lokasi Kegiatan *</label>
                            <input type="text" name="lokasi_kegiatan" class="form-control" required maxlength="255"
                                placeholder="Masukkan lokasi kegiatan"
                                value="<?= htmlspecialchars($lokasi_kegiatan, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Penanggung Jawab *</label>
                            <input type="text" name="penanggung_jawab" class="form-control" required maxlength="255"
                                placeholder="Masukkan nama penanggung jawab"
                                value="<?= htmlspecialchars($penanggung_jawab, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label">Perihal / Hasil Kegiatan *</label>
                            <input type="text" name="perihal" class="form-control" required maxlength="255"
                                placeholder="Tuliskan ringkasan atau hasil kegiatan"
                                value="<?= htmlspecialchars($perihal, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="3"
                                placeholder="Tambahkan keterangan kegiatan (opsional)"><?= htmlspecialchars($keterangan, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h6 class="form-section-title">
                        <span class="section-number">03</span> Dokumen Pendukung
                    </h6>

                    <div class="upload-box">
                        <div class="upload-icon">
                            <i class="bi bi-cloud-arrow-up"></i>
                        </div>
                        <label class="form-label">Upload Dokumen PDF</label>
                        <input type="file" name="dokumen_pdf" class="form-control" accept=".pdf,application/pdf">
                        <small class="upload-help">Format PDF saja, dengan ukuran maksimal 5 MB. Dokumen boleh dikosongkan jika belum tersedia.</small>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="index.php?page=laporan-kegiatan" class="btn btn-outline-secondary">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Simpan Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
