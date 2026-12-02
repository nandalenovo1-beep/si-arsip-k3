
<?php
$userName = $_SESSION['user']['nama'] ?? 'Administrator';
$userRole = $_SESSION['user']['role'] ?? 'pegawai';

$roleLabel = ($userRole === 'admin') ? 'Administrator' : 'Pegawai';
?>

<div class="main-content">

    <!-- TOP NAVBAR -->
    <nav class="top-navbar">

        <div class="navbar-left">

            <!-- Tombol Sidebar Mobile -->
            <button
                class="btn btn-light d-lg-none me-3"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#mobileSidebar">

                <i class="bi bi-list fs-4"></i>
            </button>

            <div>
                <h4 class="navbar-title">
                    <?= htmlspecialchars($pageTitle ?? 'Dashboard') ?>
                </h4>

                <small class="navbar-subtitle">
                    SI-ARSIP K3 DPPKB
                </small>
            </div>

        </div>

        <!-- PROFIL PENGGUNA -->
        <div class="navbar-right">

            <div class="dropdown">

                <button
                    class="btn user-dropdown dropdown-toggle"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">

                    <i class="bi bi-person-circle me-2"></i>
                    <?= htmlspecialchars($roleLabel) ?>

                </button>

                <ul class="dropdown-menu dropdown-menu-end shadow">

                    <li class="dropdown-header px-3 py-2">
                        <strong>
                            <?= htmlspecialchars($userName) ?>
                        </strong>
                        <br>
                        <small class="text-muted">
                            <?= htmlspecialchars($roleLabel) ?>
                        </small>
                    </li>

                    <li><hr class="dropdown-divider"></li>

                    <li>
                        <a class="dropdown-item"
                           href="index.php?page=dashboard">
                            <i class="bi bi-grid me-2"></i>
                            Dashboard
                        </a>
                    </li>

                    <li><hr class="dropdown-divider"></li>

                    <li>
                        <a
                            class="dropdown-item text-danger"
                            href="logout.php"
                            onclick="return confirm('Apakah Anda yakin ingin logout?')">

                            <i class="bi bi-box-arrow-right me-2"></i>
                            Logout

                        </a>
                    </li>

                </ul>

            </div>

        </div>

    </nav>
