<?php
/**
 * Generate Laporan PPDB dalam format PDF menggunakan library FPDF (Pertemuan 14).
 */
require __DIR__ . '/_init.php';
require __DIR__ . '/../includes/search.php';
require __DIR__ . '/../libs/fpdf.php';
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

$sql = "SELECT p.nomor_pendaftaran, p.tanggal_daftar, p.status,
               s.nama_lengkap, s.nisn, s.jenis_kelamin, s.asal_sekolah, j.nama_jurusan
        FROM pendaftaran p
        JOIN siswa s ON s.id_siswa = p.id_siswa
        JOIN jurusan j ON j.id_jurusan = p.id_jurusan
        $where
        ORDER BY p.tanggal_daftar DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();

// Kop Surat
$pdf->SetFont('Times', 'B', 16);
$pdf->Cell(270, 8, 'SMK NUSANTARA', 0, 1, 'C');
$pdf->SetFont('Times', '', 12);
$pdf->Cell(270, 6, 'LAPORAN PENERIMAAN PESERTA DIDIK BARU (PPDB) ONLINE', 0, 1, 'C');
$pdf->Ln(4);

// Info Filter & Tanggal Cetak
$pdf->SetFont('Helvetica', '', 9);
$statusText = ($filter !== '' && in_array($filter, $statuses, true)) ? $filter : 'Semua Status';
$pdf->Cell(135, 5, 'Filter Status: ' . $statusText . ' | Kata Kunci: ' . ($q !== '' ? $q : '-'), 0, 0, 'L');
$pdf->Cell(135, 5, 'Dicetak: ' . date('d-m-Y H:i') . ' WIB | Total: ' . count($rows) . ' Siswa', 0, 1, 'R');
$pdf->Ln(2);

// Header Tabel
$pdf->SetFont('Helvetica', 'B', 9);
$pdf->Cell(10, 8, 'No', 1, 0, 'C');
$pdf->Cell(38, 8, 'No. Pendaftaran', 1, 0, 'C');
$pdf->Cell(55, 8, 'Nama Lengkap', 1, 0, 'C');
$pdf->Cell(28, 8, 'NISN', 1, 0, 'C');
$pdf->Cell(12, 8, 'JK', 1, 0, 'C');
$pdf->Cell(48, 8, 'Asal Sekolah', 1, 0, 'C');
$pdf->Cell(52, 8, 'Jurusan', 1, 0, 'C');
$pdf->Cell(27, 8, 'Status', 1, 1, 'C');

// Isi Tabel
$pdf->SetFont('Helvetica', '', 9);
if (!$rows) {
    $pdf->Cell(270, 8, 'Tidak ada data pendaftar yang sesuai filter.', 1, 1, 'C');
} else {
    foreach ($rows as $i => $r) {
        $pdf->Cell(10, 7, (string)($i + 1), 1, 0, 'C');
        $pdf->Cell(38, 7, $r['nomor_pendaftaran'], 1, 0, 'L');
        $pdf->Cell(55, 7, substr($r['nama_lengkap'], 0, 28), 1, 0, 'L');
        $pdf->Cell(28, 7, $r['nisn'], 1, 0, 'C');
        $pdf->Cell(12, 7, $r['jenis_kelamin'], 1, 0, 'C');
        $pdf->Cell(48, 7, substr($r['asal_sekolah'], 0, 24), 1, 0, 'L');
        $pdf->Cell(52, 7, substr($r['nama_jurusan'], 0, 26), 1, 0, 'L');
        $pdf->Cell(27, 7, $r['status'], 1, 1, 'C');
    }
}

$pdf->Ln(8);
$pdf->SetFont('Times', '', 10);
$pdf->Cell(200, 5, '', 0, 0);
$pdf->Cell(70, 5, 'Mengetahui, Panitia PPDB', 0, 1, 'C');
$pdf->Ln(12);
$pdf->SetFont('Times', 'B', 10);
$pdf->Cell(200, 5, '', 0, 0);
$pdf->Cell(70, 5, current_user()['nama'] ?? 'Administrator', 0, 1, 'C');

$mode = ($_GET['download'] ?? '') === '1' ? 'D' : 'I';
$pdf->Output($mode, 'Laporan-PPDB-SMK-Nusantara.pdf');
