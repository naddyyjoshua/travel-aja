<?php
// config/db.php
// edit ini sesuai setting XAMPP kamu

$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "travel_aja";

$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if (!$conn) {
    die("Koneksi DB gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
