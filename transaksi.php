
<?php
session_start();
require_once "koneksi.php";

// Cek login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

// Cek hak akses
$role = $_SESSION['role'] ?? '';

if (!in_array($role, ['owner', 'kasir'], true)) {
    echo "<script>
        alert('Akses ditolak! Halaman ini hanya untuk Owner dan Kasir.');
        window.location.href = 'dashboard.php';
    </script>";
    exit;
}

// Ambil daftar siswa
$siswa = mysqli_query($koneksi, "
    SELECT id_user, nama
    FROM users
    WHERE role = 'siswa'
    ORDER BY nama ASC
");

// Ambil daftar barang
$barang = mysqli_query($koneksi, "
    SELECT id_barang, nama_barang, harga, stok
    FROM barang
    WHERE stok > 0
    ORDER BY nama_barang ASC
");

if (!$siswa || !$barang) {
    die("Gagal mengambil data: " . mysqli_error($koneksi));
}

$daftarBarang = [];
while ($b = mysqli_fetch_assoc($barang)) {
    $daftarBarang[] = $b;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Transaksi - KantinKu</title>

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
    max-width: 1000px;
    margin: 35px auto;
}

.header {
    margin-bottom: 25px;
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

.card {
    background: white;
    padding: 25px;
    border-radius: 14px;
    box-shadow: 0 5px 20px rgba(15, 23, 42, 0.06);
    margin-bottom: 22px;
}

.card h3 {
    color: #172554;
    margin-bottom: 18px;
}

label {
    display: block;
    font-weight: bold;
    font-size: 14px;
    margin-bottom: 8px;
    color: #334155;
}

select, input {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    outline: none;
    background: white;
}

select:focus, input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

.barang {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    gap: 15px;
    align-items: end;
    padding: 18px;
    margin-bottom: 13px;
    background: #f8faff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
}

.nama-barang {
    font-weight: bold;
    color: #172554;
    margin-bottom: 8px;
}

.harga {
    color: #2563eb;
    font-weight: bold;
    margin-bottom: 6px;
}

.stok {
    color: #64748b;
    font-size: 12px;
}

.barang label {
    margin-top: 0;
}

.subtotal {
    background: #f1f5f9;
    color: #1e3a8a;
    font-weight: bold;
}

.ringkasan {
    background: linear-gradient(120deg, #eff6ff, #f5f3ff);
    padding: 20px;
    border-radius: 12px;
    margin-top: 20px;
}

.ringkasan-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 10px 0;
    font-size: 16px;
}

.ringkasan-item.total {
    border-bottom: 1px solid #cbd5e1;
    font-size: 20px;
    font-weight: bold;
    color: #1e3a8a;
}

.ringkasan-item.kembalian {
    font-weight: bold;
    color: #6d28d9;
}

.tombol {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 22px;
}

button, .kembali {
    display: inline-block;
    padding: 13px 20px;
    border: none;
    border-radius: 8px;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
}

button {
    background: linear-gradient(120deg, #2563eb, #7c3aed);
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

.kosong {
    background: #fff7ed;
    color: #9a3412;
    padding: 15px;
    border-radius: 8px;
    font-size: 14px;
}

@media (max-width: 650px) {
    .container {
        width: 94%;
    }

    .barang {
        grid-template-columns: 1fr;
    }

    .navbar a {
        margin-left: 0;
        margin-right: 12px;
    }

    .header h2 {
        font-size: 23px;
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
        <h2>Transaksi KantinKu</h2>
        <p>Catat pembelian siswa dengan mudah dan cepat.</p>
    </div>

    <form action="proses_transaksi.php" method="POST">

        <div class="card">
            <h3>Informasi Pembeli</h3>

            <label>Nama Siswa</label>
            <select name="id_siswa" required>
                <option value="">-- Pilih Siswa --</option>

                <?php while ($s = mysqli_fetch_assoc($siswa)): ?>
                    <option value="<?= (int)$s['id_user']; ?>">
                        <?= htmlspecialchars($s['nama']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="card">
            <h3>Daftar Barang</h3>

            <?php if (count($daftarBarang) > 0): ?>

                <?php foreach ($daftarBarang as $b): ?>

                    <div class="barang">

                        <div>
                            <div class="nama-barang">
                                <?= htmlspecialchars($b['nama_barang']); ?>
                            </div>

                            <div class="harga">
                                Rp<?= number_format((float)$b['harga'], 0, ',', '.'); ?>
                            </div>

                            <div class="stok">
                                Stok tersedia: <?= (int)$b['stok']; ?>
                            </div>
                        </div>

                        <div>
                            <label>Jumlah</label>
                            <input
                                type="number"
                                name="jumlah[<?= (int)$b['id_barang']; ?>]"
                                min="0"
                                max="<?= (int)$b['stok']; ?>"
                                value="0"
                                class="jumlah"
                                data-harga="<?= (int)$b['harga']; ?>"
                            >
                        </div>

                        <div>
                            <label>Subtotal</label>
                            <input
                                type="text"
                                class="subtotal"
                                value="Rp 0"
                                readonly
                            >
                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="kosong">
                    Belum ada barang tersedia atau stok barang sudah habis.
                </div>

            <?php endif; ?>
        </div>

        <div class="card">
            <h3>Pembayaran</h3>

            <label>Uang Pembayaran</label>
            <input
                type="number"
                name="bayar"
                id="bayar"
                min="0"
                placeholder="Masukkan uang pembayaran"
                required
            >

            <div class="ringkasan">

                <div class="ringkasan-item total">
                    <span>Total Belanja</span>
                    <span id="total">Rp 0</span>
                </div>

                <div class="ringkasan-item kembalian">
                    <span>Kembalian</span>
                    <span id="kembalian">Rp 0</span>
                </div>

            </div>

            <div class="tombol">
                <button
                    type="submit"
                    <?= count($daftarBarang) === 0 ? 'disabled' : ''; ?>>
                    Simpan Transaksi
                </button>

                <a href="dashboard.php" class="kembali">
                    Kembali
                </a>
            </div>
        </div>

    </form>

</div>

<script>
const jumlahInputs = document.querySelectorAll('.jumlah');
const bayarInput = document.getElementById('bayar');

let total = 0;

function rupiah(angka) {
    return 'Rp ' + angka.toLocaleString('id-ID');
}

function hitungTotal() {
    total = 0;

    jumlahInputs.forEach(function(input) {
        const jumlah = parseInt(input.value) || 0;
        const harga = parseInt(input.dataset.harga) || 0;
        const subtotal = jumlah * harga;

        input.closest('.barang')
            .querySelector('.subtotal').value = rupiah(subtotal);

        total += subtotal;
    });

    document.getElementById('total').textContent = rupiah(total);

    const bayar = parseInt(bayarInput.value) || 0;
    const kembalian = bayar >= total ? bayar - total : 0;

    document.getElementById('kembalian').textContent =
        rupiah(kembalian);
}

jumlahInputs.forEach(function(input) {
    input.addEventListener('input', hitungTotal);
});

bayarInput.addEventListener('input', hitungTotal);

document.querySelector('form').addEventListener('submit', function(e) {
    const adaBarang = Array.from(jumlahInputs).some(function(input) {
        return (parseInt(input.value) || 0) > 0;
    });

    if (!adaBarang) {
        e.preventDefault();
        alert('Pilih minimal satu barang!');
    } else if ((parseInt(bayarInput.value) || 0) < total) {
        e.preventDefault();
        alert('Uang pembayaran masih kurang!');
    }
});

hitungTotal();
</script>

</body>
</html>
