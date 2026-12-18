<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$query = mysqli_query(
    $koneksi,
    "SELECT tingkat, jurusan, COUNT(*) AS jumlah_siswa
     FROM siswa
     GROUP BY tingkat, jurusan
     ORDER BY FIELD(tingkat, 'X', 'XI', 'XII'), jurusan"
);

$total_kelas = mysqli_num_rows($query);


$hasil_total = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM siswa"
);

$data_total = mysqli_fetch_assoc($hasil_total);
$total_siswa = (int) $data_total['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Kelas | ABSENKU</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css?v=admin-dashboard-2">
</head>

<body class="admin-page">

<aside class="sidebar admin-sidebar">

    <div class="brand">
        <img
            src="../assets/img/logo-isfi.png"
            alt="Logo SMK ISFI"
            class="brand-logo"
        >

        <div class="brand-text">
            <h2>ABSENKU</h2>
            <p>SMK ISFI Banjarmasin</p>
        </div>
    </div>

    <nav class="menu">

        <a href="dashboard.php">
            <span class="menu-icon">⌂</span>
            Dashboard
        </a>

        <a href="siswa.php">
            <span class="menu-icon">♙</span>
            Data Siswa
        </a>

        <a href="kelas.php" class="active">
            <span class="menu-icon">▤</span>
            Data Kelas
        </a>

        <a href="pengguna.php">
            <span class="menu-icon">♧</span>
            Data Pengguna
        </a>

    </nav>

    <div class="logout">
        <a href="../logout.php">
            <span class="menu-icon">↪</span>
            Keluar
        </a>
    </div>

</aside>

<main class="main">

    <header class="topbar">

        <div>
            <h2>Data Kelas</h2>

            <p class="topbar-subtitle">
                Informasi kelompok kelas siswa SMK ISFI Banjarmasin
            </p>
        </div>

        <div class="user-info">

            <span class="user-avatar">A</span>

            <div>
                <strong>
                    <?= htmlspecialchars($_SESSION['nama'] ?? 'Admin') ?>
                </strong>

                <small>Administrator</small>
            </div>

        </div>

    </header>

    <section class="welcome">

        <div class="welcome-content">

            <span class="welcome-label">
                MANAJEMEN DATA KELAS
            </span>

            <h3>Informasi Data Kelas</h3>

            <p>
                Lihat kelompok kelas berdasarkan tingkatan dan jurusan
                serta jumlah siswa yang terdaftar di setiap kelas.
            </p>

        </div>

    </section>

    <section class="section-heading">

        <div>
            <h3>Ringkasan Data Kelas</h3>

            <p>
                Informasi jumlah kelompok kelas dan siswa yang terdaftar.
            </p>
        </div>

    </section>

    <section class="cards">

        <div class="card">

            <div class="card-icon class-icon">▤</div>

            <p>Total Kelas</p>

            <h3><?= (int) $total_kelas ?></h3>

            <span class="card-note">
                Kelompok tingkat dan jurusan
            </span>

        </div>

        <div class="card">

            <div class="card-icon student-icon">♙</div>

            <p>Total Siswa</p>

            <h3><?= $total_siswa ?></h3>

            <span class="card-note">
                Seluruh siswa terdaftar
            </span>

        </div>

    </section>

    <section class="panel student-table">

        <div class="table-heading">

            <div>
                <h3>Daftar Tingkat dan Jurusan</h3>

                <p>
                    Daftar kelas diperbarui otomatis berdasarkan data siswa.
                </p>
            </div>

        </div>

        <div class="table-responsive">

            <table class="student-list">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tingkat</th>
                        <th>Jurusan</th>
                        <th>Jumlah Siswa</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($total_kelas > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($query)): ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td>
                                    <?= htmlspecialchars($row['tingkat']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['jurusan']) ?>
                                </td>

                                <td>
                                    <?= (int) $row['jumlah_siswa'] ?> siswa
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty-data">
                                Belum ada data kelas. Silakan tambahkan
                                data siswa terlebih dahulu.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <footer class="dashboard-footer">
        ABSENKU &copy; <?= date('Y') ?> - SMK ISFI Banjarmasin
    </footer>

</main>

</body>
</html>
