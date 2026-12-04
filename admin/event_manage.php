<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare("SELECT * FROM events WHERE event_id=?");
$s->execute([$id]);
$event = $s->fetch();
if (!$event) die('Event tidak ditemukan.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';
    try {
        if ($a === 'add_jadwal') {
            $v = [post('nama_aktivitas'), post('tgl_aktivitas'), post('waktu_mulai'), post('waktu_selesai'), post('lokasi')];
            if (in_array('', $v, true)) { flash('Semua kolom jadwal wajib diisi.', 'error'); }
            else {
                $pdo->prepare("INSERT INTO jadwal (event_id,nama_aktivitas,tgl_aktivitas,waktu_mulai,waktu_selesai,lokasi) VALUES (?,?,?,?,?,?)")
                    ->execute(array_merge([$id], $v));
                flash('Jadwal ditambahkan.');
            }
        } elseif ($a === 'del_jadwal') {
            $pdo->prepare("DELETE FROM jadwal WHERE id_jadwal=? AND event_id=?")->execute([(int)$_POST['id'], $id]);
            flash('Jadwal dihapus.');
        } elseif ($a === 'add_booth') {
            if (post('nama_booth') === '' || post('tipe_booth') === '') { flash('Nama dan tipe booth wajib diisi.', 'error'); }
            else {
                $pdo->prepare("INSERT INTO booth (event_id,nama_booth,tipe_booth,harga) VALUES (?,?,?,?)")
                    ->execute([$id, post('nama_booth'), post('tipe_booth'), max(0, (float)($_POST['harga'] ?? 0))]);
                flash('Booth ditambahkan.');
            }
        } elseif ($a === 'del_booth') {
            $pdo->prepare("DELETE FROM booth WHERE id_booth=? AND event_id=?")->execute([(int)$_POST['id'], $id]);
            flash('Booth dihapus.');
        } elseif ($a === 'add_kompetisi') {
            $deadline = str_replace('T', ' ', post('deadline'));
            if (post('nama_kompetisi') === '' || $deadline === '') { flash('Nama dan deadline kompetisi wajib diisi.', 'error'); }
            else {
                $pdo->prepare("INSERT INTO kompetisi (event_id,nama_kompetisi,deskripsi,deadline,prize) VALUES (?,?,?,?,?)")
                    ->execute([$id, post('nama_kompetisi'), post('deskripsi'), $deadline, post('prize', '-') ?: '-']);
                flash('Kompetisi ditambahkan.');
            }
        } elseif ($a === 'del_kompetisi') {
            $pdo->prepare("DELETE FROM kompetisi WHERE id_kompetisi=? AND event_id=?")->execute([(int)$_POST['id'], $id]);
            flash('Kompetisi dihapus.');
        }
    } catch (PDOException $ex) {
        flash('Gagal menyimpan data. Periksa kembali isian Anda.', 'error');
    }
    redirect('/admin/event_manage.php?id=' . $id);
}

$s = $pdo->prepare("SELECT * FROM jadwal WHERE event_id=? ORDER BY tgl_aktivitas, waktu_mulai");
$s->execute([$id]);
$jadwal = $s->fetchAll();
$s = $pdo->prepare("SELECT b.*, p.nama AS pemesan FROM booth b LEFT JOIN peserta p ON p.user_id=b.user_id WHERE b.event_id=? ORDER BY b.nama_booth");
$s->execute([$id]);
$booth = $s->fetchAll();
$s = $pdo->prepare("SELECT kp.*,
    (SELECT COUNT(*) FROM tugas_juri t WHERE t.id_kompetisi=kp.id_kompetisi) AS jml_juri,
    (SELECT COUNT(*) FROM pengumpulan_karya k WHERE k.id_kompetisi=kp.id_kompetisi) AS jml_karya
    FROM kompetisi kp WHERE kp.event_id=? ORDER BY kp.deadline");
$s->execute([$id]);
$kompetisi = $s->fetchAll();

function del_form($action, $id) {
    return '<form method="post" class="inline" onsubmit="return confirm(\'Hapus data ini?\')">' . csrf_field() .
           '<input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="id" value="' . (int)$id . '">' .
           '<button class="btn sm danger">Hapus</button></form>';
}

$title = 'Kelola ' . $event['nama_event'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/_menu.php';
?>
<h2><?= e($event['nama_event']) ?></h2>
<p class="muted"><?= tanggal($event['waktu_mulai']) ?> | <?= e($event['lokasi']) ?> | <?= badge($event['status']) ?>
  | <a href="events.php">&larr; Kembali ke daftar event</a></p>

<div class="section">
  <h3>Jadwal</h3>
  <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="add_jadwal">
    <div><input type="text" name="nama_aktivitas" placeholder="Nama aktivitas" required></div>
    <div><input type="date" name="tgl_aktivitas" required></div>
    <div><input type="time" name="waktu_mulai" required></div>
    <div><input type="time" name="waktu_selesai" required></div>
    <div><input type="text" name="lokasi" placeholder="Lokasi" required></div>
    <div style="flex:0"><button class="btn">Tambah</button></div>
  </form>
  <div class="table-wrap"><table>
    <tr><th>Tanggal</th><th>Waktu</th><th>Aktivitas</th><th>Lokasi</th><th>Aksi</th></tr>
    <?php foreach ($jadwal as $j): ?>
      <tr><td><?= tgl($j['tgl_aktivitas']) ?></td><td><?= jam($j['waktu_mulai']) ?> - <?= jam($j['waktu_selesai']) ?></td>
          <td><?= e($j['nama_aktivitas']) ?></td><td><?= e($j['lokasi']) ?></td><td><?= del_form('del_jadwal', $j['id_jadwal']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$jadwal): ?><tr><td colspan="5">Belum ada jadwal.</td></tr><?php endif; ?>
  </table></div>
</div>

<div class="section">
  <h3>Booth</h3>
  <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="add_booth">
    <div><input type="text" name="nama_booth" placeholder="Nama booth (mis. Booth A1)" required></div>
    <div><input type="text" name="tipe_booth" placeholder="Tipe (Kecil/Sedang/Besar)" required></div>
    <div><input type="number" name="harga" placeholder="Harga (Rp)" min="0" step="1000"></div>
    <div style="flex:0"><button class="btn">Tambah</button></div>
  </form>
  <div class="table-wrap"><table>
    <tr><th>Booth</th><th>Tipe</th><th>Harga</th><th>Status</th><th>Pemesan</th><th>Aksi</th></tr>
    <?php foreach ($booth as $b): ?>
      <tr><td><?= e($b['nama_booth']) ?></td><td><?= e($b['tipe_booth']) ?></td><td><?= rupiah($b['harga']) ?></td>
          <td><?= badge($b['status']) ?></td><td><?= e($b['pemesan'] ?? '-') ?></td><td><?= del_form('del_booth', $b['id_booth']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$booth): ?><tr><td colspan="6">Belum ada booth.</td></tr><?php endif; ?>
  </table></div>
</div>

<div class="section">
  <h3>Kompetisi</h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add_kompetisi">
    <div class="row">
      <div><input type="text" name="nama_kompetisi" placeholder="Nama kompetisi" required></div>
      <div><input type="datetime-local" name="deadline" required></div>
      <div><input type="text" name="prize" placeholder="Hadiah"></div>
    </div>
    <textarea name="deskripsi" rows="2" placeholder="Deskripsi kompetisi"></textarea>
    <button class="btn">Tambah Kompetisi</button>
  </form>
  <div class="table-wrap"><table>
    <tr><th>Kompetisi</th><th>Deadline</th><th>Hadiah</th><th>Juri</th><th>Karya</th><th>Aksi</th></tr>
    <?php foreach ($kompetisi as $kp): ?>
      <tr><td><?= e($kp['nama_kompetisi']) ?></td><td><?= tanggal($kp['deadline']) ?></td><td><?= e($kp['prize']) ?></td>
          <td><?= $kp['jml_juri'] ?></td><td><?= $kp['jml_karya'] ?></td>
          <td><div class="actions"><a class="btn sm gray" href="kompetisi.php?id=<?= $kp['id_kompetisi'] ?>">Juri &amp; Hasil</a>
              <?= del_form('del_kompetisi', $kp['id_kompetisi']) ?></div></td></tr>
    <?php endforeach; ?>
    <?php if (!$kompetisi): ?><tr><td colspan="6">Belum ada kompetisi.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
