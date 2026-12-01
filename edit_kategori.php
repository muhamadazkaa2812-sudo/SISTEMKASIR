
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

// Ambil data kategori
$stmt = $koneksi->prepare(
    "SELECT * FROM kategori WHERE id_kategori = ?"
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

// Proses update
if (isset($_POST['simpan'])) {
    $nama = trim($_POST['nama_kategori'] ?? '');

    if ($nama === '') {
        $pesan = "Nama kategori tidak boleh kosong!";
    } else {
        $stmt = $koneksi->prepare(
            "UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?"
        );
        $stmt->bind_param("si", $nama, $id);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: kategori.php?pesan=berhasil_edit");
            exit;
        } else {
            $pesan = "Gagal mengubah kategori!";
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
<title>Edit Kategori - KantinKu</title>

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
    max-width: 500px;
    margin: 50px auto;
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
    margin: 20px 0 8px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 15px;
}

input:focus {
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
    margin-top: 20px;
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
    <h2>Edit Kategori</h2>
    <p>Ubah nama kategori KantinKu.</p>

    <?php if ($pesan !== ''): ?>
        <div class="pesan">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <label>Nama Kategori</label>

        <input
            type="text"
            name="nama_kategori"
            value="<?= htmlspecialchars(
                $_POST['nama_kategori'] ?? $kategori['nama_kategori']
            ) ?>"
            required
        >

        <button type="submit" name="simpan">
            Simpan Perubahan
        </button>

        <a href="kategori.php" class="kembali">Kembali</a>
    </form>
</div>

</body>
</html>
