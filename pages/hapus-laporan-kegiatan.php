<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?page=laporan-kegiatan');
    exit;
}

if (empty($_SESSION['csrf_token']) ||
    !isset($_POST['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['flash_message'] = 'Permintaan tidak valid atau sesi telah berakhir. Silakan coba lagi.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: index.php?page=laporan-kegiatan');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    $_SESSION['flash_message'] = 'ID laporan tidak valid.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: index.php?page=laporan-kegiatan');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, jenis_arsip, file_path FROM arsip WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $id]);
    $arsip = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$arsip || ($arsip['jenis_arsip'] ?? '') !== 'laporan_kegiatan') {
        $_SESSION['flash_message'] = 'Laporan kegiatan tidak ditemukan.';
        $_SESSION['flash_type'] = 'warning';
        header('Location: index.php?page=laporan-kegiatan');
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM arsip WHERE id = :id AND jenis_arsip = 'laporan_kegiatan'");
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() < 1) {
        $_SESSION['flash_message'] = 'Laporan gagal dihapus atau sudah tidak tersedia.';
        $_SESSION['flash_type'] = 'warning';
        header('Location: index.php?page=laporan-kegiatan');
        exit;
    }

    $filePath = trim((string)($arsip['file_path'] ?? ''));
    if ($filePath !== '' && !preg_match('~^(https?:)?//~i', $filePath)) {
        $relativePath = ltrim(str_replace('\\', '/', $filePath), '/');
        $uploadsRoot = realpath(__DIR__ . '/uploads');
        $candidate = realpath(__DIR__ . '/' . $relativePath);

        if ($uploadsRoot !== false && $candidate !== false) {
            $rootPrefix = rtrim($uploadsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            if (strpos($candidate, $rootPrefix) === 0 && is_file($candidate)) {
                @unlink($candidate);
            }
        }
    }

    $_SESSION['flash_message'] = 'Laporan kegiatan berhasil dihapus.';
    $_SESSION['flash_type'] = 'success';
} catch (PDOException $e) {
    error_log('Gagal menghapus laporan kegiatan: ' . $e->getMessage());
    $_SESSION['flash_message'] = 'Laporan kegiatan gagal dihapus. Silakan coba lagi.';
    $_SESSION['flash_type'] = 'danger';
}

header('Location: index.php?page=laporan-kegiatan');
exit;
