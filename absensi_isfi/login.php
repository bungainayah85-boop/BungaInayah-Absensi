
<?php
session_start();
require_once 'config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id, username, password, nama, role FROM users WHERE username = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] === 'admin') {
            header('Location: admin/dashboard.php');
        } elseif ($user['role'] === 'sekretaris') {
            header('Location: sekretaris/dashboard.php');
        } elseif ($user['role'] === 'guru') {
            header('Location: guru/dashboard.php');
        } else {
            $error = 'Role pengguna tidak dikenali.';
        }

        if ($error === '') {
            exit;
        }
    } else {
        $error = 'Username atau password salah!';
    }

    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | ABSENKU</title>
    <link rel="stylesheet" href="assets/css/style.css?v=20261125-2">
</head>
<body>

<div class="login-container">

    <div class="login-image">
        <div class="school-overlay">
            <h1>SMK ISFI BANJARMASIN</h1>
            <p>Berprestasi, Berkarakter, Siap Berkarya.</p>
        </div>
    </div>

    <div class="login-form">
        <div class="login-content">

            <div class="logo">
                <img src="assets/img/logo-isfi.png" alt="Logo SMK ISFI">
                <h1>ABSENKU</h1>
                <p>Sistem Informasi Absensi</p>
                <span>SMK ISFI Banjarmasin</span>
            </div>

            <h2>Selamat Datang</h2>
            <p class="subtitle">Silakan masuk ke akun Anda.</p>

            <?php if ($error): ?>
                <div class="error-message">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input
                        type="text"
                        name="username"
                        placeholder="Masukkan username"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input
                        type="password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >
                </div>

                <button type="submit">Masuk</button>
            </form>

            <p class="login-footer">
                © 2026 SMK ISFI Banjarmasin
            </p>

            <a class="login-home-link" href="index.php">&larr; Kembali ke halaman utama</a>

        </div>
    </div>

</div>

</body>
</html>
