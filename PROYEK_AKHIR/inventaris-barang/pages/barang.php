<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../config/koneksi.php'; 
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function aman($teks) {
    return htmlspecialchars(
        (string)$teks,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Mengambil data barang beserta kategorinya

 // Mengambil kategori untuk pilihan filter
$daftarKategori = $pdo->query(
    "SELECT id, nama_kategori FROM kategori
     ORDER BY nama_kategori ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Membaca kata pencarian dan kategori
$cari = is_string($_GET['cari'] ?? null)
    ? trim($_GET['cari'])
    : '';

$kategoriDipilih = filter_input(
    INPUT_GET,
    'kategori_id',
    FILTER_VALIDATE_INT
);

if (!$kategoriDipilih || $kategoriDipilih < 1) {
    $kategoriDipilih = 0;
}

// Query data barang dan kategori
$sql = "SELECT barang.*, kategori.nama_kategori
        FROM barang
        INNER JOIN kategori
        ON barang.kategori_id = kategori.id
        WHERE 1=1";

$params = [];

// Pencarian berdasarkan nama atau kode
if ($cari !== '') {
    $sql .= " AND (
        barang.nama_barang LIKE :cariNama
        OR barang.kode_barang LIKE :cariKode
    )";

    $params['cariNama'] = '%' . $cari . '%';
    $params['cariKode'] = '%' . $cari . '%';
}

// Filter berdasarkan kategori
if ($kategoriDipilih > 0) {
    $sql .= " AND barang.kategori_id = :kategori";
    $params['kategori'] = $kategoriDipilih;
}

$sql .= " ORDER BY barang.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$barang = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Data Barang - Inventaris</title>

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
    <a href="dashboard.php">Dashboard</a>
    <a href="kategori.php">Kategori</a>
    <a href="barang.php" aria-current="page">Data Barang</a>
    <a href="stok-masuk.php">Stok Masuk</a>
    <a href="stok-keluar.php">Stok Keluar</a>
</nav>

<main class="container">

    <section class="welcome">
        <h1>Manajemen Data Barang</h1>
        <p>Kelola informasi dan persediaan barang.</p>
    </section>

    <section class="info-panel">
        <h2>Daftar Barang</h2> 
        <a href="tambah-barang.php" class="btn-primary btn-link">
         + Tambah Barang
        </a>

        <?php if (($_GET['status'] ?? '') === 'ditambahkan'): ?>
             <p class="pesan-sukses">Barang berhasil ditambahkan!</p>
        <?php endif; ?>

        <?php if (($_GET['status'] ?? '') === 'diubah'): ?>
            <p class="pesan-sukses">
                Data barang berhasil diperbarui!
            </p>
        <?php endif; ?> 

        <?php if (($_GET['status'] ?? '') === 'dihapus'): ?>
            <p class="pesan-sukses">
                Barang berhasil dihapus!
            </p>
        <?php endif; ?>

        <?php if (($_GET['status'] ?? '') === 'dipakai'): ?>
            <p class="pesan-error">
                Barang tidak dapat dihapus karena memiliki riwayat transaksi.
            </p>
        <?php endif; ?>

        <?php if (($_GET['status'] ?? '') === 'tidakada'): ?>
            <p class="pesan-error">
                Barang tidak ditemukan.
            </p>
        <?php endif; ?>

        <?php if (($_GET['status'] ?? '') === 'gagal'): ?>
            <p class="pesan-error">
                Gagal menghapus barang.
            </p>
        <?php endif; ?>

        <form method="GET" action="barang.php" class="form-filter">
            <input type="search"
                name="cari"
                placeholder="Cari nama atau kode barang..."
                maxlength="100"
                value="<?= aman($cari) ?>">

            <select name="kategori_id">
                <option value="0">Semua Kategori</option>

                <?php foreach ($daftarKategori as $item): ?>
                    <option value="<?= (int)$item['id'] ?>"
                        <?= $kategoriDipilih == $item['id']
                            ? 'selected' : '' ?>>
                        <?= aman($item['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn-primary">
                Cari / Filter
            </button>

            <a href="barang.php" class="btn-reset">
                Reset
            </a>
        </form>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Foto</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Satuan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($barang)): ?>
                        <tr>
                            <td colspan="9">
                                Belum ada data barang.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($barang as $no => $item): ?>
                            <tr>
                                <td><?= $no + 1 ?></td>
                                <td><?= aman($item['kode_barang']) ?></td>
                                <td><?= aman($item['nama_barang']) ?></td>
                                <td>
                                    <?php
                                    $namaFoto = basename((string)($item['foto'] ?? ''));
                                    $lokasiFoto = __DIR__ . '/../assets/uploads/' . $namaFoto;
                                    ?>

                                    <?php if ($namaFoto !== '' && is_file($lokasiFoto)): ?>
                                        <img
                                            src="../assets/uploads/<?= rawurlencode($namaFoto) ?>"
                                            alt="Foto <?= aman($item['nama_barang']) ?>"
                                            class="foto-barang">
                                    <?php else: ?>
                                        <span>Tidak ada foto</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= aman($item['nama_kategori']) ?></td>
                                <td><?= (int)$item['stok'] ?></td>
                                <td><?= aman($item['satuan']) ?></td>
                                <td>
                                    <?php
                                    if ($item['stok'] == 0) {
                                        echo 'Habis';
                                    } elseif (
                                        $item['stok'] <= $item['stok_minimum']
                                    ) {
                                        echo 'Menipis';
                                    } else {
                                        echo 'Tersedia';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <div class="aksi-kategori">

                                        <a href="edit-barang.php?id=<?= (int)$item['id'] ?>"
                                        class="btn-primary">
                                            Edit
                                        </a>

                                        <form action="hapus-barang.php"
                                            method="POST"
                                            class="form-hapus"
                                            onsubmit="return confirm('Yakin ingin menghapus barang ini?');">

                                            <input type="hidden"
                                                name="id"
                                                value="<?= (int)$item['id'] ?>">

                                            <input type="hidden"
                                                name="csrf_token"
                                                value="<?= aman($_SESSION['csrf_token']) ?>">

                                            <button type="submit" class="btn-danger">
                                                Hapus
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<footer class="footer">
    <p>Sistem Inventaris Barang &copy; 2026</p>
</footer>

</body>
</html>