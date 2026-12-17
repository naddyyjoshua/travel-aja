<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
require_login('../loginpage/login.php');
require_admin('../dasboard/dasboard.php');

// Hapus destinasi (jika diminta)
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    // ambil path gambar dulu
    $res = mysqli_query($conn, "SELECT foto_destinasi FROM destinasi WHERE destinasi_id = {$did} LIMIT 1");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        if (!empty($row['foto_destinasi'])) {
            $fp = __DIR__ . '/../' . $row['foto_destinasi'];
            if (file_exists($fp)) @unlink($fp);
        }
    }
    mysqli_query($conn, "DELETE FROM destinasi WHERE destinasi_id = {$did}");
    redirect('destinasi.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_destinasi'] ?? '');
    $kota = trim($_POST['lokasi_kota'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $desc = trim($_POST['deskripsi'] ?? '');
    $harga = (int)($_POST['harga_tiket'] ?? 0);
    $jam = trim($_POST['jam_operasional'] ?? '');
    $rating = $_POST['rating'] ?? null;

    if ($nama === '') {
        $error = 'Nama destinasi wajib.';
    } else {
        $foto_db = null;
        // upload optional
        if (isset($_FILES['foto_destinasi']) && $_FILES['foto_destinasi']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['foto_destinasi']['tmp_name'];
            $name = $_FILES['foto_destinasi']['name'];
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png'];
            if (in_array($ext, $allowed)) {
                $newName = 'dest_' . time() . '_' . rand(1000,9999) . '.' . $ext;
                $uploadDir = __DIR__ . '/../uploads/destinasi';
                if (ensure_dir($uploadDir)) {
                    $destPath = $uploadDir . '/' . $newName;
                    if (move_uploaded_file($tmp, $destPath)) {
                        $foto_db = 'uploads/destinasi/' . $newName;
                    } else {
                        $error = 'Gagal mengunggah gambar destinasi (permission atau error server).';
                    }
                } else {
                    $error = 'Gagal membuat folder upload destinasi.';
                }
            } else {
                $error = 'Format gambar tidak didukung (jpg/jpeg/png).';
            }
        }

        if ($error === '') {
            $stmt = mysqli_prepare($conn, "INSERT INTO destinasi (nama_destinasi, lokasi_kota, alamat, deskripsi, harga_tiket, jam_operasional, foto_destinasi, rating) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ssssisss', $nama, $kota, $alamat, $desc, $harga, $jam, $foto_db, $rating);
                $ok = mysqli_stmt_execute($stmt);
                if ($ok) {
                    mysqli_stmt_close($stmt);
                    redirect('destinasi.php');
                } else {
                    $error = 'Gagal tambah destinasi: ' . mysqli_error($conn);
                    mysqli_stmt_close($stmt);
                }
            } else {
                $error = 'Gagal persiapan query: ' . mysqli_error($conn);
            }
        }
    }
}

$dest_list = [];
$q = mysqli_query($conn, "SELECT destinasi_id, nama_destinasi, lokasi_kota, harga_tiket, foto_destinasi FROM destinasi ORDER BY destinasi_id DESC");
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $dest_list[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Destinasi</title>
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
            <h1>TAMBAH DESTINASI</h1>

            <?php if ($error !== ''): ?>
                <p style="color:red; margin-top:10px; font-weight:600;"><?= e($error) ?></p>
            <?php endif; ?>

            <section class="card">
                <form action="destinasi.php" method="post" enctype="multipart/form-data">
                    <div class="row"><span>Nama Destinasi</span><p><input class="input" name="nama_destinasi" required></p></div>
                    <div class="row"><span>Lokasi (Kota)</span><p><input class="input" name="lokasi_kota"></p></div>
                    <div class="row"><span>Alamat</span><p><input class="input" name="alamat"></p></div>
                    <div class="row"><span>Deskripsi</span><p><input class="input" name="deskripsi"></p></div>
                    <div class="row"><span>Harga Tiket</span><p><input class="input" type="number" name="harga_tiket" value="0"></p></div>
                    <div class="row"><span>Jam Operasional</span><p><input class="input" name="jam_operasional"></p></div>
                    <div class="row"><span>Rating</span><p><input class="input" name="rating" placeholder="4.5"></p></div>
                    <div class="row"><span>Foto (optional)</span><p><input type="file" name="foto_destinasi" accept="image/png, image/jpeg"></p></div>

                    <button type="submit" class="confirm">Simpan</button>
                </form>
            </section>

            <h2 style="margin-top:20px;">DATA DESTINASI</h2>

            <?php foreach ($dest_list as $d): ?>
                <section class="card">
                    <div class="row"><span>ID</span><p><?= (int)$d['destinasi_id'] ?></p></div>
                    <div class="row"><span>Nama</span><p><?= e($d['nama_destinasi']) ?></p></div>
                    <div class="row"><span>Lokasi</span><p><?= e($d['lokasi_kota'] ?: '-') ?></p></div>
                    <div class="row"><span>Harga</span><p>Rp <?= number_format((int)$d['harga_tiket'], 0, ',', '.') ?></p></div>
                    <div style="margin-top:10px;">
                        <a class="confirm" style="display:inline-block; text-decoration:none; margin-right:8px;" href="destinasi.php?delete=<?= (int)$d['destinasi_id'] ?>" onclick="return confirm('Hapus destinasi ini?');">Hapus</a>
                    </div>
                    <?php if ($d['foto_destinasi']): ?>
                        <div style="margin-top:10px; text-align:center;">
                            <img src="../<?= e($d['foto_destinasi']) ?>" style="max-width:220px; width:100%; border-radius:12px;">
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>

        </main>

    </div>

</body>

</html>
