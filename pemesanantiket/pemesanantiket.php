<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
require_login('../loginpage/login.php');

$user = current_user();

$paket_id = (int)($_GET['paket_id'] ?? ($_POST['paket_id'] ?? 0));
if ($paket_id <= 0) {
    redirect('../destinasi/awal.php');
}

// ambil paket + destinasi
$stmt = mysqli_prepare($conn, "
    SELECT p.paket_id, p.harga_paket, p.kuota_orang, p.tipe_hotel, p.transportasi, p.kelas_transportasi,
           d.destinasi_id, d.nama_destinasi
    FROM paket p
    JOIN destinasi d ON p.destinasi_id = d.destinasi_id
    WHERE p.paket_id = ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, 'i', $paket_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$paket = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$paket) {
    redirect('../destinasi/awal.php');
}

// ambil voucher untuk dropdown (biar mirip, tapi:
// - voucher bisa spesifik destinasi (contoh: voucher dufan cuma bisa dipakai untuk dufan)
// - voucher universal bisa dipakai untuk semua destinasi
$voucher_list = [];
$dest_id = (int)$paket['destinasi_id'];

// NOTE: kolom scope & destinasi_id ada di DB versi terbaru. Kalau DB kamu belum di-alter,
// query fallback tetap jalan (ambil semua).
$qv = mysqli_query(
    $conn,
    "SELECT voucher_id, kode_voucher, persen_diskon, minimal_transaksi, gambar_voucher,
            COALESCE(scope,'universal') AS scope, destinasi_id
     FROM voucher
     WHERE (COALESCE(scope,'universal') = 'universal' OR destinasi_id = {$dest_id})
     ORDER BY voucher_id ASC"
);
if ($qv) {
    while ($row = mysqli_fetch_assoc($qv)) {
        $voucher_list[] = $row;
    }
}

$error = '';

// hitung total default (untuk tampilan GET)
$harga_paket = (int)$paket['harga_paket'];
$diskon = 0;
$total = $harga_paket;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $ktp = trim($_POST['nomor_ktp'] ?? '');
    $telp = trim($_POST['nomor_telepon'] ?? '');
    $tanggal = $_POST['tanggal_berangkat'] ?? null;
    $jam = $_POST['jam_berangkat'] ?? null;
    $checkin = $_POST['check_in'] ?? null;
    $checkout = $_POST['check_out'] ?? null;
    $kode_voucher = $_POST['selected_voucher'] ?? '';

    if ($nama === '' || $email === '') {
        $error = 'Nama dan Email wajib diisi.';
    } else {
        // cari voucher by kode
        $voucher_id = null;
        if ($kode_voucher !== '') {
            // validasi voucher: harus universal atau sesuai destinasi
            $stmt = mysqli_prepare($conn, "SELECT voucher_id, persen_diskon, minimal_transaksi, kuota,
                                                  COALESCE(scope,'universal') AS scope, destinasi_id
                                           FROM voucher
                                           WHERE kode_voucher = ?
                                           LIMIT 1");
            mysqli_stmt_bind_param($stmt, 's', $kode_voucher);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $v = mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);

            if ($v) {
                $scope = $v['scope'] ?? 'universal';
                $v_dest = (int)($v['destinasi_id'] ?? 0);

                // cek scope
                $boleh_pakai = ($scope === 'universal') || ($v_dest === (int)$paket['destinasi_id']);

                if ($boleh_pakai && (int)$v['kuota'] > 0 && $harga_paket >= (int)$v['minimal_transaksi']) {
                    $voucher_id = (int)$v['voucher_id'];
                    $diskon = (int)round($harga_paket * ((int)$v['persen_diskon'] / 100));
                }
            }
        }

        $total = $harga_paket - $diskon;
        if ($total < 0) $total = 0;

        // insert booking
        $uid = (int)$user['user_id'];

        if ($voucher_id === null) {
            $stmt = mysqli_prepare($conn, "INSERT INTO booking (user_id, paket_id, voucher_id, nama_pemesan, email_pemesan, nomor_ktp, nomor_telepon, tanggal_berangkat, jam_berangkat, check_in, check_out, total_harga)
                                          VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iissssssssi", $uid, $paket_id, $nama, $email, $ktp, $telp, $tanggal, $jam, $checkin, $checkout, $total);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO booking (user_id, paket_id, voucher_id, nama_pemesan, email_pemesan, nomor_ktp, nomor_telepon, tanggal_berangkat, jam_berangkat, check_in, check_out, total_harga)
                                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iiissssssssi", $uid, $paket_id, $voucher_id, $nama, $email, $ktp, $telp, $tanggal, $jam, $checkin, $checkout, $total);
        }

        $ok = mysqli_stmt_execute($stmt);
        $new_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        if ($ok) {
            // langsung ke pembayaran (biar user upload bukti)
            redirect("pembayaran.php?booking_id=" . $new_id);
        } else {
            $error = 'Gagal membuat booking.';
        }
    }
}

// tampilan total (GET): defaultnya tanpa voucher (akan diubah realtime via JS)
$diskon_view = 0;
$total_view = $harga_paket;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemesanan Tiket</title>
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
            <h1>PEMESANAN TIKET</h1>

            <?php if ($error !== ''): ?>
                <p style="color:red; margin-top:10px; font-weight:600;"><?= e($error) ?></p>
            <?php endif; ?>

            <form action="pemesanantiket.php" method="post">
                <input type="hidden" name="paket_id" value="<?= (int)$paket_id ?>">

                <section class="card">
                    <div class="row">
                        <span>Nama Lengkap</span>
                        <p><input name="nama_lengkap" type="text" class="input" required value="<?= e($user['nama_lengkap'] ?? '') ?>"></p>
                    </div>

                    <div class="row">
                        <span>Email</span>
                        <p><input name="email" type="email" class="input" required value="<?= e($user['email'] ?? '') ?>"></p>
                    </div>

                    <div class="row">
                        <span>Nomor KTP</span>
                        <p><input name="nomor_ktp" type="text" class="input"></p>
                    </div>

                    <div class="row">
                        <span>Nomor Telepon</span>
                        <p><input name="nomor_telepon" type="text" class="input"></p>
                    </div>

                    <div class="row">
                        <span>Tujuan</span>
                        <p>
                            <select class="input" disabled>
                                <option><?= e($paket['nama_destinasi']) ?></option>
                            </select>
                        </p>
                    </div>

                    <div class="row">
                        <span>Tanggal Keberangkatan</span>
                        <p><input name="tanggal_berangkat" type="date" class="input small"></p>
                    </div>

                    <div class="row">
                        <span>Jam Keberangkatan</span>
                        <p><input name="jam_berangkat" type="time" class="input small"></p>
                    </div>

                    <div class="row">
                        <span>Check In</span>
                        <p><input name="check_in" type="date" class="input small"></p>
                    </div>

                    <div class="row">
                        <span>Check Out</span>
                        <p><input name="check_out" type="date" class="input small"></p>
                    </div>
                </section>

                <section class="card">
                    <h3>Total</h3>
                    <div class="row"><span>Total Pesanan</span>
                        <p>Rp <?= number_format($harga_paket, 0, ',', '.') ?></p>
                    </div>
                    <div class="row"><span>Voucher Diskon</span>
                        <p>-Rp <span id="diskon_view"><?= number_format($diskon_view, 0, ',', '.') ?></span></p>
                    </div>
                    <div class="row total"><span>Total Pembayaran</span>
                        <p>Rp <span id="total_view"><?= number_format($total_view, 0, ',', '.') ?></span></p>
                    </div>
                </section>

                <div class="voucher-dropdown relative mb-4">
                    <input type="checkbox" id="voucher-toggle" class="voucher-toggle-checkbox" hidden>

                    <label for="voucher-toggle" class="voucher-toggle-label block p-3 bg-gray-50 border border-gray-200 rounded-xl hover:bg-gray-100 transition duration-150">
                        <div class="flex justify-between items-center font-bold text-indigo-600">
                            <span>Voucher ▾</span>
                        </div>
                    </label>

                    <div class="voucher-options absolute w-full z-10 bg-white border border-indigo-200 rounded-xl shadow-lg mt-2 p-2">
                        <?php
                        // biar mirip tampilan awal:
                        // 1) opsi "tanpa voucher"
                        // 2) tampilkan maksimal 2 voucher (universal + spesifik destinasi kalau ada)
                        $show = array_slice($voucher_list, 0, 3);

                        // fallback kalau voucher belum punya gambar -> map berdasarkan kode
                        $img_default = '../images/pocer.png';
                        ?>

                        <label class="voucher-item text-gray-700">
                            <input type="radio" name="selected_voucher" value="" checked>
                            <span style="font-weight:600; padding-left:6px;">Tanpa Voucher</span>
                        </label>

                        <?php foreach ($show as $vx): ?>
                            <?php
                            if (!empty($vx['gambar_voucher'])) {
                                $img = '../' . $vx['gambar_voucher'];
                            } else {
                                $code2 = strtoupper(trim($vx['kode_voucher'] ?? ''));
                                $default_map2 = [
                                    'KAWAH20' => '../images/pemesanantiket/voucherkp.png',
                                    'DUFAN10' => '../images/pemesanantiket/voucherdf.png',
                                    'UNIVERSAL5' => '../images/pocer.png',
                                ];
                                $img = $default_map2[$code2] ?? $img_default;
                            }
                            ?>
                            <label class="voucher-item text-gray-700">
                                <input type="radio" name="selected_voucher" value="<?= e($vx['kode_voucher']) ?>">
                                <img src="<?= e($img) ?>" alt="Voucher">
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <section class="card">
                    <h3>Metode Pembayaran</h3>
                    <label><input type="radio" name="pay" checked> QRIS</label><br><br>

                    <button type="submit" class="confirm" style="display:block; text-align:center; width: 160px;">
                        Konfirmasi
                    </button>

                </section>

            </form>
        </main>
    </div>

    <script>
        // Realtime hitung diskon + total (biar user gak bingung pas checkout)
        const HARGA_PAKET = <?= (int)$harga_paket ?>;
        const voucherMap = <?= json_encode(array_reduce($voucher_list, function ($acc, $v) {
            $acc[$v['kode_voucher']] = [
                'persen' => (int)($v['persen_diskon'] ?? 0),
                'minimal' => (int)($v['minimal_transaksi'] ?? 0)
            ];
            return $acc;
        }, []), JSON_UNESCAPED_SLASHES) ?>;

        function rupiah(n) {
            try {
                return (n || 0).toLocaleString('id-ID');
            } catch (e) {
                // fallback
                return String(n || 0).replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            }
        }

        function hitung() {
            const selected = document.querySelector('input[name="selected_voucher"]:checked');
            const kode = selected ? selected.value : '';

            let diskon = 0;
            if (kode && voucherMap[kode]) {
                const persen = parseInt(voucherMap[kode].persen || 0, 10);
                const minimal = parseInt(voucherMap[kode].minimal || 0, 10);
                if (HARGA_PAKET >= minimal && persen > 0) {
                    diskon = Math.round(HARGA_PAKET * (persen / 100));
                }
            }

            let total = HARGA_PAKET - diskon;
            if (total < 0) total = 0;

            const diskonEl = document.getElementById('diskon_view');
            const totalEl = document.getElementById('total_view');
            if (diskonEl) diskonEl.textContent = rupiah(diskon);
            if (totalEl) totalEl.textContent = rupiah(total);
        }

        document.querySelectorAll('input[name="selected_voucher"]').forEach((el) => {
            el.addEventListener('change', hitung);
        });
        hitung();
    </script>

</body>

</html>
