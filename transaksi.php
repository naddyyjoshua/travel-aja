<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/helpers.php';
require_login('loginpage/login.php');

$user = current_user();

// kalau admin, biar rapi langsung ke admin
if (is_admin()) {
    redirect('admin/index.php');
}

$bookings = [];
$stmt = mysqli_prepare($conn, "
    SELECT b.booking_id, b.tanggal_berangkat, b.total_harga, b.status_pembayaran, d.nama_destinasi
    FROM booking b
    JOIN paket p ON b.paket_id = p.paket_id
    JOIN destinasi d ON p.destinasi_id = d.destinasi_id
    WHERE b.user_id = ?
    ORDER BY b.booking_id DESC
");
mysqli_stmt_bind_param($stmt, 'i', $user['user_id']);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    $bookings[] = $row;
}
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi</title>
    <link rel="stylesheet" href="pemesanantiket/pemesanantiket.css">
</head>

<body>

    <div class="container">

        <div class="sidebar">
            <h2>Travel Aja</h2>
            <a href="dasboard/dasboard.php">Beranda</a>
            <a href="destinasi/awal.php">Destinasi</a>

            <li class="has-submenu">
                <input type="checkbox" id="toggle-submenu" checked>
                <label for="toggle-submenu" class="dropdown">Riwayat Pesanan ▾</label>

                <ul class="sub-menu">
                    <li><a href="transaksi.php">Transaksi</a></li>
                </ul>
            </li>
            <div class="sidebar-footer">
                <a href="logout.php" class="logout-button">Logout</a>
            </div>
        </div>

        <main class="content">
            <h1>TRANSAKSI</h1>

            <?php if (count($bookings) === 0): ?>
                <section class="card">
                    <p style="color:#555;">Belum ada transaksi.</p>
                </section>
            <?php endif; ?>

            <?php foreach ($bookings as $b): ?>
                <section class="card">
                    <div class="row">
                        <span>ID Booking</span>
                        <p>#<?= (int)$b['booking_id'] ?></p>
                    </div>
                    <div class="row">
                        <span>Destinasi</span>
                        <p><?= e($b['nama_destinasi']) ?></p>
                    </div>
                    <div class="row">
                        <span>Tanggal Berangkat</span>
                        <p><?= e($b['tanggal_berangkat'] ?: '-') ?></p>
                    </div>
                    <div class="row">
                        <span>Total</span>
                        <p>Rp <?= number_format((int)$b['total_harga'], 0, ',', '.') ?></p>
                    </div>
                    <div class="row">
                        <span>Status Pembayaran</span>
                        <?php
                            $st = $b['status_pembayaran'];
                            if ($st === 'menunggu') $st_label = 'menunggu (belum bayar)';
                            else if ($st === 'verifikasi_admin') $st_label = 'verifikasi admin';
                            else $st_label = 'terverifikasi';
                        ?>
                        <p><?= e($st_label) ?></p>
                    </div>

                    <div style="margin-top:15px; display:flex; gap:10px; flex-wrap:wrap;">
                        <?php if ($b['status_pembayaran'] === 'menunggu'): ?>
                            <a class="confirm" style="text-decoration:none;" href="pemesanantiket/pembayaran.php?booking_id=<?= (int)$b['booking_id'] ?>">Lakukan Pembayaran</a>
                        <?php elseif ($b['status_pembayaran'] === 'verifikasi_admin'): ?>
                            <a class="confirm" style="text-decoration:none; background:#888;" href="pemesanantiket/pembayaran.php?booking_id=<?= (int)$b['booking_id'] ?>">Menunggu Verifikasi</a>
                        <?php else: ?>
                            <a class="confirm" style="text-decoration:none;" href="pemesanantiket/etiket.php?booking_id=<?= (int)$b['booking_id'] ?>">Lihat E-Tiket</a>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endforeach; ?>

        </main>
    </div>

</body>

</html>
