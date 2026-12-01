<?php
session_start();
require_once "koneksi.php";

// Cek apakah sudah login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

// Proses tambah menu
if (isset($_POST['simpan'])) {
    $nama_menu = trim($_POST['nama_menu']);
    $kategori = trim($_POST['kategori']);
    $harga = (int) $_POST['harga'];
    $stok = (int) $_POST['stok'];

    if ($nama_menu === "" || $kategori === "" || $harga < 0 || $stok < 0) {
        $pesan = "Semua data harus diisi dengan benar!";
    } else {
        $query = "INSERT INTO menu (nama_menu, kategori, harga, stok)
                  VALUES (?, ?, ?, ?)";

        $stmt = mysqli_prepare($koneksi, $query);
        mysqli_stmt_bind_param(
            $stmt,
            "ssii",
            $nama_menu,
            $kategori,
            $harga,
            $stok
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: menu.php");
            exit;
        } else {
            $pesan = "Gagal menambahkan menu!";
        }

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Menu - KantinKu</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #fff7ed;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 450px;
            margin: 30px auto;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px #ddd;
        }

        h2 {
            color: #ea580c;
            text-align: center;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 11px;
            margin-top: 7px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 7px;
        }

        button {
            width: 100%;
            padding: 12px;
            margin-top: 22px;
            background: #ea580c;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
        }

        .pesan {
            color: red;
            text-align: center;
        }

        .kembali {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #ea580c;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Tambah Menu KantinKu</h2>

    <?php if (isset($pesan)) { ?>
        <p class="pesan"><?= htmlspecialchars($pesan) ?></p>
    <?php } ?>

    <form method="POST">
        <label>Nama Makanan / Minuman</label>
        <input type="text" name="nama_menu"
               placeholder="Contoh: Nasi Goreng" required>

        <label>Kategori</label>
        <select name="kategori" required>
            <option value="">-- Pilih Kategori --</option>
            <option value="Makanan">Makanan</option>
            <option value="Minuman">Minuman</option>
            <option value="Snack">Snack</option>
        </select>

        <label>Harga (Rp)</label>
        <input type="number" name="harga"
               min="0" placeholder="Contoh: 15000" required>

        <label>Stok</label>
        <input type="number" name="stok"
               min="0" placeholder="Contoh: 20" required>

        <button type="submit" name="simpan">
            Simpan Menu
        </button>
    </form>

    <a href="menu.php" class="kembali">Kembali ke Data Menu</a>
</div>

</body>
</html>