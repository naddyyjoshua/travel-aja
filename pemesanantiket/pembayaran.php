<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
require_login('../loginpage/login.php');

$user = current_user();
$booking_id = (int)($_GET['booking_id'] ?? ($_POST['booking_id'] ?? 0));
if ($booking_id <= 0) {
    redirect('../transaksi.php');
}

// ambil booking + paket + destinasi
$stmt = mysqli_prepare($conn, "
    SELECT b.*, p.harga_paket, d.nama_destinasi
    FROM booking b
    JOIN paket p ON b.paket_id = p.paket_id
    JOIN destinasi d ON p.destinasi_id = d.destinasi_id
    WHERE b.booking_id = ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, 'i', $booking_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$booking = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$booking) {
    redirect('../transaksi.php');
}

// customer cuma boleh akses booking dia sendiri
if (!is_admin() && (int)$booking['user_id'] !== (int)$user['user_id']) {
    redirect('../transaksi.php');
}

// ambil pembayaran kalau sudah ada
$pembayaran = null;
$stmt = mysqli_prepare($conn, "SELECT * FROM pembayaran WHERE booking_id = ? ORDER BY pembayaran_id DESC LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $booking_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$pembayaran = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // hanya boleh upload kalau status masih menunggu
    if ($booking['status_pembayaran'] !== 'menunggu') {
        $error = 'Status sudah bukan menunggu. Tidak bisa upload lagi.';
    } else {
        if (!isset($_FILES['bukti']) || $_FILES['bukti']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Bukti pembayaran wajib diupload.';
        } else {
            $tmp = $_FILES['bukti']['tmp_name'];
            $name = $_FILES['bukti']['name'];
            $size = (int)($_FILES['bukti']['size'] ?? 0);

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png'];

            if (!in_array($ext, $allowed)) {
                $error = 'File harus JPG / JPEG / PNG.';
            } else if ($size > 5 * 1024 * 1024) {
                $error = 'Ukuran file maksimal 5MB.';
            } else {
                $newName = 'bukti_' . $booking_id . '_' . time() . '_' . rand(1000,9999) . '.' . $ext;
                $uploadDir = __DIR__ . '/../uploads/bukti';
                // pastiin foldernya ada (biar gak error di Windows)
                if (!ensure_dir($uploadDir)) {
                    $error = 'Folder upload bukti tidak ada.';
                }

                $destPath = $uploadDir . '/' . $newName;
                $dbPath = 'uploads/bukti/' . $newName;

                if ($error === '' && move_uploaded_file($tmp, $destPath)) {
                    // insert pembayaran
                    $stmt = mysqli_prepare($conn, "INSERT INTO pembayaran (booking_id, metode, bukti_bayar, status) VALUES (?, 'qris', ?, 'verifikasi_admin')");
                    mysqli_stmt_bind_param($stmt, 'is', $booking_id, $dbPath);
                    $ok = mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    if ($ok) {
                        // update status booking
                        $stmt = mysqli_prepare($conn, "UPDATE booking SET status_pembayaran = 'verifikasi_admin' WHERE booking_id = ?");
                        mysqli_stmt_bind_param($stmt, 'i', $booking_id);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        redirect('../transaksi.php');
                    } else {
                        $error = 'Gagal simpan pembayaran.';
                    }
                } else {
                    $error = 'Gagal upload file.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran</title>
    <link rel="stylesheet" href="pemesanantiket.css">
</head>

<body>

    <div class="container">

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

        <main class="content">
            <h1>PEMBAYARAN</h1>

            <?php if ($error !== ''): ?>
                <p style="color:red; margin-top:10px; font-weight:600;"><?= e($error) ?></p>
            <?php endif; ?>

            <section class="card">
                <div class="row">
                    <span>ID Booking</span>
                    <p>#<?= (int)$booking['booking_id'] ?></p>
                </div>
                <div class="row">
                    <span>Destinasi</span>
                    <p><?= e($booking['nama_destinasi']) ?></p>
                </div>
                <div class="row">
                    <span>Total</span>
                    <p>Rp <?= number_format((int)$booking['total_harga'], 0, ',', '.') ?></p>
                </div>
                <div class="row">
                    <span>Status</span>
                    <?php
                        $st = $booking['status_pembayaran'];
                        if ($st === 'menunggu') $st_label = 'menunggu (belum bayar)';
                        else if ($st === 'verifikasi_admin') $st_label = 'verifikasi admin';
                        else $st_label = 'terverifikasi';
                    ?>
                    <p><?= e($st_label) ?></p>
                </div>
            </section>

            <?php if ($booking['status_pembayaran'] === 'menunggu'): ?>

                <section class="card">
                    <h3>Scan QRIS</h3>
                    <div style="margin-top:15px; text-align:center;">
                        <img src="../images/qris.png" alt="QRIS" style="max-width:320px; width:100%; border-radius:12px;">
                    </div>
                </section>

                <section class="card">
                    <h3>Upload Bukti Pembayaran (Screenshot)</h3>
                    <form action="pembayaran.php" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="booking_id" value="<?= (int)$booking_id ?>">
                        <div style="margin-top:10px;">
                            <input type="file" name="bukti" accept="image/png, image/jpeg" required>
                        </div>

                        <div style="margin-top:15px;">
                            <button type="submit" class="confirm">Kirim Bukti</button>
                        </div>
                    </form>
                </section>

            <?php elseif ($booking['status_pembayaran'] === 'verifikasi_admin'): ?>

                <section class="card">
                    <h3>Menunggu Verifikasi Admin</h3>
                    <p style="margin-top:10px; color:#555;">Bukti sudah dikirim. Tunggu admin ACC ya.</p>

                    <?php if ($pembayaran && $pembayaran['bukti_bayar']): ?>
                        <div style="margin-top:15px; text-align:center;">
                            <img src="../<?= e($pembayaran['bukti_bayar']) ?>" alt="Bukti" style="max-width:320px; width:100%; border-radius:12px;">
                        </div>
                    <?php endif; ?>
                </section>

            <?php else: ?>

                <section class="card">
                    <h3>Sudah Terverifikasi</h3>
                    <p style="margin-top:10px; color:#555;">Pembayaran sudah di-ACC admin.</p>

                    <div style="margin-top:15px;">
                        <a href="etiket.php?booking_id=<?= (int)$booking_id ?>" class="confirm" style="display:inline-block; text-decoration:none;">Lihat E-Tiket</a>
                    </div>
                </section>

            <?php endif; ?>

        </main>
    </div>

</body>

</html>
