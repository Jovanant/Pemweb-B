<?php
/**
 * Laporan pendaftar versi cetak (Pertemuan 11).
 * Halaman print-friendly yang otomatis membuka dialog cetak peramban.
 * Di dialog cetak, pilih "Simpan sebagai PDF" untuk ekspor ke PDF.
 */
require __DIR__ . '/_init.php';
require __DIR__ . '/../includes/search.php';
date_default_timezone_set('Asia/Jakarta');

$statuses = ['Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak'];
$filter = trim($_GET['status'] ?? '');
$q = trim($_GET['q'] ?? '');

$conds = [];
$params = [];
if (in_array($filter, $statuses, true)) {
    $conds[] = 'p.status = ?';
    $params[] = $filter;
}
[$searchCond, $searchParams] = build_search($q, ['s.nama_lengkap', 's.nisn', 's.asal_sekolah', 'p.nomor_pendaftaran']);
if ($searchCond !== '') {
    $conds[] = $searchCond;
    $params = array_merge($params, $searchParams);
}
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$sql = "SELECT p.nomor_pendaftaran, p.tahun_ajaran, p.tanggal_daftar, p.status,
               s.nama_lengkap, s.nisn, s.jenis_kelamin, s.asal_sekolah, j.nama_jurusan
        FROM pendaftaran p
        JOIN siswa s ON s.id_siswa = p.id_siswa
        JOIN jurusan j ON j.id_jurusan = p.id_jurusan
        $where
        ORDER BY p.tanggal_daftar DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$tanggalCetak = date('j') . ' ' . $bulan[(int)date('n')] . ' ' . date('Y') . ', ' . date('H:i') . ' WIB';
$admin = current_user()['nama'] ?? 'Administrator';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan PPDB - SMK Nusantara</title>
<style>
  @page { size: A4 landscape; margin: 14mm; }
  * { box-sizing: border-box; }
  body { font-family: "Times New Roman", serif; color: #000; margin: 0; padding: 20px; font-size: 12px; }
  .toolbar { margin-bottom: 16px; display: flex; gap: 8px; }
  .toolbar button, .toolbar a { font: 14px sans-serif; padding: 8px 14px; border: 1px solid #0d6efd; background: #0d6efd; color: #fff; border-radius: 6px; cursor: pointer; text-decoration: none; }
  .toolbar a { background: #fff; color: #0d6efd; }
  .kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 12px; }
  .kop h1 { margin: 0; font-size: 18px; letter-spacing: .5px; }
  .kop h2 { margin: 2px 0 0; font-size: 14px; font-weight: normal; }
  .meta { margin-bottom: 10px; line-height: 1.5; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #000; padding: 5px 6px; text-align: left; vertical-align: top; }
  th { background: #e9e9e9; }
  td.c, th.c { text-align: center; }
  thead { display: table-header-group; }
  tr { page-break-inside: avoid; }
  .ttd { margin-top: 28px; width: 260px; margin-left: auto; text-align: center; page-break-inside: avoid; }
  .ttd .nama { margin-top: 64px; font-weight: bold; text-decoration: underline; }
  @media print { .no-print { display: none !important; } body { padding: 0; } }
</style>
</head>
<body>
<div class="toolbar no-print">
  <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
  <a href="laporan.php?<?= htmlspecialchars(http_build_query(['status' => $filter, 'q' => $q]), ENT_QUOTES, 'UTF-8') ?>">Kembali</a>
</div>

<div class="kop">
  <h1>SMK NUSANTARA</h1>
  <h2>Laporan Penerimaan Peserta Didik Baru (PPDB) Online</h2>
</div>

<div class="meta">
  Filter status: <strong><?= $filter !== '' && in_array($filter, $statuses, true) ? e($filter) : 'Semua status' ?></strong><br>
  Kata kunci: <strong><?= $q !== '' ? e($q) : '-' ?></strong><br>
  Jumlah data: <strong><?= count($rows) ?></strong> pendaftar<br>
  Dicetak: <?= e($tanggalCetak) ?>
</div>

<table>
  <thead>
    <tr>
      <th class="c" style="width:32px">No</th><th>No. Pendaftaran</th><th>Nama</th><th>NISN</th>
      <th class="c">JK</th><th>Asal Sekolah</th><th>Jurusan</th><th>Status</th><th>Tanggal Daftar</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $i => $r): ?>
    <tr>
      <td class="c"><?= $i + 1 ?></td>
      <td><?= e($r['nomor_pendaftaran']) ?></td>
      <td><?= e($r['nama_lengkap']) ?></td>
      <td><?= e($r['nisn']) ?></td>
      <td class="c"><?= e($r['jenis_kelamin']) ?></td>
      <td><?= e($r['asal_sekolah']) ?></td>
      <td><?= e($r['nama_jurusan']) ?></td>
      <td><?= e($r['status']) ?></td>
      <td><?= e($r['tanggal_daftar']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
    <tr><td colspan="9" class="c">Tidak ada data.</td></tr>
  <?php endif; ?>
  </tbody>
</table>

<div class="ttd">
  <div>Mengetahui,<br>Panitia PPDB</div>
  <div class="nama"><?= e($admin) ?></div>
</div>

<script>
  // Otomatis membuka dialog cetak saat halaman selesai dimuat
  window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
</script>
</body>
</html>
