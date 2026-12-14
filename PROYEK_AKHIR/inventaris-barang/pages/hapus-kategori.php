<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../config/koneksi.php';

// Hanya menerima permintaan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

// Memeriksa keamanan form
$token = $_POST['csrf_token'] ?? null;

if (
    !is_string($token) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Permintaan tidak valid.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: kategori.php?status=tidakada');
    exit;
}

try {
    // Periksa apakah kategori digunakan oleh barang
    $cek = $pdo->prepare(
        "SELECT COUNT(*) FROM barang WHERE kategori_id = ?"
    );
    $cek->execute([$id]);

    if ($cek->fetchColumn() > 0) {
        header('Location: kategori.php?status=dipakai');
        exit;
    }

    // Hapus kategori berdasarkan ID
    $stmt = $pdo->prepare(
        "DELETE FROM kategori WHERE id = ?"
    );

    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        header('Location: kategori.php?status=dihapus');
    } else {
        header('Location: kategori.php?status=tidakada');
    }

    exit;

} catch (PDOException $e) {
    error_log($e->getMessage());

    if ($e->getCode() === '23000') {
        header('Location: kategori.php?status=dipakai');
    } else {
        header('Location: kategori.php?status=gagal');
    }

    exit;
}