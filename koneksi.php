<?php

$host = "localhost";
$user = "root";
$pass = "";
$database = "db_kantin";

$koneksi = mysqli_connect(
    $host,
    $user,
    $pass,
    $database
);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

?>
