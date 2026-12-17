<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
require_login('../loginpage/login.php');

$user = current_user();
$booking_id = (int)($_GET['booking_id'] ?? 0);
if ($booking_id <= 0) {
    redirect('../transaksi.php');
}

$stmt = mysqli_prepare($conn, "
    SELECT b.*, 
            p.tipe_hotel, p.transportasi, p.kelas_transportasi, p.kuota_orang,
            d.nama_destinasi,
            h.nama_hotel
    FROM booking b
    JOIN paket p ON b.paket_id = p.paket_id
    JOIN destinasi d ON p.destinasi_id = d.destinasi_id
    JOIN hotel h ON p.hotel_id = h.hotel_id
    WHERE b.booking_id = ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, 'i', $booking_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$data) {
    redirect('../transaksi.php');
}

// customer hanya boleh lihat tiket miliknya
if (!is_admin() && (int)$data['user_id'] !== (int)$user['user_id']) {
    redirect('../transaksi.php');
}

// kalau belum terverifikasi, jangan kasih tiket
if ($data['status_pembayaran'] !== 'terverifikasi') {
    redirect('../transaksi.php');
}

$ticket_id = $data['booking_id'];
$nama = $data['nama_pemesan'] ?: ($user['nama_lengkap'] ?? '-');
$transport = strtoupper($data['transportasi'] ?: '-');
$kelas = strtoupper($data['kelas_transportasi'] ?: '-');
$tanggal = $data['tanggal_berangkat'] ?: '-';
$jam = $data['jam_berangkat'] ?: '-';

// generate seat numbers automatically based on booking id and paket kuota
$seat_count = max(1, (int)$data['kuota_orang']);
$seat_list = [];
for ($i = 0; $i < $seat_count; $i++) {
    $seat_list[] = 'K' . $ticket_id . '-' . ($i + 1);
}
$kursi = implode(', ', $seat_list);

$hotel = $data['nama_hotel'] ?: '-';
$checkin = $data['check_in'] ?: '-';
$checkout = $data['check_out'] ?: '-';
$tipe_kamar = strtoupper($data['tipe_hotel'] ?: '-');

// generate a room number (simple deterministic scheme)
$no_kamar = 'RM' . (100 + (int)$ticket_id);

$destinasi = $data['nama_destinasi'] ?: '-';
$tipe_tiket = ((int)$data['kuota_orang'] > 1) ? 'Paket ' . (int)$data['kuota_orang'] . ' Orang' : 'Paket 1 Orang';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>E-Tiket</title>
    <link rel="stylesheet" href="etiket.css">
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

    <main class="content">
        <h1>E-Tiket</h1>

        <!-- TIKET TRANSPORT -->
        <section class="ticket-card">
            <h3>ID Ticket: <?= (int)$ticket_id ?></h3>
            <div class="ticket-grid">
                <span>Nama</span><span><?= e($nama) ?></span>
                <span>Transportasi</span><span><?= e($transport) ?></span>
                <span>Tanggal</span><span><?= e($tanggal) ?></span>
                <span>Jam</span><span><?= e($jam) ?></span>
                <span>Kelas</span><span><?= e($kelas) ?></span>
                <span>Nomor Kursi</span><span><?= e($kursi) ?></span>
            </div>
        </section>

        <!-- HOTEL -->
        <section class="ticket-card">
            <div class="ticket-grid">
                <span>Nama</span><span><?= e($nama) ?></span>
                <span>Hotel</span><span><?= e($hotel) ?></span>
                <span>Check In</span><span><?= e($checkin) ?></span>
                <span>Check Out</span><span><?= e($checkout) ?></span>
                <span>Tipe Kamar</span><span><?= e($tipe_kamar) ?></span>
                <span>Nomor Kamar</span><span><?= e($no_kamar) ?></span>
            </div>
        </section>

        <!-- DESTINASI -->
        <section class="ticket-card">
            <h3><?= e($destinasi) ?></h3>
            <div class="ticket-grid">
                <span>Nama Pengunjung</span><span><?= e($nama) ?></span>
                <span>Tipe Tiket</span><span><?= e($tipe_tiket) ?></span>
            </div>
        </section>

    </main>

</body>
</html>
