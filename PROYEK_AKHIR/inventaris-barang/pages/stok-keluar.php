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
    return htmlspecialchars(
        (string)$nilai,
        ENT_QUOTES,
        'UTF-8'
    );
}

$error = '';

// Proses pengeluaran stok barang
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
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
            $pdo->beginTransaction();

            // Mengunci baris barang selama transaksi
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

            $stokTersedia = (int)$dataBarang['stok'];

            // Mencegah stok menjadi negatif
            if ($jumlah > $stokTersedia) {
                throw new RuntimeException(
                    'Stok tidak mencukupi! Stok tersedia: '
                    . $stokTersedia
                );
            }

            // Mengurangi stok barang
            $stmt = $pdo->prepare(
                "UPDATE barang
                 SET stok = stok - :jumlah
                 WHERE id = :id AND stok >= :jumlah_cek"
            );

            $stmt->execute([
                'jumlah' => $jumlah,
                'id' => $barangId,
                'jumlah_cek' => $jumlah
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'Gagal memperbarui stok barang.'
                );
            }

            // Mencatat riwayat stok keluar
            $stmt = $pdo->prepare(
                "INSERT INTO transaksi_stok
                 (barang_id, user_id, jenis, jumlah, keterangan)
                 VALUES (?, ?, 'keluar', ?, ?)"
            );

            $stmt->execute([
                $barangId,
                (int)$_SESSION['user_id'],
                $jumlah,
                $keterangan
            ]);

            $pdo->commit();

            header('Location: stok-keluar.php?status=berhasil');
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
            $error = 'Gagal menyimpan stok keluar.';
        }
    }
}

// Mengambil daftar barang
$barang = $pdo->query(
    "SELECT id, kode_barang, nama_barang, stok
     FROM barang
     ORDER BY nama_barang"
)->fetchAll();

// Mengambil 10 riwayat stok keluar terbaru
$riwayat = $pdo->query(
    "SELECT t.jumlah, t.tanggal, t.keterangan,
            b.kode_barang, b.nama_barang
     FROM transaksi_stok t
     INNER JOIN barang b ON t.barang_id = b.id
     WHERE t.jenis = 'keluar'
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

    <title>Stok Keluar - Inventaris</title>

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
    <a href="stok-masuk.php">Stok Masuk</a>
    <a href="stok-keluar.php" aria-current="page">Stok Keluar</a>
</nav>

<main class="container">

    <section class="welcome">
        <h1>Manajemen Stok Keluar</h1>
        <p>Catat pengurangan persediaan barang.</p>
    </section>

    <section class="info-panel">
        <h2>Pengeluaran Stok Barang</h2>

        <?php if ($error): ?>
            <p class="pesan-error">
                <?= aman($error) ?>
            </p>
        <?php endif; ?>

        <?php if (($_GET['status'] ?? '') === 'berhasil'): ?>
            <p class="pesan-sukses">
                Stok barang berhasil dikurangi!
            </p>
        <?php endif; ?>

        <form method="POST" class="form-kategori">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']) ?>">

            <label for="barang">Pilih Barang</label>

            <select id="barang" name="barang_id" required>
                <option value="">-- Pilih Barang --</option>

                <?php foreach ($barang as $item): ?>
                    <option
                        value="<?= (int)$item['id'] ?>"
                        <?= (string)($_POST['barang_id'] ?? '') ===
                            (string)$item['id'] ? 'selected' : '' ?>>

                        <?= aman($item['kode_barang']) ?> -
                        <?= aman($item['nama_barang']) ?>
                        (Stok: <?= (int)$item['stok'] ?>)

                    </option>
                <?php endforeach; ?>
            </select>

            <label for="jumlah">Jumlah Stok Keluar</label>

            <input type="number"
                   id="jumlah"
                   name="jumlah"
                   min="1"
                   max="1000000"
                   value="<?= aman($_POST['jumlah'] ?? '') ?>"
                   required>

            <label for="keterangan">Keterangan</label>

            <textarea
                id="keterangan"
                name="keterangan"
                rows="3"
                maxlength="500"
                placeholder="Contoh: Barang digunakan untuk operasional"><?= aman($_POST['keterangan'] ?? '') ?></textarea>

            <button type="submit" class="btn-primary">
                Simpan Stok Keluar
            </button>

        </form>
    </section>

    <section class="info-panel">
        <h2>Riwayat Stok Keluar</h2>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jumlah Keluar</th>
                        <th>Keterangan</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($riwayat)): ?>
                        <tr>
                            <td colspan="6">
                                Belum ada transaksi stok keluar.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($riwayat as $no => $item): ?>
                            <tr>
                                <td><?= $no + 1 ?></td>
                                <td><?= aman($item['kode_barang']) ?></td>
                                <td><?= aman($item['nama_barang']) ?></td>
                                <td><?= (int)$item['jumlah'] ?></td>
                                <td><?= aman($item['keterangan']) ?></td>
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