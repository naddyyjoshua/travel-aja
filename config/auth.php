<?php
// config/auth.php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/helpers.php';

function is_logged_in()
{
    return isset($_SESSION['user']);
}

function require_login($redirect_to = '../loginpage/login.php')
{
    if (!is_logged_in()) {
        redirect($redirect_to);
    }
}

function is_admin()
{
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';
}

function require_admin($redirect_to = '../dasboard/dasboard.php')
{
    if (!is_admin()) {
        redirect($redirect_to);
    }
}
