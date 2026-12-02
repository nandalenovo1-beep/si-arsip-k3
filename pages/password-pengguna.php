<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();
requireRole('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    echo '<div class="alert alert-danger m-3">ID pengguna tidak valid.</div>';
    return;
}

$stmt = $pdo->prepare("SELECT id, nama, username, role FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$target = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$target) {
    echo '<div class="alert alert-warning m-3">Pengguna tidak ditemukan.</div>';
    return;
}

$pesan = '';
$jenisPesan = 'danger';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $passwordBaru = $_POST['password_baru'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if ($passwordBaru === '' || $konfirmasi === '') {
        $pesan = 'Password baru dan konfirmasi wajib diisi.';
    } elseif (strlen($passwordBaru) < 8) {
        $pesan = 'Password baru minimal 8 karakter.';
    } elseif ($passwordBaru !== $konfirmasi) {
        $pesan = 'Konfirmasi password tidak cocok.';
    } else {
        try {
            $hash = password_hash($passwordBaru, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
            $update->execute([':password' => $hash, ':id' => $id]);
            $pesan = 'Password akun berhasil diperbarui.';
            $jenisPesan = 'success';
        } catch (PDOException $e) {
            error_log('Gagal mengubah password pengguna: ' . $e->getMessage());
            $pesan = 'Password gagal diperbarui. Silakan coba lagi.';
        }
    }
}
?>
<style>
.password-user-page{font-family:'Poppins',sans-serif;color:#29415f;padding:24px 28px 32px}
.password-user-page .pw-card{width:100%;max-width:none;background:#fff;border:1px solid #e5edf6;border-radius:16px;overflow:hidden;box-shadow:0 7px 24px rgba(35,73,115,.06)}
.password-user-page .pw-head{padding:22px 24px;background:linear-gradient(120deg,#eef6ff,#fbfdff);border-bottom:1px solid #eaf0f7}
.password-user-page .pw-body{padding:24px}
.password-user-page .pw-icon{width:48px;height:48px;display:grid;place-items:center;border-radius:14px;background:#f0eaff;color:#805ad5;font-size:22px}
.password-user-page label{font-size:13px;font-weight:600;color:#334e70;margin-bottom:8px}
.password-user-page .form-control{border:1px solid #dce7f3;border-radius:10px;padding:11px 13px}
.password-user-page .form-control:focus{border-color:#8bbce8;box-shadow:0 0 0 .2rem rgba(57,137,206,.12)}
.password-user-page .btn-primary{background:#3989ce;border-color:#3989ce;border-radius:10px;padding:10px 17px;font-weight:600}
@media(max-width:575.98px){.password-user-page{padding:16px 10px 22px}.password-user-page .pw-head,.password-user-page .pw-body{padding:18px}.password-user-page .pw-body .btn{width:100%}}
</style>
<div class="password-user-page">
    <div class="mb-4">
        <h4 class="fw-bold mb-1" style="color:#29415f">Ubah Password Pengguna</h4>
        <p class="text-muted small mb-0">Atur ulang password akun yang dipilih dari Manajemen Pengguna.</p>
    </div>
    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= htmlspecialchars($jenisPesan, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>
    <div class="pw-card">
        <div class="pw-head d-flex align-items-center gap-3">
            <div class="pw-icon"><i class="bi bi-key"></i></div>
            <div>
                <h5 class="fw-bold mb-1" style="color:#29415f"><?= htmlspecialchars($target['nama'], ENT_QUOTES, 'UTF-8') ?></h5>
                <div class="small text-muted">Username: <?= htmlspecialchars($target['username'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(ucfirst($target['role']), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </div>
        <div class="pw-body">
            <form method="POST" action="index.php?page=password-pengguna&id=<?= (int)$target['id'] ?>" autocomplete="off">
                <div class="mb-3">
                    <label for="password_baru" class="form-label">Password Baru</label>
                    <input type="password" class="form-control" id="password_baru" name="password_baru" minlength="8" required autocomplete="new-password">
                    <small class="text-muted">Minimal 8 karakter.</small>
                </div>
                <div class="mb-4">
                    <label for="konfirmasi_password" class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" class="form-control" id="konfirmasi_password" name="konfirmasi_password" minlength="8" required autocomplete="new-password">
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Simpan Password</button>
                    <a href="index.php?page=pengguna" class="btn btn-outline-secondary" style="border-radius:10px;padding:10px 17px">Kembali</a>
                </div>
            </form>
        </div>
    </div>
</div>
