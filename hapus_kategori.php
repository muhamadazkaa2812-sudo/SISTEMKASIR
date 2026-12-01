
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
    header("Location: kategori.php");
    exit;
}

// Ambil kategori
$stmt = $koneksi->prepare(
    "SELECT nama_kategori FROM kategori WHERE id_kategori = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$kategori = $result->fetch_assoc();
$stmt->close();

if (!$kategori) {
    header("Location: kategori.php");
    exit;
}

$pesan = "";

// Proses hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Cek apakah kategori masih digunakan barang
    $stmt = $koneksi->prepare(
        "SELECT COUNT(*) AS jumlah FROM barang WHERE id_kategori = ?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $jumlah = $stmt->get_result()->fetch_assoc()['jumlah'];
    $stmt->close();

    if ($jumlah > 0) {
        $pesan = "Kategori tidak bisa dihapus karena masih digunakan oleh barang.";
    } else {
        $stmt = $koneksi->prepare(
            "DELETE FROM kategori WHERE id_kategori = ?"
        );
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: kategori.php?pesan=berhasil_hapus");
            exit;
        } else {
            $pesan = "Kategori gagal dihapus!";
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hapus Kategori - KantinKu</title>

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
    max-width: 480px;
    margin: 60px auto;
    padding: 30px;
    background: white;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    text-align: center;
}

h2 {
    color: #172554;
}

.nama {
    color: #7c3aed;
    font-weight: bold;
}

.pesan {
    padding: 12px;
    margin: 15px 0;
    background: #fee2e2;
    color: #b91c1c;
    border-radius: 8px;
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
    margin-top: 20px;
}

button {
    background: #dc2626;
}

.kembali {
    background: #64748b;
    margin-left: 5px;
}
</style>
</head>

<body>

<div class="container">
    <h2>Hapus Kategori</h2>

    <p>Apakah kamu yakin ingin menghapus kategori:</p>

    <p class="nama">
        <?= htmlspecialchars($kategori['nama_kategori']) ?>
    </p>

    <?php if ($pesan !== ''): ?>
        <div class="pesan">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <button type="submit">Ya, Hapus</button>
        <a href="kategori.php" class="kembali">Batal</a>
    </form>
</div>

</body>
</html>
