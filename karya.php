<?php
require_once __DIR__ . '/includes/functions.php';
require_role('peserta');
$uid = (int)$_SESSION['user']['id'];
$idk = (int)($_GET['id'] ?? 0);

$s = $pdo->prepare("SELECT kp.*, ev.nama_event FROM kompetisi kp JOIN events ev ON ev.event_id=kp.event_id WHERE kp.id_kompetisi=?");
$s->execute([$idk]);
$komp = $s->fetch();
if (!$komp) { http_response_code(404); die('Kompetisi tidak ditemukan.'); }

$s = $pdo->prepare("SELECT * FROM registrasi WHERE event_id=? AND user_id=? AND status='terdaftar'");
$s->execute([$komp['event_id'], $uid]);
$reg = $s->fetch();
if (!$reg) {
    flash('Anda harus terdaftar di event ini untuk mengirim karya.', 'error');
    redirect('/event_detail.php?id=' . $komp['event_id']);
}

$s = $pdo->prepare("SELECT * FROM pengumpulan_karya WHERE id_registrasi=? AND id_kompetisi=?");
$s->execute([$reg['id_registrasi'], $idk]);
$karya = $s->fetch();
$tutup = strtotime($komp['deadline']) < time();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($tutup) {
        $errors[] = 'Deadline pengumpulan sudah lewat.';
    } else {
        $judul = post('judul_karya');
        if ($judul === '') $errors[] = 'Judul karya wajib diisi.';

        $newFile = null;
        $f = $_FILES['file_karya'] ?? null;
        if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($f['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Upload gagal (kode ' . $f['error'] . '). Pastikan ukuran file tidak lebih dari 2 MB.';
            } elseif ($f['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Ukuran file maksimal 2 MB.';
            } else {
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['pdf','zip','jpg','jpeg','png','doc','docx','ppt','pptx'], true)) {
                    $errors[] = 'Format file tidak diizinkan (pdf, zip, jpg, png, doc, docx, ppt, pptx).';
                } else {
                    $newFile = ['ext' => $ext, 'tmp' => $f['tmp_name']];
                }
            }
        } elseif (!$karya) {
            $errors[] = 'File karya wajib diunggah.';
        }

        $fileName = $karya['file_karya'] ?? '';
        if (!$errors && $newFile) {
            $name = bin2hex(random_bytes(10)) . '.' . $newFile['ext'];
            if (move_uploaded_file($newFile['tmp'], UPLOAD_DIR . $name)) {
                if ($fileName !== '' && is_file(UPLOAD_DIR . basename($fileName))) @unlink(UPLOAD_DIR . basename($fileName));
                $fileName = $name;
            } else {
                $errors[] = 'Gagal menyimpan file ke server.';
            }
        }

        if (!$errors) {
            if ($karya) {
                $pdo->prepare("UPDATE pengumpulan_karya SET judul_karya=?, file_karya=?, waktu_submit=NOW() WHERE id_karya=?")
                    ->execute([$judul, $fileName, $karya['id_karya']]);
            } else {
                $pdo->prepare("INSERT INTO pengumpulan_karya (id_registrasi,id_kompetisi,judul_karya,file_karya) VALUES (?,?,?,?)")
                    ->execute([$reg['id_registrasi'], $idk, $judul, $fileName]);
            }
            flash('Karya berhasil dikirim.');
            redirect('/karya.php?id=' . $idk);
        }
    }
}

$title = 'Kirim Karya';
include __DIR__ . '/includes/header.php';
?>
<div class="card">
  <h2><?= e($komp['nama_kompetisi']) ?></h2>
  <p class="muted"><?= e($komp['nama_event']) ?> | Deadline: <?= tanggal($komp['deadline']) ?> | Hadiah: <?= e($komp['prize']) ?></p>
  <p><?= nl2br(e($komp['deskripsi'])) ?></p>

  <?php if ($karya): ?>
    <div class="alert success">Karya terkirim: <b><?= e($karya['judul_karya']) ?></b> pada <?= tanggal($karya['waktu_submit']) ?>.
      <a href="<?= BASE_URL ?>/uploads/<?= e($karya['file_karya']) ?>" target="_blank">Lihat file</a></div>
  <?php endif; ?>

  <?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>

  <?php if ($tutup): ?>
    <span class="badge gray">Pengumpulan karya sudah ditutup</span>
  <?php else: ?>
    <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
      <label>Judul Karya</label>
      <input type="text" name="judul_karya" value="<?= e($_POST['judul_karya'] ?? ($karya['judul_karya'] ?? '')) ?>" required>
      <label>File Karya <?= $karya ? '(kosongkan jika tidak ingin mengganti file)' : '' ?></label>
      <input type="file" name="file_karya">
      <p class="muted">Format: pdf, zip, jpg, png, doc, docx, ppt, pptx. Maksimal 2 MB.</p>
      <button class="btn"><?= $karya ? 'Perbarui Karya' : 'Kirim Karya' ?></button>
    </form>
  <?php endif; ?>
</div>
<p><a href="<?= BASE_URL ?>/event_detail.php?id=<?= $komp['event_id'] ?>">&larr; Kembali ke event</a></p>
<?php include __DIR__ . '/includes/footer.php'; ?>
