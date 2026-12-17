<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
require_login('../loginpage/login.php');
require_admin('../dasboard/dasboard.php');

$error = '';

// Hapus hotel
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $hid = (int)$_GET['delete'];
    $res = mysqli_query($conn, "SELECT gambar FROM hotel WHERE hotel_id = {$hid} LIMIT 1");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        if (!empty($row['gambar'])) {
            $fp = __DIR__ . '/../' . $row['gambar'];
            if (file_exists($fp)) @unlink($fp);
        }
    }
    mysqli_query($conn, "DELETE FROM hotel WHERE hotel_id = {$hid}");
    redirect('hotel.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_hotel'] ?? '');
    $kota = trim($_POST['lokasi_kota'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $rating = $_POST['rating'] ?? null;

    if ($nama === '') {
        $error = 'Nama hotel wajib.';
    } else {
        $foto_db = null;
        // upload optional
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['gambar']['tmp_name'];
            $name = $_FILES['gambar']['name'];
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png'];
            if (in_array($ext, $allowed)) {
                $newName = 'hotel_' . time() . '_' . rand(1000,9999) . '.' . $ext;
                $uploadDir = __DIR__ . '/../uploads/hotel';
                ensure_dir($uploadDir);
                $destPath = $uploadDir . '/' . $newName;
                $foto_db = 'uploads/hotel/' . $newName;
                move_uploaded_file($tmp, $destPath);
            }
        }

        $stmt = mysqli_prepare($conn, "INSERT INTO hotel (nama_hotel, lokasi_kota, alamat, rating, gambar) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sssss', $nama, $kota, $alamat, $rating, $foto_db);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($ok) {
            redirect('hotel.php');
        } else {
            $error = 'Gagal tambah hotel.';
        }
    }
}

$hotel_list = [];
$q = mysqli_query($conn, "SELECT hotel_id, nama_hotel, lokasi_kota, rating, gambar FROM hotel ORDER BY hotel_id DESC");
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $hotel_list[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Hotel</title>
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
            <h1>TAMBAH HOTEL</h1>

            <?php if ($error !== ''): ?>
                <p style="color:red; margin-top:10px; font-weight:600;"><?= e($error) ?></p>
            <?php endif; ?>

            <section class="card">
                <form action="hotel.php" method="post" enctype="multipart/form-data">
                    <div class="row"><span>Nama Hotel</span><p><input class="input" name="nama_hotel" required></p></div>
                    <div class="row"><span>Lokasi (Kota)</span><p><input class="input" name="lokasi_kota"></p></div>
                    <div class="row"><span>Alamat</span><p><input class="input" name="alamat"></p></div>
                    <div class="row"><span>Rating</span><p><input class="input" name="rating" placeholder="4.5"></p></div>
                    <div class="row"><span>Gambar (optional)</span><p><input type="file" name="gambar" accept="image/png, image/jpeg"></p></div>

                    <button type="submit" class="confirm">Simpan</button>
                </form>
            </section>

            <h2 style="margin-top:20px;">DATA HOTEL</h2>

            <?php foreach ($hotel_list as $h): ?>
                <section class="card">
                    <div class="row"><span>ID</span><p><?= (int)$h['hotel_id'] ?></p></div>
                    <div class="row"><span>Nama</span><p><?= e($h['nama_hotel']) ?></p></div>
                    <div class="row"><span>Lokasi</span><p><?= e($h['lokasi_kota'] ?: '-') ?></p></div>
                    <div class="row"><span>Rating</span><p><?= e($h['rating'] ?: '-') ?></p></div>
                    <div style="margin-top:10px;">
                        <a class="confirm" style="display:inline-block; text-decoration:none; margin-right:8px;" href="hotel.php?delete=<?= (int)$h['hotel_id'] ?>" onclick="return confirm('Hapus hotel ini?');">Hapus</a>
                    </div>
                    <?php if ($h['gambar']): ?>
                        <div style="margin-top:10px; text-align:center;">
                            <img src="../<?= e($h['gambar']) ?>" style="max-width:220px; width:100%; border-radius:12px;">
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>

        </main>

    </div>

</body>

</html>
