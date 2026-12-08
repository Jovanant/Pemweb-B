<?php
require __DIR__ . '/_init.php';
require __DIR__ . '/../includes/search.php';
$pageTitle = 'Data Siswa';

// ---- Pencarian (Pertemuan 11) ----
$q = trim($_GET['q'] ?? '');
$fields = [
    'semua'   => ['label' => 'Semua kolom', 'cols' => ['s.nama_lengkap', 's.nisn', 's.asal_sekolah']],
    'nama'    => ['label' => 'Nama',        'cols' => ['s.nama_lengkap']],
    'nisn'    => ['label' => 'NISN',        'cols' => ['s.nisn']],
    'sekolah' => ['label' => 'Asal Sekolah', 'cols' => ['s.asal_sekolah']],
];
$by = $_GET['by'] ?? 'semua';
if (!isset($fields[$by])) {
    $by = 'semua';
}
[$cond, $params] = build_search($q, $fields[$by]['cols']);
$where = $cond !== '' ? "WHERE $cond" : '';

// Pas foto terbaru (JPG/PNG) tiap siswa ditampilkan sebagai thumbnail
$sql = "SELECT s.*, u.email,
        (SELECT b.id_berkas
           FROM berkas b
           JOIN pendaftaran p ON p.id_pendaftaran = b.id_pendaftaran
          WHERE p.id_siswa = s.id_siswa
            AND b.jenis_berkas = 'Pas Foto'
            AND b.mime_type IN ('image/jpeg','image/png')
          ORDER BY b.tanggal_upload DESC, b.id_berkas DESC
          LIMIT 1) AS id_foto
        FROM siswa s
        JOIN users u ON u.id_user = s.id_user
        $where
        ORDER BY s.nama_lengkap";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="card p-4">
  <h1 class="h3 fw-bold">Data Calon Siswa</h1>

  <form method="get" class="row g-2 mb-3">
    <div class="col-md-5">
      <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama, NISN, atau asal sekolah...">
    </div>
    <div class="col-md-3">
      <select class="form-select" name="by">
        <?php foreach ($fields as $key => $f): ?>
          <option value="<?= e($key) ?>" <?= $by === $key ? 'selected' : '' ?>><?= e($f['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-auto">
      <button class="btn btn-primary">Cari</button>
      <a class="btn btn-light" href="siswa.php">Reset</a>
    </div>
  </form>

  <?php if ($q !== ''): ?>
    <p class="text-secondary small">Ditemukan <strong><?= count($rows) ?></strong> data untuk kata kunci "<?= e($q) ?>".</p>
  <?php endif; ?>

  <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
      <thead>
        <tr><th>Foto</th><th>Nama</th><th>NISN</th><th>Email</th><th>Asal Sekolah</th><th>HP</th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td style="width:64px">
            <?php if ($r['id_foto']): ?>
              <img src="foto.php?id=<?= (int)$r['id_foto'] ?>" alt="Foto <?= e($r['nama_lengkap']) ?>"
                   class="rounded border" style="width:48px;height:64px;object-fit:cover">
            <?php else: ?>
              <div class="rounded border bg-light text-secondary d-flex align-items-center justify-content-center small"
                   style="width:48px;height:64px">-</div>
            <?php endif; ?>
          </td>
          <td><?= e($r['nama_lengkap']) ?></td>
          <td><?= e($r['nisn']) ?></td>
          <td><?= e($r['email']) ?></td>
          <td><?= e($r['asal_sekolah']) ?></td>
          <td><?= e($r['no_hp']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="6"><?= $q !== '' ? 'Data tidak ditemukan.' : 'Belum ada data siswa.' ?></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
