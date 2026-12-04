<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$n = function ($sql) use ($pdo) { return $pdo->query($sql)->fetchColumn(); };
$stat = [
  'Total Event'        => $n("SELECT COUNT(*) FROM events"),
  'Peserta'            => $n("SELECT COUNT(*) FROM peserta WHERE role='peserta'"),
  'Registrasi Aktif'   => $n("SELECT COUNT(*) FROM registrasi WHERE status='terdaftar'"),
  'Tiket Terpakai'     => $n("SELECT COUNT(*) FROM tiket WHERE status='terpakai'"),
  'Booth Dipesan'      => $n("SELECT COUNT(*) FROM booth WHERE status='dipesan'"),
  'Karya Masuk'        => $n("SELECT COUNT(*) FROM pengumpulan_karya"),
];
$recent = $pdo->query("SELECT r.tgl_registrasi, p.nama, ev.nama_event, t.kode_tiket
    FROM registrasi r
    JOIN peserta p ON p.user_id=r.user_id
    JOIN events ev ON ev.event_id=r.event_id
    LEFT JOIN tiket t ON t.id_registrasi=r.id_registrasi
    WHERE r.status='terdaftar' ORDER BY r.tgl_registrasi DESC LIMIT 5")->fetchAll();

$title = 'Dashboard Admin';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/_menu.php';
?>
<h2>Dashboard</h2>
<div class="stats">
<?php foreach ($stat as $label => $val): ?>
  <div class="stat"><b><?= $val ?></b><?= e($label) ?></div>
<?php endforeach; ?>
</div>
<h3>Registrasi Terbaru</h3>
<div class="table-wrap"><table>
  <tr><th>Nama</th><th>Event</th><th>Kode Tiket</th><th>Waktu</th></tr>
  <?php foreach ($recent as $r): ?>
    <tr><td><?= e($r['nama']) ?></td><td><?= e($r['nama_event']) ?></td><td><?= e($r['kode_tiket']) ?></td><td><?= tanggal($r['tgl_registrasi']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$recent): ?><tr><td colspan="4">Belum ada registrasi.</td></tr><?php endif; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
