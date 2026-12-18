<?php
require_once 'config/database.php';

$akun = [
    ['admin', 'Admin12345', 'Administrator', 'admin'],
    ['sekretaris', 'Sekretaris123', 'Sekretaris Sekolah', 'sekretaris'],
    ['guru', 'Guru12345', 'Guru Sekolah', 'guru']
];

$stmt = mysqli_prepare(
    $koneksi,
    "UPDATE users SET password = ?, nama = ?, role = ? WHERE username = ?"
);

foreach ($akun as $data) {
    [$username, $password, $nama, $role] = $data;

    $hash = password_hash($password, PASSWORD_DEFAULT);

    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $hash,
        $nama,
        $role,
        $username
    );

    mysqli_stmt_execute($stmt);
}

mysqli_stmt_close($stmt);

echo "Password ketiga akun berhasil diamankan!";
?>
