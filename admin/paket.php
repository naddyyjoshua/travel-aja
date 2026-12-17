<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
require_login('../loginpage/login.php');
require_admin('../dasboard/dasboard.php');

$error = '';

// Hapus paket
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $pid = (int)$_GET['delete'];
    $res = mysqli_query($conn, "SELECT kendaraan_gambar FROM paket WHERE paket_id = {$pid} LIMIT 1");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        if (!empty($row['kendaraan_gambar'])) {
            $fp = __DIR__ . '/../' . $row['kendaraan_gambar'];
            if (file_exists($fp)) @unlink($fp);
        }
    }
    mysqli_query($conn, "DELETE FROM paket WHERE paket_id = {$pid}");
    redirect('paket.php');
}

// data dropdown
$dest_list = [];
$q = mysqli_query($conn, "SELECT destinasi_id, nama_destinasi FROM destinasi ORDER BY destinasi_id DESC");
while ($q && ($row = mysqli_fetch_assoc($q))) {
    $dest_list[] = $row;
}
$hotel_list = [];
$q = mysqli_query($conn, "SELECT hotel_id, nama_hotel FROM hotel ORDER BY hotel_id DESC");
while ($q && ($row = mysqli_fetch_assoc($q))) {
    $hotel_list[] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $destinasi_id = (int)($_POST['destinasi_id'] ?? 0);
    $hotel_id = (int)($_POST['hotel_id'] ?? 0);
    $tipe_hotel = $_POST['tipe_hotel'] ?? 'deluxe';
    $transportasi = $_POST['transportasi'] ?? 'kereta';
    $kelas = $_POST['kelas_transportasi'] ?? 'ekonomi';
    $kuota = (int)($_POST['kuota_orang'] ?? 1);
    $harga = (int)($_POST['harga_paket'] ?? 0);

    // detail kendaraan (opsional)
    $kendaraan_price = (int)($_POST['kendaraan_price'] ?? 0);
    $kendaraan_jarak = $_POST['kendaraan_jarak_km'] ?? '';
    $kendaraan_rating = $_POST['kendaraan_rating'] ?? '';
    $kendaraan_gambar = null;

    // upload gambar kendaraan (simple)
    if (isset($_FILES['kendaraan_gambar']) && is_array($_FILES['kendaraan_gambar']) && ($_FILES['kendaraan_gambar']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $dir = __DIR__ . '/../uploads/kendaraan';
        ensure_dir($dir);
        $ext = strtolower(pathinfo($_FILES['kendaraan_gambar']['name'], PATHINFO_EXTENSION));
        if ($ext === '') $ext = 'png';
        $fname = 'kendaraan_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        $target = $dir . '/' . $fname;
        if (move_uploaded_file($_FILES['kendaraan_gambar']['tmp_name'], $target)) {
            $kendaraan_gambar = 'uploads/kendaraan/' . $fname;
        }
    }

    if ($destinasi_id <= 0 || $hotel_id <= 0) {
        $error = 'Destinasi dan Hotel wajib dipilih.';
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO paket (destinasi_id, hotel_id, tipe_hotel, transportasi, kelas_transportasi, kendaraan_gambar, kendaraan_price, kendaraan_jarak_km, kendaraan_rating, kuota_orang, harga_paket)
                                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        // kendaraan_jarak_km & kendaraan_rating boleh kosong => NULL
        $jarak_val = ($kendaraan_jarak === '' ? null : (float)$kendaraan_jarak);
        $rating_val = ($kendaraan_rating === '' ? null : (float)$kendaraan_rating);
        mysqli_stmt_bind_param($stmt, 'iissssiddii', $destinasi_id, $hotel_id, $tipe_hotel, $transportasi, $kelas, $kendaraan_gambar, $kendaraan_price, $jarak_val, $rating_val, $kuota, $harga);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($ok) {
            redirect('paket.php');
        } else {
            $error = 'Gagal tambah paket.';
        }
    }
}

$paket_list = [];
$q = mysqli_query($conn, "
    SELECT p.paket_id, p.harga_paket, p.kuota_orang, p.tipe_hotel, p.transportasi, p.kelas_transportasi,
           p.kendaraan_gambar, p.kendaraan_price, p.kendaraan_jarak_km, p.kendaraan_rating,
           d.nama_destinasi, h.nama_hotel
    FROM paket p
    JOIN destinasi d ON p.destinasi_id = d.destinasi_id
    JOIN hotel h ON p.hotel_id = h.hotel_id
    ORDER BY p.paket_id DESC
");
while ($q && ($row = mysqli_fetch_assoc($q))) {
    $paket_list[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Paket</title>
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
            <h1>TAMBAH PAKET</h1>

            <?php if ($error !== ''): ?>
                <p style="color:red; margin-top:10px; font-weight:600;"><?= e($error) ?></p>
            <?php endif; ?>

            <section class="card">
                <form action="paket.php" method="post" enctype="multipart/form-data">
                    <div class="row">
                        <span>Destinasi</span>
                        <p>
                            <select class="input" name="destinasi_id" required>
                                <option value="">Pilih Destinasi</option>
                                <?php foreach ($dest_list as $d): ?>
                                    <option value="<?= (int)$d['destinasi_id'] ?>"><?= e($d['nama_destinasi']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </p>
                    </div>

                    <div class="row">
                        <span>Hotel</span>
                        <p>
                            <select class="input" name="hotel_id" required>
                                <option value="">Pilih Hotel</option>
                                <?php foreach ($hotel_list as $h): ?>
                                    <option value="<?= (int)$h['hotel_id'] ?>"><?= e($h['nama_hotel']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </p>
                    </div>

                    <div class="row">
                        <span>Tipe Hotel</span>
                        <p>
                            <select class="input" name="tipe_hotel">
                                <option value="deluxe">Deluxe</option>
                                <option value="biasa">Biasa</option>
                            </select>
                        </p>
                    </div>

                    <div class="row">
                        <span>Transportasi</span>
                        <p>
                            <select class="input" name="transportasi">
                                <option value="kereta">Kereta</option>
                                <option value="bus">Bus</option>
                            </select>
                        </p>
                    </div>

                    <div class="row">
                        <span>Kelas Transportasi</span>
                        <p>
                            <select class="input" name="kelas_transportasi">
                                <option value="ekonomi">Ekonomi</option>
                                <option value="eksekutif">Eksekutif</option>
                            </select>
                        </p>
                    </div>

                    <div class="row"><span>Kuota Orang</span><p><input class="input" type="number" name="kuota_orang" value="1"></p></div>
                    <div class="row"><span>Harga Paket</span><p><input class="input" type="number" name="harga_paket" value="0"></p></div>

                    <h3 style="margin-top:14px;">Detail Kendaraan</h3>
                    <div class="row"><span>Gambar Kendaraan</span><p><input class="input" type="file" name="kendaraan_gambar" accept="image/*"></p></div>
                    <div class="row"><span>Price Kendaraan</span><p><input class="input" type="number" name="kendaraan_price" value="0"></p></div>
                    <div class="row"><span>Jarak ke Destinasi (KM)</span><p><input class="input" type="number" step="0.01" name="kendaraan_jarak_km" value=""></p></div>
                    <div class="row"><span>Rating Kendaraan</span><p><input class="input" type="number" step="0.01" name="kendaraan_rating" value=""></p></div>

                    <button type="submit" class="confirm">Simpan</button>
                </form>
            </section>

            <h2 style="margin-top:20px;">DATA PAKET</h2>

            <?php foreach ($paket_list as $p): ?>
                <section class="card">
                    <div class="row"><span>ID Paket</span><p><?= (int)$p['paket_id'] ?></p></div>
                    <div style="margin-top:10px;">
                        <a class="confirm" style="display:inline-block; text-decoration:none; margin-right:8px;" href="paket.php?delete=<?= (int)$p['paket_id'] ?>" onclick="return confirm('Hapus paket ini?');">Hapus</a>
                    </div>
                    <div class="row"><span>Destinasi</span><p><?= e($p['nama_destinasi']) ?></p></div>
                    <div class="row"><span>Hotel</span><p><?= e($p['nama_hotel']) ?></p></div>
                    <div class="row"><span>Tipe</span><p><?= e($p['tipe_hotel']) ?></p></div>
                    <div class="row"><span>Transport</span><p><?= e($p['transportasi']) ?> - <?= e($p['kelas_transportasi']) ?></p></div>
                    <?php if (!empty($p['kendaraan_gambar'])): ?>
                        <div class="row"><span>Gambar Kendaraan</span><p><img src="../<?= e($p['kendaraan_gambar']) ?>" alt="kendaraan" style="width:120px; border-radius:10px;"></p></div>
                    <?php endif; ?>
                    <div class="row"><span>Price Kendaraan</span><p>Rp <?= number_format((int)($p['kendaraan_price'] ?? 0), 0, ',', '.') ?></p></div>
                    <div class="row"><span>Jarak</span><p><?= e($p['kendaraan_jarak_km'] ?? '-') ?> KM</p></div>
                    <div class="row"><span>Rating Kendaraan</span><p><?= e($p['kendaraan_rating'] ?? '-') ?></p></div>
                    <div class="row"><span>Kuota</span><p><?= (int)$p['kuota_orang'] ?> orang</p></div>
                    <div class="row"><span>Harga</span><p>Rp <?= number_format((int)$p['harga_paket'], 0, ',', '.') ?></p></div>
                </section>
            <?php endforeach; ?>

        </main>

    </div>

</body>

</html>
