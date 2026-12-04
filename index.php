<?php
require_once __DIR__ . '/includes/functions.php';

$q   = trim($_GET['q'] ?? '');
$cat = (int)($_GET['kategori'] ?? 0);

$sql = "SELECT ev.*, k.nama_kategori,
        (SELECT COUNT(*) FROM registrasi r WHERE r.event_id=ev.event_id AND r.status='terdaftar') AS terdaftar
        FROM events ev
        JOIN kategori k ON k.id_kategori=ev.id_kategori
        WHERE ev.status='published' AND ev.nama_event LIKE ?";
$params = ["%$q%"];
if ($cat) { $sql .= " AND ev.id_kategori=?"; $params[] = $cat; }
$sql .= " ORDER BY ev.waktu_mulai ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();
$kategori = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();

$title = 'Daftar Event';
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <h1>Temukan &amp; Ikuti Event Kampus</h1>
  <p>Seminar, workshop, expo dengan booth, hingga kompetisi. Daftar, dapatkan tiket, pesan booth, dan kirim karya Anda di satu tempat.</p>
</section>
<h2>Event</h2>
<form method="get" class="row">
  <div><input type="text" name="q" placeholder="Cari event..." value="<?= e($q) ?>"></div>
  <div>
    <select name="kategori">
      <option value="0">Semua kategori</option>
      <?php foreach ($kategori as $k): ?>
        <option value="<?= $k['id_kategori'] ?>" <?= $cat == $k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div style="flex:0"><button class="btn">Cari</button></div>
</form>

<div class="grid">
<?php foreach ($events as $ev):
    $sisa = $ev['kuota'] - $ev['terdaftar'];
    $selesai = strtotime($ev['waktu_selesai']) < time();
?>
  <div class="card">
    <span class="badge"><?= e($ev['nama_kategori']) ?></span>
    <h3><a href="<?= BASE_URL ?>/event_detail.php?id=<?= $ev['event_id'] ?>"><?= e($ev['nama_event']) ?></a></h3>
    <p>
      <?= tanggal($ev['waktu_mulai']) ?><br>
      <?= e($ev['lokasi']) ?>
    </p>
    <?php if ($selesai): ?>
      <span class="badge gray">Event selesai</span>
    <?php else: ?>
      <span class="badge <?= $sisa > 0 ? 'green' : 'red' ?>"><?= $sisa > 0 ? "Sisa kuota: $sisa" : 'Kuota penuh' ?></span>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$events): ?><p>Belum ada event yang tersedia.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
