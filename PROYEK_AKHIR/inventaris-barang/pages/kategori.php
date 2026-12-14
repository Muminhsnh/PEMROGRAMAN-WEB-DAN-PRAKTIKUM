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
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

$error = '';

// Proses menambahkan kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $nama = trim($_POST['nama_kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($nama === '') {
        $error = 'Nama kategori wajib diisi!';
    } elseif (strlen($nama) > 100) {
        $error = 'Nama kategori maksimal 100 karakter!';
    } else {
        try {
            $sql = "INSERT INTO kategori
                    (nama_kategori, deskripsi)
                    VALUES (:nama, :deskripsi)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'nama' => $nama,
                'deskripsi' => $deskripsi
            ]);

            header('Location: kategori.php?status=berhasil');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'Nama kategori sudah digunakan!';
            } else {
                error_log($e->getMessage());
                $error = 'Gagal menyimpan kategori.';
            }
        }
    }
}

// Mengambil data kategori
$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {
    $stmt = $pdo->prepare(
        "SELECT * FROM kategori
         WHERE nama_kategori LIKE :cari
         ORDER BY id DESC"
    );

    $stmt->execute(['cari' => '%' . $cari . '%']);
} else {
    $stmt = $pdo->query(
        "SELECT * FROM kategori ORDER BY id DESC"
    );
}

$kategori = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Kategori Barang - Inventaris</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<header class="header">
    <div class="brand">
        <span class="brand-mark" aria-hidden="true">IB</span>
        <span>Inventaris Barang</span>
    </div>

    <form action="../auth/logout.php" method="POST">
        <button class="btn-logout" type="submit">
            Logout
        </button>
    </form>
</header>

<nav class="navbar">
    <a href="dashboard.php">Dashboard</a>
    <a href="kategori.php" aria-current="page">Kategori</a>
    <a href="barang.php">Data Barang</a>
    <a href="stok-masuk.php">Stok Masuk</a>
    <a href="stok-keluar.php">Stok Keluar</a>
</nav>

<main class="container">

    <section class="welcome">
        <h1>Manajemen Kategori Barang</h1>
        <p>Kelola kategori untuk pengelompokan barang.</p>
    </section>

    <section class="info-panel">
        <h2>Tambah Kategori</h2>

        <?php if ($error): ?>
            <p class="pesan-error"><?= aman($error) ?></p>
        <?php endif; ?>

        <?php if (($_GET['status'] ?? '') === 'berhasil'): ?>
            <p class="pesan-sukses">
                Kategori berhasil ditambahkan!
            </p>
        <?php endif; ?> 

        <?php if (($_GET['status'] ?? '') === 'diubah'): ?>
            <p class="pesan-sukses">
            Kategori berhasil diperbarui!
            </p>
        <?php endif; ?>

        <?php if (($_GET['status'] ?? '') === 'dihapus'): ?>
            <p class="pesan-sukses">
            Kategori berhasil dihapus!
            </p>
        <?php endif; ?>

        <?php if (($_GET['status'] ?? '') === 'dipakai'): ?>
            <p class="pesan-error">
            Kategori tidak dapat dihapus karena masih digunakan oleh barang.
            </p>
        <?php endif; ?>

        <?php if (($_GET['status'] ?? '') === 'tidakada'): ?>
            <p class="pesan-error">
            Kategori tidak ditemukan.
            </p>
        <?php endif; ?>

        <?php if (($_GET['status'] ?? '') === 'gagal'): ?>
            <p class="pesan-error">
            Gagal menghapus kategori.
            </p>
        <?php endif; ?>

        <form method="POST" class="form-kategori">
            <input type="hidden" name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']) ?>">

            <label for="nama">Nama Kategori</label>
            <input type="text" id="nama"
                   name="nama_kategori"
                   maxlength="100" required>

            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi"
                      name="deskripsi" rows="3"></textarea>

            <button type="submit" class="btn-primary">
                Simpan Kategori
            </button>
        </form>
    </section>

    <section class="info-panel">
        <h2>Daftar Kategori</h2>

        <form method="GET" class="form-pencarian">
            <input type="search" name="cari"
                   placeholder="Cari nama kategori..."
                   value="<?= aman($cari) ?>">

            <button type="submit" class="btn-primary">
                Cari
            </button>
        </form>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Kategori</th>
                        <th>Deskripsi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($kategori)): ?>
                        <tr>
                            <td colspan="4">
                                Belum ada kategori ditemukan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($kategori as $nomor => $item): ?>
                            <tr>
                                <td><?= $nomor + 1 ?></td>
                                <td><?= aman($item['nama_kategori']) ?></td>
                                <td><?= aman($item['deskripsi']) ?></td>

                                <td>
                                    <div class="aksi-kategori">
                                        <a href="edit-kategori.php?id=<?= (int)$item['id'] ?>"
                                        class="btn-primary">
                                            Edit
                                        </a>

                                        <form action="hapus-kategori.php"
                                            method="POST"
                                            class="form-hapus"
                                            onsubmit="return confirm('Yakin ingin menghapus kategori ini?');">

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