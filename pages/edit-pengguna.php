<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

if (($_SESSION['user']['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Anda tidak memiliki akses.');
}

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$userId || $userId < 1) {
    header('Location: index.php?page=pengguna');
    exit;
}

$error = '';
try {
    $stmt = $pdo->prepare('SELECT id, nama, username, role FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        header('Location: index.php?page=pengguna');
        exit;
    }
} catch (PDOException $e) {
    error_log('Gagal mengambil pengguna: ' . $e->getMessage());
    exit('Data pengguna gagal dimuat.');
}

$nama = $user['nama'];
$username = $user['username'];
$role = $user['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] ?? 'pegawai';

    if ($nama === '' || $username === '') {
        $error = 'Nama lengkap dan username wajib diisi.';
    } elseif (!in_array($role, ['admin', 'pegawai'], true)) {
        $error = 'Role pengguna tidak valid.';
    } elseif ((int)($_SESSION['user']['id'] ?? 0) === (int)$userId && $role !== 'admin') {
        $error = 'Role akun admin yang sedang digunakan tidak dapat diubah menjadi Pegawai.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username AND id <> :id LIMIT 1');
            $stmt->execute(['username' => $username, 'id' => $userId]);
            if ($stmt->fetch()) {
                $error = 'Username sudah digunakan oleh pengguna lain.';
            } else {
                $stmt = $pdo->prepare('UPDATE users SET nama = :nama, username = :username, role = :role WHERE id = :id');
                $stmt->execute(['nama' => $nama, 'username' => $username, 'role' => $role, 'id' => $userId]);

                if ((int)($_SESSION['user']['id'] ?? 0) === (int)$userId) {
                    $_SESSION['user']['nama'] = $nama;
                    $_SESSION['user']['username'] = $username;
                    $_SESSION['user']['role'] = $role;
                }
                header('Location: index.php?page=pengguna&updated=1');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Gagal memperbarui pengguna: ' . $e->getMessage());
            $error = 'Data pengguna gagal diperbarui.';
        }
    }
}

function escapeEditPengguna($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<style>
.edit-pengguna-page{padding:28px;color:#29415f;background:radial-gradient(ellipse at 94% 8%,rgba(96,165,250,.2),transparent 34%),radial-gradient(ellipse at 5% 95%,rgba(147,197,253,.18),transparent 32%),linear-gradient(145deg,#f7faff,#edf5ff 52%,#f8fbff);min-width:0;font-family:'Poppins',sans-serif}
.edit-pengguna-page .ep-heading{margin:0 8px 26px}.edit-pengguna-page .ep-title{font-size:29px;line-height:1.3;font-weight:700;margin:0 0 7px;color:#29415f}.edit-pengguna-page .ep-subtitle{color:#8297b4;font-size:15px;margin:0}
.edit-pengguna-page .ep-card{background:#fff;border:1px solid #e2ebf6;border-radius:20px;box-shadow:0 8px 28px rgba(35,73,115,.07);overflow:hidden}
.edit-pengguna-page .ep-card-head{display:flex;align-items:center;gap:12px;padding:21px 30px;background:linear-gradient(180deg,#fff,#f8fbff);border-bottom:1px solid #eaf0f7;font-size:18px;font-weight:700;color:#29415f}.edit-pengguna-page .ep-card-head i{color:#1677ff;font-size:20px}
.edit-pengguna-page .ep-card-body{padding:32px 34px}.edit-pengguna-page .ep-section{display:flex;align-items:center;gap:13px;margin-bottom:25px}.edit-pengguna-page .ep-number{display:inline-flex;align-items:center;justify-content:center;min-width:40px;height:40px;border-radius:13px;background:#eaf3ff;color:#3989ce;font-size:14px;font-weight:700}.edit-pengguna-page .ep-section-title{font-size:18px;font-weight:700;color:#29415f;margin:0}
.edit-pengguna-page .ep-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px 20px}.edit-pengguna-page .ep-field{min-width:0}.edit-pengguna-page .ep-field.full{grid-column:1/-1}.edit-pengguna-page .form-label{color:#536b87;font-size:14px;font-weight:600;margin-bottom:10px}
.edit-pengguna-page .form-control,.edit-pengguna-page .form-select{min-height:58px;border:1px solid #dce7f3;border-radius:12px;padding:14px 16px;color:#435b78;font-size:15px;background:#fff}.edit-pengguna-page .form-control:focus,.edit-pengguna-page .form-select:focus{border-color:#7db5e7;box-shadow:0 0 0 .22rem rgba(57,137,206,.12)}
.edit-pengguna-page .ep-divider{border:0;border-top:1px solid #eaf0f7;margin:28px 0;opacity:1}.edit-pengguna-page .ep-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:30px}.edit-pengguna-page .ep-primary{min-height:48px;border-radius:10px;background:#3989ce;border-color:#3989ce;color:#fff;padding:10px 18px;font-weight:600}.edit-pengguna-page .ep-primary:hover{background:#2877b9;border-color:#2877b9;color:#fff}.edit-pengguna-page .ep-back{min-height:48px;border-radius:10px;border:1px solid #d6e0eb;background:#fff;color:#6f829a;padding:10px 18px;font-weight:600}
@media(max-width:767.98px){.edit-pengguna-page{padding:20px 14px 28px}.edit-pengguna-page .ep-title{font-size:24px}.edit-pengguna-page .ep-card-head{padding:18px 20px}.edit-pengguna-page .ep-card-body{padding:22px 20px}.edit-pengguna-page .ep-grid{grid-template-columns:1fr;gap:18px}.edit-pengguna-page .ep-field.full{grid-column:auto}}
@media(max-width:575.98px){.edit-pengguna-page{padding:16px 10px 22px}.edit-pengguna-page .ep-heading{margin:0 4px 20px}.edit-pengguna-page .ep-title{font-size:22px}.edit-pengguna-page .ep-subtitle{font-size:13px}.edit-pengguna-page .ep-card{border-radius:15px}.edit-pengguna-page .ep-card-body{padding:18px 15px}.edit-pengguna-page .form-control,.edit-pengguna-page .form-select{min-height:52px}.edit-pengguna-page .ep-actions .btn{width:100%}}
</style>
<div class="edit-pengguna-page">
  <div class="ep-heading">
    <h1 class="ep-title">Edit Pengguna</h1>
    <p class="ep-subtitle">Perbarui informasi akun Admin atau pegawai SI-ARSIP K3.</p>
  </div>
  <section class="ep-card">
    <div class="ep-card-head"><i class="bi bi-person-gear"></i> Formulir Edit Pengguna</div>
    <div class="ep-card-body">
      <?php if ($error !== ''): ?><div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i><?= escapeEditPengguna($error) ?></div><?php endif; ?>
      <form method="POST" action="index.php?page=edit-pengguna&id=<?= (int)$userId ?>">
        <div class="ep-section"><span class="ep-number">01</span><h2 class="ep-section-title">Informasi Akun</h2></div>
        <div class="ep-grid">
          <div class="ep-field"><label class="form-label" for="nama">Nama Lengkap *</label><input type="text" id="nama" name="nama" class="form-control" value="<?= escapeEditPengguna($nama) ?>" placeholder="Masukkan nama lengkap" required></div>
          <div class="ep-field"><label class="form-label" for="username">Username *</label><input type="text" id="username" name="username" class="form-control" value="<?= escapeEditPengguna($username) ?>" placeholder="Masukkan username" required></div>
          <div class="ep-field full"><label class="form-label" for="role">Role Pengguna *</label><select id="role" name="role" class="form-select" required><option value="pegawai" <?= $role === 'pegawai' ? 'selected' : '' ?>>Pegawai</option><option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option></select></div>
        </div>
        <hr class="ep-divider">
        <div class="ep-actions"><button type="submit" class="btn ep-primary"><i class="bi bi-check2-circle me-2"></i>Simpan Perubahan</button><a href="index.php?page=pengguna" class="btn ep-back"><i class="bi bi-arrow-left me-2"></i>Kembali</a></div>
      </form>
    </div>
  </section>
</div>
