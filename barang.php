
<?php
session_start();
require_once "koneksi.php";

// Cek login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'] ?? '';
$nama = $_SESSION['nama'] ?? 'Pengguna';

// Hanya Owner dan Kasir
if (!in_array($role, ['owner', 'kasir'])) {
    header("Location: dashboard.php");
    exit;
}

// Ambil data barang dan kategori
$query = mysqli_query($koneksi, "
    SELECT barang.*, kategori.nama_kategori
    FROM barang
    LEFT JOIN kategori
        ON barang.id_kategori = kategori.id_kategori
    ORDER BY barang.id_barang DESC
");

if (!$query) {
    die("Gagal mengambil data barang: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Barang - KantinKu</title>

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
    margin-left: 18px;
    font-size: 14px;
}

.navbar a:hover {
    opacity: 0.8;
}

.container {
    width: 90%;
    max-width: 1200px;
    margin: 35px auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.header h2 {
    color: #172554;
    font-size: 27px;
}

.header p {
    color: #64748b;
    margin-top: 7px;
    font-size: 14px;
}

.btn {
    display: inline-block;
    padding: 11px 17px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
    border: none;
    cursor: pointer;
}

.btn-tambah {
    background: #2563eb;
    color: white;
}

.btn-edit {
    background: #7c3aed;
    color: white;
    margin-right: 5px;
}

.btn-hapus {
    background: #ef4444;
    color: white;
}

.btn:hover {
    opacity: 0.85;
}

.card {
    background: white;
    border-radius: 14px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(15, 23, 42, 0.06);
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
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

.stok {
    background: #dcfce7;
    color: #15803d;
    padding: 6px 10px;
    border-radius: 20px;
    font-weight: bold;
}

.stok-habis {
    background: #fee2e2;
    color: #dc2626;
    padding: 6px 10px;
    border-radius: 20px;
    font-weight: bold;
}

.kosong {
    text-align: center;
    color: #64748b;
    padding: 30px;
}

@media (max-width: 600px) {
    .navbar {
        padding: 18px 5%;
    }

    .navbar a {
        margin-left: 0;
        margin-right: 12px;
    }

    .container {
        width: 94%;
        margin-top: 25px;
    }

    .header h2 {
        font-size: 22px;
    }
}
</style>
</head>

<body>

<div class="navbar">
    <div class="logo">KantinKu</div>

    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="barang.php">Data Barang</a>

        <?php if ($role === 'owner'): ?>
            <a href="kategori.php">Kategori</a>
            <a href="pengguna.php">Pengguna</a>
        <?php endif; ?>

        <a href="transaksi.php">Transaksi</a>
        <a href="riwayat_transaksi.php">Riwayat</a>
    </div>
</div>

<div class="container">

    <div class="header">
        <div>
            <h2>Data Barang</h2>
            <p>Kelola dan lihat daftar barang KantinKu.</p>
        </div>

        <?php if ($role === 'owner'): ?>
            <a href="tambah_barang.php" class="btn btn-tambah">
                + Tambah Barang
            </a>
        <?php endif; ?>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>

                    <?php if ($role === 'owner'): ?>
                        <th>Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>

            <tbody>
            <?php if (mysqli_num_rows($query) > 0): ?>
                <?php $no = 1; ?>
                <?php while ($barang = mysqli_fetch_assoc($query)): ?>
                    <tr>
                        <td><?= $no++; ?></td>

                        <td>
                            <strong>
                                <?= htmlspecialchars($barang['nama_barang']); ?>
                            </strong>
                        </td>

                        <td>
                            <?= htmlspecialchars($barang['nama_kategori'] ?? '-'); ?>
                        </td>

                        <td>
                            Rp<?= number_format((float)$barang['harga'], 0, ',', '.'); ?>
                        </td>

                        <td>
                            <?php if ((int)$barang['stok'] > 0): ?>
                                <span class="stok">
                                    <?= (int)$barang['stok']; ?>
                                </span>
                            <?php else: ?>
                                <span class="stok-habis">Habis</span>
                            <?php endif; ?>
                        </td>

                        <?php if ($role === 'owner'): ?>
                            <td>
                                <a
                                    href="edit_barang.php?id=<?= (int)$barang['id_barang']; ?>"
                                    class="btn btn-edit">
                                    Edit
                                </a>

                                <a
                                    href="hapus_barang.php?id=<?= (int)$barang['id_barang']; ?>"
                                    class="btn btn-hapus"
                                    onclick="return confirm('Yakin ingin menghapus barang ini?')">
                                    Hapus
                                </a>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                    <td colspan="<?= $role === 'owner' ? 6 : 5; ?>" class="kosong">
                        Belum ada data barang.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
