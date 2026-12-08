<?php
/**
 * Manajemen User & Hak Akses Role (Pertemuan 13).
 * Hanya dapat diakses oleh role 'admin'.
 */
require __DIR__ . '/_init.php';
require_role('admin');
$pageTitle = 'Manajemen User';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $uid = (int)($_POST['id_user'] ?? 0);

    if ($action === 'create') {
        $nama = trim($_POST['nama'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'panitia';

        if ($nama === '') $errors[] = 'Nama wajib diisi.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
        if (strlen($pass) < 8) $errors[] = 'Password minimal 8 karakter.';
        if (!in_array($role, ['admin', 'panitia', 'siswa'], true)) $errors[] = 'Role tidak valid.';

        $cek = $pdo->prepare('SELECT id_user FROM users WHERE email = ?');
        $cek->execute([$email]);
        if ($cek->fetch()) $errors[] = 'Email sudah terdaftar.';

        if (!$errors) {
            $stmt = $pdo->prepare('INSERT INTO users (nama, email, password, role, aktif) VALUES (?, ?, ?, ?, 1)');
            $stmt->execute([$nama, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
            flash('success', 'User baru berhasil ditambahkan.');
            redirect('/admin/users.php');
        }
    } elseif ($action === 'update_role') {
        $role = $_POST['role'] ?? '';
        if ($uid === (int)current_user()['id_user']) {
            flash('danger', 'Tidak dapat mengubah role akun sendiri yang sedang aktif.');
        } elseif (!in_array($role, ['admin', 'panitia', 'siswa'], true)) {
            flash('danger', 'Role tidak valid.');
        } else {
            $pdo->prepare('UPDATE users SET role = ? WHERE id_user = ?')->execute([$role, $uid]);
            flash('success', 'Role user berhasil diperbarui.');
        }
        redirect('/admin/users.php');
    } elseif ($action === 'toggle_aktif') {
        if ($uid === (int)current_user()['id_user']) {
            flash('danger', 'Tidak dapat menonaktifkan akun sendiri.');
        } else {
            $pdo->prepare('UPDATE users SET aktif = 1 - aktif WHERE id_user = ?')->execute([$uid]);
            flash('success', 'Status aktif user berhasil diubah.');
        }
        redirect('/admin/users.php');
    } elseif ($action === 'reset_password') {
        $newPass = $_POST['new_password'] ?? '';
        if (strlen($newPass) < 8) {
            flash('danger', 'Password baru minimal 8 karakter.');
        } else {
            $pdo->prepare('UPDATE users SET password = ? WHERE id_user = ?')->execute([password_hash($newPass, PASSWORD_DEFAULT), $uid]);
            flash('success', 'Password user berhasil direset.');
        }
        redirect('/admin/users.php');
    } elseif ($action === 'delete') {
        if ($uid === (int)current_user()['id_user']) {
            flash('danger', 'Tidak dapat menghapus akun sendiri.');
        } else {
            $pdo->prepare('DELETE FROM users WHERE id_user = ?')->execute([$uid]);
            flash('success', 'User berhasil dihapus.');
        }
        redirect('/admin/users.php');
    }
}

$users = $pdo->query('SELECT id_user, nama, email, role, aktif, created_at FROM users ORDER BY FIELD(role, "admin", "panitia", "siswa"), nama')->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card p-4">
      <h1 class="h4 fw-bold mb-3">Tambah User Baru</h1>
      <?php foreach ($errors as $er): ?><div class="alert alert-danger"><?= e($er) ?></div><?php endforeach; ?>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <div class="mb-3"><label class="form-label">Nama Lengkap</label><input class="form-control" name="nama" required></div>
        <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required></div>
        <div class="mb-3"><label class="form-label">Password (min. 8 karakter)</label><input class="form-control" type="password" name="password" minlength="8" required></div>
        <div class="mb-3">
          <label class="form-label">Role Hak Akses</label>
          <select class="form-select" name="role">
            <option value="panitia">Panitia (Verifikasi, Seleksi, Laporan)</option>
            <option value="admin">Admin (Akses Penuh + Manajemen User)</option>
            <option value="siswa">Siswa (Pendaftar)</option>
          </select>
        </div>
        <button class="btn btn-primary w-100">Simpan User</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card p-4">
      <h2 class="h4 fw-bold mb-3">Daftar Pengguna Sistem</h2>
      <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
          <thead><tr><th>Nama / Email</th><th>Role</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td>
                <strong><?= e($u['nama']) ?></strong>
                <div class="small text-secondary"><?= e($u['email']) ?></div>
              </td>
              <td>
                <form method="post" class="d-flex gap-1">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="update_role">
                  <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
                  <select name="role" class="form-select form-select-sm" style="width:110px" <?= (int)$u['id_user']===(int)current_user()['id_user']?'disabled':'' ?>>
                    <?php foreach(['admin','panitia','siswa'] as $rl): ?>
                      <option value="<?= $rl ?>" <?= $u['role']===$rl?'selected':'' ?>><?= ucfirst($rl) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <?php if ((int)$u['id_user'] !== (int)current_user()['id_user']): ?>
                    <button class="btn btn-sm btn-outline-primary">Ubah</button>
                  <?php endif; ?>
                </form>
              </td>
              <td>
                <span class="badge <?= (int)$u['aktif']===1 ? 'text-bg-success' : 'text-bg-secondary' ?>">
                  <?= (int)$u['aktif']===1 ? 'Aktif' : 'Nonaktif' ?>
                </span>
              </td>
              <td>
                <?php if ((int)$u['id_user'] !== (int)current_user()['id_user']): ?>
                  <div class="d-flex gap-1">
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="toggle_aktif">
                      <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
                      <button class="btn btn-sm btn-outline-warning"><?= (int)$u['aktif']===1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                    <form method="post" onsubmit="return confirm('Hapus user ini?')">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
                      <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                  </div>
                <?php else: ?>
                  <span class="small text-secondary">Akun Anda</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
