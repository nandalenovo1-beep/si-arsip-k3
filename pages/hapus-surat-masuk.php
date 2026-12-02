<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

$tokenSesi = $_SESSION['csrf_token'] ?? '';
$tokenForm = $_POST['csrf_token'] ?? '';
if (!$tokenSesi || !$tokenForm || !hash_equals($tokenSesi, $tokenForm)) {
    http_response_code(403);
    exit('Permintaan tidak valid. Silakan muat ulang halaman dan coba kembali.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    $_SESSION['flash_message'] = 'ID arsip tidak valid.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: index.php?page=surat-masuk');
    exit;
}

try {
    $stmt = $pdo->prepare("\n        SELECT id, file_path\n        FROM arsip\n        WHERE id = :id AND jenis_arsip = 'surat_masuk'\n        LIMIT 1\n    ");
    $stmt->execute(['id' => $id]);
    $arsip = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$arsip) {
        $_SESSION['flash_message'] = 'Arsip surat masuk tidak ditemukan.';
        $_SESSION['flash_type'] = 'warning';
        header('Location: index.php?page=surat-masuk');
        exit;
    }

    $pdo->beginTransaction();
    $hapus = $pdo->prepare("DELETE FROM arsip WHERE id = :id AND jenis_arsip = 'surat_masuk'");
    $hapus->execute(['id' => $id]);
    $berhasilHapus = $hapus->rowCount() === 1;
    $pdo->commit();

    if (!$berhasilHapus) {
        $_SESSION['flash_message'] = 'Arsip tidak berhasil dihapus.';
        $_SESSION['flash_type'] = 'warning';
        header('Location: index.php?page=surat-masuk');
        exit;
    }

    $relativePath = str_replace('\\', '/', trim($arsip['file_path'] ?? ''));
    $prefix = 'uploads/surat-masuk/';
    if ($relativePath !== '' && strpos($relativePath, $prefix) === 0) {
        $uploadRoot = realpath(__DIR__ . '/../uploads/surat-masuk');
        $candidate = realpath(__DIR__ . '/../' . $relativePath);

        if ($uploadRoot && $candidate && is_file($candidate)) {
            $rootPrefix = rtrim($uploadRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            if (strpos($candidate, $rootPrefix) === 0) {
                @unlink($candidate);
            }
        }
    }

    $_SESSION['flash_message'] = 'Arsip surat masuk berhasil dihapus.';
    $_SESSION['flash_type'] = 'success';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Hapus surat masuk gagal: ' . $e->getMessage());
    $_SESSION['flash_message'] = 'Arsip gagal dihapus karena terjadi kesalahan. Silakan coba kembali.';
    $_SESSION['flash_type'] = 'danger';
}

header('Location: index.php?page=surat-masuk');
exit;
