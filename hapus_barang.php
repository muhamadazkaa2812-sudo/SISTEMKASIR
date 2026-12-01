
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
    header("Location: barang.php");
    exit;
}

// Token keamanan
if (empty($_SESSION['token_hapus'])) {
    $_SESSION['token_hapus'] = bin2hex(random_bytes(32));
}

$error = "";
$barang = null;

// Ambil ID barang
$id_barang = filter_input(
    INPUT_POST,
    'id',
    FILTER_VALIDATE_INT
);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $id_barang = filter_input(
        INPUT_GET,
        'id',
        FILTER_VALIDATE_INT
    );
}

// Validasi ID
if (!$id_barang || $id_barang < 1) {
    header("Location: barang.php");
    exit;
}

// Ambil data barang
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT * FROM barang WHERE id_barang = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id_barang);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$barang = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$barang) {
    header("Location: barang.php");
    exit;
}

// Proses penghapusan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['token'] ?? '';

    if (!hash_equals($_SESSION['token_hapus'], $token)) {
        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } else {

        // Cek apakah barang digunakan dalam pesanan
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT COUNT(*) AS jumlah
             FROM detail_pesanan
             WHERE id_barang = ?"
        );

        mysqli_stmt_bind_param($cek, "i", $id_barang);
        mysqli_stmt_execute($cek);

        $data = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
        mysqli_stmt_close($cek);

        if ((int) $data['jumlah'] > 0) {
            $error = "Barang tidak bisa dihapus karena sudah digunakan dalam pesanan.";
        } else {

            // Hapus barang
            $hapus = mysqli_prepare(
                $koneksi,
                "DELETE FROM barang WHERE id_barang = ?"
            );

            mysqli_stmt_bind_param($hapus, "i", $id_barang);

            if (
                mysqli_stmt_execute($hapus) &&
                mysqli_stmt_affected_rows($hapus) > 0
            ) {
                mysqli_stmt_close($hapus);

                unset($_SESSION['token_hapus']);

                header("Location: barang.php");
                exit;
            } else {
                $error = "Barang gagal dihapus.";
            }

            mysqli_stmt_close($hapus);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Hapus Barang - KantinKu</title>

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

header {
    background: linear-gradient(110deg, #172554, #2563eb, #7c3aed);
    color: white;
    padding: 22px 5%;
    font-size: 23px;
    font-weight: bold;
    box-shadow: 0 4px 15px rgba(23, 37, 84, 0.15);
}

.container {
    max-width: 550px;
    margin: 65px auto;
    padding: 0 20px;
}

.card {
    background: white;
    padding: 35px;
    border-radius: 18px;
    text-align: center;
    box-shadow: 0 8px 30px rgba(23, 37, 84, 0.08);
    border: 1px solid #e2e8f0;
}

.icon {
    width: 75px;
    height: 75px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 22px;
    border-radius: 50%;
    background: #fee2e2;
    font-size: 35px;
}

h2 {
    color: #172554;
    margin-bottom: 12px;
    font-size: 24px;
}

.deskripsi {
    color: #64748b;
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 22px;
}

.detail {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 18px;
    margin-bottom: 22px;
    text-align: left;
}

.detail p {
    margin: 9px 0;
    font-size: 14px;
    color: #475569;
}

.detail strong {
    color: #172554;
}

.peringatan {
    background: #fff7ed;
    color: #c2410c;
    border: 1px solid #fed7aa;
    padding: 13px;
    border-radius: 10px;
    font-size: 13px;
    line-height: 1.6;
    margin-bottom: 22px;
}

.error {
    background: #fee2e2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    padding: 13px;
    border-radius: 10px;
    font-size: 14px;
    margin-bottom: 20px;
}

.tombol {
    display: flex;
    gap: 12px;
}

button, .kembali {
    flex: 1;
    padding: 14px;
    border: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: bold;
    text-decoration: none;
    cursor: pointer;
}

.btn-hapus {
    background: #dc2626;
    color: white;
}

.btn-hapus:hover {
    background: #b91c1c;
}

.kembali {
    background: #e2e8f0;
    color: #334155;
}

.kembali:hover {
    background: #cbd5e1;
}

@media(max-width: 500px) {
    header {
        font-size: 19px;
    }

    .container {
        margin: 35px auto;
        padding: 0 12px;
    }

    .card {
        padding: 24px;
    }

    .tombol {
        flex-direction: column;
    }
}
</style>
</head>

<body>

<header>
    KantinKu | Hapus Barang
</header>

<div class="container">

    <div class="card">

        <div class="icon">🗑️</div>

        <h2>Konfirmasi Hapus Barang</h2>

        <p class="deskripsi">
            Apakah kamu yakin ingin menghapus barang berikut?
            Pastikan data yang dipilih sudah benar.
        </p>

        <?php if ($error !== ''): ?>

            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <div class="detail">

            <p>
                <strong>Nama Barang:</strong>
                <?= htmlspecialchars($barang['nama_barang']) ?>
            </p>

            <p>
                <strong>Harga:</strong>
                Rp <?= number_format((float) $barang['harga'], 0, ',', '.') ?>
            </p>

            <p>
                <strong>Stok:</strong>
                <?= (int) $barang['stok'] ?>
            </p>

        </div>

        <div class="peringatan">
            Perhatian! Barang yang sudah digunakan dalam pesanan
            tidak dapat dihapus. Tindakan penghapusan tidak dapat dibatalkan.
        </div>

        <form method="POST">

            <input
                type="hidden"
                name="id"
                value="<?= (int) $id_barang ?>"
            >

            <input
                type="hidden"
                name="token"
                value="<?= htmlspecialchars($_SESSION['token_hapus']) ?>"
            >

            <div class="tombol">

                <button
                    type="submit"
                    name="hapus"
                    class="btn-hapus"
                >
                    Ya, Hapus Barang
                </button>

                <a href="barang.php" class="kembali">
                    Batal
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
