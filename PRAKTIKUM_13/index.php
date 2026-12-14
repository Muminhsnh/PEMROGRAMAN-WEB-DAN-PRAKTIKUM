<?php
require 'koneksi.php';

// Mengambil semua data dari tabel mahasiswa
$data = $pdo->query("SELECT * FROM mahasiswa ORDER BY id DESC");
$mahasiswa = $data->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>CRUD Mahasiswa</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
        }

        table {
            border-collapse: collapse;
            width: 60%;
            margin-top: 15px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }

        th {
            background-color: #f4f4f4;
        }

        a {
            text-decoration: none;
            padding: 5px 10px;
            border-radius: 3px;
        }

        .btn-tambah {
            background: #28a745;
            color: white;
        }

        .btn-edit {
            background: #ffc107;
            color: black;
        }

        .btn-hapus {
            background: #dc3545;
            color: white;
        }
    </style>
</head>

<body>
    <h2>Daftar Mahasiswa</h2>
    <a href="create.php" class="btn-tambah">+ Tambah Mahasiswa</a>
    <table>

        <thead>
            <tr>
                <th>No</th>
                <th>NIM</th>
                <th>Nama</th>
                <th>Jurusan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1;
            foreach ($mahasiswa as $mhs): ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= htmlspecialchars($mhs['nim']); ?></td>
                    <td><?= htmlspecialchars($mhs['nama']); ?></td>
                    <td><?= htmlspecialchars($mhs['jurusan']); ?></td>
                    <td>
                        <a href="edit.php?id=<?= $mhs['id']; ?>" class="btn-edit">Edit</a>
                        <a href="delete.php?id=<?= $mhs['id']; ?>" class="btn-hapus" onclick="return confirm('Yakin ingin menghapus data ini?')">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</body>

</html>