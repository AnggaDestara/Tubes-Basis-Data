<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (($_POST['action'] ?? '') === 'add' && post('nama_kategori') !== '') {
            $pdo->prepare("INSERT INTO kategori (nama_kategori,deskripsi) VALUES (?,?)")->execute([post('nama_kategori'), post('deskripsi')]);
            flash('Kategori ditambahkan.');
        } elseif (($_POST['action'] ?? '') === 'delete') {
            $pdo->prepare("DELETE FROM kategori WHERE id_kategori=?")->execute([(int)($_POST['id'] ?? 0)]);
            flash('Kategori dihapus.');
        }
    } catch (PDOException $ex) {
        flash('Gagal: nama sudah ada atau kategori masih dipakai event.', 'error');
    }
    redirect('/admin/kategori.php');
}
$rows = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();

$title = 'Kategori';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/_menu.php';
?>
<h2>Kategori</h2>
<form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <div><input type="text" name="nama_kategori" placeholder="Nama kategori baru" required></div>
  <div><input type="text" name="deskripsi" placeholder="Deskripsi"></div>
  <div style="flex:0"><button class="btn">Tambah</button></div>
</form>
<div class="table-wrap"><table>
  <tr><th>Nama</th><th>Deskripsi</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><?= e($r['nama_kategori']) ?></td><td><?= e($r['deskripsi']) ?></td><td>
    <form method="post" class="inline" onsubmit="return confirm('Hapus kategori?')"><?= csrf_field() ?>
      <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id_kategori'] ?>">
      <button class="btn sm danger">Hapus</button></form></td></tr>
  <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
