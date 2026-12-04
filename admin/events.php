<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pdo->prepare("DELETE FROM events WHERE event_id=?")->execute([(int)($_POST['id'] ?? 0)]);
    flash('Event dihapus beserta data jadwal, booth, kompetisi, dan registrasinya.');
    redirect('/admin/events.php');
}

$events = $pdo->query("SELECT ev.*, k.nama_kategori,
    (SELECT COUNT(*) FROM registrasi r WHERE r.event_id=ev.event_id AND r.status='terdaftar') AS terdaftar
    FROM events ev JOIN kategori k ON k.id_kategori=ev.id_kategori
    ORDER BY ev.waktu_mulai DESC")->fetchAll();

$title = 'Kelola Event';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/_menu.php';
?>
<h2>Kelola Event <a class="btn sm" href="event_form.php">+ Tambah</a></h2>
<div class="table-wrap"><table>
  <tr><th>Event</th><th>Kategori</th><th>Waktu</th><th>Peserta</th><th>Status</th><th>Aksi</th></tr>
  <?php foreach ($events as $ev): ?>
  <tr>
    <td><?= e($ev['nama_event']) ?></td>
    <td><?= e($ev['nama_kategori']) ?></td>
    <td><?= tanggal($ev['waktu_mulai']) ?></td>
    <td><?= $ev['terdaftar'] ?> / <?= $ev['kuota'] ?></td>
    <td><?= badge($ev['status']) ?></td>
    <td><div class="actions">
      <a class="btn sm" href="event_manage.php?id=<?= $ev['event_id'] ?>">Kelola</a>
      <a class="btn sm gray" href="registrasi.php?event_id=<?= $ev['event_id'] ?>">Registrasi</a>
      <a class="btn sm gray" href="event_form.php?id=<?= $ev['event_id'] ?>">Edit</a>
      <form method="post" class="inline" onsubmit="return confirm('Hapus event ini beserta seluruh datanya?')">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $ev['event_id'] ?>">
        <button class="btn sm danger">Hapus</button>
      </form>
    </div></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$events): ?><tr><td colspan="6">Belum ada event.</td></tr><?php endif; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
