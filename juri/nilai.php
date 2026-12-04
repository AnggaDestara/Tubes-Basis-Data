<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('juri');
$jid = (int)$_SESSION['user']['id'];
$idt = (int)($_GET['tugas'] ?? 0);

$s = $pdo->prepare("SELECT t.*, kp.nama_kompetisi, kp.deadline, ev.nama_event
    FROM tugas_juri t
    JOIN kompetisi kp ON kp.id_kompetisi=t.id_kompetisi
    JOIN events ev ON ev.event_id=kp.event_id
    WHERE t.id_tugas=? AND t.id_juri=?");
$s->execute([$idt, $jid]);
$tugas = $s->fetch();
if (!$tugas) { http_response_code(404); die('Tugas penilaian tidak ditemukan.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ik = (int)($_POST['id_karya'] ?? 0);
    $nilai = $_POST['nilai'] ?? '';
    if (!is_numeric($nilai) || $nilai < 0 || $nilai > 100) {
        flash('Nilai harus berupa angka 0 sampai 100.', 'error');
    } else {
        $cek = $pdo->prepare("SELECT id_karya FROM pengumpulan_karya WHERE id_karya=? AND id_kompetisi=?");
        $cek->execute([$ik, $tugas['id_kompetisi']]);
        if (!$cek->fetch()) {
            flash('Karya tidak ditemukan pada kompetisi ini.', 'error');
        } else {
            $nilai = (float)$nilai;
            $pdo->prepare("INSERT INTO score (id_tugas,id_karya,id_juri,total_nilai) VALUES (?,?,?,?)
                           ON DUPLICATE KEY UPDATE total_nilai=?, tgl_nilai=NOW()")
                ->execute([$idt, $ik, $jid, $nilai, $nilai]);
            flash('Nilai tersimpan.');
        }
    }
    redirect('/juri/nilai.php?tugas=' . $idt);
}

$s = $pdo->prepare("SELECT k.id_karya, k.judul_karya, k.file_karya, k.waktu_submit, p.nama, sc.total_nilai
    FROM pengumpulan_karya k
    JOIN registrasi r ON r.id_registrasi=k.id_registrasi
    JOIN peserta p ON p.user_id=r.user_id
    LEFT JOIN score sc ON sc.id_karya=k.id_karya AND sc.id_tugas=?
    WHERE k.id_kompetisi=? ORDER BY k.waktu_submit");
$s->execute([$idt, $tugas['id_kompetisi']]);
$karya = $s->fetchAll();

$title = 'Nilai Karya';
include __DIR__ . '/../includes/header.php';
?>
<h2>Penilaian: <?= e($tugas['nama_kompetisi']) ?></h2>
<p class="muted"><?= e($tugas['nama_event']) ?> | Deadline: <?= tanggal($tugas['deadline']) ?></p>
<div class="table-wrap"><table>
  <tr><th>Peserta</th><th>Judul Karya</th><th>Dikirim</th><th>File</th><th>Nilai (0-100)</th></tr>
  <?php foreach ($karya as $k): ?>
  <tr>
    <td><?= e($k['nama']) ?></td><td><?= e($k['judul_karya']) ?></td><td><?= tanggal($k['waktu_submit']) ?></td>
    <td><a href="<?= BASE_URL ?>/uploads/<?= e($k['file_karya']) ?>" target="_blank">Buka</a></td>
    <td>
      <form method="post" class="inline-form"><?= csrf_field() ?>
        <input type="hidden" name="id_karya" value="<?= $k['id_karya'] ?>">
        <input class="nilai-input" type="number" name="nilai" min="0" max="100" step="0.01" value="<?= $k['total_nilai'] !== null ? e($k['total_nilai']) : '' ?>" required>
        <button class="btn sm">Simpan</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$karya): ?><tr><td colspan="5">Belum ada karya yang masuk.</td></tr><?php endif; ?>
</table></div>
<p><a href="<?= BASE_URL ?>/juri/index.php">&larr; Kembali</a></p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
