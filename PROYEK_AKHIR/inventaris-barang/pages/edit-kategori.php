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

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: kategori.php');
    exit;
}

// Mengambil kategori yang akan diedit
$stmt = $pdo->prepare(
    "SELECT * FROM kategori WHERE id = ?"
);
$stmt->execute([$id]);

$kategori = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$kategori) {
    http_response_code(404);
    exit('Kategori tidak ditemukan.');
}

$error = '';

// Proses memperbarui kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $nama = trim($_POST['nama_kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    $kategori['nama_kategori'] = $nama;
    $kategori['deskripsi'] = $deskripsi;

    if ($nama === '') {
        $error = 'Nama kategori wajib diisi!';
    } elseif (strlen($nama) > 100) {
        $error = 'Nama kategori maksimal 100 karakter!';
    } else {
        try {
            $sql = "UPDATE kategori
                    SET nama_kategori = :nama,
                        deskripsi = :deskripsi
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'nama' => $nama,
                'deskripsi' => $deskripsi,
                'id' => $id
            ]);

            header('Location: kategori.php?status=diubah');
            exit;

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'Nama kategori sudah digunakan!';
            } else {
                error_log($e->getMessage());
                $error = 'Gagal memperbarui kategori.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Kategori - Inventaris</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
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
    <a href="kategori.php" aria-current="page">Kategori</a>
</nav>

<main class="container">

    <section class="welcome">
        <h1>Edit Kategori Barang</h1>
        <p>Perbarui informasi kategori barang.</p>
    </section>

    <section class="info-panel">

        <?php if ($error): ?>
            <p class="pesan-error">
                <?= aman($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST" class="form-kategori">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']) ?>">

            <label for="nama">Nama Kategori</label>

            <input type="text"
                   id="nama"
                   name="nama_kategori"
                   maxlength="100"
                   value="<?= aman($kategori['nama_kategori']) ?>"
                   required>

            <label for="deskripsi">Deskripsi</label>

            <textarea
                id="deskripsi"
                name="deskripsi"
                rows="3"><?= aman($kategori['deskripsi']) ?></textarea>

            <button type="submit" class="btn-primary">
                Simpan Perubahan
            </button>

            <a href="kategori.php">
                Batal dan Kembali
            </a>

        </form>
    </section>

</main>

</body>
</html>