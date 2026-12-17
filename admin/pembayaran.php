<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
require_login('../loginpage/login.php');
require_admin('../dasboard/dasboard.php');

$user = current_user();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($booking_id > 0 && $action === 'acc') {
        // update booking
        $stmt = mysqli_prepare($conn, "UPDATE booking SET status_pembayaran = 'terverifikasi' WHERE booking_id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $booking_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // update pembayaran terbaru
        $stmt = mysqli_prepare($conn, "UPDATE pembayaran SET status = 'terverifikasi', verified_by = ?, verified_at = NOW() WHERE booking_id = ? ORDER BY pembayaran_id DESC LIMIT 1");
        mysqli_stmt_bind_param($stmt, 'ii', $user['user_id'], $booking_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        redirect('pembayaran.php');
    }
}

$list = [];
$q = mysqli_query($conn, "
    SELECT b.booking_id, b.total_harga, b.status_pembayaran, b.created_at,
           u.email AS email_user,
           d.nama_destinasi,
           pmb.bukti_bayar,
           pmb.uploaded_at
    FROM booking b
    JOIN users u ON b.user_id = u.user_id
    JOIN paket pk ON b.paket_id = pk.paket_id
    JOIN destinasi d ON pk.destinasi_id = d.destinasi_id
    LEFT JOIN pembayaran pmb ON pmb.booking_id = b.booking_id
    WHERE b.status_pembayaran = 'verifikasi_admin'
    GROUP BY b.booking_id
    ORDER BY b.booking_id DESC
");
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $list[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - ACC Pembayaran</title>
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
            <h1>ACC PEMBAYARAN</h1>

            <?php if (count($list) === 0): ?>
                <section class="card">
                    <p style="color:#555;">Belum ada pembayaran yang perlu di-ACC.</p>
                </section>
            <?php endif; ?>

            <?php foreach ($list as $row): ?>
                <section class="card">
                    <div class="row"><span>ID Booking</span><p>#<?= (int)$row['booking_id'] ?></p></div>
                    <div class="row"><span>User</span><p><?= e($row['email_user']) ?></p></div>
                    <div class="row"><span>Destinasi</span><p><?= e($row['nama_destinasi']) ?></p></div>
                    <div class="row"><span>Total</span><p>Rp <?= number_format((int)$row['total_harga'], 0, ',', '.') ?></p></div>
                    <div class="row"><span>Status</span><p>verifikasi admin</p></div>

                    <?php if (!empty($row['bukti_bayar'])): ?>
                        <div style="margin-top:15px; text-align:center;">
                            <img src="../<?= e($row['bukti_bayar']) ?>" alt="Bukti" style="max-width:320px; width:100%; border-radius:12px;">
                        </div>
                    <?php else: ?>
                        <p style="color:#555; margin-top:10px;">Bukti belum ada.</p>
                    <?php endif; ?>

                    <form action="pembayaran.php" method="post" style="margin-top:15px;">
                        <input type="hidden" name="booking_id" value="<?= (int)$row['booking_id'] ?>">
                        <input type="hidden" name="action" value="acc">
                        <button type="submit" class="confirm">ACC</button>
                    </form>
                </section>
            <?php endforeach; ?>

        </main>

    </div>

</body>

</html>
