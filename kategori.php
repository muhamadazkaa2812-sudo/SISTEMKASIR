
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

// Proses tambah kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {

    $nama_kategori = trim($_POST['nama_kategori'] ?? '');

    if ($nama_kategori === '') {
        header("Location: kategori.php?pesan=kosong");
        exit;
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO kategori (nama_kategori) VALUES (?)"
    );

    mysqli_stmt_bind_param($stmt, "s", $nama_kategori);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        header("Location: kategori.php?pesan=berhasil");
        exit;
    } else {
        mysqli_stmt_close($stmt);
        header("Location: kategori.php?pesan=gagal");
        exit;
    }
}

$pesan = $_GET['pesan'] ?? '';

// Ambil data kategori
$query = mysqli_query(
    $koneksi,
    "SELECT * FROM kategori ORDER BY id_kategori DESC"
);

if (!$query) {
    die("Gagal mengambil data kategori: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Data Kategori - KantinKu</title>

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

/* Navbar */
.navbar {
    background: linear-gradient(120deg, #172554, #2563eb, #7c3aed);
    color: white;
    padding: 20px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    box-shadow: 0 4px 15px rgba(23, 37, 84, 0.12);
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

/* Container */
.container {
    width: 90%;
    max-width: 1100px;
    margin: 40px auto;
}

.header {
    margin-bottom: 28px;
}

.header h2 {
    color: #172554;
    font-size: 27px;
}

.header p {
    color: #64748b;
    margin-top: 8px;
    font-size: 14px;
}

/* Layout */
.content {
    display: grid;
    grid-template-columns: 320px 1fr;
    gap: 22px;
    align-items: start;
}

/* Card */
.card {
    background: white;
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 8px 25px rgba(23, 37, 84, 0.06);
    border: 1px solid #e2e8f0;
}

.card h3 {
    color: #172554;
    margin-bottom: 22px;
    font-size: 18px;
}

/* Form */
input[type="text"] {
    width: 100%;
    padding: 14px;
    border: 1px solid #cbd5e1;
    border-radius: 9px;
    outline: none;
    margin-bottom: 16px;
    font-size: 14px;
}

input[type="text"]:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

button {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 9px;
    background: linear-gradient(120deg, #2563eb, #7c3aed);
    color: white;
    font-weight: bold;
    cursor: pointer;
    font-size: 14px;
}

button:hover {
    opacity: 0.9;
}

/* Table */
.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 450px;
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

/* Tombol aksi */
.btn {
    display: inline-block;
    padding: 9px 12px;
    border-radius: 7px;
    color: white;
    text-decoration: none;
    font-size: 12px;
    font-weight: bold;
    margin: 2px;
}

.btn-edit {
    background: #7c3aed;
}

.btn-hapus {
    background: #ef4444;
}

.btn:hover {
    opacity: 0.85;
}

/* Alert */
.alert {
    padding: 14px 16px;
    border-radius: 9px;
    margin-bottom: 22px;
    font-size: 14px;
}

.alert-success {
    background: #dcfce7;
    color: #166534;
}

.alert-error {
    background: #fee2e2;
    color: #991b1b;
}

.kosong {
    text-align: center;
    color: #64748b;
    padding: 25px;
}

/* Responsive */
@media(max-width: 800px) {
    .content {
        grid-template-columns: 1fr;
    }

    .container {
        width: 94%;
    }

    .navbar {
        align-items: flex-start;
    }

    .navbar a {
        display: inline-block;
        margin: 8px 12px 5px 0;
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
        <a href="kategori.php">Kategori</a>
        <a href="pengguna.php">Pengguna</a>
        <a href="transaksi.php">Transaksi</a>
        <a href="riwayat_transaksi.php">Riwayat</a>
    </div>

</div>

<div class="container">

    <div class="header">
        <h2>Data Kategori</h2>
        <p>Kelola kategori makanan, minuman, dan barang kantin.</p>
    </div>

    <?php if ($pesan === 'berhasil'): ?>

        <div class="alert alert-success">
            Kategori berhasil ditambahkan.
        </div>

    <?php elseif ($pesan === 'kosong'): ?>

        <div class="alert alert-error">
            Nama kategori tidak boleh kosong.
        </div>

    <?php elseif ($pesan === 'gagal'): ?>

        <div class="alert alert-error">
            Kategori gagal ditambahkan.
        </div>

    <?php endif; ?>

    <div class="content">

        <!-- Form Tambah Kategori -->
        <div class="card">

            <h3>+ Tambah Kategori</h3>

            <form action="kategori.php" method="POST">

                <input
                    type="text"
                    name="nama_kategori"
                    placeholder="Contoh: Makanan"
                    required
                >

                <button type="submit" name="tambah">
                    Simpan Kategori
                </button>

            </form>

        </div>

        <!-- Daftar Kategori -->
        <div class="card">

            <h3>Daftar Kategori</h3>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Kategori</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($query) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($kategori = mysqli_fetch_assoc($query)): ?>

                            <tr>

                                <td><?= $no++; ?></td>

                                <td>
                                    <?= htmlspecialchars($kategori['nama_kategori']); ?>
                                </td>

                                <td>

                                    <a
                                        href="edit_kategori.php?id=<?= (int) $kategori['id_kategori']; ?>"
                                        class="btn btn-edit">
                                        Edit
                                    </a>

                                    <a
                                        href="hapus_kategori.php?id=<?= (int) $kategori['id_kategori']; ?>"
                                        class="btn btn-hapus"
                                        onclick="return confirm('Yakin ingin menghapus kategori ini?')">
                                        Hapus
                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="kosong">
                                Belum ada kategori.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

</body>
</html>
