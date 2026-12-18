<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'sekretaris') {
    header('Location: ../index.php');
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$daftar_tingkat = ['X', 'XI', 'XII'];

$daftar_jurusan = [
    'TKKR',
    'RPL',
    'DKV',
    'Keperawatan',
    'Farmasi A',
    'Farmasi B',
    'Farmasi C'
];

$daftar_status = [
    'Hadir',
    'Izin',
    'Sakit',
    'Alpa',
    'Belum Dikonfirmasi'
];

$tanggal = $_GET['tanggal'] ?? '';
$tingkat = $_GET['tingkat'] ?? '';
$jurusan = $_GET['jurusan'] ?? '';
$status = $_GET['status'] ?? '';

$riwayat = [];
$pesan_error = '';

$sql = "SELECT
            a.id,
            a.tanggal,
            a.status,
            s.nis,
            s.nama,
            s.tingkat,
            s.jurusan
        FROM absensi a
        INNER JOIN siswa s ON a.siswa_id = s.id
        WHERE 1=1";

$params = [];
$types = '';

if ($tanggal !== '') {
    $sql .= " AND a.tanggal = ?";
    $params[] = $tanggal;
    $types .= 's';
}

if ($tingkat !== '' && in_array($tingkat, $daftar_tingkat, true)) {
    $sql .= " AND s.tingkat = ?";
    $params[] = $tingkat;
    $types .= 's';
}

if ($jurusan !== '' && in_array($jurusan, $daftar_jurusan, true)) {
    $sql .= " AND s.jurusan = ?";
    $params[] = $jurusan;
    $types .= 's';
}

if ($status !== '' && in_array($status, $daftar_status, true)) {
    $sql .= " AND a.status = ?";
    $params[] = $status;
    $types .= 's';
}

$sql .= " ORDER BY a.tanggal DESC, s.nama ASC";

$stmt = $koneksi->prepare($sql);

if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $hasil = $stmt->get_result();

    while ($row = $hasil->fetch_assoc()) {
        $riwayat[] = $row;
    }

    $stmt->close();
} else {
    $pesan_error = 'Terjadi kesalahan saat mengambil data riwayat.';
}

$total = count($riwayat);
$total_hadir = 0;
$total_izin = 0;
$total_sakit = 0;
$total_alpa = 0;
$total_belum = 0;

foreach ($riwayat as $data) {
    switch ($data['status']) {
        case 'Hadir':
            $total_hadir++;
            break;

        case 'Izin':
            $total_izin++;
            break;

        case 'Sakit':
            $total_sakit++;
            break;

        case 'Alpa':
            $total_alpa++;
            break;

        case 'Belum Dikonfirmasi':
            $total_belum++;
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Absensi | ABSENKU</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css?v=secretary-dashboard-1">

    <style>

        .page-content {
            width: 100%;
            max-width: none;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        .page-heading {
            margin: 0 0 17px;
        }

        .page-heading h2 {
            color: #26364a;
            font-size: 22px;
            margin-bottom: 5px;
        }

        .page-heading p {
            color: #718096;
            font-size: 13px;
        }

        .history-box {
            width: 100%;
            background: white;
            border: 1px solid #e5ebf3;
            border-radius: 15px;
            padding: 22px;
            margin-bottom: 18px;
            box-shadow: 0 5px 18px rgba(30, 60, 90, .035);
            box-sizing: border-box;
        }

        .history-box h3 {
            font-size: 17px;
            color: #173c64;
            margin-bottom: 18px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            align-items: end;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #445166;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #dce3ec;
            border-radius: 8px;
            font-size: 14px;
            background: white;
            color: #26364a;
            box-sizing: border-box;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #2878c7;
            box-shadow: 0 0 0 3px rgba(40, 120, 199, .10);
        }

        .btn {
            border: none;
            padding: 11px 19px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: #1675d1;
            color: white;
            margin-top: 18px;
        }

        .btn-primary:hover {
            background: #125fae;
        }

        .btn-reset {
            background: #e9eef5;
            color: #445166;
            margin-top: 18px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 13px;
            margin-bottom: 18px;
        }

        .summary-card {
            background: white;
            border: 1px solid #e5ebf3;
            border-radius: 15px;
            padding: 17px;
            box-shadow: 0 5px 18px rgba(30, 60, 90, .035);
            box-sizing: border-box;
        }

        .summary-card p {
            font-size: 12px;
            color: #718096;
            margin-bottom: 9px;
        }

        .summary-card h3 {
            font-size: 23px;
            color: #263445;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .history-table th,
        .history-table td {
            padding: 14px;
            border-bottom: 1px solid #edf0f4;
            text-align: left;
            font-size: 13px;
        }

        .history-table th {
            background: #f1f6fc;
            color: #173c64;
            font-weight: 700;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .hadir {
            background: #e4f6eb;
            color: #16834a;
        }

        .izin {
            background: #e7f0ff;
            color: #2563a9;
        }

        .sakit {
            background: #fff2dc;
            color: #a66a0b;
        }

        .alpa {
            background: #ffe7e7;
            color: #c13c3c;
        }

        .belum {
            background: #edf0f4;
            color: #596579;
        }

        .empty-data {
            text-align: center;
            padding: 28px 15px;
            color: #718096;
            font-size: 13px;
        }

        .error-message {
            background: #ffe7e7;
            color: #b42318;
            padding: 13px 16px;
            border-radius: 9px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        @media (max-width: 950px) {
            .filter-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .summary-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .filter-grid,
            .summary-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="secretary-page">

<aside class="sidebar secretary-sidebar">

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

        <a href="absensi.php">
            <span class="menu-icon">♙</span>
            Absensi Harian
        </a>

        <a href="riwayat.php" class="active">
            <span class="menu-icon">▤</span>
            Riwayat Absensi
        </a>

        <a href="rekap.php">
            <span class="menu-icon">♧</span>
            Rekap Bulanan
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
            <h2>Riwayat Absensi</h2>
            <p class="topbar-subtitle">
                Lihat dan cari catatan kehadiran siswa
            </p>
        </div>

        <div class="user-info">

            <span class="user-avatar">S</span>

            <div>
                <strong>
                    <?= htmlspecialchars($_SESSION['nama'] ?? 'Sekretaris Sekolah') ?>
                </strong>

                <small>Sekretaris</small>
            </div>

        </div>

    </header>

    <section class="page-content">
    

        <section class="welcome">

            <div class="welcome-content">

                <span class="welcome-label">
                    SISTEM INFORMASI ABSENSI
                </span>

                <h3>Selamat Datang, Sekretaris!</h3>

                <p>
                    Catat kehadiran siswa dan kelola data absensi
                    dengan mudah melalui sistem ABSENKU
                    SMK ISFI Banjarmasin.
                </p>

            </div>

        </section>

        <div class="page-heading">
            <h2>Riwayat Absensi Siswa</h2>
            <p>Lihat dan cari catatan kehadiran siswa yang telah disimpan.</p>
        </div>

        <?php if ($pesan_error !== ''): ?>
            <div class="error-message">
                <?= htmlspecialchars($pesan_error) ?>
            </div>
        <?php endif; ?>

        <div class="history-box">

            <h3>Filter Riwayat</h3>

            <form method="GET">

                <div class="filter-grid">

                    <div class="form-group">
                        <label>Tanggal</label>

                        <input
                            type="date"
                            name="tanggal"
                            value="<?= htmlspecialchars($tanggal) ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label>Tingkat</label>

                        <select name="tingkat">

                            <option value="">Semua Tingkat</option>

                            <?php foreach ($daftar_tingkat as $item): ?>
                                <option
                                    value="<?= htmlspecialchars($item) ?>"
                                    <?= $tingkat === $item ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($item) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label>Jurusan</label>

                        <select name="jurusan">

                            <option value="">Semua Jurusan</option>

                            <?php foreach ($daftar_jurusan as $item): ?>
                                <option
                                    value="<?= htmlspecialchars($item) ?>"
                                    <?= $jurusan === $item ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($item) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label>Status</label>

                        <select name="status">

                            <option value="">Semua Status</option>

                            <?php foreach ($daftar_status as $item): ?>
                                <option
                                    value="<?= htmlspecialchars($item) ?>"
                                    <?= $status === $item ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($item) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

                <div style="display:flex; gap:10px; flex-wrap:wrap;">

                    <button type="submit" class="btn btn-primary">
                        Cari Riwayat
                    </button>

                    <a href="riwayat.php" class="btn btn-reset">
                        Reset
                    </a>

                </div>

            </form>

        </div>

        <div class="summary-grid">

            <div class="summary-card">
                <p>Total Catatan</p>
                <h3><?= $total ?></h3>
            </div>

            <div class="summary-card">
                <p>Hadir</p>
                <h3><?= $total_hadir ?></h3>
            </div>

            <div class="summary-card">
                <p>Izin</p>
                <h3><?= $total_izin ?></h3>
            </div>

            <div class="summary-card">
                <p>Sakit</p>
                <h3><?= $total_sakit ?></h3>
            </div>

            <div class="summary-card">
                <p>Alpa</p>
                <h3><?= $total_alpa ?></h3>
            </div>

        </div>

        <div class="history-box">

            <h3>Data Riwayat Kehadiran</h3>

            <?php if (count($riwayat) > 0): ?>

                <div class="table-responsive">

                    <table class="history-table">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Tanggal</th>
                                <th>NIS</th>
                                <th>Nama Siswa</th>
                                <th>Tingkat</th>
                                <th>Jurusan</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php $no = 1; ?>

                            <?php foreach ($riwayat as $data): ?>

                                <?php
                                $class_status = strtolower(
                                    str_replace(' ', '-', $data['status'])
                                );

                                $class_status = $class_status === 'belum-dikonfirmasi'
                                    ? 'belum'
                                    : $class_status;
                                ?>

                                <tr>

                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= date('d-m-Y', strtotime($data['tanggal'])) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($data['nis']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($data['nama']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($data['tingkat']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($data['jurusan']) ?>
                                    </td>

                                    <td>
                                        <span class="status <?= htmlspecialchars($class_status) ?>">
                                            <?= htmlspecialchars($data['status']) ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty-data">
                    Belum ada data riwayat absensi yang ditemukan.
                </div>

            <?php endif; ?>

        </div>

    </section>

</main>

</body>
</html>
```
