<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <?php
    // perintah dasar 
    echo "Hello Word <br>"; 

    // deklarasi variabel 
    $nama = "Meilandri";
    $nilai = "100"; 

    echo "<h2>Nama Mahasiswa : $nama </h2>";
    echo "<h2>Nilai Mahasiswa : $nilai </h2> ";

    // operator 
    $x = 10;
    $y = 20;

    $hasil = $x + $y; 
    echo $hasil; 

    // percabangan 
    if($x > $y){
        echo "<h2>nilai x lebih besar dari y</h2>"; 
    } else{
        echo "<h2>nilai x lebih kecil dari y</h2>";
    } 

    // perulangan 
    for($i = 0; $i <= 10; $i++) {
        echo "<h2>nilai $i</h2>";
    } 

    // function 

    // function dengan parameter
    function tampilNama($nama){
        // blok program
        echo "nama : $nama";
    }
    tampilNama("meilandri"); // argument

    // function dengan return value
    function nilai($x, $y){
        return $x + $y;
    }
    echo nilai(10,20);
    ?>

    <h1><?php echo $nama ?></h1>
    <p><?php echo $nilai ?></p>
</body>
</html>
