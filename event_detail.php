<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT ev.*, k.nama_kategori,
    (SELECT COUNT(*) FROM registrasi r WHERE r.event_id=ev.event_id AND r.status='terdaftar') AS terdaftar
    FROM events ev JOIN kategori k ON k.id_kategori=ev.id_kategori
    WHERE ev.event_id=? AND ev.status<>'draft'");
$stmt->execute([$id]);
$event = $stmt->fetch();
if (!$event) { http_response_code(404); die('Event tidak ditemukan.'); }

$isPeserta = has_role('peserta');
$uid = $isPeserta ? (int)$_SESSION['user']['id'] : 0;
$selesai = strtotime($event['waktu_selesai']) < time();

$reg = null;
$tiket = null;
if ($isPeserta) {
    $s = $pdo->prepare("SELECT * FROM registrasi WHERE event_id=? AND user_id=?");
    $s->execute([$id, $uid]);
    $reg = $s->fetch();
    if ($reg) {
        $s = $pdo->prepare("SELECT * FROM tiket WHERE id_registrasi=?");
        $s->execute([$reg['id_registrasi']]);
        $tiket = $s->fetch();
    }
}
$terdaftarAktif = $reg && $reg['status'] === 'terdaftar';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    csrf_check();
    if (!$isPeserta) {
        flash('Hanya akun peserta yang dapat mendaftar atau memesan booth.', 'error');
        redirect('/event_detail.php?id=' . $id);
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        if ($event['status'] !== 'published' || $selesai) {
            flash('Pendaftaran sudah ditutup.', 'error');
        } elseif ($terdaftarAktif) {
            flash('Anda sudah terdaftar di event ini.', 'error');
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("SELECT event_id FROM events WHERE event_id=? FOR UPDATE")->execute([$id]);
                $c = $pdo->prepare("SELECT COUNT(*) FROM registrasi WHERE event_id=? AND status='terdaftar'");
                $c->execute([$id]);
                if ((int)$c->fetchColumn() >= (int)$event['kuota']) {
                    $pdo->rollBack();
                    flash('Maaf, kuota sudah penuh.', 'error');
                } else {
                    if ($reg) {
                        $pdo->prepare("UPDATE registrasi SET status='terdaftar', tgl_registrasi=NOW() WHERE id_registrasi=?")
                            ->execute([$reg['id_registrasi']]);
                        $pdo->prepare("UPDATE tiket SET status='aktif', tanggal=NOW() WHERE id_registrasi=?")
                            ->execute([$reg['id_registrasi']]);
                    } else {
                        $pdo->prepare("INSERT INTO registrasi (user_id,event_id,status) VALUES (?,?,'terdaftar')")
                            ->execute([$uid, $id]);
                        $idReg = $pdo->lastInsertId();
                        $pdo->prepare("INSERT INTO tiket (id_registrasi,user_id,kode_tiket,status) VALUES (?,?,?,'aktif')")
                            ->execute([$idReg, $uid, kode_tiket()]);
                    }
                    $pdo->commit();
                    flash('Pendaftaran berhasil! Tiket Anda sudah terbit.');
                }
            } catch (Exception $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash('Terjadi kesalahan saat mendaftar. Silakan coba lagi.', 'error');
            }
        }
    } elseif ($action === 'cancel') {
        if ($terdaftarAktif && $tiket && $tiket['status'] === 'aktif') {
            $pdo->prepare("UPDATE registrasi SET status='batal' WHERE id_registrasi=?")->execute([$reg['id_registrasi']]);
            $pdo->prepare("UPDATE tiket SET status='batal' WHERE id_registrasi=?")->execute([$reg['id_registrasi']]);
            flash('Pendaftaran dibatalkan.');
        } else {
            flash('Pendaftaran tidak dapat dibatalkan.', 'error');
        }
    } elseif ($action === 'book_booth') {
        $st = $pdo->prepare("UPDATE booth SET user_id=?, status='dipesan' WHERE id_booth=? AND event_id=? AND status='tersedia'");
        $st->execute([$uid, (int)($_POST['id_booth'] ?? 0), $id]);
        if ($st->rowCount() > 0) flash('Booth berhasil dipesan.');
        else flash('Booth sudah dipesan pihak lain.', 'error');
    } elseif ($action === 'cancel_booth') {
        $st = $pdo->prepare("UPDATE booth SET user_id=NULL, status='tersedia' WHERE id_booth=? AND event_id=? AND user_id=?");
        $st->execute([(int)($_POST['id_booth'] ?? 0), $id, $uid]);
        flash($st->rowCount() > 0 ? 'Pemesanan booth dibatalkan.' : 'Booth tidak ditemukan.', $st->rowCount() > 0 ? 'success' : 'error');
    }
    redirect('/event_detail.php?id=' . $id);
}

$q = $pdo->prepare("SELECT * FROM jadwal WHERE event_id=? ORDER BY tgl_aktivitas, waktu_mulai");
$q->execute([$id]);
$jadwal = $q->fetchAll();
$q = $pdo->prepare("SELECT * FROM booth WHERE event_id=? ORDER BY nama_booth");
$q->execute([$id]);
$booth = $q->fetchAll();
$q = $pdo->prepare("SELECT * FROM kompetisi WHERE event_id=? ORDER BY deadline");
$q->execute([$id]);
$kompetisi = $q->fetchAll();

$sisa = $event['kuota'] - $event['terdaftar'];
$title = $event['nama_event'];
include __DIR__ . '/includes/header.php';
?>
<div class="card">
  <span class="badge"><?= e($event['nama_kategori']) ?></span>
  <h2><?= e($event['nama_event']) ?></h2>
  <p>
    Waktu: <?= tanggal($event['waktu_mulai']) ?> s/d <?= tanggal($event['waktu_selesai']) ?><br>
    Lokasi: <?= e($event['lokasi']) ?><br>
    Peserta terdaftar: <?= $event['terdaftar'] ?> / <?= $event['kuota'] ?>
  </p>
  <p><?= nl2br(e($event['deskripsi'])) ?></p>

  <?php if (!is_login()): ?>
    <a class="btn" href="<?= BASE_URL ?>/login.php">Login untuk mendaftar</a>
  <?php elseif (!$isPeserta): ?>
    <p class="muted">Pendaftaran event hanya tersedia untuk akun peserta.</p>
  <?php elseif ($terdaftarAktif): ?>
    <?php if ($tiket): ?>
      <div class="ticket"><small>Kode Tiket Anda</small><b><?= e($tiket['kode_tiket']) ?></b> <?= badge($tiket['status']) ?></div>
    <?php endif; ?>
    <?php if ($tiket && $tiket['status'] === 'aktif'): ?>
      <form method="post"><?= csrf_field() ?>
        <input type="hidden" name="action" value="cancel">
        <button class="btn danger sm" onclick="return confirm('Batalkan pendaftaran?')">Batalkan Pendaftaran</button>
      </form>
    <?php endif; ?>
  <?php elseif ($event['status'] !== 'published' || $selesai): ?>
    <span class="badge gray">Pendaftaran ditutup</span>
  <?php elseif ($sisa <= 0): ?>
    <span class="badge red">Kuota penuh</span>
  <?php else: ?>
    <form method="post"><?= csrf_field() ?>
      <input type="hidden" name="action" value="register">
      <button class="btn">Daftar &amp; Dapatkan Tiket</button>
    </form>
  <?php endif; ?>
</div>

<?php if ($jadwal): ?>
<div class="section">
  <h3>Jadwal Acara</h3>
  <div class="table-wrap"><table>
    <tr><th>Tanggal</th><th>Waktu</th><th>Aktivitas</th><th>Lokasi</th></tr>
    <?php foreach ($jadwal as $j): ?>
      <tr><td><?= tgl($j['tgl_aktivitas']) ?></td><td><?= jam($j['waktu_mulai']) ?> - <?= jam($j['waktu_selesai']) ?></td>
          <td><?= e($j['nama_aktivitas']) ?></td><td><?= e($j['lokasi']) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
</div>
<?php endif; ?>

<?php if ($booth): ?>
<div class="section">
  <h3>Booth</h3>
  <div class="table-wrap"><table>
    <tr><th>Nama Booth</th><th>Tipe</th><th>Harga</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($booth as $b): ?>
      <tr>
        <td><?= e($b['nama_booth']) ?></td><td><?= e($b['tipe_booth']) ?></td>
        <td><?= rupiah($b['harga']) ?></td><td><?= badge($b['status']) ?></td>
        <td>
          <?php if ($isPeserta && $b['status'] === 'tersedia' && !$selesai): ?>
            <form method="post" class="inline"><?= csrf_field() ?>
              <input type="hidden" name="action" value="book_booth"><input type="hidden" name="id_booth" value="<?= $b['id_booth'] ?>">
              <button class="btn sm">Pesan</button></form>
          <?php elseif ($isPeserta && (int)$b['user_id'] === $uid): ?>
            <span class="badge green">Booth Anda</span>
            <form method="post" class="inline"><?= csrf_field() ?>
              <input type="hidden" name="action" value="cancel_booth"><input type="hidden" name="id_booth" value="<?= $b['id_booth'] ?>">
              <button class="btn danger sm" onclick="return confirm('Batalkan pemesanan booth?')">Batalkan</button></form>
          <?php else: ?>-<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (!is_login()): ?><p class="muted">Login sebagai peserta untuk memesan booth.</p><?php endif; ?>
</div>
<?php endif; ?>

<?php if ($kompetisi): ?>
<div class="section">
  <h3>Kompetisi</h3>
  <div class="grid">
  <?php foreach ($kompetisi as $kp): $tutup = strtotime($kp['deadline']) < time(); ?>
    <div class="card">
      <h3><?= e($kp['nama_kompetisi']) ?></h3>
      <p><?= nl2br(e($kp['deskripsi'])) ?></p>
      <p class="muted">Deadline: <?= tanggal($kp['deadline']) ?><br>Hadiah: <?= e($kp['prize']) ?></p>
      <?php if ($terdaftarAktif): ?>
        <a class="btn sm" href="<?= BASE_URL ?>/karya.php?id=<?= $kp['id_kompetisi'] ?>"><?= $tutup ? 'Lihat Karya' : 'Kirim Karya' ?></a>
      <?php else: ?>
        <span class="muted">Daftar event untuk mengikuti kompetisi.</span>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
