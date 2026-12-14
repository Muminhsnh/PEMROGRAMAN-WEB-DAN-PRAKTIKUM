<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../config/koneksi.php';

function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: barang.php');
    exit;
}

// Mengambil data barang yang akan diedit
$stmt = $pdo->prepare("SELECT * FROM barang WHERE id = ?");
$stmt->execute([$id]);
$barang = $stmt->fetch();

if (!$barang) {
    http_response_code(404);
    exit('Barang tidak ditemukan.');
}

// Mengambil daftar kategori
$kategori = $pdo->query(
    "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori"
)->fetchAll();

$kode = $barang['kode_barang'];
$nama = $barang['nama_barang'];
$kategoriId = $barang['kategori_id'];
$satuan = $barang['satuan'];
$stokMinimum = $barang['stok_minimum'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $kode = strtoupper(trim($_POST['kode_barang'] ?? ''));
    $nama = trim($_POST['nama_barang'] ?? '');
    $kategoriId = filter_var(
        $_POST['kategori_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $satuan = trim($_POST['satuan'] ?? '');
    $stokMinimum = filter_var(
        $_POST['stok_minimum'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 1000000]]
    );

    if (!preg_match('/^[A-Z0-9-]{3,30}$/', $kode)) {
        $error = 'Kode barang tidak valid.';
    } elseif ($nama === '' || strlen($nama) > 100) {
        $error = 'Nama barang wajib diisi, maksimal 100 karakter.';
    } elseif (!is_int($kategoriId)) {
        $error = 'Pilih kategori yang valid.';
    } elseif ($satuan === '' || strlen($satuan) > 30) {
        $error = 'Satuan tidak valid.';
    } elseif (!is_int($stokMinimum)) {
        $error = 'Stok minimum tidak valid.';
    }

    if ($error === '') {
        $cek = $pdo->prepare("SELECT id FROM kategori WHERE id = ?");
        $cek->execute([$kategoriId]);

        if (!$cek->fetch()) {
            $error = 'Kategori tidak ditemukan.';
        }
    }

    if ($error === '') {
        $namaFotoBaru = null;
        $lokasiFotoBaru = null;

        try {
            $foto = $_FILES['foto'] ?? null;

            if ($foto &&
                $foto['error'] !== UPLOAD_ERR_NO_FILE) {

                if ($foto['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Upload foto gagal.');
                }

                if ($foto['size'] > 2 * 1024 * 1024) {
                    throw new RuntimeException('Foto maksimal 2 MB.');
                }

                if (!is_uploaded_file($foto['tmp_name'])) {
                    throw new RuntimeException('File tidak valid.');
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($foto['tmp_name']);

                $format = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($format[$mime])) {
                    throw new RuntimeException(
                        'Gunakan foto JPG, PNG, atau WEBP.'
                    );
                }

                $folder = __DIR__ . '/../assets/uploads/';

                if (!is_dir($folder)) {
                    throw new RuntimeException(
                        'Folder uploads tidak ditemukan.'
                    );
                }

                $namaFotoBaru = bin2hex(random_bytes(16))
                    . '.' . $format[$mime];

                $lokasiFotoBaru = $folder . $namaFotoBaru;

                if (!move_uploaded_file(
                    $foto['tmp_name'],
                    $lokasiFotoBaru
                )) {
                    throw new RuntimeException('Gagal menyimpan foto.');
                }
            }

            // Jika tidak upload foto baru, gunakan foto lama
            $namaFoto = $namaFotoBaru ?? $barang['foto'];

            $sql = "UPDATE barang SET
                        kode_barang = :kode,
                        nama_barang = :nama,
                        kategori_id = :kategori,
                        satuan = :satuan,
                        stok_minimum = :minimum,
                        foto = :foto
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'kode' => $kode,
                'nama' => $nama,
                'kategori' => $kategoriId,
                'satuan' => $satuan,
                'minimum' => $stokMinimum,
                'foto' => $namaFoto,
                'id' => $id
            ]);

            // Hapus foto lama setelah foto baru berhasil disimpan
            if ($namaFotoBaru !== null && !empty($barang['foto'])) {
                $fotoLama = basename($barang['foto']);

                if (preg_match(
                    '/^[a-f0-9]{32}\.(jpg|png|webp)$/',
                    $fotoLama
                )) {
                    $pathLama = __DIR__ . '/../assets/uploads/' . $fotoLama;

                    if (is_file($pathLama)) {
                        unlink($pathLama);
                    }
                }
            }

            header('Location: barang.php?status=diubah');
            exit;

        } catch (PDOException $e) {
            if ($lokasiFotoBaru && is_file($lokasiFotoBaru)) {
                unlink($lokasiFotoBaru);
            }

            if ($e->getCode() === '23000') {
                $error = 'Kode barang sudah digunakan atau kategori tidak valid.';
            } else {
                error_log($e->getMessage());
                $error = 'Gagal memperbarui data barang.';
            }
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang - Inventaris</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<header class="header">
    <div class="brand">
        <span class="brand-mark" aria-hidden="true">IB</span>
        <span>Inventaris Barang</span>
    </div>
</header>

<nav class="navbar">
    <a href="dashboard.php">Dashboard</a>
    <a href="kategori.php">Kategori</a>
    <a href="barang.php" aria-current="page">Data Barang</a>
</nav>

<main class="container">
    <section class="welcome">
        <h1>Edit Data Barang</h1>
        <p>Perbarui informasi barang yang sudah tersimpan.</p>
    </section>

    <section class="info-panel">

        <?php if ($error): ?>
            <p class="pesan-error"><?= aman($error) ?></p>
        <?php endif; ?>

        <form method="POST"
              enctype="multipart/form-data"
              class="form-kategori">

            <input type="hidden" name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']) ?>">

            <label for="kode">Kode Barang</label>
            <input type="text" id="kode"
                   name="kode_barang"
                   maxlength="30"
                   value="<?= aman($kode) ?>" required>

            <label for="nama">Nama Barang</label>
            <input type="text" id="nama"
                   name="nama_barang"
                   maxlength="100"
                   value="<?= aman($nama) ?>" required>

            <label for="kategori">Kategori</label>
            <select id="kategori" name="kategori_id" required>
                <?php foreach ($kategori as $item): ?>
                    <option value="<?= (int)$item['id'] ?>"
                        <?= (string)$kategoriId === (string)$item['id']
                            ? 'selected' : '' ?>>
                        <?= aman($item['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="satuan">Satuan</label>
            <select id="satuan" name="satuan" required>
                <?php foreach (['Pcs', 'Unit', 'Box', 'Pack', 'Rim'] as $pilihan): ?>
                    <option value="<?= aman($pilihan) ?>"
                        <?= $satuan === $pilihan ? 'selected' : '' ?>>
                        <?= aman($pilihan) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="minimum">Stok Minimum</label>
            <input type="number" id="minimum"
                   name="stok_minimum" min="0" max="1000000"
                   value="<?= aman($stokMinimum) ?>" required>

            <label>Foto Saat Ini</label>
            <?php if (!empty($barang['foto'])): ?>
                <div>
                    <img
                        src="../assets/uploads/<?= rawurlencode(basename($barang['foto'])) ?>"
                        alt="Foto barang"
                        class="preview-foto">
                </div>
            <?php else: ?>
                <p>Belum ada foto.</p>
            <?php endif; ?>

            <label for="foto">Ganti Foto (Opsional)</label>
            <input type="file" id="foto" name="foto"
                   accept=".jpg,.jpeg,.png,.webp">

            <small>Biarkan kosong jika tidak ingin mengganti foto. Maksimal 2 MB.</small>

            <button type="submit" class="btn-primary">
                Simpan Perubahan
            </button>

            <a href="barang.php">Batal dan Kembali</a>
        </form>
    </section>
</main>

<footer class="footer">
    Sistem Inventaris Barang &copy; 2026
</footer>

</body>
</html>
