<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('juri');
$jid = (int)$_SESSION['user']['id'];

$s = $pdo->prepare("SELECT t.id_tugas, kp.nama_kompetisi, kp.deadline, ev.nama_event,
    (SELECT COUNT(*) FROM pengumpulan_karya k WHERE k.id_kompetisi=kp.id_kompetisi) AS jml_karya,
    (SELECT COUNT(*) FROM score sc WHERE sc.id_tugas=t.id_tugas) AS jml_dinilai
    FROM tugas_juri t
    JOIN kompetisi kp ON kp.id_kompetisi=t.id_kompetisi
    JOIN events ev ON ev.event_id=kp.event_id
    WHERE t.id_juri=? ORDER BY kp.deadline");
$s->execute([$jid]);
$tugas = $s->fetchAll();

$title = 'Penilaian Juri';
include __DIR__ . '/../includes/header.php';
?>
<h2>Tugas Penilaian</h2>
<div class="table-wrap"><table>
  <tr><th>Kompetisi</th><th>Event</th><th>Deadline</th><th>Karya Masuk</th><th>Sudah Dinilai</th><th>Aksi</th></tr>
  <?php foreach ($tugas as $t): ?>
  <tr>
    <td><?= e($t['nama_kompetisi']) ?></td><td><?= e($t['nama_event']) ?></td><td><?= tanggal($t['deadline']) ?></td>
    <td><?= $t['jml_karya'] ?></td><td><?= $t['jml_dinilai'] ?> / <?= $t['jml_karya'] ?></td>
    <td><a class="btn sm" href="<?= BASE_URL ?>/juri/nilai.php?tugas=<?= $t['id_tugas'] ?>">Nilai</a></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$tugas): ?><tr><td colspan="6">Belum ada tugas penilaian untuk Anda.</td></tr><?php endif; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
