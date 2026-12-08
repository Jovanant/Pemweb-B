<?php
/**
 * Bukti pengujian SQL Injection (Pertemuan 11) - jalankan lewat terminal:
 *
 *     php tests/bukti_injeksi.php
 *
 * Skrip hanya menjalankan query SELECT (tidak mengubah data) dan
 * hanya boleh dijalankan dari CLI, bukan dari browser.
 * Tangkapan layar output skrip ini bisa dipakai sebagai "bukti saat injeksi" di laporan.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip ini hanya untuk CLI.');
}
require __DIR__ . '/../config/database.php';   // menyediakan $pdo

$payload = "' OR 1=1 -- ";   // input berbahaya pada kolom pencarian nama

$total = (int)$pdo->query('SELECT COUNT(*) FROM siswa')->fetchColumn();
echo "Total baris di tabel siswa : $total\n";
echo "Input berbahaya            : $payload\n\n";

// 1) VERSI RENTAN: input digabung langsung ke string SQL
$sqlRentan = "SELECT id_siswa, nama_lengkap FROM siswa WHERE nama_lengkap = '$payload'";
$hasilRentan = $pdo->query($sqlRentan)->fetchAll();
echo "[VERSI 1.0 - RENTAN]\n";
echo "Query dieksekusi : $sqlRentan\n";
echo "Baris kembali    : " . count($hasilRentan) . "  => " .
     (count($hasilRentan) === $total && $total > 0 ? "SEMUA DATA BOCOR (injeksi berhasil)\n\n" : "tidak ada data / tabel kosong\n\n");

// 2) VERSI AMAN: prepared statement dengan placeholder
$sqlAman = 'SELECT id_siswa, nama_lengkap FROM siswa WHERE nama_lengkap = ?';
$stmt = $pdo->prepare($sqlAman);
$stmt->execute([$payload]);
$hasilAman = $stmt->fetchAll();
echo "[VERSI 2.0 - PREPARED STATEMENT]\n";
echo "Query dieksekusi : $sqlAman\n";
echo "Nilai parameter  : $payload (diperlakukan sebagai teks biasa)\n";
echo "Baris kembali    : " . count($hasilAman) . "  => injeksi GAGAL, input hanya dicocokkan sebagai nama\n";
