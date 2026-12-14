<?php
require 'koneksi.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit;
}

// Ambil data lama
$data = $pdo->prepare("SELECT * FROM mahasiswa WHERE id = :id");
$data->execute(['id' => $id]);
$mhs = $data->fetch(PDO::FETCH_ASSOC);

if (!$mhs) {
    die("Data tidak ditemukan!");
}

// Proses update saat form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim = $_POST['nim'];
    $nama = $_POST['nama'];
    $jurusan = $_POST['jurusan'];

    $sql = "UPDATE mahasiswa SET nim = :nim, nama = :nama, jurusan = :jurusan WHERE id = :id";
    $data = $pdo->prepare($sql);
    $data->execute([
        'nim' => $nim,
        'nama' => $nama,
        'jurusan' => $jurusan,
        'id' => $id
    ]);

    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Mahasiswa</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        input { display: block; margin-bottom: 15px; padding: 8px; width: 300px; }
        button { padding: 8px 15px; background: #ffc107; border: none; cursor: pointer; }
    </style>
</head>
<body>

    <h2>Edit Data Mahasiswa</h2>
    <form method="POST">
        <label>NIM:</label>
        <input type="text" name="nim" value="<?= htmlspecialchars($mhs['nim']); ?>" required>

        <label>Nama:</label>
        <input type="text" name="nama" value="<?= htmlspecialchars($mhs['nama']); ?>" required>

        <label>Jurusan:</label>
        <input type="text" name="jurusan" value="<?= htmlspecialchars($mhs['jurusan']); ?>" required>

        <button type="submit">Update</button>
        <a href="index.php">Batal</a>
    </form>

</body>
</html>