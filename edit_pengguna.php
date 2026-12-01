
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

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: pengguna.php");
    exit;
}

// Ambil data pengguna
$stmt = $koneksi->prepare(
    "SELECT id_user, nama, username, role FROM users WHERE id_user = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: pengguna.php");
    exit;
}

$pesan = "";

if (isset($_POST['simpan'])) {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = $_POST['role'] ?? '';

    if ($nama === '' || $username === '' || $role === '') {
        $pesan = "Nama, username, dan role wajib diisi!";
    } elseif (!in_array($role, ['owner', 'kasir', 'siswa'], true)) {
        $pesan = "Role tidak valid!";
    } else {
        // Cek username milik pengguna lain
        $stmt = $koneksi->prepare(
            "SELECT id_user FROM users WHERE username = ? AND id_user != ?"
        );
        $stmt->bind_param("si", $username, $id);
        $stmt->execute();
        $cek = $stmt->get_result();

        if ($cek->num_rows > 0) {
            $pesan = "Username sudah digunakan!";
            $stmt->close();
        } else {
            $stmt->close();

            if ($password !== '') {
                $stmt = $koneksi->prepare(
                    "UPDATE users
                     SET nama = ?, username = ?, password = ?, role = ?
                     WHERE id_user = ?"
                );
                $stmt->bind_param(
                    "ssssi",
                    $nama,
                    $username,
                    $password,
                    $role,
                    $id
                );
            } else {
                $stmt = $koneksi->prepare(
                    "UPDATE users
                     SET nama = ?, username = ?, role = ?
                     WHERE id_user = ?"
                );
                $stmt->bind_param(
                    "sssi",
                    $nama,
                    $username,
                    $role,
                    $id
                );
            }

            if ($stmt->execute()) {
                $stmt->close();

                // Jika akun sendiri diedit, perbarui session
                if ($id === (int) $_SESSION['id_user']) {
                    $_SESSION['nama'] = $nama;
                    $_SESSION['username'] = $username;
                    $_SESSION['role'] = $role;
                }

                header("Location: pengguna.php?pesan=berhasil_edit");
                exit;
            } else {
                $pesan = "Gagal mengubah pengguna!";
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
<title>Edit Pengguna - KantinKu</title>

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
    <h2>Edit Pengguna</h2>
    <p>Ubah informasi akun pengguna KantinKu.</p>

    <?php if ($pesan !== ''): ?>
        <div class="pesan">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <label>Nama Lengkap</label>
        <input type="text" name="nama"
            value="<?= htmlspecialchars($_POST['nama'] ?? $user['nama']) ?>"
            required>

        <label>Username</label>
        <input type="text" name="username"
            value="<?= htmlspecialchars($_POST['username'] ?? $user['username']) ?>"
            required>

        <label>Password Baru</label>
        <input type="password" name="password">
        <p>Kosongkan jika tidak ingin mengganti password.</p>

        <label>Role Pengguna</label>
        <select name="role" required>
            <?php
            $roleDipilih = $_POST['role'] ?? $user['role'];
            ?>
            <option value="owner" <?= $roleDipilih === 'owner' ? 'selected' : '' ?>>Owner</option>
            <option value="kasir" <?= $roleDipilih === 'kasir' ? 'selected' : '' ?>>Kasir</option>
            <option value="siswa" <?= $roleDipilih === 'siswa' ? 'selected' : '' ?>>Siswa</option>
        </select>

        <button type="submit" name="simpan">Simpan Perubahan</button>
        <a href="pengguna.php" class="kembali">Kembali</a>
    </form>
</div>

</body>
</html>
