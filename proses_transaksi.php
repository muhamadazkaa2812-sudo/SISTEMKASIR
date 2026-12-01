<?php
session_start();
require_once "koneksi.php";

// Cek login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

// Cek hak akses berdasarkan session
$role = $_SESSION['role'] ?? '';

if (!in_array($role, ['owner', 'kasir'], true)) {
    die("Akses ditolak! Hanya Owner dan Kasir yang dapat melakukan transaksi.");
}

// Pastikan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: transaksi.php");
    exit;
}

$id_kasir = (int) $_SESSION['id_user'];
$id_siswa = (int) ($_POST['id_siswa'] ?? 0);
$bayar = (int) ($_POST['bayar'] ?? 0);
$jumlah_barang = $_POST['jumlah'] ?? [];

if ($id_siswa <= 0 || $bayar < 0 || !is_array($jumlah_barang)) {
    die("Data transaksi tidak valid.");
}

// Pastikan siswa benar-benar memiliki role siswa
$cek_siswa = mysqli_prepare(
    $koneksi,
    "SELECT id_user FROM users WHERE id_user = ? AND role = 'siswa'"
);
mysqli_stmt_bind_param($cek_siswa, "i", $id_siswa);
mysqli_stmt_execute($cek_siswa);

if (mysqli_stmt_get_result($cek_siswa)->num_rows === 0) {
    die("Akun siswa tidak ditemukan.");
}

// Pastikan akun kasir masih aktif dan memiliki izin
$cek_kasir = mysqli_prepare(
    $koneksi,
    "SELECT id_user FROM users
     WHERE id_user = ? AND role IN ('owner', 'kasir')"
);
mysqli_stmt_bind_param($cek_kasir, "i", $id_kasir);
mysqli_stmt_execute($cek_kasir);

if (mysqli_stmt_get_result($cek_kasir)->num_rows === 0) {
    die("Akun tidak memiliki izin melakukan transaksi.");
}

// Ambil barang yang dipilih
$barang_dipilih = [];

foreach ($jumlah_barang as $id_barang => $jumlah) {
    $id_barang = filter_var($id_barang, FILTER_VALIDATE_INT);
    $jumlah = filter_var($jumlah, FILTER_VALIDATE_INT);

    if ($id_barang === false || $jumlah === false || $jumlah < 0) {
        die("Data jumlah barang tidak valid.");
    }

    if ($jumlah > 0) {
        $barang_dipilih[$id_barang] = $jumlah;
    }
}

if (empty($barang_dipilih)) {
    die("Pilih minimal satu barang.");
}

mysqli_begin_transaction($koneksi);

try {
    $total = 0;
    $detail = [];

    // Periksa stok dan ambil harga dari database
    $cek_barang = mysqli_prepare(
        $koneksi,
        "SELECT nama_barang, harga, stok
         FROM barang
         WHERE id_barang = ?
         FOR UPDATE"
    );

    foreach ($barang_dipilih as $id_barang => $jumlah) {
        mysqli_stmt_bind_param($cek_barang, "i", $id_barang);
        mysqli_stmt_execute($cek_barang);

        $hasil = mysqli_stmt_get_result($cek_barang);
        $data = mysqli_fetch_assoc($hasil);

        if (!$data) {
            throw new Exception("Barang tidak ditemukan.");
        }

        if ($jumlah > (int)$data['stok']) {
            throw new Exception(
                "Stok " . $data['nama_barang'] . " tidak mencukupi."
            );
        }

        $harga = (int)$data['harga'];

        if ($harga < 0 || $jumlah > intdiv(PHP_INT_MAX, max(1, $harga))) {
            throw new Exception("Nilai harga atau jumlah tidak valid.");
        }

        $subtotal = $harga * $jumlah;

        if ($total > PHP_INT_MAX - $subtotal) {
            throw new Exception("Total transaksi terlalu besar.");
        }

        $total += $subtotal;

        $detail[] = [
            'id_barang' => $id_barang,
            'jumlah' => $jumlah,
            'harga' => $harga
        ];
    }

    if ($total <= 0) {
        throw new Exception("Total transaksi tidak valid.");
    }

    if ($bayar < $total) {
        throw new Exception("Uang pembayaran masih kurang.");
    }

    $kembalian = $bayar - $total;
    $tanggal = date('Y-m-d H:i:s');
    $status = 'selesai';

    // Simpan pesanan
    $simpan_pesanan = mysqli_prepare(
        $koneksi,
        "INSERT INTO pesanan
         (id_siswa, id_kasir, tanggal, status)
         VALUES (?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $simpan_pesanan,
        "iiss",
        $id_siswa,
        $id_kasir,
        $tanggal,
        $status
    );

    if (!mysqli_stmt_execute($simpan_pesanan)) {
        throw new Exception("Gagal menyimpan pesanan.");
    }

    $id_pesanan = mysqli_insert_id($koneksi);

    // Simpan detail pesanan dan kurangi stok
    $simpan_detail = mysqli_prepare(
        $koneksi,
        "INSERT INTO detail_pesanan
         (id_pesanan, id_barang, jumlah, harga)
         VALUES (?, ?, ?, ?)"
    );

    $kurangi_stok = mysqli_prepare(
        $koneksi,
        "UPDATE barang
         SET stok = stok - ?
         WHERE id_barang = ? AND stok >= ?"
    );

    foreach ($detail as $item) {
        $id_barang = $item['id_barang'];
        $jumlah = $item['jumlah'];
        $harga = $item['harga'];

        mysqli_stmt_bind_param(
            $simpan_detail,
            "iiii",
            $id_pesanan,
            $id_barang,
            $jumlah,
            $harga
        );

        if (!mysqli_stmt_execute($simpan_detail)) {
            throw new Exception("Gagal menyimpan detail pesanan.");
        }

        mysqli_stmt_bind_param(
            $kurangi_stok,
            "iii",
            $jumlah,
            $id_barang,
            $jumlah
        );

        if (!mysqli_stmt_execute($kurangi_stok) ||
            mysqli_stmt_affected_rows($kurangi_stok) !== 1) {
            throw new Exception("Gagal memperbarui stok barang.");
        }
    }

    // Simpan transaksi
    $simpan_transaksi = mysqli_prepare(
        $koneksi,
        "INSERT INTO transaksi
         (id_pesanan, id_kasir, total, bayar, kembalian, tanggal)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $simpan_transaksi,
        "iiiiis",
        $id_pesanan,
        $id_kasir,
        $total,
        $bayar,
        $kembalian,
        $tanggal
    );

    if (!mysqli_stmt_execute($simpan_transaksi)) {
        throw new Exception("Gagal menyimpan transaksi.");
    }

    $id_transaksi = mysqli_insert_id($koneksi);

    mysqli_commit($koneksi);

    header("Location: struk.php?id=" . $id_transaksi);
    exit;

} catch (Throwable $e) {
    mysqli_rollback($koneksi);
    die("Transaksi gagal: " . htmlspecialchars($e->getMessage()));
}
?>