<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
require_login('../loginpage/login.php');

$destinasi = [];
$q = mysqli_query($conn, "SELECT destinasi_id, nama_destinasi, lokasi_kota, harga_tiket, foto_destinasi FROM destinasi ORDER BY destinasi_id ASC");
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $destinasi[] = $row;
    }
}

// Voucher dinamis (max 3) - universal atau spesifik destinasi itu nanti dipakai saat checkout
$voucher_list = [];
$today = date('Y-m-d');
$qv = mysqli_query(
    $conn,
    "SELECT voucher_id, kode_voucher, persen_diskon, tanggal_selesai, gambar_voucher
     FROM voucher
     WHERE (tanggal_mulai IS NULL OR tanggal_mulai <= '{$today}')
       AND (tanggal_selesai IS NULL OR tanggal_selesai >= '{$today}')
       AND kuota > 0
     ORDER BY voucher_id DESC
     LIMIT 3"
);
if ($qv) {
    while ($r = mysqli_fetch_assoc($qv)) {
        $voucher_list[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Dashboard Travel</title>
    <link rel="stylesheet" href="awal.css">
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


    <!-- MAIN CONTENT -->
    <div class="main-content">
        <h1>Halo Traveler!</h1>
        <p>Siap menjelajah? Temukan destinasi terbaik di sini.</p>

        <h2>Destinasi</h2>

        <div class="card-container">

            <?php foreach ($destinasi as $d): ?>
                <a href="detail.php?id=<?= (int)$d['destinasi_id'] ?>" class="card">
                    <img src="../<?= e($d['foto_destinasi'] ?: 'images/awal.png') ?>">
                    <h3><?= e($d['lokasi_kota'] ?: '-') ?></h3>
                    <p>@ <?= e($d['nama_destinasi'] ?: '-') ?></p>
                    <button>Rp.<?= number_format((int)$d['harga_tiket'], 0, ',', '.') ?></button>
                </a>
            <?php endforeach; ?>

            <?php if (count($destinasi) === 0): ?>
                <p>Belum ada data destinasi.</p>
            <?php endif; ?>

        </div>


        <div class="voucher-wrapper">

            <?php if (count($voucher_list) === 0): ?>
                <div class="voucher-card">
                    <h3 class="voucher-title">Belum ada voucher</h3>
                    <p class="voucher-desc">Nanti kalau admin sudah tambah voucher, bakal muncul di sini.</p>
                    <div class="voucher-img">
                        <img src="../images/pocer.png" alt="Voucher">
                        <span class="voucher-exp">Berlaku hingga: -</span>
                    </div>
                </div>
            <?php endif; ?>

            <?php foreach ($voucher_list as $v): ?>
                <?php
                if (!empty($v['gambar_voucher'])) {
                    $img = '../' . $v['gambar_voucher'];
                } else {
                    $code = strtoupper(trim($v['kode_voucher'] ?? ''));
                    $default_map = [
                        'KAWAH20' => '../images/pemesanantiket/voucherkp.png',
                        'DUFAN10' => '../images/pemesanantiket/voucherdf.png',
                        'UNIVERSAL5' => '../images/pocer.png',
                    ];
                    $img = $default_map[$code] ?? '../images/pocer.png';
                }
                $exp = !empty($v['tanggal_selesai']) ? $v['tanggal_selesai'] : '-';
                ?>
                <div class="voucher-card">
                    <h3 class="voucher-title"><?= e(strtoupper($v['kode_voucher'])) ?></h3>
                    <p class="voucher-desc">
                        Diskon <?= (int)$v['persen_diskon'] ?>% untuk perjalanan kamu.
                    </p>

                    <div class="voucher-img">
                        <img src="<?= e($img) ?>" alt="Voucher">
                        <span class="voucher-exp">Berlaku hingga: <?= e($exp) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>

        </div>

    </div>

</body>

</html>
