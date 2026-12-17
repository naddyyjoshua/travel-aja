<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_login('../loginpage/login.php');

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect('awal.php');
}

$stmt = mysqli_prepare($conn, "SELECT * FROM destinasi WHERE destinasi_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$destinasi = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$destinasi) {
    redirect('awal.php');
}

// ambil hotel dari paket (kalau ada)
$hotel = null;
$stmt = mysqli_prepare($conn, "SELECT h.* FROM paket p JOIN hotel h ON p.hotel_id = h.hotel_id WHERE p.destinasi_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$hotel = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

$harga_hotel = null;
if ($hotel) {
    $stmt = mysqli_prepare($conn, "SELECT harga_per_malam FROM kamar WHERE hotel_id = ? ORDER BY kamar_id ASC LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $hotel['hotel_id']);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $k = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    if ($k) $harga_hotel = (int)$k['harga_per_malam'];
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Aja - Detail Destinasi</title>
    <link rel="stylesheet" href="destinasi.css">
</head>

<body>

    <div class="sidebar">
        <h2>Travel Aja</h2>
        <a href="../dasboard/dasboard.php">Beranda</a>
        <a href="../destinasi/awal.php">Destinasi</a>

        <li class="has-submenu">
            <input type="checkbox" id="toggle-submenu">
            <label for="toggle-submenu" class="dropdown">Riwayat Pesanan ▾</label>

            <ul class="sub-menu">
                <li><a href="../transaksi.php">Transaksi</a></li>
            </ul>
        </li>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-button">Logout</a>
        </div>
    </div>

    <div class="content">
        <div class="content-wrapper">

            <div class="top-bar">
                <h2>Destinasi</h2>
            </div>

            <section class="destination-card">
                <div class="left-column"></div>
                <div class="main-image">
                    <img src="../<?= e($destinasi['foto_destinasi'] ?: 'images/awal.png') ?>" alt="Destinasi">

                    <ul class="detail-list">
                        <li>⭐ <?= e($destinasi['rating'] ?: '-') ?>/5</li>
                        <li>🕒 <?= e($destinasi['jam_operasional'] ?: '-') ?></li>
                        <li>📍 <?= e($destinasi['alamat'] ?: '-') ?></li>
                        <li>📞 081234567890</li>
                    </ul>

                </div>

                <div class="destination-info">
                    <h3>📍 <?= e($destinasi['nama_destinasi']) ?></h3>
                    <h4><?= e($destinasi['lokasi_kota'] ?: '-') ?></h4>

                    <p class="desc">
                        <?= e($destinasi['deskripsi'] ?: '-') ?>
                    </p>

                    <div class="price-box">
                        <div class="price">Dimulai <?= number_format((int)$destinasi['harga_tiket'], 0, ',', '.') ?></div>
                        <div>
                            <small>Pesan sekarang • Kuota terbatas!</small>
                            <a href="../pemesanantiket/paket.php?destinasi_id=<?= (int)$destinasi['destinasi_id'] ?>" class="btn-order">Pesan</a>
                        </div>
                    </div>

                    <p class="note">Hotel dan Kendaraan sudah termasuk dalam paket destinasi ini.</p>

                </div>
            </section>

            <section class="section-title">Hotel</section>

            <?php if ($hotel): ?>
                <div class="hotel-card">
                    <img src="../<?= e($hotel['gambar'] ?: 'images/awal.png') ?>" alt="Hotel">
                    <div class="hotel-info">
                        <h4><?= e($hotel['nama_hotel']) ?></h4>
                        <p>⭐ <?= e($hotel['rating'] ?: '-') ?>/5</p>
                        <p>📍 - km</p>
                        <p>💰 <?= $harga_hotel ? number_format($harga_hotel, 0, ',', '.') : '-' ?></p>
                    </div>
                </div>
            <?php else: ?>
                <div class="hotel-card">
                    <div class="hotel-info">
                        <h4>Belum ada hotel</h4>
                        <p>Admin belum input hotel untuk destinasi ini.</p>
                    </div>
                </div>
            <?php endif; ?>

            <section class="section-title">Kendaraan</section>

            <div class="vehicle-list">

                <?php
                // coba cari gambar stasiun/terminal di folder destinasi (mis. images/dufan)
                $foto = $destinasi['foto_destinasi'] ?? '';
                $folder = $foto ? dirname($foto) : 'images';
                $stasiun_img = '../images/awal.png';
                $terminal_img = '../images/awal.png';

                $base_dir = __DIR__ . '/../' . $folder;
                if (is_dir($base_dir)) {
                    $found = glob($base_dir . '/stasiun*');
                    if (!empty($found)) {
                        $stasiun_img = '../' . $folder . '/' . basename($found[0]);
                    }
                    $found2 = glob($base_dir . '/terminal*');
                    if (!empty($found2)) {
                        $terminal_img = '../' . $folder . '/' . basename($found2[0]);
                    }
                }
                ?>

                <div class="vehicle-card">
                    <img src="<?= e($stasiun_img) ?>" alt="Kendaraan">
                    <div class="vehicle-info">
                        <h4>Stasiun</h4>
                        <p>⭐ -/5</p>
                        <p>📍 - km</p>
                        <p>💰 -</p>
                    </div>
                </div>

                <div class="vehicle-card">
                    <img src="<?= e($terminal_img) ?>" alt="Kendaraan">
                    <div class="vehicle-info">
                        <h4>Terminal</h4>
                        <p>⭐ -/5</p>
                        <p>📍 - km</p>
                        <p>💰 -</p>
                    </div>
                </div>

            </div>

        </div>
    </div>

</body>

</html>
