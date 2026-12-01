
<?php
session_start();
require_once "koneksi.php";

// Cek login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

// Data pengguna
$id_user = (int) $_SESSION['id_user'];
$nama = $_SESSION['nama'] ?? 'Pengguna';
$username = $_SESSION['username'] ?? '';
$role = $_SESSION['role'] ?? '';

// Cek role
if (!in_array($role, ['owner', 'kasir', 'siswa'], true)) {
    header("Location: login.php");
    exit;
}

// Inisialisasi statistik
$totalBarang = 0;
$totalStok = 0;
$stokHabis = 0;
$totalPengguna = 0;
$totalTransaksi = 0;
$totalBelanja = 0;

// Statistik Owner dan Kasir
if ($role === 'owner' || $role === 'kasir') {

    $qBarang = mysqli_query($koneksi,
        "SELECT COUNT(*) AS total FROM barang"
    );
    $totalBarang = (int) mysqli_fetch_assoc($qBarang)['total'];

    $qStok = mysqli_query($koneksi,
        "SELECT COALESCE(SUM(stok), 0) AS total FROM barang"
    );
    $totalStok = (int) mysqli_fetch_assoc($qStok)['total'];

    $qHabis = mysqli_query($koneksi,
        "SELECT COUNT(*) AS total FROM barang WHERE stok = 0"
    );
    $stokHabis = (int) mysqli_fetch_assoc($qHabis)['total'];

    if ($role === 'owner') {
        $qPengguna = mysqli_query($koneksi,
            "SELECT COUNT(*) AS total FROM users"
        );
        $totalPengguna = (int) mysqli_fetch_assoc($qPengguna)['total'];
    }

    $qTransaksi = mysqli_query($koneksi,
        "SELECT COUNT(*) AS total
         FROM transaksi
         WHERE DATE(tanggal) = CURDATE()"
    );
    $totalTransaksi = (int) mysqli_fetch_assoc($qTransaksi)['total'];
}

// Statistik khusus Siswa
if ($role === 'siswa') {

    $stmt = mysqli_prepare($koneksi,
        "SELECT
            COUNT(t.id_transaksi) AS jumlah,
            COALESCE(SUM(t.total), 0) AS belanja
         FROM transaksi t
         INNER JOIN pesanan p
            ON t.id_pesanan = p.id_pesanan
         WHERE p.id_siswa = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($hasil);

    $totalTransaksi = (int) $data['jumlah'];
    $totalBelanja = (float) $data['belanja'];

    mysqli_stmt_close($stmt);
}

// Pengaturan role
if ($role === 'owner') {
    $judulRole = 'Administrator / Owner';
    $deskripsiRole = 'Kelola seluruh fitur dan data KantinKu.';
} elseif ($role === 'kasir') {
    $judulRole = 'Kasir';
    $deskripsiRole = 'Kelola transaksi penjualan dan lihat data barang.';
} else {
    $judulRole = 'Siswa';
    $deskripsiRole = 'Lihat riwayat transaksi dan bukti pembayaran milikmu.';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard - KantinKu</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

/* NAVBAR */
.navbar {
    background: linear-gradient(110deg, #172554, #2563eb, #7c3aed);
    color: white;
    padding: 20px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 4px 15px rgba(23, 37, 84, 0.15);
}

.logo {
    font-size: 25px;
    font-weight: 800;
    letter-spacing: 0.5px;
}

.nav-kanan {
    display: flex;
    align-items: center;
    gap: 15px;
}

.nama-user {
    font-size: 14px;
    font-weight: 600;
}

.logout {
    background: white;
    color: #4338ca;
    padding: 10px 18px;
    border-radius: 9px;
    text-decoration: none;
    font-weight: 700;
    transition: 0.3s;
}

.logout:hover {
    background: #e0e7ff;
    transform: translateY(-2px);
}

/* CONTAINER */
.container {
    max-width: 1200px;
    margin: 35px auto;
    padding: 0 20px;
}

/* WELCOME */
.welcome {
    background: linear-gradient(120deg, #2563eb, #7c3aed);
    padding: 35px;
    border-radius: 18px;
    margin-bottom: 30px;
    color: white;
    box-shadow: 0 8px 25px rgba(79, 70, 229, 0.17);
    position: relative;
    overflow: hidden;
}

.welcome h1 {
    font-size: 28px;
    margin-bottom: 12px;
}

.welcome p {
    color: #e0e7ff;
    line-height: 1.7;
}

.role {
    display: inline-block;
    margin-top: 18px;
    padding: 9px 16px;
    border-radius: 30px;
    background: rgba(255,255,255,0.18);
    color: white;
    border: 1px solid rgba(255,255,255,0.3);
    font-size: 13px;
    font-weight: 700;
}

/* JUDUL SECTION */
.judul-section {
    margin-bottom: 20px;
    font-size: 21px;
    color: #172554;
    font-weight: 750;
}

/* STATISTIK */
.statistik {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    padding: 23px;
    border-radius: 15px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 15px rgba(15,23,42,0.04);
    transition: 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 9px 22px rgba(37,99,235,0.10);
}

.stat-icon {
    font-size: 29px;
    margin-bottom: 13px;
}

.stat-card h3 {
    font-size: 27px;
    margin-bottom: 7px;
    color: #4f46e5;
}

.stat-card p {
    color: #64748b;
    font-size: 13px;
}

/* MENU */
.menu-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 35px;
}

.menu-card {
    background: white;
    padding: 25px;
    border-radius: 16px;
    text-decoration: none;
    color: #1e293b;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 15px rgba(15,23,42,0.04);
    transition: 0.3s;
}

.menu-card:hover {
    transform: translateY(-5px);
    border-color: #a5b4fc;
    box-shadow: 0 10px 25px rgba(79,70,229,0.10);
}

.icon {
    font-size: 35px;
    margin-bottom: 16px;
}

.menu-card h3 {
    margin-bottom: 10px;
    color: #172554;
    font-size: 17px;
}

.menu-card p {
    color: #64748b;
    font-size: 14px;
    line-height: 1.7;
    min-height: 45px;
}

.arrow {
    display: inline-block;
    margin-top: 16px;
    color: #4f46e5;
    font-weight: 700;
    font-size: 14px;
}

/* FOOTER */
.footer {
    text-align: center;
    padding: 25px 10px;
    color: #94a3b8;
    font-size: 13px;
}

/* RESPONSIVE */
@media(max-width: 850px) {
    .statistik {
        grid-template-columns: repeat(2, 1fr);
    }

    .menu-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 550px) {
    .navbar {
        padding: 17px 15px;
    }

    .logo {
        font-size: 20px;
    }

    .nama-user {
        display: none;
    }

    .container {
        margin: 22px auto;
    }

    .welcome {
        padding: 24px;
    }

    .welcome h1 {
        font-size: 22px;
    }

    .statistik {
        gap: 12px;
    }

    .stat-card {
        padding: 17px;
    }

    .menu-grid {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<nav class="navbar">
    <div class="logo">🛒 KantinKu</div>

    <div class="nav-kanan">
        <span class="nama-user">
            <?= htmlspecialchars($nama) ?>
        </span>

        <a href="proses_login.php?logout=1" class="logout">
            Logout
        </a>
    </div>
</nav>

<div class="container">

    <div class="welcome">
        <h1>Selamat Datang, <?= htmlspecialchars($nama) ?>!</h1>

        <p>
            Selamat datang di dashboard aplikasi KantinKu.
            <?= htmlspecialchars($deskripsiRole) ?>
        </p>

        <span class="role">
            <?= htmlspecialchars($judulRole) ?>
        </span>
    </div>

    <!-- Statistik Owner dan Kasir -->
    <?php if ($role === 'owner' || $role === 'kasir'): ?>

        <h2 class="judul-section">Statistik Kantin</h2>

        <div class="statistik">

            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <h3><?= $totalBarang ?></h3>
                <p>Total Barang</p>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <h3><?= $totalStok ?></h3>
                <p>Total Stok Barang</p>
            </div>

            <div class="stat-card">
                <div class="stat-icon">⚠️</div>
                <h3><?= $stokHabis ?></h3>
                <p>Barang Stok Habis</p>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🧾</div>
                <h3><?= $totalTransaksi ?></h3>
                <p>Transaksi Hari Ini</p>
            </div>

            <?php if ($role === 'owner'): ?>
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <h3><?= $totalPengguna ?></h3>
                    <p>Total Pengguna</p>
                </div>
            <?php endif; ?>

        </div>

    <?php endif; ?>

    <!-- Statistik Siswa -->
    <?php if ($role === 'siswa'): ?>

        <h2 class="judul-section">Ringkasan Transaksi Saya</h2>

        <div class="statistik">

            <div class="stat-card">
                <div class="stat-icon">🧾</div>
                <h3><?= $totalTransaksi ?></h3>
                <p>Total Transaksi Saya</p>
            </div>

            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <h3 style="font-size:20px;">
                    Rp <?= number_format($totalBelanja, 0, ',', '.') ?>
                </h3>
                <p>Total Belanja Saya</p>
            </div>

        </div>

    <?php endif; ?>

    <!-- MENU OWNER -->
    <?php if ($role === 'owner'): ?>

        <h2 class="judul-section">Menu Pengelolaan</h2>

        <div class="menu-grid">

            <a href="barang.php" class="menu-card">
                <div class="icon">📦</div>
                <h3>Data Barang</h3>
                <p>Melihat dan mengelola seluruh barang kantin.</p>
                <span class="arrow">Kelola Barang →</span>
            </a>

            <a href="tambah_barang.php" class="menu-card">
                <div class="icon">➕</div>
                <h3>Tambah Barang</h3>
                <p>Menambahkan barang baru ke dalam kantin.</p>
                <span class="arrow">Tambah Barang →</span>
            </a>

            <a href="kategori.php" class="menu-card">
                <div class="icon">📂</div>
                <h3>Data Kategori</h3>
                <p>Mengelola kategori makanan, minuman, dan barang kantin.</p>
                <span class="arrow">Kelola Kategori →</span>
            </a>

            <a href="pengguna.php" class="menu-card">
                <div class="icon">👥</div>
                <h3>Data Pengguna</h3>
                <p>Mengelola akun Owner, Kasir, dan Siswa.</p>
                <span class="arrow">Kelola Pengguna →</span>
            </a>

            <a href="transaksi.php" class="menu-card">
                <div class="icon">🛒</div>
                <h3>Transaksi</h3>
                <p>Melakukan transaksi penjualan kantin.</p>
                <span class="arrow">Buka Transaksi →</span>
            </a>

            <a href="riwayat_transaksi.php" class="menu-card">
                <div class="icon">📋</div>
                <h3>Riwayat Transaksi</h3>
                <p>Melihat seluruh riwayat transaksi penjualan.</p>
                <span class="arrow">Lihat Riwayat →</span>
            </a>

        </div>

    <?php endif; ?>

    <!-- MENU KASIR -->
    <?php if ($role === 'kasir'): ?>

        <h2 class="judul-section">Menu Kasir</h2>

        <div class="menu-grid">

            <a href="barang.php" class="menu-card">
                <div class="icon">📦</div>
                <h3>Data Barang</h3>
                <p>Melihat daftar barang dan stok kantin.</p>
                <span class="arrow">Lihat Barang →</span>
            </a>

            <a href="transaksi.php" class="menu-card">
                <div class="icon">🛒</div>
                <h3>Transaksi</h3>
                <p>Melakukan transaksi penjualan kantin.</p>
                <span class="arrow">Buka Transaksi →</span>
            </a>

            <a href="riwayat_transaksi.php" class="menu-card">
                <div class="icon">📋</div>
                <h3>Riwayat Transaksi</h3>
                <p>Melihat seluruh riwayat transaksi penjualan.</p>
                <span class="arrow">Lihat Riwayat →</span>
            </a>

        </div>

    <?php endif; ?>

    <!-- MENU SISWA -->
    <?php if ($role === 'siswa'): ?>

        <h2 class="judul-section">Menu Siswa</h2>

        <div class="menu-grid">

            <a href="riwayat_transaksi.php" class="menu-card">
                <div class="icon">📋</div>
                <h3>Riwayat Transaksi Saya</h3>
                <p>Melihat daftar transaksi yang pernah dilakukan.</p>
                <span class="arrow">Lihat Riwayat →</span>
            </a>

        </div>

    <?php endif; ?>

</div>

<div class="footer">
    &copy; <?= date('Y') ?> KantinKu. Aplikasi Sistem Informasi Kantin.
</div>

</body>
</html>
