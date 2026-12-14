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

// Mengambil pilihan kategori dari database
$kategori = $pdo->query(
    "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori"
)->fetchAll();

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
        $error = 'Kode barang harus 3-30 karakter, menggunakan huruf, angka, atau tanda hubung.';
    } elseif ($nama === '' || strlen($nama) > 100) {
        $error = 'Nama barang wajib diisi, maksimal 100 karakter.';
    } elseif ($kategoriId === false) {
        $error = 'Pilih kategori yang valid.';
    } elseif ($satuan === '' || strlen($satuan) > 30) {
        $error = 'Satuan wajib diisi, maksimal 30 karakter.';
    } elseif ($stokMinimum === false) {
        $error = 'Stok minimum harus berupa angka 0 sampai 1000000.';
    }

    if ($error === '') {
        $cek = $pdo->prepare(
            "SELECT id FROM kategori WHERE id = ?"
        );
        $cek->execute([$kategoriId]);

        if (!$cek->fetch()) {
            $error = 'Kategori tidak ditemukan.';
        }
    }

    $namaFoto = null;
    $lokasiFoto = null;

    if ($error === '') {
        try {
            $foto = $_FILES['foto'] ?? null;

            if ($foto && $foto['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($foto['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Gagal mengunggah foto.');
                }

                if ($foto['size'] > 2 * 1024 * 1024) {
                    throw new RuntimeException('Ukuran foto maksimal 2 MB.');
                }

                if (!is_uploaded_file($foto['tmp_name'])) {
                    throw new RuntimeException('File upload tidak valid.');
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
                        'Foto harus berformat JPG, PNG, atau WEBP.'
                    );
                }

                $folder = __DIR__ . '/../assets/uploads/';

                if (!is_dir($folder)) {
                    throw new RuntimeException(
                        'Folder assets/uploads belum tersedia.'
                    );
                }

                $namaFoto = bin2hex(random_bytes(16))
                    . '.' . $format[$mime];

                $lokasiFoto = $folder . $namaFoto;

                if (!move_uploaded_file($foto['tmp_name'], $lokasiFoto)) {
                    throw new RuntimeException('Gagal menyimpan foto.');
                }
            }

            $sql = "INSERT INTO barang
                    (kategori_id, kode_barang, nama_barang,
                     stok, stok_minimum, satuan, foto)
                    VALUES
                    (:kategori, :kode, :nama,
                     0, :minimum, :satuan, :foto)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'kategori' => $kategoriId,
                'kode' => $kode,
                'nama' => $nama,
                'minimum' => $stokMinimum,
                'satuan' => $satuan,
                'foto' => $namaFoto
            ]);

            header('Location: barang.php?status=ditambahkan');
            exit;

        } catch (PDOException $e) {
            if ($lokasiFoto && is_file($lokasiFoto)) {
                unlink($lokasiFoto);
            }

            if ($e->getCode() === '23000') {
                $error = 'Kode barang sudah digunakan atau data tidak valid.';
            } else {
                error_log($e->getMessage());
                $error = 'Gagal menyimpan data barang.';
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
    <title>Tambah Barang - Inventaris</title>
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
        <h1>Tambah Data Barang</h1>
        <p>Masukkan informasi barang baru ke inventaris.</p>
    </section>

    <section class="info-panel">

        <?php if ($error): ?>
            <p class="pesan-error"><?= aman($error) ?></p>
        <?php endif; ?>

        <form method="POST"
              enctype="multipart/form-data"
              class="form-kategori">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']) ?>">

            <label for="kode">Kode Barang</label>
            <input type="text" id="kode"
                   name="kode_barang"
                   maxlength="30"
                   placeholder="Contoh: BRG-001"
                   value="<?= aman($_POST['kode_barang'] ?? '') ?>"
                   required>

            <label for="nama">Nama Barang</label>
            <input type="text" id="nama"
                   name="nama_barang"
                   maxlength="100"
                   value="<?= aman($_POST['nama_barang'] ?? '') ?>"
                   required>

            <label for="kategori">Kategori</label>
            <select id="kategori" name="kategori_id" required>
                <option value="">-- Pilih Kategori --</option>

                <?php foreach ($kategori as $item): ?>
                    <option value="<?= (int)$item['id'] ?>"
                        <?= (string)($_POST['kategori_id'] ?? '') ===
                            (string)$item['id'] ? 'selected' : '' ?>>
                        <?= aman($item['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="satuan">Satuan</label>
            <select id="satuan" name="satuan" required>
                <option value="">-- Pilih Satuan --</option>
                <?php foreach (['Pcs', 'Unit', 'Box', 'Pack', 'Rim'] as $pilihan): ?>
                    <option value="<?= aman($pilihan) ?>"
                        <?= ($_POST['satuan'] ?? '') === $pilihan ? 'selected' : '' ?>>
                        <?= aman($pilihan) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="minimum">Stok Minimum</label>
            <input type="number" id="minimum"
                   name="stok_minimum"
                   min="0" max="1000000"
                   value="<?= aman($_POST['stok_minimum'] ?? '5') ?>"
                   required>

            <label for="foto">Foto Barang (Opsional)</label>
            <input type="file" id="foto"
                   name="foto"
                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

            <small>Format JPG, PNG, atau WEBP. Maksimal 2 MB.</small>

            <button type="submit" class="btn-primary">
                Simpan Barang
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