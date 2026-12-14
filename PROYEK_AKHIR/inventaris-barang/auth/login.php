<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../pages/dashboard.php');
    exit;
}

$error = '';

function loginDibatasi(PDO $pdo, string $username, string $ip): bool
{
    $sql = "SELECT COUNT(*) FROM login_attempts
            WHERE username = ?
            AND ip_address = ?
            AND attempted_at >= NOW() - INTERVAL 5 MINUTE";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username, $ip]);

    return (int)$stmt->fetchColumn() >= 5;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    
    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi!';
    } elseif (loginDibatasi(
        $pdo,
        $username,
        $_SERVER['REMOTE_ADDR'] ?? ''
    )) {
        $error = 'Terlalu banyak percobaan login. Coba lagi dalam beberapa menit.';
    } else {
        $sql = "SELECT * FROM users WHERE username = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {

            // Membersihkan catatan login gagal setelah berhasil
            $hapusPercobaan = $pdo->prepare(
                "DELETE FROM login_attempts
                WHERE username = ? AND ip_address = ?"
            );

            $hapusPercobaan->execute([
                $username,
                $_SERVER['REMOTE_ADDR'] ?? ''
            ]);

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['username'] = $user['username'];

            header('Location: ../pages/dashboard.php');
            exit;
        
        } else {
            $error = 'Username atau password salah!';

            // Mencatat percobaan login yang gagal
            if (strlen($username) <= 50) {
                $ip = $_SERVER['REMOTE_ADDR'] ?? '';

                $catat = $pdo->prepare(
                    "INSERT INTO login_attempts
                    (username, ip_address)
                    VALUES (?, ?)"
                );

                $catat->execute([$username, $ip]);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Inventaris Barang</title> 
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <main>
        <section>
            <h2>Login Inventaris Barang</h2>

            <?php if ($error): ?>
                <p class="pesan-error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form method="POST">
                <label>Username</label>
                <input type="text" name="username" required>

                <br><br>

                <label>Password</label>
                <input type="password" name="password" required>

                <br><br>

                <button type="submit">Login</button>
            </form>

            <p>Belum punya akun?
                <a href="register.php">Daftar di sini</a>
            </p>
        </section>
    </main>
</body>
</html>