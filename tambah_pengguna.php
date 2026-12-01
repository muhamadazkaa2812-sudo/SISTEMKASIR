
<?php
session_start();
require_once "koneksi.php";

// Cek login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

// Hanya Owner
if (($_SESSION['role'] ?? '') !== 'owner') {
    header("Location: dashboard.php");
    exit;
}

$pesan = "";

if (isset($_POST['tambah'])) {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = $_POST['role'] ?? '';

    if ($nama === '' || $username === '' || $password === '' || $role === '') {
        $pesan = "Semua kolom wajib diisi!";
    } elseif (!in_array($role, ['owner', 'kasir', 'siswa'], true)) {
        $pesan = "Role tidak valid!";
    } else {
        // Cek username
        $stmt = $koneksi->prepare(
            "SELECT id_user FROM users WHERE username = ?"
        );
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $cek = $stmt->get_result();

        if ($cek->num_rows > 0) {
            $pesan = "Username sudah digunakan!";
            $stmt->close();
        } else {
            $stmt->close();

            // Mengikuti sistem login lama yang menggunakan password teks biasa
            $stmt = $koneksi->prepare(
                "INSERT INTO users (nama, username, password, role)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->bind_param("ssss", $nama, $username, $password, $role);

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: pengguna.php?pesan=berhasil_tambah");
                exit;
            } else {
                $pesan = "Gagal menambahkan pengguna!";
                $stmt->close();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tambah Pengguna - KantinKu</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px 15px;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

.container {
    max-width: 520px;
    margin: 30px auto;
    padding: 30px;
    background: white;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
}

h2 {
    margin-top: 0;
    color: #172554;
}

p {
    color: #64748b;
}

label {
    display: block;
    margin: 17px 0 8px;
    font-weight: bold;
}

input, select {
    width: 100%;
    padding: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 15px;
}

input:focus, select:focus {
    outline: 2px solid #7c3aed;
    border-color: transparent;
}

button, .kembali {
    display: inline-block;
    padding: 12px 18px;
    border: none;
    border-radius: 8px;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
    margin-top: 22px;
}

button {
    background: linear-gradient(135deg, #2563eb, #7c3aed);
}

.kembali {
    background: #64748b;
    margin-left: 5px;
}

.pesan {
    padding: 12px;
    background: #fee2e2;
    color: #b91c1c;
    border-radius: 8px;
}
</style>
</head>

<body>

<div class="container">
    <h2>Tambah Pengguna</h2>
    <p>Masukkan informasi akun pengguna baru.</p>

    <?php if ($pesan !== ''): ?>
        <div class="pesan">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <label>Nama Lengkap</label>
        <input type="text" name="nama"
            value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"
            required>

        <label>Username</label>
        <input type="text" name="username"
            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
            required>

        <label>Password</label>
        <input type="password" name="password" required>

        <label>Role Pengguna</label>
        <select name="role" required>
            <option value="">-- Pilih Role --</option>
            <option value="owner">Owner</option>
            <option value="kasir">Kasir</option>
            <option value="siswa">Siswa</option>
        </select>

        <button type="submit" name="tambah">Tambah Pengguna</button>
        <a href="pengguna.php" class="kembali">Kembali</a>
    </form>
</div>

</body>
</html>
