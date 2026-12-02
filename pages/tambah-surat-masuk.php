<?php
$error = '';

$stmtKategori = $pdo->query("
    SELECT id, nama_kategori
    FROM kategori_arsip
    ORDER BY nama_kategori ASC
");
$kategoriList = $stmtKategori->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomor_dokumen = trim($_POST['nomor_dokumen'] ?? '');
    $nama_dokumen = trim($_POST['nama_dokumen'] ?? '');
    $tanggal_dokumen = $_POST['tanggal_dokumen'] ?? '';
    $tanggal_diterima = $_POST['tanggal_diterima'] ?? '';
    $kategori_id = $_POST['kategori_id'] ?? '';
    $asal_tujuan = trim($_POST['asal_tujuan'] ?? '');
    $perihal = trim($_POST['perihal'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    if (
        $nomor_dokumen === '' ||
        $nama_dokumen === '' ||
        $tanggal_dokumen === '' ||
        $tanggal_diterima === '' ||
        $kategori_id === '' ||
        $asal_tujuan === '' ||
        $perihal === ''
    ) {
        $error = 'Mohon lengkapi seluruh data wajib.';
    } elseif (
        !isset($_FILES['dokumen']) ||
        $_FILES['dokumen']['error'] !== UPLOAD_ERR_OK
    ) {
        $error = 'Silakan pilih dokumen PDF yang akan diunggah.';
    } elseif ($_FILES['dokumen']['size'] > 5 * 1024 * 1024) {
        $error = 'Ukuran dokumen maksimal 5 MB.';
    } else {
        $file = $_FILES['dokumen'];

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if ($mime !== 'application/pdf') {
            $error = 'File harus berformat PDF.';
        } else {
            $folderUpload = __DIR__ . '/../uploads/surat-masuk/';

            if (!is_dir($folderUpload)) {
                mkdir($folderUpload, 0755, true);
            }

            $namaFile = bin2hex(random_bytes(16)) . '.pdf';
            $tujuanFile = $folderUpload . $namaFile;

            $kode_arsip = 'SM-' . date('Ymd') . '-' .
                strtoupper(bin2hex(random_bytes(3)));

            $created_by = $_SESSION['user']['id'];

            try {
                $cekKategori = $pdo->prepare("
                    SELECT id FROM kategori_arsip WHERE id = :id
                ");
                $cekKategori->execute(['id' => $kategori_id]);

                if (!$cekKategori->fetch()) {
                    throw new Exception('Kategori arsip tidak valid.');
                }

                if (!move_uploaded_file($file['tmp_name'], $tujuanFile)) {
                    throw new Exception('Gagal menyimpan file PDF.');
                }

                $filePath = 'uploads/surat-masuk/' . $namaFile;

                $stmt = $pdo->prepare("
                    INSERT INTO arsip (
                        kode_arsip,
                        jenis_arsip,
                        kategori_id,
                        nomor_dokumen,
                        nama_dokumen,
                        tanggal_dokumen,
                        tanggal_diterima,
                        asal_tujuan,
                        perihal,
                        keterangan,
                        nama_file,
                        file_path,
                        created_by
                    ) VALUES (
                        :kode_arsip,
                        'surat_masuk',
                        :kategori_id,
                        :nomor_dokumen,
                        :nama_dokumen,
                        :tanggal_dokumen,
                        :tanggal_diterima,
                        :asal_tujuan,
                        :perihal,
                        :keterangan,
                        :nama_file,
                        :file_path,
                        :created_by
                    )
                ");

                $stmt->execute([
                    'kode_arsip' => $kode_arsip,
                    'kategori_id' => $kategori_id,
                    'nomor_dokumen' => $nomor_dokumen,
                    'nama_dokumen' => $nama_dokumen,
                    'tanggal_dokumen' => $tanggal_dokumen,
                    'tanggal_diterima' => $tanggal_diterima,
                    'asal_tujuan' => $asal_tujuan,
                    'perihal' => $perihal,
                    'keterangan' => $keterangan,
                    'nama_file' => $namaFile,
                    'file_path' => $filePath,
                    'created_by' => $created_by
                ]);

                header('Location: index.php?page=surat-masuk&status=berhasil');
                exit;

            } catch (Throwable $e) {
                if (file_exists($tujuanFile)) {
                    unlink($tujuanFile);
                }

                error_log($e->getMessage());
                $error = 'Surat masuk gagal disimpan. Periksa kembali data dan database.';
            }
        }
    }
}
?>


<style>

.tambah-surat-page {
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

.tambah-surat-page .page-heading {
    margin: 0 auto 20px;
    max-width: 1180px;
}

.tambah-surat-page .page-heading h4 {
    margin: 0 0 6px;
    color: #29415f;
    font-size: 25px;
    font-weight: 700;
}

.tambah-surat-page .page-heading p {
    margin: 0;
    color: #8292a8;
    font-size: 13px;
}

.tambah-surat-page .surat-panel {
    width: 100%;
    max-width: 1180px;
    margin: 0 auto 22px;
    overflow: hidden;
    background: #fff;
    border: 1px solid #e5edf6;
    border-radius: 15px;
    box-shadow: 0 8px 28px rgba(35, 73, 115, .07);
}

.tambah-surat-page .surat-panel-header {
    padding: 18px 24px;
    background: linear-gradient(110deg, #fff 0%, #f7fbff 100%);
    border-bottom: 1px solid #eaf0f7;
}

.tambah-surat-page .surat-panel-header h6 {
    margin: 0;
    color: #29415f;
    font-size: 15px;
    font-weight: 700;
}

.tambah-surat-page .surat-panel-body {
    padding: 25px 26px 24px;
}

.tambah-surat-page .form-section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 18px;
    color: #29415f;
    font-size: 15px;
    font-weight: 700;
}

.tambah-surat-page .form-section-title .section-number {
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

.tambah-surat-page .form-section {
    padding: 2px 0 23px;
    margin-bottom: 22px;
    border-bottom: 1px solid #edf1f6;
}

.tambah-surat-page .form-section:last-of-type {
    padding-bottom: 0;
    margin-bottom: 20px;
    border-bottom: 0;
}

.tambah-surat-page .form-label {
    display: block;
    margin-bottom: 8px;
    color: #52657e;
    font-size: 12px;
    font-weight: 600;
}

.tambah-surat-page .form-control,
.tambah-surat-page .form-select {
    width: 100%;
    min-height: 45px;
    border: 1px solid #dfe8f2;
    border-radius: 9px;
    background-color: #fff;
    color: #29415f;
    font-size: 13px;
    box-shadow: none;
}

.tambah-surat-page textarea.form-control {
    min-height: 105px;
    padding-top: 11px;
    resize: vertical;
}

.tambah-surat-page .form-control:focus,
.tambah-surat-page .form-select:focus {
    border-color: #70a9dc;
    box-shadow: 0 0 0 3px rgba(57, 137, 206, .11);
}

.tambah-surat-page .form-control::placeholder {
    color: #a0aec0;
}

.tambah-surat-page .upload-box {
    padding: 18px;
    border: 1px dashed #a9c9e8;
    border-radius: 12px;
    background: #f7fbff;
}

.tambah-surat-page .upload-box .upload-icon {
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

.tambah-surat-page .upload-box .form-control {
    background: #fff;
}

.tambah-surat-page .upload-help {
    display: block;
    margin-top: 8px;
    color: #8292a8;
    font-size: 11px;
}

.tambah-surat-page .alert {
    max-width: 1180px;
    margin: 0 auto 16px;
    border-radius: 10px;
    font-size: 13px;
}

.tambah-surat-page .form-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    padding-top: 18px;
    border-top: 1px solid #edf1f6;
}

.tambah-surat-page .form-actions .btn {
    min-height: 42px;
    padding: 9px 18px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
}

@media (max-width: 768px) {
    .tambah-surat-page {
        padding: 18px 14px 24px;
    }

    .tambah-surat-page .page-heading h4 {
        font-size: 20px;
    }

    .tambah-surat-page .surat-panel {
        border-radius: 12px;
    }

    .tambah-surat-page .surat-panel-header {
        padding: 15px 16px;
    }

    .tambah-surat-page .surat-panel-body {
        padding: 18px 16px;
    }

    .tambah-surat-page .form-section {
        padding-bottom: 18px;
        margin-bottom: 18px;
    }

    .tambah-surat-page .form-section-title {
        font-size: 14px;
        margin-bottom: 15px;
    }

    .tambah-surat-page .form-actions {
        flex-direction: column-reverse;
        align-items: stretch;
    }

    .tambah-surat-page .form-actions .btn {
        width: 100%;
    }
}

@media (max-width: 380px) {
    .tambah-surat-page {
        padding-right: 10px;
        padding-left: 10px;
    }

    .tambah-surat-page .surat-panel-body {
        padding: 15px 12px;
    }
}



.tambah-surat-page {
    position: relative;
    isolation: isolate;
    overflow: hidden;

    background:
        radial-gradient(
            ellipse at 95% 5%,
            rgba(96, 165, 250, .22),
            transparent 35%
        ),
        radial-gradient(
            ellipse at 3% 95%,
            rgba(147, 197, 253, .18),
            transparent 32%
        ),
        linear-gradient(
            145deg,
            #f7faff,
            #edf5ff 55%,
            #f8fbff
        );
}

.tambah-surat-page::before {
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

.tambah-surat-page::after {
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

.tambah-surat-page > * {
    position: relative;
    z-index: 1;
}

</style>

<div class="container-fluid tambah-surat-page">

    <div class="page-heading">
        <h4>Tambah Surat Masuk</h4>
        <p>Masukkan informasi surat dan unggah dokumen arsip.</p>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle me-2"></i>
            <?= htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="surat-panel">
        <div class="surat-panel-header">
            <h6><i class="bi bi-envelope-plus text-primary me-2"></i>Formulir Surat Masuk</h6>
        </div>

        <div class="surat-panel-body">
            <form method="POST" enctype="multipart/form-data">

                <div class="form-section">
                    <h6 class="form-section-title"><span class="section-number">01</span> Informasi Surat</h6>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Nomor Surat *</label>
                        <input type="text" name="nomor_dokumen"
                            class="form-control" required
                            value="<?= htmlspecialchars($_POST['nomor_dokumen'] ?? ''); ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Nama Dokumen *</label>
                        <input type="text" name="nama_dokumen"
                            class="form-control" required
                            value="<?= htmlspecialchars($_POST['nama_dokumen'] ?? ''); ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Tanggal Surat *</label>
                        <input type="date" name="tanggal_dokumen"
                            class="form-control" required
                            value="<?= htmlspecialchars($_POST['tanggal_dokumen'] ?? ''); ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Tanggal Diterima *</label>
                        <input type="date" name="tanggal_diterima"
                            class="form-control" required
                            value="<?= htmlspecialchars($_POST['tanggal_diterima'] ?? ''); ?>">
                    </div>

                </div>
                </div>

                <div class="form-section">
                <h6 class="form-section-title"><span class="section-number">02</span> Klasifikasi Surat</h6>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Kategori Arsip *</label>
                        <select name="kategori_id" class="form-select form-control" required>
                            <option value="">Pilih kategori</option>
                            <?php foreach ($kategoriList as $kategori): ?>
                                <option value="<?= $kategori['id']; ?>"
                                    <?= (($_POST['kategori_id'] ?? '') == $kategori['id']) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($kategori['nama_kategori']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Asal Surat *</label>
                        <input type="text" name="asal_tujuan"
                            class="form-control" required
                            value="<?= htmlspecialchars($_POST['asal_tujuan'] ?? ''); ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Perihal *</label>
                        <input type="text" name="perihal"
                            class="form-control" required
                            value="<?= htmlspecialchars($_POST['perihal'] ?? ''); ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control"
                            rows="3"><?= htmlspecialchars($_POST['keterangan'] ?? ''); ?></textarea>
                    </div>

                </div>
                </div>

                <div class="form-section">
                <h6 class="form-section-title"><span class="section-number">03</span> Dokumen Pendukung</h6>

                <div class="upload-box">
                    <div class="upload-icon">
                        <i class="bi bi-cloud-arrow-up"></i>
                    </div>
                    <label class="form-label">Upload Dokumen PDF *</label>
                    <input type="file" name="dokumen"
                        class="form-control" accept=".pdf,application/pdf"
                        required>
                    <small class="upload-help">Format PDF saja, dengan ukuran maksimal 5 MB.</small>
                </div>
                </div>

                <div class="form-actions">
                    <a href="index.php?page=surat-masuk"
                        class="btn btn-outline-secondary">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Simpan Surat
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
