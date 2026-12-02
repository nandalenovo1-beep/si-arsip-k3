<?php
require_once __DIR__ . '/../config/database.php';

$keyword = trim($_GET['q'] ?? '');

try {
    if ($keyword !== '') {
        $stmt = $pdo->prepare("
            SELECT id, nama, username, role
            FROM users
            WHERE nama LIKE :keyword
               OR username LIKE :keyword
            ORDER BY id DESC
        ");
        $stmt->execute([
            'keyword' => '%' . $keyword . '%'
        ]);
    } else {
        $stmt = $pdo->query("
            SELECT id, nama, username, role
            FROM users
            ORDER BY id DESC
        ");
    }

    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalAdmin = 0;
    $totalPegawai = 0;

    foreach ($users as $user) {
        if (($user['role'] ?? '') === 'admin') {
            $totalAdmin++;
        } else {
            $totalPegawai++;
        }
    }
} catch (PDOException $e) {
    error_log('Gagal mengambil data pengguna: ' . $e->getMessage());
    $users = [];
    $totalAdmin = 0;
    $totalPegawai = 0;
    $errorMessage = 'Data pengguna gagal dimuat.';
}

if (!function_exists('escapePengguna')) {
    function escapePengguna($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>

<style>
.manajemen-pengguna-page {
    padding: 24px 28px 32px;
    color: #29415f;
    position: relative;
    isolation: isolate;
    background:
        radial-gradient(ellipse at 90% 8%, rgba(96,165,250,.22), transparent 34%),
        radial-gradient(ellipse at 5% 95%, rgba(147,197,253,.20), transparent 32%),
        linear-gradient(145deg, #f7faff 0%, #edf5ff 52%, #f8fbff 100%);
    min-width: 0;
    font-family: 'Poppins', sans-serif;
}
.manajemen-pengguna-page:before {
    content: "";
    position: absolute;
    z-index: 0;
    pointer-events: none;
    width: 520px;
    height: 520px;
    top: -300px;
    right: -170px;
    border: 2px solid rgba(59,130,246,.13);
    border-radius: 50%;
    box-shadow:
        0 0 0 35px rgba(59,130,246,.045),
        0 0 0 85px rgba(59,130,246,.035),
        0 0 0 145px rgba(59,130,246,.025);
}
.manajemen-pengguna-page > * {
    position: relative;
    z-index: 1;
}
.manajemen-pengguna-page .mp-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    margin: 0 0 22px;
    padding: 0 15px;
}
.manajemen-pengguna-page .mp-title {
    font-size: 25px;
    font-weight: 700;
    margin: 0 0 6px;
    color: #29415f;
}
.manajemen-pengguna-page .mp-subtitle {
    font-size: 13px;
    color: #8292a8;
    margin: 0;
    line-height: 1.7;
}
.manajemen-pengguna-page .mp-panel,
.manajemen-pengguna-page .mp-stat {
    background: #fff;
    border: 1px solid #e5edf6;
    border-radius: 15px;
    box-shadow: 0 7px 24px rgba(35,73,115,.06);
}
.manajemen-pengguna-page .mp-panel {
    overflow: hidden;
    margin-bottom: 20px;
}
.manajemen-pengguna-page .mp-panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 17px 22px;
    border-bottom: 1px solid #eaf0f7;
    background: linear-gradient(180deg,#fff 0%,#fbfdff 100%);
}
.manajemen-pengguna-page .mp-panel-title {
    font-size: 15px;
    font-weight: 700;
    margin: 0;
    color: #29415f;
    display: flex;
    align-items: center;
    gap: 10px;
}
.manajemen-pengguna-page .mp-panel-title i {
    color: #3989ce;
    font-size: 18px;
}
.manajemen-pengguna-page .mp-panel-note {
    font-size: 12px;
    color: #8292a8;
}
.manajemen-pengguna-page .mp-panel-body {
    padding: 22px;
}
.manajemen-pengguna-page .mp-stat-grid {
    display: grid;
    grid-template-columns: repeat(3,minmax(0,1fr));
    gap: 16px;
    margin-bottom: 20px;
}
.manajemen-pengguna-page .mp-stat {
    padding: 18px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    min-width: 0;
}
.manajemen-pengguna-page .mp-stat-label {
    color: #8292a8;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 5px;
}
.manajemen-pengguna-page .mp-stat-value {
    color: #29415f;
    font-size: 29px;
    line-height: 1.2;
    font-weight: 700;
}
.manajemen-pengguna-page .mp-stat-icon {
    width: 52px;
    height: 52px;
    flex: 0 0 52px;
    display: grid;
    place-items: center;
    border-radius: 14px;
    background: #eaf3ff;
    color: #3989ce;
    font-size: 22px;
}
.manajemen-pengguna-page .mp-stat-icon.admin {
    background: #eaf3ff;
    color: #3989ce;
}
.manajemen-pengguna-page .mp-stat-icon.pegawai {
    background: #e8f8f0;
    color: #16a36a;
}
.manajemen-pengguna-page .mp-stat-icon.total {
    background: #f0eaff;
    color: #8b5cf6;
}
.manajemen-pengguna-page .mp-search {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.manajemen-pengguna-page .mp-search .form-control {
    min-height: 46px;
    max-width: 470px;
    border: 1px solid #dce7f3;
    border-radius: 10px;
    color: #435b78;
}
.manajemen-pengguna-page .mp-search .form-control:focus {
    border-color: #7db5e7;
    box-shadow: 0 0 0 .2rem rgba(57,137,206,.12);
}
.manajemen-pengguna-page .mp-btn-primary {
    background: #3989ce;
    border-color: #3989ce;
    color: #fff;
    border-radius: 10px;
    padding: 10px 16px;
    font-weight: 600;
}
.manajemen-pengguna-page .mp-btn-primary:hover {
    background: #2877b9;
    border-color: #2877b9;
    color: #fff;
}
.manajemen-pengguna-page .mp-btn-soft {
    border: 1px solid #dce7f3;
    background: #fff;
    color: #6f829a;
    border-radius: 10px;
    padding: 10px 15px;
    font-weight: 600;
}
.manajemen-pengguna-page .mp-table {
    margin: 0;
    color: #526780;
}
.manajemen-pengguna-page .mp-table thead th {
    background: #edf5fc;
    color: #2877b9;
    border-bottom: 0;
    padding: 17px 16px;
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
}
.manajemen-pengguna-page .mp-table tbody td {
    padding: 17px 16px;
    border-color: #edf2f8;
    vertical-align: middle;
    font-size: 13px;
}
.manajemen-pengguna-page .mp-name {
    color: #526780;
    font-weight: 600;
}
.manajemen-pengguna-page .mp-role {
    display: inline-flex;
    align-items: center;
    padding: 5px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}
.manajemen-pengguna-page .mp-role-admin {
    color: #fff;
    background: #1677f8;
}
.manajemen-pengguna-page .mp-role-pegawai {
    color: #52718e;
    background: #eaf1f8;
}
.manajemen-pengguna-page .mp-action {
    width: 39px;
    height: 39px;
    display: inline-grid;
    place-items: center;
    border-radius: 9px;
    background: #fff;
    font-size: 16px;
}
.manajemen-pengguna-page .mp-action-edit {
    border: 1px solid #8bbce8;
    color: #3989ce;
}
.manajemen-pengguna-page .mp-action-password {
    border: 1px solid #b9a5f5;
    color: #805ad5;
}
.manajemen-pengguna-page .mp-action-delete {
    border: 1px solid #efb3b3;
    color: #dc5c5c;
}
.manajemen-pengguna-page .mp-action-disabled {
    border: 1px solid #d5dce5;
    color: #a6b0bc;
    cursor: not-allowed;
}
.manajemen-pengguna-page .mp-empty {
    padding: 45px 15px !important;
    text-align: center;
    color: #8292a8;
}
.manajemen-pengguna-page .mp-empty i {
    font-size: 34px;
    color: #9bb9d7;
}
@media (max-width: 991.98px) {
    .manajemen-pengguna-page {
        padding: 20px 16px 28px;
    }
    .manajemen-pengguna-page .mp-stat-grid {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }
}
@media (max-width: 575.98px) {
    .manajemen-pengguna-page {
        padding: 16px 10px 22px;
    }
    .manajemen-pengguna-page .mp-heading {
        padding: 0 4px;
        flex-direction: column;
    }
    .manajemen-pengguna-page .mp-title {
        font-size: 21px;
    }
    .manajemen-pengguna-page .mp-stat-grid {
        grid-template-columns: 1fr;
        gap: 11px;
    }
    .manajemen-pengguna-page .mp-panel-head,
    .manajemen-pengguna-page .mp-panel-body {
        padding: 16px;
    }
    .manajemen-pengguna-page .mp-panel-note {
        display: none;
    }
    .manajemen-pengguna-page .mp-search {
        align-items: stretch;
    }
    .manajemen-pengguna-page .mp-search .form-control {
        max-width: none;
        width: 100%;
        flex: 1 1 100%;
    }
    .manajemen-pengguna-page .mp-search .btn {
        flex: 1 1 auto;
    }

    .manajemen-pengguna-page .table-responsive {
        overflow-x: visible;
    }
    .manajemen-pengguna-page .mp-table,
    .manajemen-pengguna-page .mp-table tbody {
        display: block;
        width: 100%;
    }
    .manajemen-pengguna-page .mp-table thead {
        display: none;
    }
    .manajemen-pengguna-page .mp-table tbody tr {
        display: block;
        width: 100%;
        margin: 0 0 14px;
        padding: 8px 13px;
        border: 1px solid #e5edf6;
        border-radius: 13px;
        background: #fff;
        box-shadow: 0 4px 14px rgba(35,73,115,.045);
    }
    .manajemen-pengguna-page .mp-table tbody tr:last-child {
        margin-bottom: 0;
    }
    .manajemen-pengguna-page .mp-table tbody td {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        width: 100%;
        padding: 11px 0;
        border: 0;
        border-bottom: 1px solid #edf2f8;
        text-align: right;
        overflow-wrap: anywhere;
        white-space: normal;
        font-size: 12px;
    }
    .manajemen-pengguna-page .mp-table tbody td:last-child {
        border-bottom: 0;
        align-items: center;
    }
    .manajemen-pengguna-page .mp-table tbody td:nth-child(1)::before {
        content: "No.";
    }
    .manajemen-pengguna-page .mp-table tbody td:nth-child(2)::before {
        content: "Nama Pengguna";
    }
    .manajemen-pengguna-page .mp-table tbody td:nth-child(3)::before {
        content: "Username";
    }
    .manajemen-pengguna-page .mp-table tbody td:nth-child(4)::before {
        content: "Role";
    }
    .manajemen-pengguna-page .mp-table tbody td:nth-child(5)::before {
        content: "Aksi";
    }
    .manajemen-pengguna-page .mp-table tbody td::before {
        flex: 0 0 38%;
        color: #8292a8;
        font-size: 11px;
        font-weight: 600;
        text-align: left;
    }
    .manajemen-pengguna-page .mp-table tbody td:nth-child(5) {
        justify-content: space-between;
    }
    .manajemen-pengguna-page .mp-table tbody td:nth-child(5) > div {
        margin-left: auto;
    }
    .manajemen-pengguna-page .mp-empty {
        display: block !important;
        padding: 25px 10px !important;
        text-align: center !important;
    }
    .manajemen-pengguna-page .mp-empty::before {
        display: none;
    }
}
</style>

<div class="manajemen-pengguna-page">

    <div class="mp-heading">
        <div>
            <h1 class="mp-title">Manajemen Pengguna</h1>
            <p class="mp-subtitle">
                Pengelolaan akun Admin dan pegawai SI-ARSIP K3 DPPKB.
            </p>
        </div>

        <a href="index.php?page=tambah-pengguna" class="btn mp-btn-primary">
            <i class="bi bi-person-plus me-2"></i>
            Tambah Pengguna
        </a>
    </div>

    <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-danger">
            <?= escapePengguna($errorMessage) ?>
        </div>
    <?php endif; ?>

    <div class="mp-stat-grid">
        <div class="mp-stat">
            <div>
                <div class="mp-stat-label">Total Pengguna</div>
                <div class="mp-stat-value"><?= count($users) ?></div>
            </div>
            <div class="mp-stat-icon total">
                <i class="bi bi-people"></i>
            </div>
        </div>

        <div class="mp-stat">
            <div>
                <div class="mp-stat-label">Administrator</div>
                <div class="mp-stat-value"><?= $totalAdmin ?></div>
            </div>
            <div class="mp-stat-icon admin">
                <i class="bi bi-shield-check"></i>
            </div>
        </div>

        <div class="mp-stat">
            <div>
                <div class="mp-stat-label">Pegawai</div>
                <div class="mp-stat-value"><?= $totalPegawai ?></div>
            </div>
            <div class="mp-stat-icon pegawai">
                <i class="bi bi-person-badge"></i>
            </div>
        </div>
    </div>

    <section class="mp-panel">
        <div class="mp-panel-head">
            <h2 class="mp-panel-title">
                <i class="bi bi-sliders"></i>
                Filter Pengguna
            </h2>
            <span class="mp-panel-note">Cari berdasarkan nama atau username</span>
        </div>

        <div class="mp-panel-body">
            <form method="GET" action="index.php" class="mp-search">
                <input type="hidden" name="page" value="pengguna">

                <input type="text"
                       name="q"
                       class="form-control"
                       placeholder="Cari nama atau username..."
                       value="<?= escapePengguna($keyword) ?>">

                <button type="submit" class="btn mp-btn-primary">
                    <i class="bi bi-search me-1"></i>
                    Cari
                </button>

                <?php if ($keyword !== ''): ?>
                    <a href="index.php?page=pengguna" class="btn mp-btn-soft">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset
                    </a>
                <?php endif; ?>
            </form>
        </div>
    </section>

    <section class="mp-panel">
        <div class="mp-panel-head">
            <h2 class="mp-panel-title">
                <i class="bi bi-people"></i>
                Daftar Pengguna
            </h2>
            <span class="mp-panel-note">
                <?= count($users) ?> akun ditampilkan
            </span>
        </div>

        <div class="mp-panel-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mp-table">
                    <thead>
                        <tr>
                            <th width="65">No.</th>
                            <th>Nama Pengguna</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th width="145" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($users)): ?>
                            <?php foreach ($users as $index => $user): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <span class="mp-name">
                                            <?= escapePengguna($user['nama']) ?>
                                        </span>
                                    </td>
                                    <td><?= escapePengguna($user['username']) ?></td>
                                    <td>
                                        <?php if (($user['role'] ?? '') === 'admin'): ?>
                                            <span class="mp-role mp-role-admin">Admin</span>
                                        <?php else: ?>
                                            <span class="mp-role mp-role-pegawai">Pegawai</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <a href="index.php?page=edit-pengguna&id=<?= (int)$user['id'] ?>"
                                               class="mp-action mp-action-edit"
                                               title="Edit pengguna">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>

                                            <a href="index.php?page=password-pengguna&id=<?= (int)$user['id'] ?>"
                                               class="mp-action mp-action-password"
                                               title="Ubah password pengguna">
                                                <i class="bi bi-key"></i>
                                            </a>

                                            <?php if ((int)$user['id'] !== (int)($_SESSION['user']['id'] ?? 0)): ?>
                                                <a href="index.php?page=hapus-pengguna&id=<?= (int)$user['id'] ?>"
                                                   class="mp-action mp-action-delete"
                                                   title="Hapus pengguna"
                                                   onclick="return confirm('Yakin ingin menghapus pengguna <?= escapePengguna($user['nama']) ?>?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <button type="button"
                                                        class="mp-action mp-action-disabled"
                                                        title="Akun yang sedang digunakan tidak dapat dihapus"
                                                        disabled>
                                                    <i class="bi bi-shield-lock"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="mp-empty">
                                    <i class="bi bi-people d-block mb-2"></i>
                                    <div class="fw-semibold">Pengguna tidak ditemukan</div>
                                    <div class="small mt-1">Coba gunakan kata kunci pencarian yang lain.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

</div>
