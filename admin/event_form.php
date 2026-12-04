<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$event = ['nama_event'=>'','id_kategori'=>'','deskripsi'=>'','lokasi'=>'','waktu_mulai'=>'','waktu_selesai'=>'','kuota'=>100,'status'=>'draft'];
if ($id) {
    $s = $pdo->prepare("SELECT * FROM events WHERE event_id=?");
    $s->execute([$id]);
    $event = $s->fetch();
    if (!$event) die('Event tidak ditemukan.');
}
$kategori = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = [
        'nama_event'    => post('nama_event'),
        'id_kategori'   => (int)($_POST['id_kategori'] ?? 0),
        'deskripsi'     => post('deskripsi'),
        'lokasi'        => post('lokasi'),
        'waktu_mulai'   => str_replace('T', ' ', post('waktu_mulai')),
        'waktu_selesai' => str_replace('T', ' ', post('waktu_selesai')),
        'kuota'         => (int)($_POST['kuota'] ?? 0),
        'status'        => $_POST['status'] ?? 'draft',
    ];
    if ($data['nama_event'] === '') $errors[] = 'Nama event wajib diisi.';
    if (!$data['id_kategori']) $errors[] = 'Kategori wajib dipilih.';
    if ($data['lokasi'] === '') $errors[] = 'Lokasi wajib diisi.';
    if ($data['waktu_mulai'] === '' || $data['waktu_selesai'] === '') $errors[] = 'Waktu mulai dan selesai wajib diisi.';
    elseif (strtotime($data['waktu_selesai']) <= strtotime($data['waktu_mulai'])) $errors[] = 'Waktu selesai harus setelah waktu mulai.';
    if ($data['kuota'] < 1) $errors[] = 'Kuota minimal 1.';
    if (!in_array($data['status'], ['draft','published','closed'], true)) $errors[] = 'Status tidak valid.';

    if (!$errors) {
        $v = [$data['id_kategori'], $data['nama_event'], $data['deskripsi'], $data['lokasi'], $data['waktu_mulai'], $data['waktu_selesai'], $data['kuota'], $data['status']];
        if ($id) {
            $pdo->prepare("UPDATE events SET id_kategori=?, nama_event=?, deskripsi=?, lokasi=?, waktu_mulai=?, waktu_selesai=?, kuota=?, status=? WHERE event_id=?")
                ->execute(array_merge($v, [$id]));
            flash('Event diperbarui.');
        } else {
            $pdo->prepare("INSERT INTO events (id_kategori,nama_event,deskripsi,lokasi,waktu_mulai,waktu_selesai,kuota,status) VALUES (?,?,?,?,?,?,?,?)")
                ->execute($v);
            flash('Event ditambahkan. Tambahkan jadwal, booth, dan kompetisi lewat tombol Kelola.');
        }
        redirect('/admin/events.php');
    }
    $event = array_merge($event, $data);
}

$dt = function ($v) { return $v ? date('Y-m-d\TH:i', strtotime($v)) : ''; };
$title = $id ? 'Edit Event' : 'Tambah Event';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/_menu.php';
?>
<div class="card">
  <h2><?= e($title) ?></h2>
  <?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post"><?= csrf_field() ?>
    <label>Nama Event</label><input type="text" name="nama_event" value="<?= e($event['nama_event']) ?>" required>
    <div class="row">
      <div><label>Kategori</label>
        <select name="id_kategori">
          <option value="">- pilih -</option>
          <?php foreach ($kategori as $k): ?>
            <option value="<?= $k['id_kategori'] ?>" <?= $event['id_kategori'] == $k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div><label>Lokasi</label><input type="text" name="lokasi" value="<?= e($event['lokasi']) ?>" required></div>
    </div>
    <label>Deskripsi</label><textarea name="deskripsi" rows="4"><?= e($event['deskripsi']) ?></textarea>
    <div class="row">
      <div><label>Waktu Mulai</label><input type="datetime-local" name="waktu_mulai" value="<?= e($dt($event['waktu_mulai'])) ?>" required></div>
      <div><label>Waktu Selesai</label><input type="datetime-local" name="waktu_selesai" value="<?= e($dt($event['waktu_selesai'])) ?>" required></div>
      <div><label>Kuota</label><input type="number" name="kuota" min="1" value="<?= e($event['kuota']) ?>"></div>
    </div>
    <label>Status</label>
    <select name="status">
      <?php foreach (['draft','published','closed'] as $st): ?>
        <option value="<?= $st ?>" <?= $event['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn">Simpan</button> <a class="btn gray" href="events.php">Batal</a>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
