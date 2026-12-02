<?php
require_once __DIR__ . '/../config/database.php';

$error = '';
$nama = '';
$username = '';
$role = 'pegawai';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'pegawai';

    if ($nama === '' || $username === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!in_array($role, ['admin', 'pegawai'], true)) {
        $error = 'Role pengguna tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT id FROM users
                WHERE username = :username
                LIMIT 1
            ");
            $stmt->execute(['username' => $username]);

            if ($stmt->fetch()) {
                $error = 'Username sudah digunakan.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    INSERT INTO users (nama, username, password, role)
                    VALUES (:nama, :username, :password, :role)
                ");
                $stmt->execute([
                    'nama' => $nama,
                    'username' => $username,
                    'password' => $passwordHash,
                    'role' => $role
                ]);

                header('Location: index.php?page=pengguna');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Gagal menambahkan pengguna: ' . $e->getMessage());
            $error = 'Pengguna gagal ditambahkan. Periksa struktur tabel users.';
        }
    }
}

if (!function_exists('escapeTambahPengguna')) {
    function escapeTambahPengguna($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>

<style>
.tambah-pengguna-page {
    padding: 28px 28px 36px;
    color: #29415f;
    background:
        radial-gradient(ellipse at 94% 8%, rgba(96,165,250,.20), transparent 34%),
        radial-gradient(ellipse at 5% 95%, rgba(147,197,253,.18), transparent 32%),
        linear-gradient(145deg, #f7faff 0%, #edf5ff 52%, #f8fbff 100%);
    min-width: 0;
    font-family: 'Poppins', sans-serif;
}
.tambah-pengguna-page .tp-heading {
    margin: 0 8px 26px;
}
.tambah-pengguna-page .tp-title {
    font-size: 29px;
    line-height: 1.3;
    font-weight: 700;
    margin: 0 0 7px;
    color: #29415f;
}
.tambah-pengguna-page .tp-subtitle {
    color: #8297b4;
    font-size: 15px;
    margin: 0;
}
.tambah-pengguna-page .tp-card {
    background: #fff;
    border: 1px solid #e2ebf6;
    border-radius: 20px;
    box-shadow: 0 8px 28px rgba(35,73,115,.07);
    overflow: hidden;
}
.tambah-pengguna-page .tp-card-head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 21px 30px;
    background: linear-gradient(180deg,#fff 0%,#f8fbff 100%);
    border-bottom: 1px solid #eaf0f7;
    font-size: 18px;
    font-weight: 700;
    color: #29415f;
}
.tambah-pengguna-page .tp-card-head i {
    color: #1677ff;
    font-size: 20px;
}
.tambah-pengguna-page .tp-card-body {
    padding: 32px 34px;
}
.tambah-pengguna-page .tp-section {
    display: flex;
    align-items: center;
    gap: 13px;
    margin-bottom: 25px;
}
.tambah-pengguna-page .tp-section-number {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 40px;
    height: 40px;
    border-radius: 13px;
    background: #eaf3ff;
    color: #3989ce;
    font-size: 14px;
    font-weight: 700;
}
.tambah-pengguna-page .tp-section-title {
    font-size: 18px;
    font-weight: 700;
    color: #29415f;
    margin: 0;
}
.tambah-pengguna-page .tp-form-grid {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 22px 20px;
}
.tambah-pengguna-page .tp-field {
    min-width: 0;
}
.tambah-pengguna-page .tp-field.full {
    grid-column: 1 / -1;
}
.tambah-pengguna-page .form-label {
    color: #536b87;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 10px;
}
.tambah-pengguna-page .form-control,
.tambah-pengguna-page .form-select {
    min-height: 58px;
    border: 1px solid #dce7f3;
    border-radius: 12px;
    padding: 14px 16px;
    color: #435b78;
    font-size: 15px;
    background-color: #fff;
}
.tambah-pengguna-page .form-control:focus,
.tambah-pengguna-page .form-select:focus {
    border-color: #7db5e7;
    box-shadow: 0 0 0 .22rem rgba(57,137,206,.12);
}
.tambah-pengguna-page .tp-help {
    display: block;
    margin-top: 7px;
    color: #8292a8;
    font-size: 12px;
}
.tambah-pengguna-page .tp-divider {
    border: 0;
    border-top: 1px solid #eaf0f7;
    margin: 28px 0;
    opacity: 1;
}
.tambah-pengguna-page .tp-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 30px;
}
.tambah-pengguna-page .tp-btn-primary {
    min-height: 48px;
    border-radius: 10px;
    background: #3989ce;
    border-color: #3989ce;
    color: #fff;
    padding: 10px 18px;
    font-weight: 600;
}
.tambah-pengguna-page .tp-btn-primary:hover {
    background: #2877b9;
    border-color: #2877b9;
    color: #fff;
}
.tambah-pengguna-page .tp-btn-back {
    min-height: 48px;
    border-radius: 10px;
    border: 1px solid #d6e0eb;
    background: #fff;
    color: #6f829a;
    padding: 10px 18px;
    font-weight: 600;
}
.tambah-pengguna-page .tp-btn-back:hover {
    background: #f5f9fd;
    color: #526780;
}
@media (max-width: 767.98px) {
    .tambah-pengguna-page {
        padding: 20px 14px 28px;
    }
    .tambah-pengguna-page .tp-title {
        font-size: 24px;
    }
    .tambah-pengguna-page .tp-card-head {
        padding: 18px 20px;
    }
    .tambah-pengguna-page .tp-card-body {
        padding: 22px 20px;
    }
    .tambah-pengguna-page .tp-form-grid {
        grid-template-columns: 1fr;
        gap: 18px;
    }
    .tambah-pengguna-page .tp-field.full {
        grid-column: auto;
    }
}
@media (max-width: 575.98px) {
    .tambah-pengguna-page {
        padding: 16px 10px 22px;
    }
    .tambah-pengguna-page .tp-heading {
        margin: 0 4px 20px;
    }
    .tambah-pengguna-page .tp-title {
        font-size: 22px;
    }
    .tambah-pengguna-page .tp-subtitle {
        font-size: 13px;
    }
    .tambah-pengguna-page .tp-card {
        border-radius: 15px;
    }
    .tambah-pengguna-page .tp-card-body {
        padding: 18px 15px;
    }
    .tambah-pengguna-page .form-control,
    .tambah-pengguna-page .form-select {
        min-height: 52px;
    }
    .tambah-pengguna-page .tp-actions .btn {
        width: 100%;
    }
}
</style>

<div class="tambah-pengguna-page">

    <div class="tp-heading">
        <h1 class="tp-title">Tambah Pengguna</h1>
        <p class="tp-subtitle">
            Tambahkan akun Admin atau pegawai SI-ARSIP K3.
        </p>
    </div>

    <section class="tp-card">
        <div class="tp-card-head">
            <i class="bi bi-person-plus"></i>
            Formulir Pengguna
        </div>

        <div class="tp-card-body">

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger mb-4">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    <?= escapeTambahPengguna($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?page=tambah-pengguna">

                <div class="tp-section">
                    <span class="tp-section-number">01</span>
                    <h2 class="tp-section-title">Informasi Akun</h2>
                </div>

                <div class="tp-form-grid">
                    <div class="tp-field">
                        <label class="form-label" for="nama">Nama Lengkap *</label>
                        <input type="text"
                               id="nama"
                               name="nama"
                               class="form-control"
                               value="<?= escapeTambahPengguna($nama) ?>"
                               placeholder="Masukkan nama lengkap"
                               autocomplete="name"
                               required>
                    </div>

                    <div class="tp-field">
                        <label class="form-label" for="username">Username *</label>
                        <input type="text"
                               id="username"
                               name="username"
                               class="form-control"
                               value="<?= escapeTambahPengguna($username) ?>"
                               placeholder="Masukkan username"
                               autocomplete="username"
                               required>
                    </div>

                    <div class="tp-field">
                        <label class="form-label" for="password">Password *</label>
                        <input type="password"
                               id="password"
                               name="password"
                               class="form-control"
                               placeholder="Minimal 6 karakter"
                               minlength="6"
                               autocomplete="new-password"
                               required>
                        <small class="tp-help">
                            Password disimpan dalam bentuk hash untuk keamanan.
                        </small>
                    </div>

                    <div class="tp-field">
                        <label class="form-label" for="role">Role Pengguna *</label>
                        <select id="role" name="role" class="form-select" required>
                            <option value="pegawai" <?= $role === 'pegawai' ? 'selected' : '' ?>>
                                Pegawai
                            </option>
                            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>
                                Admin
                            </option>
                        </select>
                    </div>
                </div>

                <hr class="tp-divider">

                <div class="tp-actions">
                    <button type="submit" class="btn tp-btn-primary">
                        <i class="bi bi-person-plus me-2"></i>
                        Simpan Pengguna
                    </button>

                    <a href="index.php?page=pengguna" class="btn tp-btn-back">
                        <i class="bi bi-arrow-left me-2"></i>
                        Kembali
                    </a>
                </div>

            </form>
        </div>
    </section>
</div>
