
<?php
session_start();
require_once "koneksi.php";

// Cek login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

// Hanya Owner yang boleh mengedit barang
if (($_SESSION['role'] ?? '') !== 'owner') {
    echo "<script>
        alert('Akses ditolak! Hanya Owner yang boleh mengedit barang.');
        window.location.href = 'barang.php';
    </script>";
    exit;
}

// Ambil ID barang
$id_barang = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id_barang || $id_barang < 1) {
    header("Location: barang.php");
    exit;
}

// Ambil data barang
$query = mysqli_prepare(
    $koneksi,
    "SELECT * FROM barang WHERE id_barang = ?"
);

mysqli_stmt_bind_param($query, "i", $id_barang);
mysqli_stmt_execute($query);

$result = mysqli_stmt_get_result($query);
$barang = mysqli_fetch_assoc($result);
mysqli_stmt_close($query);

if (!$barang) {
    echo "<script>
        alert('Barang tidak ditemukan!');
        window.location='barang.php';
    </script>";
    exit;
}

$pesan = "";

// Proses update barang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {

    $nama_barang = trim($_POST['nama_barang'] ?? '');

    $id_kategori = filter_var(
        $_POST['id_kategori'] ?? null,
        FILTER_VALIDATE_INT
    );

    $harga = filter_var(
        $_POST['harga'] ?? null,
        FILTER_VALIDATE_INT
    );

    $stok = filter_var(
        $_POST['stok'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (
        $nama_barang === "" ||
        $id_kategori === false || $id_kategori === null || $id_kategori < 1 ||
        $harga === false || $harga === null || $harga < 0 ||
        $stok === false || $stok === null || $stok < 0
    ) {
        $pesan = "Data tidak boleh kosong atau bernilai negatif.";
    } else {

        // Pastikan kategori tersedia
        $cek_kategori = mysqli_prepare(
            $koneksi,
            "SELECT id_kategori FROM kategori WHERE id_kategori = ?"
        );

        mysqli_stmt_bind_param(
            $cek_kategori,
            "i",
            $id_kategori
        );

        mysqli_stmt_execute($cek_kategori);
        $hasil_kategori = mysqli_stmt_get_result($cek_kategori);

        if (mysqli_num_rows($hasil_kategori) === 0) {
            $pesan = "Kategori tidak ditemukan.";
        } else {

            // Update barang
            $update = mysqli_prepare(
                $koneksi,
                "UPDATE barang
                 SET nama_barang = ?, id_kategori = ?, harga = ?, stok = ?
                 WHERE id_barang = ?"
            );

            mysqli_stmt_bind_param(
                $update,
                "siiii",
                $nama_barang,
                $id_kategori,
                $harga,
                $stok,
                $id_barang
            );

            if (mysqli_stmt_execute($update)) {
                mysqli_stmt_close($update);
                mysqli_stmt_close($cek_kategori);

                header("Location: barang.php");
                exit;
            } else {
                $pesan = "Gagal mengubah barang.";
            }

            mysqli_stmt_close($update);
        }

        mysqli_stmt_close($cek_kategori);
    }
}

// Ambil kategori
$kategori = mysqli_query(
    $koneksi,
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
);

if (!$kategori) {
    die("Gagal mengambil kategori: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Barang - KantinKu</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

/* Navbar */
header {
    background: linear-gradient(110deg, #172554, #2563eb, #7c3aed);
    color: white;
    padding: 22px 5%;
    font-size: 23px;
    font-weight: bold;
    box-shadow: 0 4px 15px rgba(23, 37, 84, 0.15);
}

/* Container */
.container {
    max-width: 680px;
    margin: 45px auto;
    padding: 0 20px;
}

/* Card */
.card {
    background: white;
    padding: 35px;
    border-radius: 18px;
    box-shadow: 0 8px 30px rgba(23, 37, 84, 0.08);
    border: 1px solid #e2e8f0;
}

.icon {
    width: 55px;
    height: 55px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #dbeafe, #ede9fe);
    color: #2563eb;
    border-radius: 14px;
    font-size: 26px;
    margin-bottom: 20px;
}

h2 {
    font-size: 24px;
    margin-bottom: 10px;
    color: #172554;
}

.deskripsi {
    color: #64748b;
    font-size: 14px;
    margin-bottom: 28px;
    line-height: 1.6;
}

/* Form */
.form-group {
    margin-bottom: 22px;
}

label {
    display: block;
    font-weight: bold;
    font-size: 14px;
    margin-bottom: 10px;
    color: #334155;
}

input, select {
    width: 100%;
    padding: 14px 15px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    font-size: 14px;
    color: #334155;
    background: white;
    transition: 0.2s;
}

input:focus, select:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

/* Tombol */
.tombol {
    display: flex;
    gap: 12px;
    margin-top: 28px;
}

button, .kembali {
    flex: 1;
    display: inline-block;
    text-align: center;
    padding: 14px;
    border: none;
    border-radius: 10px;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
}

button {
    background: linear-gradient(110deg, #2563eb, #7c3aed);
    color: white;
}

button:hover {
    opacity: 0.9;
}

.kembali {
    background: #e2e8f0;
    color: #334155;
}

.kembali:hover {
    background: #cbd5e1;
}

/* Pesan error */
.pesan {
    background: #fee2e2;
    color: #b91c1c;
    padding: 13px;
    border-radius: 10px;
    margin-bottom: 22px;
    font-size: 14px;
    border: 1px solid #fecaca;
}

/* Responsive */
@media(max-width: 500px) {
    header {
        font-size: 19px;
    }

    .container {
        margin: 25px auto;
        padding: 0 12px;
    }

    .card {
        padding: 23px;
    }

    .tombol {
        flex-direction: column;
    }
}
</style>
</head>

<body>

<header>
    KantinKu | Edit Barang
</header>

<div class="container">

    <div class="card">

        <div class="icon">✏️</div>

        <h2>Edit Data Barang</h2>

        <p class="deskripsi">
            Ubah informasi barang sesuai data terbaru.
        </p>

        <?php if ($pesan !== ""): ?>
            <div class="pesan">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Nama Barang</label>

                <input
                    type="text"
                    name="nama_barang"
                    placeholder="Masukkan nama barang"
                    value="<?= htmlspecialchars($_POST['nama_barang'] ?? $barang['nama_barang']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Kategori Barang</label>

                <select name="id_kategori" required>

                    <option value="">-- Pilih Kategori --</option>

                    <?php while ($kat = mysqli_fetch_assoc($kategori)): ?>

                        <option
                            value="<?= (int) $kat['id_kategori'] ?>"
                            <?= (
                                ($_POST['id_kategori'] ?? $barang['id_kategori'])
                                == $kat['id_kategori']
                            ) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($kat['nama_kategori']) ?>
                        </option>

                    <?php endwhile; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Harga (Rp)</label>

                <input
                    type="number"
                    name="harga"
                    min="0"
                    placeholder="Masukkan harga barang"
                    value="<?= htmlspecialchars($_POST['harga'] ?? $barang['harga']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Stok Barang</label>

                <input
                    type="number"
                    name="stok"
                    min="0"
                    placeholder="Masukkan jumlah stok"
                    value="<?= htmlspecialchars($_POST['stok'] ?? $barang['stok']) ?>"
                    required
                >
            </div>

            <div class="tombol">

                <button type="submit" name="update">
                    Simpan Perubahan
                </button>

                <a href="barang.php" class="kembali">
                    Kembali
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
