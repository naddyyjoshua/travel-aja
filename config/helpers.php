<?php
// config/helpers.php

function e($str)
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function redirect($path)
{
    header("Location: $path");
    exit;
}

function current_user()
{
    if (isset($_SESSION['user'])) {
        return $_SESSION['user'];
    }
    return null;
}

// Biar upload gak error "No such file or directory".
// Panggil ini sebelum move_uploaded_file().
function ensure_dir($dir)
{
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    return is_dir($dir);
}
