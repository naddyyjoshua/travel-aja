<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_login('../loginpage/login.php');
require_admin('../dasboard/dasboard.php');

$user = current_user();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin</title>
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
            <h1>HALAMAN ADMIN</h1>

            <section class="card">
                <p style="color:#555;">Halo Admin: <b><?= e($user['email'] ?? '-') ?></b></p>
                <p style="color:#555; margin-top:10px;">Menu:</p>
                <ul style="margin-top:10px; margin-left:18px; color:#555;">
                    <li>Tambah Destinasi</li>
                    <li>Tambah Hotel</li>
                    <li>Tambah Paket</li>
                    <li>Tambah Voucher</li>
                    <li>ACC Pembayaran</li>
                </ul>
            </section>
        </main>

    </div>

</body>

</html>
