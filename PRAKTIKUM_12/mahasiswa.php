<?php 
    if (isset($_GET['nama']) && isset($_GET['nim']) && isset($_GET['nilai'])){
        $nama = $_GET['nama'];
        $nim = $_GET['nim'];
        $nilai = $_GET['nilai'];
    } else {
        //reditect 
        header("location: index.php");
        exit;
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <h1>Detail Mahasiswa</h1>
    <table>
        <thead>
            <th>Nama</th>
            <th>NIM</th>
            <th>Nilai</th>
        </thead>
        <tbody>
            <tr>
                <td><?php echo $_GET ['nama'];?></td>
                <td><?php echo $_GET ['nim'];?></td>
                <td><?php echo $_GET ['nilai'];?></td>
            </tr>
        </tbody>
    </table>
</body>
</html>