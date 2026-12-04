<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$id = (int)($_GET['event_id'] ?? 0);
$s = $pdo->prepare("SELECT * FROM events WHERE event_id=?");
$s->execute([$id]);
$event = $s->fetch();
if (!$event) die('Event tidak ditemukan.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['aktif', 'terpakai'], true)) {
        $st = $pdo->prepare("UPDATE tiket t JOIN registrasi r ON r.id_registrasi=t.id_registrasi
            SET t.status=? WHERE t.id_tiket=? AND r.event_id=? AND r.status='terdaftar'");
        $st->execute([$status, (int)($_POST['id_tiket'] ?? 0), $id]);
        flash($status === 'terpakai' ? 'Tiket ditandai sudah dipakai (check-in).' : 'Tiket dikembalikan menjadi aktif.');
    }
    redirect('/admin/registrasi.php?event_id=' . $id);
}

$s = $pdo->prepare("SELECT r.status AS status_reg, r.tgl_registrasi, p.nama, p.email, t.id_tiket, t.kode_tiket, t.status AS status_tiket
    FROM registrasi r
    JOIN peserta p ON p.user_id=r.user_id
    LEFT JOIN tiket t ON t.id_registrasi=r.id_registrasi
    WHERE r.event_id=? ORDER BY r.tgl_registrasi");
$s->execute([$id]);
$rows = $s->fetchAll();

$title = 'Registrasi Event';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/_menu.php';
?>
<h2>Registrasi: <?= e($event['nama_event']) ?></h2>
<p class="muted"><a href="events.php">&larr; Kembali ke daftar event</a></p>
<div class="table-wrap"><table>
  <tr><th>#</th><th>Nama</th><th>Email</th><th>Waktu Daftar</th><th>Registrasi</th><th>Kode Tiket</th><th>Status Tiket</th><th>Check-in</th></tr>
  <?php foreach ($rows as $i => $r): ?>
  <tr>
    <td><?= $i + 1 ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['email']) ?></td><td><?= tanggal($r['tgl_registrasi']) ?></td>
    <td><?= badge($r['status_reg']) ?></td><td><b><?= e($r['kode_tiket']) ?></b></td>
    <td><?= $r['status_tiket'] ? badge($r['status_tiket']) : '-' ?></td>
    <td>
      <?php if ($r['status_reg'] === 'terdaftar' && $r['id_tiket']): ?>
        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id_tiket" value="<?= $r['id_tiket'] ?>">
          <?php if ($r['status_tiket'] === 'aktif'): ?>
            <input type="hidden" name="status" value="terpakai"><button class="btn sm">Check-in</button>
          <?php else: ?>
            <input type="hidden" name="status" value="aktif"><button class="btn sm gray">Batalkan</button>
          <?php endif; ?>
        </form>
      <?php else: ?>-<?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8">Belum ada registrasi.</td></tr><?php endif; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
