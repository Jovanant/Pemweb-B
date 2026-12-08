<?php
/**
 * Cetak Kartu Bukti Pendaftaran PPDB dalam format PDF menggunakan FPDF (Pertemuan 14).
 */
require __DIR__ . '/_init.php';
require __DIR__ . '/../libs/fpdf.php';
date_default_timezone_set('Asia/Jakarta');

if (!$profil) {
    flash('warning', 'Lengkapi biodata terlebih dahulu.');
    redirect('/siswa/biodata.php');
}

$q = $pdo->prepare('SELECT p.*, j.nama_jurusan, j.kode_jurusan
                    FROM pendaftaran p
                    JOIN jurusan j ON j.id_jurusan = p.id_jurusan
                    WHERE p.id_siswa = ?
                    ORDER BY p.id_pendaftaran DESC LIMIT 1');
$q->execute([$profil['id_siswa']]);
$p = $q->fetch();

if (!$p) {
    flash('warning', 'Belum ada data pendaftaran.');
    redirect('/siswa/pendaftaran.php');
}

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();

$pdf->SetFont('Times', 'B', 16);
$pdf->Cell(185, 8, 'SMK NUSANTARA', 0, 1, 'C');
$pdf->SetFont('Times', '', 12);
$pdf->Cell(185, 6, 'KARTU BUKTI PENDAFTARAN PPDB ONLINE', 0, 1, 'C');
$pdf->Ln(6);

$fields = [
    'Nomor Pendaftaran' => $p['nomor_pendaftaran'],
    'Tahun Ajaran'      => $p['tahun_ajaran'],
    'Tanggal Daftar'    => $p['tanggal_daftar'],
    'NISN'              => $profil['nisn'],
    'Nama Lengkap'      => $profil['nama_lengkap'],
    'Jenis Kelamin'     => $profil['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan',
    'Tempat, Tgl Lahir' => ($profil['tempat_lahir'] ?: '-') . ', ' . $profil['tanggal_lahir'],
    'Asal Sekolah'      => $profil['asal_sekolah'],
    'Nomor HP'          => $profil['no_hp'],
    'Alamat'            => $profil['alamat'],
    'Pilihan Jurusan'   => $p['kode_jurusan'] . ' - ' . $p['nama_jurusan'],
    'Status Seleksi'    => strtoupper($p['status']),
];

foreach ($fields as $label => $val) {
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->Cell(55, 8, $label, 1, 0, 'L');
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->Cell(130, 8, (string)$val, 1, 1, 'L');
}

$pdf->Ln(10);
$pdf->SetFont('Times', '', 10);
$pdf->Cell(185, 5, 'Dicetak pada: ' . date('d-m-Y H:i') . ' WIB', 0, 1, 'L');
$pdf->Cell(185, 5, 'Simpan kartu bukti pendaftaran ini sebagai syarat daftar ulang.', 0, 1, 'L');

$pdf->Output('I', 'Kartu-PPDB-' . $p['nomor_pendaftaran'] . '.pdf');
