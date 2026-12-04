<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$me = (int)$_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $uid = (int)($_POST['user_id'] ?? 0);
    $role = $_POST['role'] ?? '';
    if ($uid === $me) {
        flash('Role akun Anda sendiri tidak dapat diubah.', 'error');
    } elseif (!in_array($role, ['admin', 'peserta', 'juri'], true)) {
        flash('Role tidak valid.', 'error');
    } else {
        $pdo->prepare("UPDATE peserta SET role=? WHERE user_id=?")->execute([$role, $uid]);
        flash('Role pengguna diperbarui.');
    }
    redirect('/admin/users.php');
}
$rows = $pdo->query("SELECT * FROM peserta ORDER BY created_at DESC")->fetchAll();

$title = 'Pengguna';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/_menu.php';
?>
<h2>Pengguna</h2>
<p class="muted">Ubah role menjadi <b>juri</b> agar akun dapat ditugaskan menilai kompetisi.</p>
<div class="table-wrap"><table>
  <tr><th>Nama</th><th>Email</th><th>Terdaftar</th><th>Role</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= e($r['nama']) ?></td><td><?= e($r['email']) ?></td><td><?= tanggal($r['created_at']) ?></td>
    <td>
      <?php if ((int)$r['user_id'] === $me): ?>
        <?= e($r['role']) ?> (Anda)
      <?php else: ?>
        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $r['user_id'] ?>">
          <select name="role">
            <?php foreach (['peserta','juri','admin'] as $ro): ?>
              <option value="<?= $ro ?>" <?= $r['role'] === $ro ? 'selected' : '' ?>><?= $ro ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn sm">Simpan</button>
        </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
