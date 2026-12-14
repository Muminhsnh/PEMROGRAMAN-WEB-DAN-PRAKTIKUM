<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

// Validasi keamanan form
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Permintaan tidak valid.');
}

$id = filter_input(
    INPUT_POST,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$id) {
    header('Location: barang.php?status=tidakada');
    exit;
}

try {
    // Ambil data foto sebelum menghapus barang
    $stmt = $pdo->prepare(
        "SELECT foto FROM barang WHERE id = ?"
    );
    $stmt->execute([$id]);
    $barang = $stmt->fetch();

    if (!$barang) {
        header('Location: barang.php?status=tidakada');
        exit;
    }

    // Hapus barang berdasarkan ID
    $stmt = $pdo->prepare(
        "DELETE FROM barang WHERE id = ?"
    );
    $stmt->execute([$id]);

    if ($stmt->rowCount() !== 1) {
        header('Location: barang.php?status=tidakada');
        exit;
    }

    // Hapus foto setelah data berhasil dihapus
    if (!empty($barang['foto'])) {
        $namaFoto = basename($barang['foto']);

        if (preg_match(
            '/^[a-f0-9]{32}\.(jpg|png|webp)$/',
            $namaFoto
        )) {
            $lokasi = __DIR__ . '/../assets/uploads/' . $namaFoto;

            if (is_file($lokasi) && !unlink($lokasi)) {
                error_log('Gagal menghapus foto: ' . $namaFoto);
            }
        }
    }

    header('Location: barang.php?status=dihapus');
    exit;

} catch (PDOException $e) {
    error_log($e->getMessage());

    if ($e->getCode() === '23000') {
        header('Location: barang.php?status=dipakai');
    } else {
        header('Location: barang.php?status=gagal');
    }
    exit;
}
