<?php

session_start();

require_once __DIR__ . "/koneksi.php";

// Proses logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}

// Pastikan form dikirim menggunakan POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header("Location: login.php?error=1");
    exit;
}

// Ambil data pengguna
$query = "SELECT * FROM users WHERE username = ? LIMIT 1";

$stmt = mysqli_prepare($koneksi, $query);

if (!$stmt) {
    die("Query database gagal.");
}

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if ($data) {

    // Mendukung password hash maupun data lama plaintext
    $passwordBenar = password_verify(
        $password,
        $data['password']
    ) || hash_equals(
        (string)$data['password'],
        $password
    );

    if ($passwordBenar) {

        session_regenerate_id(true);

        $_SESSION['id_user'] = $data['id_user'];
        $_SESSION['username'] = $data['username'];
        $_SESSION['nama'] = $data['nama'];
        $_SESSION['role'] = $data['role'];

        header("Location: dashboard.php");
        exit;
    }
}

header("Location: login.php?error=1");
exit;

?>
