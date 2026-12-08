<?php
/**
 * Menampilkan preview Pas Foto 3x4 milik siswa yang sedang login (Pertemuan 12).
 */
require __DIR__ . '/_init.php';

if (!$profil) {
    http_response_code(403);
    exit('Akses ditolak.');
}

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT b.nama_file, b.mime_type
                       FROM berkas b
                       JOIN pendaftaran p ON p.id_pendaftaran = b.id_pendaftaran
                       WHERE b.id_berkas = ? AND p.id_siswa = ? AND b.jenis_berkas = 'Pas Foto'");
$stmt->execute([$id, $profil['id_siswa']]);
$b = $stmt->fetch();

if (!$b || !in_array($b['mime_type'], ['image/jpeg', 'image/png'], true)) {
    http_response_code(404);
    exit('Pas foto tidak ditemukan.');
}

$path = __DIR__ . '/../storage/berkas/' . basename($b['nama_file']);
if (!is_file($path)) {
    http_response_code(404);
    exit('File tidak tersedia.');
}

header('Content-Type: ' . $b['mime_type']);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
