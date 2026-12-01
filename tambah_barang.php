
<?php
session_start();
require_once "koneksi.php";

// Cek login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

// Hanya Owner yang boleh menambahkan barang
if (($_SESSION['role'] ?? '') !== 'owner') {
    echo "<script>
        alert('Akses ditolak! Hanya Owner yang boleh menambahkan barang.');
        window.location.href = 'barang.php';
    </script>";
    exit;
}

$error = "";

// Proses tambah barang
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_barang'] ?? '');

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
        $nama === '' ||
        $id_kategori === false || $id_kategori === null || $id_kategori < 1 ||
        $harga === false || $harga === null || $harga < 0 ||
        $stok === false || $stok === null || $stok < 0
    ) {
        $error = "Semua data harus diisi dengan benar.";
    } else {
        // Cek kategori
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id_kategori FROM kategori WHERE id_kategori = ?"
        );

        mysqli_stmt_bind_param($cek, "i", $id_kategori);
        mysqli_stmt_execute($cek);
        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) === 0) {
            $error = "Kategori tidak ditemukan.";
        } else {
            // Simpan barang
            $simpan = mysqli_prepare(
                $koneksi,
                "INSERT INTO barang
                (nama_barang, id_kategori, harga, stok)
                VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $simpan,
                "siii",
                $nama,
                $id_kategori,
                $harga,
                $stok
            );

            if (mysqli_stmt_execute($simpan)) {
                mysqli_stmt_close($simpan);
                mysqli_stmt_close($cek);

                header("Location: barang.php");
                exit;
            } else {
                $error = "Barang gagal disimpan.";
            }

            mysqli_stmt_close($simpan);
        }

        mysqli_stmt_close($cek);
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

<title>Tambah Barang - KantinKu</title>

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
    background: #ffffff;
    transition: 0.2s;
}

input:focus, select:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

/* Tombol */
.simpan {
    width: 100%;
    padding: 15px;
    border: none;
    border-radius: 10px;
    background: linear-gradient(110deg, #2563eb, #7c3aed);
    color: white;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
}

.simpan:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

.kembali {
    display: inline-block;
    margin-top: 22px;
    color: #2563eb;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
}

.kembali:hover {
    color: #7c3aed;
}

/* Pesan error */
.error {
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
}
</style>
</head>

<body>

<header>
    KantinKu | Tambah Barang
</header>

<div class="container">

    <div class="card">

        <div class="icon">📦</div>

        <h2>Tambah Data Barang</h2>

        <p class="deskripsi">
            Masukkan informasi makanan, minuman, atau barang
            yang akan ditambahkan ke dalam sistem KantinKu.
        </p>

        <?php if ($error !== ''): ?>
            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Nama Barang</label>

                <input
                    type="text"
                    name="nama_barang"
                    placeholder="Contoh: Nasi Goreng"
                    value="<?= htmlspecialchars($_POST['nama_barang'] ?? '') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Kategori Barang</label>

                <select name="id_kategori" required>
                    <option value="">-- Pilih Kategori --</option>

                    <?php while ($k = mysqli_fetch_assoc($kategori)): ?>
                        <option
                            value="<?= (int) $k['id_kategori'] ?>"
                            <?= (($_POST['id_kategori'] ?? '') == $k['id_kategori']) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($k['nama_kategori']) ?>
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
                    placeholder="Contoh: 15000"
                    value="<?= htmlspecialchars($_POST['harga'] ?? '') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Stok Barang</label>

                <input
                    type="number"
                    name="stok"
                    min="0"
                    placeholder="Contoh: 20"
                    value="<?= htmlspecialchars($_POST['stok'] ?? '') ?>"
                    required
                >
            </div>

            <button type="submit" class="simpan">
                + Simpan Barang
            </button>

        </form>

        <a href="barang.php" class="kembali">
            ← Kembali ke Data Barang
        </a>

    </div>

</div>

</body>
</html>
