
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

$pesan = $_GET['pesan'] ?? '';

// Ambil data pengguna
$query = mysqli_query($koneksi, "
    SELECT id_user, nama, username, role
    FROM users
    ORDER BY id_user DESC
");

if (!$query) {
    die("Gagal mengambil data pengguna: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Pengguna - KantinKu</title>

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
    max-width: 1150px;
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

.card {
    background: white;
    padding: 25px;
    border-radius: 14px;
    box-shadow: 0 5px 20px rgba(15, 23, 42, 0.06);
    overflow-x: auto;
}

.btn {
    display: inline-block;
    padding: 10px 14px;
    border-radius: 8px;
    text-decoration: none;
    color: white;
    font-size: 13px;
    font-weight: bold;
    border: none;
    cursor: pointer;
}

.btn-tambah {
    background: #2563eb;
}

.btn-edit {
    background: #7c3aed;
    margin-right: 5px;
}

.btn-hapus {
    background: #ef4444;
}

.btn:hover {
    opacity: 0.85;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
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

.role {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.owner {
    background: #ede9fe;
    color: #6d28d9;
}

.kasir {
    background: #dbeafe;
    color: #1d4ed8;
}

.siswa {
    background: #dcfce7;
    color: #15803d;
}

.alert {
    padding: 12px 15px;
    border-radius: 8px;
    margin-bottom: 20px;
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

@media (max-width: 650px) {
    .container {
        width: 94%;
    }

    .navbar a {
        margin-left: 0;
        margin-right: 12px;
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
        <a href="kategori.php">Kategori</a>
        <a href="pengguna.php">Pengguna</a>
        <a href="transaksi.php">Transaksi</a>
        <a href="riwayat_transaksi.php">Riwayat</a>
    </div>
</div>

<div class="container">

    <div class="header">
        <div>
            <h2>Data Pengguna</h2>
            <p>Kelola akun Owner, Kasir, dan Siswa KantinKu.</p>
        </div>

        <a href="tambah_pengguna.php" class="btn btn-tambah">
            + Tambah Pengguna
        </a>
    </div>

    <?php if ($pesan === 'berhasil_tambah'): ?>
        <div class="alert alert-success">
            Pengguna berhasil ditambahkan.
        </div>

    <?php elseif ($pesan === 'berhasil_edit'): ?>
        <div class="alert alert-success">
            Data pengguna berhasil diperbarui.
        </div>

    <?php elseif ($pesan === 'berhasil_hapus'): ?>
        <div class="alert alert-success">
            Pengguna berhasil dihapus.
        </div>

    <?php elseif ($pesan === 'tidak_bisa_hapus_diri'): ?>
        <div class="alert alert-error">
            Kamu tidak dapat menghapus akun sendiri.
        </div>

    <?php elseif ($pesan === 'gagal'): ?>
        <div class="alert alert-error">
            Data pengguna gagal diproses.
        </div>
    <?php endif; ?>

    <div class="card">

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php if (mysqli_num_rows($query) > 0): ?>
                <?php $no = 1; ?>

                <?php while ($user = mysqli_fetch_assoc($query)): ?>
                    <tr>
                        <td><?= $no++; ?></td>

                        <td>
                            <strong>
                                <?= htmlspecialchars($user['nama']); ?>
                            </strong>
                        </td>

                        <td>
                            <?= htmlspecialchars($user['username']); ?>
                        </td>

                        <td>
                            <?php $classRole = $user['role']; ?>

                            <span class="role <?= htmlspecialchars($classRole); ?>">
                                <?= htmlspecialchars(ucfirst($user['role'])); ?>
                            </span>
                        </td>

                        <td>
                            <a
                                href="edit_pengguna.php?id=<?= (int)$user['id_user']; ?>"
                                class="btn btn-edit">
                                Edit
                            </a>

                            <?php if ((int)$user['id_user'] !== (int)$_SESSION['id_user']): ?>
                                <a
                                    href="hapus_pengguna.php?id=<?= (int)$user['id_user']; ?>"
                                    class="btn btn-hapus">
                                    Hapus
                                </a>
                            <?php else: ?>
                                <span style="color:#94a3b8;font-size:12px;">
                                    Akun sendiri
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                    <td colspan="5" class="kosong">
                        Belum ada data pengguna.
                    </td>
                </tr>
            <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

</body>
</html>
