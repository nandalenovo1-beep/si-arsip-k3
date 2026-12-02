
<?php
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
requireLogin();

$allowedPages = [
    'dashboard',
    'surat-masuk',
    'tambah-surat-masuk',
    'edit-surat-masuk',
    'hapus-surat-masuk',
    'surat-keluar',
    'tambah-surat-keluar',
    'edit-surat-keluar',
    'hapus-surat-keluar',
    'semua-arsip',
    'laporan-kegiatan',
    'tambah-laporan-kegiatan',
    'edit-laporan-kegiatan',
    'hapus-laporan-kegiatan',
    'kategori',
    'pencarian',
    'laporan-arsip',
    'pengguna',
    'tambah-pengguna',
    'edit-pengguna',
    'ubah-password',
    'password-pengguna'
];

$page = $_GET['page'] ?? 'dashboard';

if (!in_array($page, $allowedPages, true)) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}

$adminPages = [
    'kategori',
    'pengguna',
    'tambah-pengguna',
    'edit-pengguna',
    'password-pengguna',
];

if (
    in_array($page, $adminPages, true) &&
    ($_SESSION['user']['role'] ?? '') !== 'admin'
) {
    http_response_code(403);
    exit('Anda tidak memiliki akses.');
}

$pageFile = __DIR__ . '/pages/' . $page . '.php';

if (!is_file($pageFile)) {
    http_response_code(404);
    exit('File halaman belum tersedia.');
}

$pageTitles = [
    'dashboard' => 'Dashboard',
    'surat-masuk' => 'Surat Masuk',
    'tambah-surat-masuk' => 'Tambah Surat Masuk',
    'edit-surat-masuk' => 'Edit Surat Masuk',
    'hapus-surat-masuk' => 'Hapus Surat Masuk',
    'surat-keluar' => 'Surat Keluar',
    'tambah-surat-keluar' => 'Tambah Surat Keluar',
    'edit-surat-keluar' => 'Edit Surat Keluar',
    'hapus-surat-keluar' => 'Hapus Surat Keluar',
    'semua-arsip' => 'Semua Arsip',
    'laporan-kegiatan' => 'Laporan Kegiatan',
    'tambah-laporan-kegiatan' => 'Tambah Laporan Kegiatan',
    'edit-laporan-kegiatan' => 'Edit Laporan Kegiatan',
    'hapus-laporan-kegiatan' => 'Hapus Laporan Kegiatan',
    'kategori' => 'Kategori Arsip',
    'pencarian' => 'Pencarian Arsip',
    'laporan-arsip' => 'Laporan Arsip',
    'pengguna' => 'Manajemen Pengguna',
    'tambah-pengguna' => 'Tambah Pengguna',
    'edit-pengguna' => 'Edit Pengguna',
    'ubah-password' => 'Ubah Password',
    'password-pengguna' => 'Ubah Password Pengguna'
];

$pageTitle = $pageTitles[$page];

if (
    $page === 'hapus-surat-masuk' ||
    $page === 'hapus-laporan-kegiatan'
) {
    require $pageFile;
    exit;
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
require __DIR__ . '/includes/navbar.php';

include $pageFile;

require __DIR__ . '/includes/footer.php';
?>
