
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

// Cek hak akses
if (!in_array($role, ['owner', 'kasir', 'siswa'], true)) {
    header("Location: dashboard.php");
    exit;
}

// Query riwayat transaksi
if ($role === 'siswa') {

    // Siswa hanya melihat transaksi miliknya sendiri
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT
            t.id_transaksi,
            t.total,
            t.bayar,
            t.kembalian,
            t.tanggal,
            p.id_pesanan,
            siswa.nama AS nama_siswa,
            kasir.nama AS nama_kasir
        FROM transaksi t
        INNER JOIN pesanan p
            ON t.id_pesanan = p.id_pesanan
        INNER JOIN users siswa
            ON p.id_siswa = siswa.id_user
        INNER JOIN users kasir
            ON t.id_kasir = kasir.id_user
        WHERE p.id_siswa = ?
        ORDER BY t.id_transaksi DESC"
    );

    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);
    $query = mysqli_stmt_get_result($stmt);

} else {

    // Owner dan Kasir melihat semua transaksi
    $query = mysqli_query(
        $koneksi,
        "SELECT
            t.id_transaksi,
            t.total,
            t.bayar,
            t.kembalian,
            t.tanggal,
            p.id_pesanan,
            siswa.nama AS nama_siswa,
            kasir.nama AS nama_kasir
        FROM transaksi t
        INNER JOIN pesanan p
            ON t.id_pesanan = p.id_pesanan
        INNER JOIN users siswa
            ON p.id_siswa = siswa.id_user
        INNER JOIN users kasir
            ON t.id_kasir = kasir.id_user
        ORDER BY t.id_transaksi DESC"
    );
}

if (!$query) {
    die("Gagal mengambil riwayat transaksi: " . mysqli_error($koneksi));
}

// Hitung jumlah transaksi
$total_transaksi = mysqli_num_rows($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Riwayat Transaksi - KantinKu</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f1f5f9;
    color: #1e293b;
}

.navbar {
    background: linear-gradient(120deg, #172554, #2563eb, #7c3aed);
    color: white;
    padding: 20px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 23px;
    font-weight: bold;
}

.navbar a {
    color: white;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
}

.navbar a:hover {
    opacity: 0.8;
}

.container {
    max-width: 1250px;
    width: 90%;
    margin: 35px auto;
}

.judul {
    margin-bottom: 25px;
}

.judul h1 {
    color: #172554;
    font-size: 27px;
}

.judul p {
    color: #64748b;
    margin-top: 8px;
    font-size: 14px;
}

.info {
    background: linear-gradient(120deg, #eff6ff, #f5f3ff);
    padding: 22px;
    border-radius: 14px;
    margin-bottom: 22px;
}

.info h3 {
    color: #1e3a8a;
    margin-bottom: 8px;
}

.info p {
    color: #475569;
    font-size: 14px;
    margin-top: 5px;
}

.jumlah-card {
    display: inline-block;
    margin-top: 15px;
    padding: 10px 15px;
    background: white;
    border-radius: 9px;
    color: #2563eb;
    font-weight: bold;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 14px;
    box-shadow: 0 5px 20px rgba(15, 23, 42, 0.06);
    overflow-x: auto;
}

.card h3 {
    color: #172554;
    margin-bottom: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

th {
    background: #eff6ff;
    color: #1e3a8a;
    padding: 15px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 15px;
    border-bottom: 1px solid #e2e8f0;
    font-size: 13px;
}

tr:hover td {
    background: #f8fafc;
}

.nomor {
    font-weight: bold;
    color: #2563eb;
}

.uang {
    font-weight: bold;
    color: #1e3a8a;
}

.btn-struk {
    display: inline-block;
    background: linear-gradient(120deg, #2563eb, #7c3aed);
    color: white;
    padding: 9px 13px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
}

.btn-struk:hover {
    opacity: 0.85;
}

.kosong {
    text-align: center;
    color: #64748b;
    padding: 30px;
}

@media(max-width: 600px) {
    .navbar {
        padding: 18px 5%;
    }

    .container {
        width: 94%;
        margin: 25px auto;
    }

    .judul h1 {
        font-size: 23px;
    }

    .card {
        padding: 18px;
    }
}
</style>
</head>

<body>

<nav class="navbar">
    <div class="logo">KantinKu</div>

    <a href="dashboard.php">← Kembali ke Dashboard</a>
</nav>

<div class="container">

    <div class="judul">
        <h1>Riwayat Transaksi</h1>
        <p>Daftar catatan transaksi penjualan KantinKu.</p>
    </div>

    <div class="info">

        <h3>Halo, <?= htmlspecialchars($nama); ?>!</h3>

        <?php if ($role === 'siswa'): ?>
            <p>Berikut adalah riwayat transaksi milik kamu sendiri.</p>
        <?php else: ?>
            <p>Berikut adalah seluruh riwayat transaksi KantinKu.</p>
        <?php endif; ?>

        <div class="jumlah-card">
            Total Transaksi: <?= $total_transaksi; ?>
        </div>

    </div>

    <div class="card">

        <h3>Daftar Transaksi</h3>

        <table>

            <thead>
                <tr>
                    <th>No</th>
                    <th>ID Transaksi</th>
                    <th>Nama Siswa</th>
                    <th>Nama Kasir</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Bayar</th>
                    <th>Kembalian</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($total_transaksi > 0): ?>

                <?php $no = 1; ?>

                <?php while ($row = mysqli_fetch_assoc($query)): ?>

                    <tr>

                        <td class="nomor">
                            <?= $no++; ?>
                        </td>

                        <td>
                            #<?= (int)$row['id_transaksi']; ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['nama_siswa']); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['nama_kasir']); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['tanggal']); ?>
                        </td>

                        <td class="uang">
                            Rp<?= number_format((float)$row['total'], 0, ',', '.'); ?>
                        </td>

                        <td>
                            Rp<?= number_format((float)$row['bayar'], 0, ',', '.'); ?>
                        </td>

                        <td>
                            Rp<?= number_format((float)$row['kembalian'], 0, ',', '.'); ?>
                        </td>

                        <td>
                            <a
                                href="struk.php?id=<?= (int)$row['id_transaksi']; ?>"
                                class="btn-struk">
                                Lihat Struk
                            </a>
                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="9" class="kosong">
                        Belum ada riwayat transaksi.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>

<?php
if (isset($stmt)) {
    mysqli_stmt_close($stmt);
}
?>
