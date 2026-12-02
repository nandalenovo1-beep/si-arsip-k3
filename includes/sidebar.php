
<?php
$role = $_SESSION['user']['role'] ?? 'pegawai';

$menu = [
    ['dashboard', 'Dashboard', 'bi-grid'],
    ['semua-arsip', 'Semua Arsip', 'bi-collection'],
    ['surat-masuk', 'Surat Masuk', 'bi-envelope-arrow-down'],
    ['surat-keluar', 'Surat Keluar', 'bi-envelope-arrow-up'],
    ['laporan-kegiatan', 'Laporan Kegiatan', 'bi-file-earmark-text'],
    ['kategori', 'Kategori Arsip', 'bi-folder'],
    ['pencarian', 'Pencarian Arsip', 'bi-search'],
    ['laporan-arsip', 'Laporan Arsip', 'bi-file-bar-graph']
];
?>

<aside class="sidebar d-none d-lg-flex">
    <div class="sidebar-brand">
        <i class="bi bi-archive-fill"></i>
        <span>SI-ARSIP K3</span>
    </div>

    <div class="sidebar-menu">
        <small class="menu-label">MENU UTAMA</small>

        <?php foreach ($menu as $item): ?>
            <a href="index.php?page=<?= $item[0] ?>"
               class="sidebar-link <?= $page === $item[0] ? 'active' : '' ?>">
                <i class="bi <?= $item[2] ?>"></i>
                <span><?= $item[1] ?></span>
            </a>
        <?php endforeach; ?>

        <?php if ($role === 'admin'): ?>
            <small class="menu-label mt-4">PENGELOLAAN</small>

            <a href="index.php?page=pengguna"
               class="sidebar-link <?= $page === 'pengguna' ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                <span>Manajemen Pengguna</span>
            </a>
        <?php endif; ?>
    </div>

    <div class="sidebar-bottom">
        <div class="sidebar-caption">Sistem Pengarsipan Digital</div>
    </div>
</aside>

<!-- Sidebar untuk perangkat mobile -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar">
    <div class="offcanvas-header">
        <h5 class="fw-bold text-success">
            <i class="bi bi-archive-fill me-2"></i>SI-ARSIP K3
        </h5>
        <button type="button" class="btn-close"
                data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body">
        <?php foreach ($menu as $item): ?>
            <a href="index.php?page=<?= $item[0] ?>"
               class="sidebar-link <?= $page === $item[0] ? 'active' : '' ?>">
                <i class="bi <?= $item[2] ?>"></i>
                <span><?= $item[1] ?></span>
            </a>
        <?php endforeach; ?>

        <?php if ($role === 'admin'): ?>
            <hr>
            <a href="index.php?page=pengguna"
               class="sidebar-link <?= $page === 'pengguna' ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                <span>Manajemen Pengguna</span>
            </a>
        <?php endif; ?>
    </div>
</div>
