<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
require_login('../loginpage/login.php');
require_admin('../dasboard/dasboard.php');

$error = '';

// data destinasi buat dropdown (kalau voucher spesifik destinasi)
$dest_list = [];
$qd = mysqli_query($conn, "SELECT destinasi_id, nama_destinasi FROM destinasi ORDER BY nama_destinasi ASC");
if ($qd) {
    while ($r = mysqli_fetch_assoc($qd)) {
        $dest_list[] = $r;
    }
}

// hapus sederhana (optional)
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $vid = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM voucher WHERE voucher_id = {$vid}");
    redirect('voucher.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = strtoupper(trim($_POST['kode_voucher'] ?? ''));
    $diskon = (int)($_POST['persen_diskon'] ?? 0);
    $min = (int)($_POST['minimal_transaksi'] ?? 0);
    $mulai = trim($_POST['tanggal_mulai'] ?? '');
    $selesai = trim($_POST['tanggal_selesai'] ?? '');
    $kuota = (int)($_POST['kuota'] ?? 0);
    $scope = trim($_POST['scope'] ?? 'universal');
    $destinasi_id = $_POST['destinasi_id'] ?? '';

    // gambar voucher optional
    $gambar_db = null;
    if (isset($_FILES['gambar_voucher']) && $_FILES['gambar_voucher']['error'] === UPLOAD_ERR_OK) {
        $tmpG = $_FILES['gambar_voucher']['tmp_name'];
        $nameG = $_FILES['gambar_voucher']['name'];
        $extG = strtolower(pathinfo($nameG, PATHINFO_EXTENSION));
        $allowedG = ['jpg','jpeg','png'];
        if (in_array($extG, $allowedG)) {
            $uploadDir = __DIR__ . '/../uploads/voucher';
            ensure_dir($uploadDir);
            $newName = 'voucher_' . time() . '_' . rand(1000,9999) . '.' . $extG;
            $destPath = $uploadDir . '/' . $newName;
            if (move_uploaded_file($tmpG, $destPath)) {
                $gambar_db = 'uploads/voucher/' . $newName;
            }
        }
    }

    if ($kode === '') {
        $error = 'Kode voucher wajib.';
    } else {
        // validasi scope
        if ($scope !== 'universal' && $scope !== 'destinasi') {
            $scope = 'universal';
        }

        $destinasi_id_db = null;
        if ($scope === 'destinasi') {
            if ($destinasi_id === '' || !is_numeric($destinasi_id)) {
                $error = 'Kalau scope destinasi, pilih destinasi dulu.';
            } else {
                $destinasi_id_db = (int)$destinasi_id;
            }
        }

        if ($error === '') {
            // tanggal boleh kosong
            $mulai_db = ($mulai === '') ? null : $mulai;
            $selesai_db = ($selesai === '') ? null : $selesai;

            // biar sederhana dan gak ribet NULL integer:
            // kalau scope universal -> insert tanpa destinasi_id (biar NULL)
            if ($scope === 'universal') {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO voucher (kode_voucher, scope, destinasi_id, persen_diskon, minimal_transaksi, tanggal_mulai, tanggal_selesai, kuota, gambar_voucher)
                     VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, 'ssiissis', $kode, $scope, $diskon, $min, $mulai_db, $selesai_db, $kuota, $gambar_db);
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO voucher (kode_voucher, scope, destinasi_id, persen_diskon, minimal_transaksi, tanggal_mulai, tanggal_selesai, kuota, gambar_voucher)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, 'ssiiissis', $kode, $scope, $destinasi_id_db, $diskon, $min, $mulai_db, $selesai_db, $kuota, $gambar_db);
            }

            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($ok) {
                redirect('voucher.php');
            } else {
                $error = 'Gagal tambah voucher. (Mungkin kode sudah dipakai)';
            }
        }
    }
}

$voucher_list = [];
$qv = mysqli_query($conn, "SELECT v.*, d.nama_destinasi
                           FROM voucher v
                           LEFT JOIN destinasi d ON d.destinasi_id = v.destinasi_id
                           ORDER BY v.voucher_id DESC");
if ($qv) {
    while ($row = mysqli_fetch_assoc($qv)) {
        $voucher_list[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Voucher</title>
    <link rel="stylesheet" href="../pemesanantiket/pemesanantiket.css">
</head>

<body>

    <div class="container">

        <div class="sidebar">
            <h2>Travel Aja</h2>
            <a href="index.php">Admin</a>
            <a href="destinasi.php">Tambah Destinasi</a>
            <a href="hotel.php">Tambah Hotel</a>
            <a href="paket.php">Tambah Paket</a>
            <a href="voucher.php">Tambah Voucher</a>
            <a href="pembayaran.php">ACC Pembayaran</a>

            <div class="sidebar-footer">
                <a href="../logout.php" class="logout-button">Logout</a>
            </div>
        </div>

        <main class="content">
            <h1>TAMBAH VOUCHER</h1>

            <?php if ($error !== ''): ?>
                <p style="color:red; margin-top:10px; font-weight:600;"><?= e($error) ?></p>
            <?php endif; ?>

            <section class="card">
                <form action="voucher.php" method="post" enctype="multipart/form-data">
                    <div class="row"><span>Kode Voucher</span><p><input class="input" name="kode_voucher" placeholder="DUFAN20" required></p></div>
                    <div class="row"><span>Diskon (%)</span><p><input class="input" type="number" name="persen_diskon" value="0"></p></div>
                    <div class="row"><span>Minimal Transaksi</span><p><input class="input" type="number" name="minimal_transaksi" value="0"></p></div>

                    <div class="row"><span>Scope</span>
                        <p>
                            <select class="input" name="scope">
                                <option value="universal">Universal (semua destinasi)</option>
                                <option value="destinasi">Khusus Destinasi</option>
                            </select>
                        </p>
                    </div>

                    <div class="row"><span>Destinasi (kalau khusus)</span>
                        <p>
                            <select class="input" name="destinasi_id">
                                <option value="">-- pilih destinasi --</option>
                                <?php foreach ($dest_list as $d): ?>
                                    <option value="<?= (int)$d['destinasi_id'] ?>"><?= e($d['nama_destinasi']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </p>
                    </div>

                    <div class="row"><span>Tanggal Mulai (optional)</span><p><input class="input" type="date" name="tanggal_mulai"></p></div>
                    <div class="row"><span>Tanggal Selesai (optional)</span><p><input class="input" type="date" name="tanggal_selesai"></p></div>
                    <div class="row"><span>Kuota</span><p><input class="input" type="number" name="kuota" value="0"></p></div>

                    <div class="row"><span>Gambar Voucher (optional)</span>
                        <p><input class="input" type="file" name="gambar_voucher" accept="image/*"></p>
                    </div>

                    <button type="submit" class="confirm">Simpan</button>
                </form>
            </section>

            <h2 style="margin-top:20px;">DATA VOUCHER</h2>

            <?php foreach ($voucher_list as $v): ?>
                <section class="card">
                    <div class="row"><span>ID</span><p><?= (int)$v['voucher_id'] ?></p></div>
                    <div class="row"><span>Kode</span><p><b><?= e($v['kode_voucher']) ?></b></p></div>
                    <div class="row"><span>Gambar</span>
                        <p>
                            <?php if (!empty($v['gambar_voucher'])): ?>
                                <img src="../<?= e($v['gambar_voucher']) ?>" alt="voucher" style="width:120px; height:auto; border-radius:8px;">
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="row"><span>Diskon</span><p><?= (int)$v['persen_diskon'] ?>%</p></div>
                    <div class="row"><span>Minimal</span><p>Rp <?= number_format((int)$v['minimal_transaksi'], 0, ',', '.') ?></p></div>
                    <div class="row"><span>Scope</span><p><?= e($v['scope'] ?? 'universal') ?></p></div>
                    <div class="row"><span>Destinasi</span><p><?= e($v['nama_destinasi'] ?: '-') ?></p></div>
                    <div class="row"><span>Kuota</span><p><?= (int)$v['kuota'] ?></p></div>
                    <div class="row"><span>Periode</span>
                        <p>
                            <?= e($v['tanggal_mulai'] ?: '-') ?> s/d <?= e($v['tanggal_selesai'] ?: '-') ?>
                        </p>
                    </div>
                    <div style="margin-top:10px;">
                        <a class="confirm" style="display:inline-block; text-decoration:none;" href="voucher.php?delete=<?= (int)$v['voucher_id'] ?>" onclick="return confirm('Hapus voucher ini?');">Hapus</a>
                    </div>
                </section>
            <?php endforeach; ?>

        </main>
    </div>

</body>

</html>
