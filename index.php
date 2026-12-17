<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/config.php';

function e(?string $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function go(string $url): never { header('Location: ' . $url); exit; }
function token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function checkToken(): void
{
    if (!hash_equals(token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = [$message, $type]; }

$pdo = db();
$action = $_GET['action'] ?? 'list';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$errors = [];
$values = ['nama' => '', 'alamat' => '', 'jenis_kelamin' => '', 'agama' => '', 'sekolah_asal' => ''];
$genders = ['Laki-laki', 'Perempuan'];
$religions = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkToken();
    $postedAction = $_POST['action'] ?? '';
    if ($postedAction === 'delete') {
        $deleteId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        $statement = $pdo->prepare('DELETE FROM calon_siswa WHERE id = ?');
        $statement->execute([$deleteId]);
        flash($statement->rowCount() ? 'Data pendaftar berhasil dihapus.' : 'Data pendaftar tidak ditemukan.', $statement->rowCount() ? 'success' : 'error');
        go('index.php');
    }

    foreach ($values as $key => $_) $values[$key] = trim((string) ($_POST[$key] ?? ''));
    if ($values['nama'] === '' || mb_strlen($values['nama']) > 100) $errors['nama'] = 'Nama wajib diisi (maksimal 100 karakter).';
    if ($values['alamat'] === '') $errors['alamat'] = 'Alamat wajib diisi.';
    if (!in_array($values['jenis_kelamin'], $genders, true)) $errors['jenis_kelamin'] = 'Pilih jenis kelamin.';
    if (!in_array($values['agama'], $religions, true)) $errors['agama'] = 'Pilih agama.';
    if ($values['sekolah_asal'] === '' || mb_strlen($values['sekolah_asal']) > 120) $errors['sekolah_asal'] = 'Sekolah asal wajib diisi (maksimal 120 karakter).';

    if (!$errors) {
        if ($postedAction === 'update') {
            $recordId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
            $statement = $pdo->prepare('UPDATE calon_siswa SET nama=:nama, alamat=:alamat, jenis_kelamin=:jenis_kelamin, agama=:agama, sekolah_asal=:sekolah_asal WHERE id=:id');
            $statement->execute($values + ['id' => $recordId]);
            flash('Data pendaftar berhasil diperbarui.');
        } else {
            $statement = $pdo->prepare('INSERT INTO calon_siswa (nama, alamat, jenis_kelamin, agama, sekolah_asal) VALUES (:nama, :alamat, :jenis_kelamin, :agama, :sekolah_asal)');
            $statement->execute($values);
            flash('Pendaftaran siswa berhasil disimpan.');
        }
        go('index.php');
    }
    $action = $postedAction === 'update' ? 'edit' : 'create';
    $id = (int) ($_POST['id'] ?? 0);
}

if ($action === 'edit' && $id > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $statement = $pdo->prepare('SELECT * FROM calon_siswa WHERE id = ?');
    $statement->execute([$id]);
    $student = $statement->fetch();
    if (!$student) { flash('Data pendaftar tidak ditemukan.', 'error'); go('index.php'); }
    foreach ($values as $key => $_) $values[$key] = $student[$key];
}

$search = trim((string) ($_GET['q'] ?? ''));
$students = [];
$total = (int) $pdo->query('SELECT COUNT(*) FROM calon_siswa')->fetchColumn();
if ($action === 'list') {
    if ($search !== '') {
        $statement = $pdo->prepare('SELECT * FROM calon_siswa WHERE nama LIKE :query OR sekolah_asal LIKE :query ORDER BY created_at DESC, id DESC');
        $statement->execute(['query' => '%' . $search . '%']);
        $students = $statement->fetchAll();
    } else {
        $students = $pdo->query('SELECT * FROM calon_siswa ORDER BY created_at DESC, id DESC')->fetchAll();
    }
}
$notice = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$formMode = in_array($action, ['create', 'edit'], true);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Aplikasi pendaftaran siswa baru dan pengelolaan data pendaftar.">
  <title><?= $formMode ? ($action === 'edit' ? 'Ubah Data' : 'Pendaftaran') : 'Pendaftar' ?> · RuangDaftar</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">R</span><span>ruang<span class="brand-accent">daftar</span><small>PPDB · TAHUN AJARAN 2025/2026</small></span></a><nav><a class="nav-link <?= !$formMode ? 'active' : '' ?>" href="index.php">Data pendaftar</a><a class="button button-dark nav-cta" href="index.php?action=create"><span>＋</span> Pendaftaran baru</a></nav></header>
<main class="page-shell">
  <?php if ($notice): ?><div class="notice <?= e($notice[1]) ?>"><span><?= $notice[1] === 'success' ? '✓' : '!' ?></span><?= e($notice[0]) ?></div><?php endif; ?>
  <?php if ($formMode): ?>
    <a href="index.php" class="back-link">← Kembali ke daftar</a>
    <section class="form-layout"><div class="form-intro"><span class="eyebrow">PENERIMAAN SISWA BARU</span><h1><?= $action === 'edit' ? 'Perbarui data<br>pendaftar.' : 'Mulai langkah<br>berikutnya.' ?></h1><p>Lengkapi informasi di bawah dengan benar. Data akan tersimpan dan dapat diperbarui kapan saja.</p><div class="mini-note"><span class="note-icon">✳</span><div><strong>Informasi pribadi aman</strong><small>Data hanya digunakan untuk keperluan pendaftaran.</small></div></div><div class="form-decoration">01 <span>—</span> 05</div></div>
    <div class="form-card"><div class="card-heading"><div><span class="eyebrow">FORMULIR <?= $action === 'edit' ? 'PEMBARUAN' : 'PENDAFTARAN' ?></span><h2>Data calon siswa</h2></div><span class="required-label"><i></i> Wajib diisi</span></div>
      <form method="post" action="index.php" class="student-form" novalidate>
        <input type="hidden" name="csrf" value="<?= e(token()) ?>"><input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
        <?php if ($action === 'edit'): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
        <label class="field"><span>Nama lengkap <b>*</b></span><input name="nama" value="<?= e($values['nama']) ?>" maxlength="100" placeholder="Contoh: Nabila Putri" required><?= isset($errors['nama']) ? '<small class="field-error">'.e($errors['nama']).'</small>' : '' ?></label>
        <label class="field"><span>Alamat rumah <b>*</b></span><textarea name="alamat" rows="3" placeholder="Nama jalan, kelurahan, kecamatan" required><?= e($values['alamat']) ?></textarea><?= isset($errors['alamat']) ? '<small class="field-error">'.e($errors['alamat']).'</small>' : '' ?></label>
        <div class="field-row"><fieldset class="field"><legend>Jenis kelamin <b>*</b></legend><div class="radio-group"><?php foreach ($genders as $gender): ?><label class="radio-option"><input type="radio" name="jenis_kelamin" value="<?= e($gender) ?>" <?= $values['jenis_kelamin'] === $gender ? 'checked' : '' ?> required><span><?= e($gender) ?></span></label><?php endforeach; ?></div><?= isset($errors['jenis_kelamin']) ? '<small class="field-error">'.e($errors['jenis_kelamin']).'</small>' : '' ?></fieldset>
          <label class="field"><span>Agama <b>*</b></span><select name="agama" required><option value="">Pilih agama</option><?php foreach ($religions as $religion): ?><option value="<?= e($religion) ?>" <?= $values['agama'] === $religion ? 'selected' : '' ?>><?= e($religion) ?></option><?php endforeach; ?></select><?= isset($errors['agama']) ? '<small class="field-error">'.e($errors['agama']).'</small>' : '' ?></label></div>
        <label class="field"><span>Sekolah asal <b>*</b></span><input name="sekolah_asal" value="<?= e($values['sekolah_asal']) ?>" maxlength="120" placeholder="Contoh: SMP Negeri 1 Bandung" required><?= isset($errors['sekolah_asal']) ? '<small class="field-error">'.e($errors['sekolah_asal']).'</small>' : '' ?></label>
        <div class="form-actions"><span>Pastikan data sudah benar sebelum disimpan.</span><button class="button button-dark" type="submit"><?= $action === 'edit' ? 'Simpan perubahan' : 'Kirim pendaftaran' ?> <span>→</span></button></div>
      </form></div></section>
  <?php else: ?>
    <section class="hero"><div><span class="eyebrow"><i class="live-dot"></i> PORTAL PENERIMAAN SISWA BARU</span><h1>Setiap perjalanan<br>dimulai <em>dari sini.</em></h1><p>Kelola pendaftaran siswa dengan mudah. Data tersusun rapi, prosesnya lebih sederhana.</p><a class="button button-dark" href="index.php?action=create">Daftarkan siswa <span>→</span></a></div><div class="hero-art" aria-hidden="true"><div class="art-sun"></div><div class="art-card"><div class="art-top"><span>FORMULIR</span><span class="art-status">TERBUKA</span></div><div class="art-line wide"></div><div class="art-line"></div><div class="art-line short"></div><div class="art-check">✓</div></div><span class="art-caption">MASA DEPAN DIMULAI HARI INI</span><span class="art-star star-one">✳</span><span class="art-star star-two">✦</span><span class="art-circle"></span></div></section>
    <section class="list-section"><div class="section-heading"><div><span class="eyebrow">DASHBOARD PENDAFTARAN</span><h2>Data calon siswa</h2><p>Semua pendaftar dalam satu tempat.</p></div><div class="total-card"><span class="total-icon">↗</span><div><strong><?= $total ?></strong><small>Total pendaftar</small></div></div></div>
      <div class="table-card"><div class="table-toolbar"><div><strong>Daftar pendaftar</strong><span><?= count($students) ?> data ditampilkan</span></div><form class="search-form" method="get"><span>⌕</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nama atau sekolah..."><button aria-label="Cari">Cari</button></form></div>
      <div class="table-scroll"><table><thead><tr><th class="number-col">NO.</th><th>NAMA SISWA</th><th>SEKOLAH ASAL</th><th>JENIS KELAMIN</th><th>AGAMA</th><th class="actions-col">AKSI</th></tr></thead><tbody>
      <?php if (!$students): ?><tr><td colspan="6"><div class="empty-state"><span>⌕</span><strong><?= $search ? 'Pendaftar tidak ditemukan' : 'Belum ada pendaftar' ?></strong><p><?= $search ? 'Coba kata kunci lain.' : 'Data siswa yang didaftarkan akan muncul di sini.' ?></p><?php if (!$search): ?><a href="index.php?action=create">Tambah pendaftar pertama →</a><?php endif; ?></div></td></tr><?php endif; ?>
      <?php foreach ($students as $index => $student): ?><tr><td class="number-col"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></td><td><div class="student-name"><span class="avatar avatar-<?= $index % 5 ?>"><?= e(mb_strtoupper(mb_substr($student['nama'], 0, 1))) ?></span><strong><?= e($student['nama']) ?></strong></div></td><td><?= e($student['sekolah_asal']) ?></td><td><?= e($student['jenis_kelamin']) ?></td><td><span class="religion-tag"><?= e($student['agama']) ?></span></td><td><div class="row-actions"><a class="edit-action" href="index.php?action=edit&id=<?= (int) $student['id'] ?>" aria-label="Ubah <?= e($student['nama']) ?>">Ubah</a><form method="post" onsubmit="return confirm('Yakin menghapus pendaftar ini?')"><input type="hidden" name="csrf" value="<?= e(token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $student['id'] ?>"><button class="delete-action" type="submit">Hapus</button></form></div></td></tr><?php endforeach; ?>
      </tbody></table></div><div class="table-footer"><span>Menampilkan <strong><?= count($students) ?></strong> dari <strong><?= $total ?></strong> pendaftar</span><span class="secure-note">● Data tersimpan di database</span></div></div>
    </section>
  <?php endif; ?>
</main><footer><a class="footer-brand" href="index.php">ruang<span>daftar</span></a><span>Portal pendaftaran siswa · Dibuat untuk proses yang lebih sederhana.</span><span>© 2025</span></footer>
</body></html>
