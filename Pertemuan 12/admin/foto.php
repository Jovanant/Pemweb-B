<?php
/**
 * Menampilkan Pas Foto pendaftar (inline) khusus untuk admin.
 * Folder storage/berkas dikunci .htaccess, jadi foto harus disajikan lewat PHP.
 */
require __DIR__ . '/_init.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT nama_file, mime_type FROM berkas WHERE id_berkas = ? AND jenis_berkas = 'Pas Foto'");
$stmt->execute([$id]);
$b = $stmt->fetch();

if (!$b || !in_array($b['mime_type'], ['image/jpeg', 'image/png'], true)) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}
$path = __DIR__ . '/../storage/berkas/' . basename($b['nama_file']);
if (!is_file($path)) {
    http_response_code(404);
    exit('File tidak tersedia.');
}
header('Content-Type: ' . $b['mime_type']);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
readfile($path);
exit;
