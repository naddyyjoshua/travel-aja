<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_login('../loginpage/login.php');

$destinasi_id = (int)($_GET['destinasi_id'] ?? 0);
if ($destinasi_id <= 0) {
    redirect('../destinasi/awal.php');
}

$stmt = mysqli_prepare($conn, "SELECT destinasi_id, nama_destinasi FROM destinasi WHERE destinasi_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $destinasi_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$dest = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$dest) {
    redirect('../destinasi/awal.php');
}

$paket = [];
$stmt = mysqli_prepare($conn, "SELECT paket_id, tipe_hotel, transportasi, kelas_transportasi, kuota_orang, harga_paket FROM paket WHERE destinasi_id = ? ORDER BY paket_id ASC");
mysqli_stmt_bind_param($stmt, 'i', $destinasi_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    $paket[] = $row;
}
mysqli_stmt_close($stmt);

// biar cocok sama CSS (pkg1..pkg4)
$paket = array_slice($paket, 0, 4);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Aja - Pilih Paket</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="pilihpaket.css">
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

    <main class="main-content p-4 md:p-10">

        <form action="pemesanantiket.php" method="get">
            <?php
            // radio hidden
            for ($i = 0; $i < 4; $i++) {
                $checked = ($i === 0) ? 'checked' : '';
                echo '<input type="radio" id="pkg' . ($i+1) . '_radio" name="paket_id" class="hidden" ' . $checked;
                if (isset($paket[$i])) {
                    echo ' value="' . (int)$paket[$i]['paket_id'] . '"';
                } else {
                    echo ' value=""';
                }
                echo '>';
            }
            ?>

            <header class="mb-8 flex items-center justify-between">
                <h2 class="text-3xl font-bold text-gray-800">Pilih Paket <?= e($dest['nama_destinasi']) ?></h2>
            </header>

            <div class="card p-6 mb-8">
                <h3 class="text-xl font-bold text-gray-800 mb-6">Pilih Paket</h3>

                <div class="table-header-separator hidden md:flex text-sm font-semibold text-gray-800">
                    <div class="flex-grow min-w-0 pr-4">Paket</div>
                    <div class="w-24 text-center">Kuota</div>
                    <div class="w-32 text-right">Harga</div>
                    <div class="w-20 ml-4"> </div>
                </div>

                <div id="package-table" class="space-y-0">

                    <?php if (count($paket) === 0): ?>
                        <p class="text-gray-600">Belum ada paket untuk destinasi ini.</p>
                    <?php endif; ?>

                    <?php foreach ($paket as $idx => $p):
                        $no = $idx + 1;
                        $desc = "Tiket Destinasi, Hotel " . strtoupper($p['tipe_hotel']) . ", " . strtoupper($p['transportasi']) . " " . strtoupper($p['kelas_transportasi']);
                    ?>
                        <div class="data-row flex flex-col md:flex-row items-center p-3 hover:bg-gray-50 transition duration-150">

                            <div class="flex-grow min-w-0 pr-4">
                                <p class="font-bold text-gray-800">Paket <?= $no ?></p>
                                <p class="text-sm text-gray-600 truncate"><?= e($desc) ?></p>
                            </div>

                            <div class="w-24 text-center py-2 md:py-0">
                                <p class="text-sm text-gray-700"><?= (int)$p['kuota_orang'] ?> Orang</p>
                            </div>

                            <div class="w-32 text-right py-2 md:py-0 font-bold text-gray-800">
                                Rp <?= number_format((int)$p['harga_paket'], 0, ',', '.') ?>
                            </div>

                            <div class="w-full md:w-20 ml-0 md:ml-4 mt-2 md:mt-0">
                                <label for="pkg<?= $no ?>_radio" class="block w-full btn-pesan text-white py-2 rounded-xl btn-hover transition duration-150 text-sm font-semibold text-center">Pesan</label>
                            </div>
                        </div>
                    <?php endforeach; ?>

                </div>
            </div>

            <div class="card p-6 mt-8 summary-card">
                <p class="text-xl font-bold text-gray-800 mb-4">Rincian :</p>
                <div id="summary-items" class="text-sm text-gray-600 space-y-1 mb-6">

                    <?php
                    // summary per paket (pkg1..pkg4)
                    for ($i = 0; $i < 4; $i++) {
                        $no = $i + 1;
                        if (!isset($paket[$i])) continue;
                        $p = $paket[$i];
                        $desc = "Tiket Destinasi, Hotel " . strtoupper($p['tipe_hotel']) . ", " . strtoupper($p['transportasi']) . " " . strtoupper($p['kelas_transportasi']);
                        echo '<p class="summary-content pkg' . $no . '-summary font-semibold text-gray-700">';
                        echo 'Paket ' . $no . ' (' . e($desc) . ') - Rp ' . number_format((int)$p['harga_paket'], 0, ',', '.') . '';
                        echo '</p>';
                    }
                    ?>

                </div>

                <button type="submit" class="w-full bg-blue-500 text-white py-3 rounded-xl btn-hover transition duration-150 font-bold">
                    Konfirmasi Pembayaran
                </button>

            </div>

        </form>

    </main>
</body>

</html>
