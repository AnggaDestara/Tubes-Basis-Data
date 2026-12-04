<?php
require_once __DIR__ . '/includes/functions.php';
require_role('peserta');
$uid = (int)$_SESSION['user']['id'];

$s = $pdo->prepare("SELECT r.*, ev.nama_event, ev.waktu_mulai, ev.lokasi, t.kode_tiket, t.status AS status_tiket
    FROM registrasi r
    JOIN events ev ON ev.event_id=r.event_id
    LEFT JOIN tiket t ON t.id_registrasi=r.id_registrasi
    WHERE r.user_id=? ORDER BY r.tgl_registrasi DESC");
$s->execute([$uid]);
$regs = $s->fetchAll();

$s = $pdo->prepare("SELECT b.*, ev.nama_event FROM booth b JOIN events ev ON ev.event_id=b.event_id WHERE b.user_id=? ORDER BY ev.waktu_mulai");
$s->execute([$uid]);
$booths = $s->fetchAll();

$s = $pdo->prepare("SELECT k.*, kp.nama_kompetisi, ev.nama_event,
    (SELECT AVG(sc.total_nilai) FROM score sc WHERE sc.id_karya=k.id_karya) AS rata
    FROM pengumpulan_karya k
    JOIN registrasi r ON r.id_registrasi=k.id_registrasi
    JOIN kompetisi kp ON kp.id_kompetisi=k.id_kompetisi
    JOIN events ev ON ev.event_id=kp.event_id
    WHERE r.user_id=? ORDER BY k.waktu_submit DESC");
$s->execute([$uid]);
$karya = $s->fetchAll();

$title = 'Tiket Saya';
include __DIR__ . '/includes/header.php';
?>
<h2>Tiket &amp; Aktivitas Saya</h2>

<div class="section">
  <h3>Registrasi dan Tiket</h3>
  <div class="table-wrap"><table>
    <tr><th>Event</th><th>Waktu</th><th>Lokasi</th><th>Registrasi</th><th>Kode Tiket</th><th>Status Tiket</th></tr>
    <?php foreach ($regs as $r): ?>
    <tr>
      <td><a href="<?= BASE_URL ?>/event_detail.php?id=<?= $r['event_id'] ?>"><?= e($r['nama_event']) ?></a></td>
      <td><?= tanggal($r['waktu_mulai']) ?></td><td><?= e($r['lokasi']) ?></td>
      <td><?= badge($r['status']) ?></td>
      <td><b><?= e($r['kode_tiket']) ?></b></td>
      <td><?= $r['status_tiket'] ? badge($r['status_tiket']) : '-' ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$regs): ?><tr><td colspan="6">Belum ada registrasi.</td></tr><?php endif; ?>
  </table></div>
</div>

<div class="section">
  <h3>Booth yang Saya Pesan</h3>
  <div class="table-wrap"><table>
    <tr><th>Event</th><th>Booth</th><th>Tipe</th><th>Harga</th></tr>
    <?php foreach ($booths as $b): ?>
      <tr><td><?= e($b['nama_event']) ?></td><td><?= e($b['nama_booth']) ?></td><td><?= e($b['tipe_booth']) ?></td><td><?= rupiah($b['harga']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$booths): ?><tr><td colspan="4">Belum ada booth yang dipesan.</td></tr><?php endif; ?>
  </table></div>
</div>

<div class="section">
  <h3>Karya yang Saya Kirim</h3>
  <div class="table-wrap"><table>
    <tr><th>Kompetisi</th><th>Judul Karya</th><th>Dikirim</th><th>Nilai Rata-rata</th><th>Aksi</th></tr>
    <?php foreach ($karya as $k): ?>
      <tr><td><?= e($k['nama_kompetisi']) ?><br><span class="muted"><?= e($k['nama_event']) ?></span></td>
          <td><?= e($k['judul_karya']) ?></td><td><?= tanggal($k['waktu_submit']) ?></td>
          <td><?= $k['rata'] !== null ? number_format($k['rata'], 2) : 'Belum dinilai' ?></td>
          <td><a class="btn sm gray" href="<?= BASE_URL ?>/karya.php?id=<?= $k['id_kompetisi'] ?>">Detail</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$karya): ?><tr><td colspan="5">Belum ada karya yang dikirim.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
