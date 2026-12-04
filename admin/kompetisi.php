<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare("SELECT kp.*, ev.nama_event FROM kompetisi kp JOIN events ev ON ev.event_id=kp.event_id WHERE kp.id_kompetisi=?");
$s->execute([$id]);
$komp = $s->fetch();
if (!$komp) die('Kompetisi tidak ditemukan.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';
    try {
        if ($a === 'add_juri') {
            $cek = $pdo->prepare("SELECT user_id FROM peserta WHERE user_id=? AND role='juri'");
            $cek->execute([(int)($_POST['id_juri'] ?? 0)]);
            if (!$cek->fetch()) { flash('Pengguna yang dipilih bukan juri.', 'error'); }
            else {
                $pdo->prepare("INSERT INTO tugas_juri (id_kompetisi,id_juri) VALUES (?,?)")->execute([$id, (int)$_POST['id_juri']]);
                flash('Juri ditugaskan.');
            }
        } elseif ($a === 'del_juri') {
            $pdo->prepare("DELETE FROM tugas_juri WHERE id_tugas=? AND id_kompetisi=?")->execute([(int)$_POST['id'], $id]);
            flash('Penugasan juri dihapus.');
        }
    } catch (PDOException $ex) {
        flash('Gagal: juri tersebut sudah ditugaskan.', 'error');
    }
    redirect('/admin/kompetisi.php?id=' . $id);
}

$s = $pdo->prepare("SELECT t.id_tugas, p.nama, p.email,
    (SELECT COUNT(*) FROM score sc WHERE sc.id_tugas=t.id_tugas) AS jml_nilai
    FROM tugas_juri t JOIN peserta p ON p.user_id=t.id_juri WHERE t.id_kompetisi=?");
$s->execute([$id]);
$juriDitugaskan = $s->fetchAll();

$s = $pdo->prepare("SELECT user_id, nama, email FROM peserta WHERE role='juri'
    AND user_id NOT IN (SELECT id_juri FROM tugas_juri WHERE id_kompetisi=?) ORDER BY nama");
$s->execute([$id]);
$juriTersedia = $s->fetchAll();

$s = $pdo->prepare("SELECT k.judul_karya, k.file_karya, k.waktu_submit, p.nama,
    (SELECT AVG(sc.total_nilai) FROM score sc WHERE sc.id_karya=k.id_karya) AS rata,
    (SELECT COUNT(*) FROM score sc WHERE sc.id_karya=k.id_karya) AS jml_nilai
    FROM pengumpulan_karya k
    JOIN registrasi r ON r.id_registrasi=k.id_registrasi
    JOIN peserta p ON p.user_id=r.user_id
    WHERE k.id_kompetisi=? ORDER BY rata DESC, k.waktu_submit");
$s->execute([$id]);
$karya = $s->fetchAll();

$title = 'Juri & Hasil Kompetisi';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/_menu.php';
?>
<h2><?= e($komp['nama_kompetisi']) ?></h2>
<p class="muted"><?= e($komp['nama_event']) ?> | Deadline: <?= tanggal($komp['deadline']) ?> |
  <a href="event_manage.php?id=<?= $komp['event_id'] ?>">&larr; Kembali</a></p>

<div class="section">
  <h3>Juri yang Ditugaskan</h3>
  <?php if ($juriTersedia): ?>
  <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="add_juri">
    <select name="id_juri">
      <?php foreach ($juriTersedia as $j): ?>
        <option value="<?= $j['user_id'] ?>"><?= e($j['nama']) ?> (<?= e($j['email']) ?>)</option>
      <?php endforeach; ?>
    </select>
    <button class="btn">Tugaskan</button>
  </form>
  <?php else: ?>
    <p class="muted">Tidak ada akun juri yang tersedia. Ubah role pengguna menjadi <b>juri</b> di menu Pengguna.</p>
  <?php endif; ?>
  <div class="table-wrap"><table>
    <tr><th>Nama</th><th>Email</th><th>Karya Dinilai</th><th>Aksi</th></tr>
    <?php foreach ($juriDitugaskan as $j): ?>
      <tr><td><?= e($j['nama']) ?></td><td><?= e($j['email']) ?></td><td><?= $j['jml_nilai'] ?></td>
          <td><form method="post" class="inline" onsubmit="return confirm('Hapus penugasan juri?')"><?= csrf_field() ?>
            <input type="hidden" name="action" value="del_juri"><input type="hidden" name="id" value="<?= $j['id_tugas'] ?>">
            <button class="btn sm danger">Hapus</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$juriDitugaskan): ?><tr><td colspan="4">Belum ada juri yang ditugaskan.</td></tr><?php endif; ?>
  </table></div>
</div>

<div class="section">
  <h3>Karya dan Peringkat</h3>
  <div class="table-wrap"><table>
    <tr><th>#</th><th>Peserta</th><th>Judul Karya</th><th>Dikirim</th><th>File</th><th>Nilai Rata-rata</th><th>Dinilai Oleh</th></tr>
    <?php foreach ($karya as $i => $k): ?>
      <tr><td><?= $i + 1 ?></td><td><?= e($k['nama']) ?></td><td><?= e($k['judul_karya']) ?></td><td><?= tanggal($k['waktu_submit']) ?></td>
          <td><a href="<?= BASE_URL ?>/uploads/<?= e($k['file_karya']) ?>" target="_blank">Buka</a></td>
          <td><?= $k['rata'] !== null ? '<b>' . number_format($k['rata'], 2) . '</b>' : '-' ?></td><td><?= $k['jml_nilai'] ?> juri</td></tr>
    <?php endforeach; ?>
    <?php if (!$karya): ?><tr><td colspan="7">Belum ada karya yang masuk.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
