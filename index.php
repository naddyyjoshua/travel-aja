<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/helpers.php';

if (isset($_SESSION['user'])) {
    // admin ke halaman admin
    if ($_SESSION['user']['role'] === 'admin') {
        redirect('admin/index.php');
    }
    redirect('dasboard/dasboard.php');
}
redirect('loginpage/login.php');
