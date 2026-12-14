<?php
require 'koneksi.php';

// Pastikan parameter id ada dan berupa angka
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int) $_GET['id'];

    try {
        $data = $pdo->prepare("DELETE FROM mahasiswa WHERE id = :id");
        $data->execute(['id' => $id]);

        // Kembali ke halaman utama jika berhasil
        header("Location: index.php");
        exit;
    } catch (PDOException $e) {
        // Menampilkan pesan error spesifik jika query gagal
        die("Gagal menghapus data: " . $e->getMessage());
    }
} else {
    die("Error: ID tidak ditemukan atau tidak valid.");
}
?>