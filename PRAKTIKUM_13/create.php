<?php
require 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim = $_POST['nim'];
    $nama = $_POST['nama'];
    $jurusan = $_POST['jurusan'];

    $sql = "INSERT INTO mahasiswa (nim, nama, jurusan) VALUES (:nim, :nama, :jurusan)";
    $data = $pdo->prepare($sql);
    $data->execute(['nim' => $nim, 'nama' => $nama, 'jurusan' => $jurusan]);

    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Tambah Mahasiswa</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
        }

        input {
            display: block;
            margin-bottom: 15px;
            padding: 8px;
            width: 300px;
        }

        button {
            padding: 8px 15px;
            background: #28a745;
            color: white;
            border: none;
            cursor: pointer;
        }
    </style>
</head>

<body>

    <h2>Tambah Data Mahasiswa</h2>
    <form method="POST">
        <label>NIM:</label>
        <input type="text" name="nim" required>

        <label>Nama:</label>
        <input type="text" name="nama" required>

        <label>Jurusan:</label>
        <input type="text" name="jurusan" required>

        <button type="submit">Simpan</button>
        <a href="index.php">Batal</a>
    </form>

</body>

</html>