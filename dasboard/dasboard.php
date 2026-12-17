<?php
require_once __DIR__ . '/../config/auth.php';
require_login('../loginpage/login.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layout</title>
    <link rel="stylesheet" href="styles.css">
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
    <main class="main-content">
        <section class="hero">
            <img src="../images/awal.png" alt="Hero">

            <div class="hero-text">
                <h1>
                    Halo!<br>
                    Let’s Explore<br>
                    Your Destination
                </h1>
            </div>
        </section>

        <p class="hero-caption">
            Siap menjelajah? Temukan destinasi terbaik dan
            rencanakan perjalananmu di sini.
        </p>
    </main>

</body>
</html>
