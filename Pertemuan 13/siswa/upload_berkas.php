<?php
require __DIR__.'/_init.php';
$pageTitle='Upload Berkas & Pas Foto';
if(!$profil){flash('warning','Lengkapi biodata terlebih dahulu.');redirect('/siswa/biodata.php');}
$q=$pdo->prepare('SELECT * FROM pendaftaran WHERE id_siswa=? ORDER BY id_pendaftaran DESC LIMIT 1');$q->execute([$profil['id_siswa']]);$p=$q->fetch();
if(!$p){flash('warning','Buat pendaftaran terlebih dahulu.');redirect('/siswa/pendaftaran.php');}

$allowed=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','pdf'=>'application/pdf'];
$types=['Pas Foto'=>'Pas Foto (3x4)','KK'=>'Kartu Keluarga','Akta'=>'Akta Kelahiran','Rapor'=>'Rapor'];
$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $jenis=$_POST['jenis_berkas']??'';
 if(!isset($types[$jenis]))$error='Jenis dokumen tidak valid.';
 elseif(empty($_FILES['dokumen'])||$_FILES['dokumen']['error']!==UPLOAD_ERR_OK)$error='Pilih file yang berhasil diunggah.';
 else{
  $f=$_FILES['dokumen'];$ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
  $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  if($f['size']>2*1024*1024)$error='Ukuran file maksimal 2 MB.';
  elseif(!isset($allowed[$ext])||$allowed[$ext]!==$mime)$error='Format file harus JPG, JPEG, PNG, atau PDF.';
  elseif($jenis==='Pas Foto' && !in_array($mime,['image/jpeg','image/png'],true))$error='Pas Foto 3x4 wajib berformat gambar JPG/JPEG atau PNG.';
  else{
   $dir=__DIR__.'/../storage/berkas';if(!is_dir($dir))mkdir($dir,0750,true);
   $safe=bin2hex(random_bytes(16)).'.'.$ext;$dest=$dir.'/'.$safe;
   if(move_uploaded_file($f['tmp_name'],$dest)){
    $stmt=$pdo->prepare('INSERT INTO berkas (id_pendaftaran,jenis_berkas,nama_file,nama_asli,mime_type,ukuran) VALUES (?,?,?,?,?,?)');
    $stmt->execute([$p['id_pendaftaran'],$jenis,$safe,basename($f['name']),$mime,$f['size']]);
    flash('success','Berkas berhasil diunggah.');redirect('/siswa/upload_berkas.php');
   }else $error='Gagal menyimpan file.';
  }
 }
}

$list=$pdo->prepare('SELECT * FROM berkas WHERE id_pendaftaran=? ORDER BY tanggal_upload DESC, id_berkas DESC');$list->execute([$p['id_pendaftaran']]);$berkas=$list->fetchAll();
$pasFoto = null;
foreach($berkas as $b){ if($b['jenis_berkas']==='Pas Foto'){ $pasFoto=$b; break; } }

include __DIR__.'/../includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="card p-4">
      <h1 class="h3 fw-bold">Upload Pas Foto 3x4 & Dokumen Persyaratan</h1>
      <p class="text-secondary">Pas Foto wajib format JPG/JPEG/PNG (rasio 3x4). Dokumen lain mendukung PDF. Maksimal 2 MB.</p>
      <?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data" class="row g-3">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="col-md-5">
          <label class="form-label">Jenis berkas</label>
          <select class="form-select" name="jenis_berkas" id="jenisBerkas" required>
            <?php foreach($types as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-7">
          <label class="form-label">Pilih file</label>
          <input class="form-control" type="file" name="dokumen" id="inputDokumen" accept=".jpg,.jpeg,.png,.pdf" required>
        </div>
        <div class="col-12">
          <button class="btn btn-primary">Upload Berkas</button>
        </div>
      </form>
      <hr>
      <h2 class="h5">Riwayat Berkas Terunggah</h2>
      <div class="table-responsive">
        <table class="table table-striped align-middle">
          <thead><tr><th>Jenis</th><th>Nama File Asli</th><th>Ukuran</th><th>Tanggal Upload</th></tr></thead>
          <tbody>
          <?php foreach($berkas as $b): ?>
            <tr>
              <td><?= e($types[$b['jenis_berkas']]??$b['jenis_berkas']) ?></td>
              <td><?= e($b['nama_asli']) ?></td>
              <td><?= number_format($b['ukuran']/1024, 1) ?> KB</td>
              <td><?= e($b['tanggal_upload']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if(!$berkas): ?><tr><td colspan="4" class="text-secondary">Belum ada berkas yang diunggah.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card p-4 text-center">
      <h2 class="h5 fw-bold mb-3">Preview Pas Foto 3x4</h2>
      <div class="mx-auto border rounded overflow-hidden bg-light d-flex align-items-center justify-content-center" style="width:150px;height:200px;">
        <?php if($pasFoto): ?>
          <img id="previewFoto" src="foto.php?id=<?= (int)$pasFoto['id_berkas'] ?>" alt="Pas Foto 3x4" style="width:100%;height:100%;object-fit:cover;">
        <?php else: ?>
          <img id="previewFoto" src="" alt="Preview" class="d-none" style="width:100%;height:100%;object-fit:cover;">
          <span id="placeholderFoto" class="text-secondary small px-2">Belum ada pas foto 3x4</span>
        <?php endif; ?>
      </div>
      <p class="small text-secondary mt-3 mb-0">Ukuran standar 3x4 cm (rasio 3:4). Foto terbaru otomatis tampil pada kartu & data siswa.</p>
    </div>
  </div>
</div>
<script>
document.getElementById('inputDokumen').addEventListener('change', function(e) {
  const file = e.target.files[0];
  if (file && file.type.startsWith('image/')) {
    const img = document.getElementById('previewFoto');
    const ph = document.getElementById('placeholderFoto');
    img.src = URL.createObjectURL(file);
    img.classList.remove('d-none');
    if (ph) ph.classList.add('d-none');
  }
});
</script>
<?php include __DIR__.'/../includes/footer.php'; ?>
