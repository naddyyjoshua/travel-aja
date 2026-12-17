<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/helpers.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($email === '' || $password === '' || $confirm === '') {
        $error = 'Semua field wajib diisi.';
    } else if ($password !== $confirm) {
        $error = 'Konfirmasi kata sandi tidak sama.';
    } else {
        // cek email sudah ada
        $stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $exists = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($exists) {
            $error = 'Email sudah terdaftar. Silakan login.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO users (email, password, role) VALUES (?, ?, 'customer')");
            mysqli_stmt_bind_param($stmt, 'ss', $email, $hash);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($ok) {
                $success = 'Akun berhasil dibuat. Silakan login.';
            } else {
                $error = 'Gagal daftar, coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <div class="Travel">
        <form action="">
            <h1>Hello Travel Aja!</h1>
            <h2>Mulai petualangan baru dan temukan keindahan dunia yang menunggu untuk kamu jelajahi.</h2>
        </form>
    </div>

    <div class="wrapper">
        <form action="index.php" method="post">
            <h1>Buat Akun</h1>

            <?php if ($error !== ''): ?>
                <p style="color:red; margin-bottom:10px; font-weight:600;"><?= e($error) ?></p>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <p style="color:green; margin-bottom:10px; font-weight:600;"><?= e($success) ?></p>
            <?php endif; ?>

            <div class="input-box">
                <label for="username">Email</label>
                <input name="email" type="email" placeholder="Masukkan Email" required autofocus>
            </div>

            <div class="input-box">
                <label for="password">Kata Sandi</label>
                <input name="password" type="password" placeholder="Masukkan Kata Sandi" required>
            </div>

            <div class="input-box">
                <label for="password">Konfirmasi Kata Sandi</label>
                <input name="confirm_password" type="password" placeholder="Masukkan Konfirmasi Kata Sandi" required>
            </div>

            <div class="masuk">
                <button type="submit" class="btn">Daftar</button>
            </div>

            <div class="register-link">
                <p>Sudah punya akun? <a href="../loginpage/login.php">Login</a></p>
            </div>
        </form>
    </div>
</body>

</html>
