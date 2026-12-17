<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/helpers.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan Password wajib diisi.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT user_id, nama_lengkap, email, password, role FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'user_id' => (int)$user['user_id'],
                'nama_lengkap' => $user['nama_lengkap'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];

            if ($user['role'] === 'admin') {
                redirect('../admin/index.php');
            }
            redirect('../dasboard/dasboard.php');
        } else {
            $error = 'Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <div class="Travel">
        <form>
            <h1>Hello Travel Aja!</h1>
            <h2>Mulai petualangan baru dan temukan keindahan dunia yang menunggu untuk kamu jelajahi.</h2>
        </form>
    </div>

    <div class="wrapper">
        <form action="login.php" method="post">
            <h1>Masuk</h1>

            <?php if ($error !== ''): ?>
                <p style="color:red; margin-bottom:10px; font-weight:600;"><?= e($error) ?></p>
            <?php endif; ?>

            <div class="input-box">
                <label>Email</label>
                <input name="email" type="email" placeholder="Masukkan Email" required autofocus>
            </div>

            <div class="input-box">
                <label>Kata Sandi</label>
                <input name="password" type="password" placeholder="Masukkan Kata Sandi" required>
            </div>

            <div class="remember-forgot">
                <a href="#">Lupa Kata Sandi?</a>
            </div>

            <div class="Masuk">
                <button type="submit" class="btn">Masuk</button>
            </div>

            <div class="register-link">
                <p>Tidak Punya Akun? <a href="../signuppage/index.php">Buat Disini</a></p>
            </div>
        </form>
    </div>

</body>

</html>
