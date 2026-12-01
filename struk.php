
<?php
session_start();
require_once "koneksi.php";

// Cek login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$role = $_SESSION['role'] ?? '';
$nama = $_SESSION['nama'] ?? 'Pengguna';

// Cek role
if (!in_array($role, ['owner', 'kasir', 'siswa'], true)) {
    header("Location: dashboard.php");
    exit;
}

// Cek ID transaksi
$id_transaksi = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id_transaksi || $id_transaksi <= 0) {
    echo "<script>
        alert('ID transaksi tidak valid!');
        window.location='riwayat_transaksi.php';
    </script>";
    exit;
}

// Ambil data transaksi
$sql = "
    SELECT
        t.id_transaksi,
        t.id_pesanan,
        t.id_kasir,
        t.total,
        t.bayar,
        t.kembalian,
        t.tanggal,
        p.id_siswa,
        siswa.nama AS nama_siswa,
        kasir.nama AS nama_kasir
    FROM transaksi t
    INNER JOIN pesanan p
        ON t.id_pesanan = p.id_pesanan
    INNER JOIN users siswa
        ON p.id_siswa = siswa.id_user
    INNER JOIN users kasir
        ON t.id_kasir = kasir.id_user
    WHERE t.id_transaksi = ?
";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    die("Gagal menyiapkan data transaksi.");
}

mysqli_stmt_bind_param($stmt, "i", $id_transaksi);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$transaksi = mysqli_fetch_assoc($hasil);
mysqli_stmt_close($stmt);

// Cek transaksi
if (!$transaksi) {
    echo "<script>
        alert('Transaksi tidak ditemukan!');
        window.location='riwayat_transaksi.php';
    </script>";
    exit;
}

// Siswa hanya boleh melihat struk sendiri
if (
    $role === 'siswa' &&
    (int) $transaksi['id_siswa'] !== $id_user
) {
    echo "<script>
        alert('Akses ditolak!');
        window.location='riwayat_transaksi.php';
    </script>";
    exit;
}

// Ambil detail barang
$stmtDetail = mysqli_prepare(
    $koneksi,
    "SELECT
        b.nama_barang,
        d.jumlah,
        d.harga
    FROM detail_pesanan d
    INNER JOIN barang b
        ON d.id_barang = b.id_barang
    WHERE d.id_pesanan = ?"
);

if (!$stmtDetail) {
    die("Gagal menyiapkan detail barang.");
}

mysqli_stmt_bind_param(
    $stmtDetail,
    "i",
    $transaksi['id_pesanan']
);

mysqli_stmt_execute($stmtDetail);
$detail = mysqli_stmt_get_result($stmtDetail);

$daftar_barang = [];

while ($row = mysqli_fetch_assoc($detail)) {
    $row['subtotal'] = (int) $row['jumlah'] * (float) $row['harga'];
    $daftar_barang[] = $row;
}

mysqli_stmt_close($stmtDetail);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Struk Transaksi - KantinKu</title>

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

.container {
    max-width: 700px;
    margin: 40px auto;
    padding: 20px;
}

.struk {
    background: #ffffff;
    padding: 35px;
    border-radius: 18px;
    box-shadow: 0 8px 30px rgba(23, 37, 84, 0.09);
    border: 1px solid #e2e8f0;
}

.header {
    text-align: center;
    padding-bottom: 25px;
    border-bottom: 2px dashed #cbd5e1;
}

.logo {
    display: inline-block;
    background: linear-gradient(135deg, #2563eb, #7c3aed);
    color: white;
    padding: 13px 25px;
    border-radius: 12px;
    margin-bottom: 12px;
}

.header h1 {
    font-size: 27px;
    letter-spacing: 1px;
}

.header p {
    color: #64748b;
    font-size: 14px;
    margin-top: 6px;
}

.info {
    padding: 22px 0;
    border-bottom: 2px dashed #cbd5e1;
}

.info p {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin: 12px 0;
    font-size: 14px;
}

.info strong {
    color: #334155;
}

.info span {
    text-align: right;
    color: #64748b;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin: 25px 0;
}

th {
    background: #eff6ff;
    color: #2563eb;
    font-weight: bold;
}

th, td {
    padding: 13px 8px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    font-size: 13px;
}

.angka {
    text-align: right;
}

.total {
    border-top: 2px dashed #cbd5e1;
    padding-top: 18px;
}

.total p {
    display: flex;
    justify-content: space-between;
    margin: 13px 0;
    font-size: 15px;
}

.total .grand-total {
    background: linear-gradient(135deg, #eff6ff, #f5f3ff);
    padding: 16px;
    border-radius: 10px;
    font-size: 19px;
    font-weight: bold;
    color: #2563eb;
}

.footer {
    text-align: center;
    margin-top: 28px;
    padding-top: 22px;
    border-top: 2px dashed #cbd5e1;
    color: #64748b;
    font-size: 13px;
    line-height: 1.8;
}

.tombol {
    display: flex;
    gap: 12px;
    margin-top: 22px;
}

.tombol a,
.tombol button {
    flex: 1;
    text-align: center;
    padding: 14px;
    border: none;
    border-radius: 10px;
    text-decoration: none;
    font-weight: bold;
    cursor: pointer;
    font-size: 14px;
}

.btn-kembali {
    background: #e2e8f0;
    color: #334155;
}

.btn-kembali:hover {
    background: #cbd5e1;
}

.btn-cetak {
    background: linear-gradient(135deg, #2563eb, #7c3aed);
    color: white;
}

.btn-cetak:hover {
    opacity: 0.9;
}

@media print {
    body {
        background: white;
    }

    .container {
        margin: 0 auto;
        padding: 0;
    }

    .struk {
        box-shadow: none;
        border: none;
        border-radius: 0;
    }

    .tombol {
        display: none;
    }
}

@media(max-width: 500px) {
    .container {
        margin: 15px auto;
        padding: 10px;
    }

    .struk {
        padding: 18px;
    }

    th, td {
        padding: 10px 4px;
        font-size: 11px;
    }

    .info p {
        font-size: 12px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="struk">

        <div class="header">
            <div class="logo">
                <h1>KantinKu</h1>
            </div>

            <p><strong>Bukti Pembayaran Transaksi</strong></p>
            <p>Terima kasih telah berbelanja</p>
        </div>

        <div class="info">

            <p>
                <strong>ID Transaksi</strong>
                <span>#<?= (int) $transaksi['id_transaksi'] ?></span>
            </p>

            <p>
                <strong>Tanggal</strong>
                <span><?= htmlspecialchars($transaksi['tanggal']) ?></span>
            </p>

            <p>
                <strong>Nama Siswa</strong>
                <span><?= htmlspecialchars($transaksi['nama_siswa']) ?></span>
            </p>

            <p>
                <strong>Nama Kasir</strong>
                <span><?= htmlspecialchars($transaksi['nama_kasir']) ?></span>
            </p>

        </div>

        <table>
            <thead>
                <tr>
                    <th>Nama Barang</th>
                    <th>Jumlah</th>
                    <th class="angka">Harga</th>
                    <th class="angka">Subtotal</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($daftar_barang) > 0): ?>

                    <?php foreach ($daftar_barang as $row): ?>

                        <tr>
                            <td><?= htmlspecialchars($row['nama_barang']) ?></td>

                            <td><?= (int) $row['jumlah'] ?></td>

                            <td class="angka">
                                Rp <?= number_format((float) $row['harga'], 0, ',', '.') ?>
                            </td>

                            <td class="angka">
                                Rp <?= number_format((float) $row['subtotal'], 0, ',', '.') ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" style="text-align:center;">
                            Tidak ada detail barang.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

        <div class="total">

            <p class="grand-total">
                <span>Total</span>
                <span>
                    Rp <?= number_format((float) $transaksi['total'], 0, ',', '.') ?>
                </span>
            </p>

            <p>
                <span>Bayar</span>
                <strong>
                    Rp <?= number_format((float) $transaksi['bayar'], 0, ',', '.') ?>
                </strong>
            </p>

            <p>
                <span>Kembalian</span>
                <strong>
                    Rp <?= number_format((float) $transaksi['kembalian'], 0, ',', '.') ?>
                </strong>
            </p>

        </div>

        <div class="footer">
            <p><strong>Terima kasih telah berbelanja di KantinKu.</strong></p>
            <p>Semoga hari kamu menyenangkan!</p>
        </div>

    </div>

    <div class="tombol">

        <a href="riwayat_transaksi.php" class="btn-kembali">
            ← Kembali
        </a>

        <button onclick="window.print()" class="btn-cetak">
            Cetak Struk
        </button>

    </div>

</div>

</body>
</html>
