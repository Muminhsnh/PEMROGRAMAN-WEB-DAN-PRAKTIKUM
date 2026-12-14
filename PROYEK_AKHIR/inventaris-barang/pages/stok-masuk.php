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

function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

$error = '';

// Proses pencatatan stok masuk
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $barangId = filter_var(
        $_POST['barang_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $jumlah = filter_var(
        $_POST['jumlah'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => [
            'min_range' => 1,
            'max_range' => 1000000
        ]]
    );

    $keterangan = trim($_POST['keterangan'] ?? '');

    if (!is_int($barangId)) {
        $error = 'Pilih barang terlebih dahulu.';
    } elseif (!is_int($jumlah)) {
        $error = 'Jumlah harus antara 1 sampai 1000000.';
    } elseif (strlen($keterangan) > 500) {
        $error = 'Keterangan maksimal 500 karakter.';
    } else {
        try {
            // Transaksi menjaga stok dan riwayat tetap sesuai
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT id, stok FROM barang
                 WHERE id = ? FOR UPDATE"
            );
            $stmt->execute([$barangId]);
            $dataBarang = $stmt->fetch();

            if (!$dataBarang) {
                throw new RuntimeException(
                    'Barang tidak ditemukan.'
                );
            }

            if ((int)$dataBarang['stok'] + $jumlah > 1000000000) {
                throw new RuntimeException(
                    'Jumlah stok melebihi batas sistem.'
                );
            }

            // Menambahkan jumlah stok barang
            $stmt = $pdo->prepare(
                "UPDATE barang
                 SET stok = stok + ?
                 WHERE id = ?"
            );
            $stmt->execute([$jumlah, $barangId]);

            // Menyimpan riwayat stok masuk
            $stmt = $pdo->prepare(
                "INSERT INTO transaksi_stok
                 (barang_id, user_id, jenis, jumlah, keterangan)
                 VALUES (?, ?, 'masuk', ?, ?)"
            );

            $stmt->execute([
                $barangId,
                (int)$_SESSION['user_id'],
                $jumlah,
                $keterangan
            ]);

            $pdo->commit();

            header('Location: stok-masuk.php?status=berhasil');
            exit;

        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $error = 'Gagal menyimpan stok masuk.';
        }
    }
}

// Mengambil daftar barang
$barang = $pdo->query(
    "SELECT id, kode_barang, nama_barang, stok
     FROM barang ORDER BY nama_barang"
)->fetchAll();

// Mengambil 10 transaksi stok masuk terbaru
$riwayat = $pdo->query(
    "SELECT t.jumlah, t.tanggal,
            b.kode_barang, b.nama_barang
     FROM transaksi_stok t
     INNER JOIN barang b ON t.barang_id = b.id
     WHERE t.jenis = 'masuk'
     ORDER BY t.id DESC
     LIMIT 10"
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Stok Masuk - Inventaris</title>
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
    <a href="barang.php">Data Barang</a>
    <a href="stok-masuk.php" aria-current="page">Stok Masuk</a>
    <a href="stok-keluar.php">Stok Keluar</a>
</nav>

<main class="container">

    <section class="welcome">
        <h1>Manajemen Stok Masuk</h1>
        <p>Catat penambahan persediaan barang.</p>
    </section>

    <section class="info-panel">
        <h2>Tambah Stok Barang</h2>

        <?php if ($error): ?>
            <p class="pesan-error">
                <?= aman($error) ?>
            </p>
        <?php endif; ?>

        <?php if (($_GET['status'] ?? '') === 'berhasil'): ?>
            <p class="pesan-sukses">
                Stok barang berhasil ditambahkan!
            </p>
        <?php endif; ?>

        <form method="POST" class="form-kategori">

            <input type="hidden" name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']) ?>">

            <label for="barang">Pilih Barang</label>
            <select id="barang" name="barang_id" required>
                <option value="">-- Pilih Barang --</option>
                <?php foreach ($barang as $item): ?>
                    <option value="<?= (int)$item['id'] ?>">
                        <?= aman($item['kode_barang']) ?> -
                        <?= aman($item['nama_barang']) ?>
                        (Stok: <?= (int)$item['stok'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="jumlah">Jumlah Stok Masuk</label>
            <input type="number" id="jumlah"
                   name="jumlah" min="1" max="1000000"
                   required>

            <label for="keterangan">Keterangan</label>
            <textarea id="keterangan"
                      name="keterangan"
                      rows="3"
                      maxlength="500"
                      placeholder="Contoh: Penambahan stok dari supplier"></textarea>

            <button type="submit" class="btn-primary">
                Simpan Stok Masuk
            </button>

        </form>
    </section>

    <section class="info-panel">
        <h2>Riwayat Stok Masuk</h2>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jumlah Masuk</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($riwayat)): ?>
                        <tr>
                            <td colspan="5">
                                Belum ada transaksi stok masuk.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($riwayat as $no => $item): ?>
                            <tr>
                                <td><?= $no + 1 ?></td>
                                <td><?= aman($item['kode_barang']) ?></td>
                                <td><?= aman($item['nama_barang']) ?></td>
                                <td><?= (int)$item['jumlah'] ?></td>
                                <td><?= aman($item['tanggal']) ?></td>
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
