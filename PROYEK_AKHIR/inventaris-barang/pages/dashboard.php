<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../config/koneksi.php';

$nama = $_SESSION['nama_lengkap'] ?? 'Pengguna';

// Mengambil statistik dari database
$totalBarang = (int) $pdo
    ->query("SELECT COUNT(*) FROM barang")
    ->fetchColumn();

$totalKategori = (int) $pdo
    ->query("SELECT COUNT(*) FROM kategori")
    ->fetchColumn();

$totalStok = (int) $pdo
    ->query("SELECT COALESCE(SUM(stok), 0) FROM barang")
    ->fetchColumn();

$stokMenipis = (int) $pdo
    ->query("SELECT COUNT(*) FROM barang
             WHERE stok <= stok_minimum")
    ->fetchColumn();

$aktivitasStok = $pdo->query(
    "SELECT t.jenis, t.jumlah, t.tanggal, t.keterangan,
            b.kode_barang, b.nama_barang
     FROM transaksi_stok t
     INNER JOIN barang b ON t.barang_id = b.id
     ORDER BY t.id DESC
     LIMIT 5"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard - Inventaris Barang</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>

<body>

<header class="header">
    <div class="brand">
        <span class="brand-mark" aria-hidden="true">IB</span>
        <span>Inventaris Barang</span>
    </div>

    <form action="../auth/logout.php" method="POST">
        <button type="submit" class="btn-logout">
            Logout
        </button>
    </form>
</header>

<nav class="navbar">
    <a href="dashboard.php" aria-current="page">Dashboard</a>
    <a href="kategori.php">Kategori</a>
    <a href="barang.php">Data Barang</a>
    <a href="stok-masuk.php">Stok Masuk</a>
    <a href="stok-keluar.php">Stok Keluar</a>
</nav>

<main class="container">

    <section class="welcome">
        <h1>
            Selamat Datang,
            <?= htmlspecialchars(
                $nama,
                ENT_QUOTES,
                'UTF-8'
            ) ?>!
        </h1>

        <p>
            Pantau dan kelola persediaan barang
            melalui dashboard inventaris.
        </p>
    </section>

    <section class="cards">

        <article class="card">
            <h3>Total Jenis Barang</h3>
            <div class="number">
                <?= number_format($totalBarang, 0, ',', '.') ?>
            </div>
        </article>

        <article class="card">
            <h3>Total Kategori</h3>
            <div class="number">
                <?= number_format($totalKategori, 0, ',', '.') ?>
            </div>
        </article>

        <article class="card">
            <h3>Total Stok</h3>
            <div class="number">
                <?= number_format($totalStok, 0, ',', '.') ?>
            </div>
        </article>

        <article class="card warning">
            <h3>Stok Menipis</h3>
            <div class="number">
                <?= number_format($stokMenipis, 0, ',', '.') ?>
            </div>
        </article>

    </section>

    
    <section class="info-panel">
        <h2>Aktivitas Stok Terbaru</h2>

        <div class="table-scroll">
            <table class="data-table activity-table">
                <thead>
                    <tr>
                        <th>Jenis</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Keterangan</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($aktivitasStok)): ?>
                        <tr>
                            <td colspan="5">Belum ada aktivitas stok.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($aktivitasStok as $item): ?>
                            <?php $stokMasuk = $item['jenis'] === 'masuk'; ?>
                            <tr>
                                <td>
                                    <span class="movement-type <?= $stokMasuk ? 'is-in' : 'is-out' ?>">
                                        <?= $stokMasuk ? 'Masuk' : 'Keluar' ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                                    <small><?= htmlspecialchars($item['kode_barang'], ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                                <td class="movement-quantity <?= $stokMasuk ? 'is-in' : 'is-out' ?>">
                                    <?= $stokMasuk ? '+' : '-' ?><?= number_format((int)$item['jumlah'], 0, ',', '.') ?>
                                </td>
                                <td><?= htmlspecialchars($item['keterangan'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($item['tanggal'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>


</main>

<footer class="footer">
    <p>
        Sistem Inventaris Barang &copy; 2026
    </p>
</footer>

</body>
</html>