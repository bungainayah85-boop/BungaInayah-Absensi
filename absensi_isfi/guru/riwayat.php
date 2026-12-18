<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header('Location: ../index.php');
    exit;
}

date_default_timezone_set('Asia/Makassar');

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
    $tanggal_valid = DateTime::createFromFormat('Y-m-d', $tanggal);

    if ($tanggal_valid && $tanggal_valid->format('Y-m-d') === $tanggal) {
        $sql .= " AND a.tanggal = ?";
        $params[] = $tanggal;
        $types .= 's';
    } else {
        $pesan_error = 'Format tanggal tidak valid.';
    }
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

    <link rel="stylesheet" href="../assets/css/dashboard.css?v=guru-dashboard-1">

    <style>
        .rekap-heading {
            margin-bottom: 20px;
        }

        .rekap-heading h3 {
            color: #263e60;
            font-size: 19px;
            margin-bottom: 6px;
        }

        .rekap-heading p {
            color: #8794a8;
            font-size: 12px;
        }

        .rekap-box {
            background: white;
            border: 1px solid #e9eef6;
            border-radius: 13px;
            padding: 23px;
            margin-bottom: 22px;
            box-shadow: 0 4px 15px rgba(34, 65, 110, .035);
        }

        .rekap-box h3 {
            font-size: 17px;
            color: #293f60;
            margin-bottom: 18px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            align-items: end;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #43536a;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #dce3ed;
            border-radius: 8px;
            background: white;
            font-size: 13px;
            outline: none;
            box-sizing: border-box;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #2875ca;
            box-shadow: 0 0 0 3px rgba(40, 117, 202, .10);
        }

        .rekap-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-rekap {
            display: inline-block;
            padding: 11px 18px;
            border: none;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: .2s;
        }

        .btn-primary {
            background: #1554a5;
            color: white;
        }

        .btn-primary:hover {
            background: #104583;
        }

        .btn-reset {
            background: #edf2f8;
            color: #43536a;
        }

        .btn-reset:hover {
            background: #dfe8f3;
        }

        /* RINGKASAN */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 15px;
            margin-bottom: 22px;
        }

        .summary-card {
            background: white;
            border: 1px solid #e9eef6;
            border-radius: 13px;
            padding: 19px;
            min-height: 125px;
            box-shadow: 0 4px 15px rgba(34, 65, 110, .035);
        }

        .summary-card p {
            color: #78869a;
            font-size: 12px;
            margin-bottom: 12px;
        }

        .summary-card h3 {
            font-size: 27px;
            color: #1554a5;
        }

        .summary-card.hadir h3 {
            color: #16834a;
        }

        .summary-card.izin h3 {
            color: #2563eb;
        }

        .summary-card.sakit h3 {
            color: #8b5cf6;
        }

        .summary-card.alpa h3 {
            color: #dc5555;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .rekap-table {
            width: 100%;
            min-width: 750px;
            border-collapse: collapse;
        }

        .rekap-table th {
            background: #f1f5fb;
            color: #43536a;
            font-weight: 600;
            padding: 14px;
            font-size: 12px;
            white-space: nowrap;
            text-align: left;
        }

        .rekap-table td {
            padding: 14px;
            border-bottom: 1px solid #edf0f5;
            color: #526176;
            font-size: 13px;
            text-align: left;
        }

        .rekap-table tbody tr:hover td {
            background: #f9fbff;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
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
            padding: 30px;
            color: #8794a8;
            font-size: 13px;
        }

        .error-message {
            background: #fff0f0;
            color: #b42318;
            border: 1px solid #ffd5d5;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .table-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }

        .table-heading h3 {
            margin: 0;
        }

        @media (max-width: 1050px) {
            .summary-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .filter-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .filter-grid,
            .summary-grid {
                grid-template-columns: 1fr;
            }

            .rekap-box {
                padding: 17px;
            }

            .table-heading {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        @media print {
            body {
                background: white;
            }

            .sidebar,
            .topbar,
            .welcome,
            .rekap-heading,
            .filter-box,
            .no-print,
            .dashboard-footer {
                display: none !important;
            }

            .main {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            .rekap-box,
            .summary-card {
                box-shadow: none;
                border: 1px solid #ddd;
            }

            .table-responsive {
                overflow: visible;
            }

            .rekap-table {
                min-width: 0;
            }
        }
    </style>
</head>

<body class="teacher-page">


<aside class="sidebar teacher-sidebar">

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

        <a href="rekap.php">
            <span class="menu-icon">▤</span>
            Rekap Kehadiran
        </a>

        <a href="riwayat.php" class="active">
            <span class="menu-icon">◷</span>
            Riwayat Absensi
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
                Daftar catatan kehadiran siswa yang telah tersimpan.
            </p>
        </div>

        <div class="user-info">

            <span class="user-avatar">
                <?= strtoupper(substr($_SESSION['nama'] ?? 'G', 0, 1)) ?>
            </span>

            <div>
                <strong>
                    <?= htmlspecialchars($_SESSION['nama'] ?? 'Guru') ?>
                </strong>
                <small>Guru</small>
            </div>

        </div>

    </header>

    <section class="welcome">

        <div class="welcome-content">

            <span class="welcome-label">
                SISTEM INFORMASI ABSENSI
            </span>

            <h3>Riwayat Absensi Siswa</h3>

            <p>
                Lihat dan pantau catatan kehadiran siswa
                SMK ISFI Banjarmasin yang telah disimpan.
            </p>

        </div>

    </section>

    <section class="rekap-heading">

        <h3>Data Riwayat Absensi</h3>

        <p>
            Cari dan lihat catatan kehadiran siswa berdasarkan tanggal,
            tingkat, jurusan, dan status.
        </p>

    </section>

    <?php if ($pesan_error !== ''): ?>
        <div class="error-message">
            <?= htmlspecialchars($pesan_error) ?>
        </div>
    <?php endif; ?>

    <section class="rekap-box filter-box">

        <h3>Filter Riwayat Absensi</h3>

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

            <div class="rekap-actions">

                <button type="submit" class="btn-rekap btn-primary">
                    Cari Riwayat
                </button>

                <a href="riwayat.php" class="btn-rekap btn-reset">
                    Reset
                </a>

            </div>

        </form>

    </section>

    <section class="summary-grid">

        <div class="summary-card">
            <p>Total Catatan</p>
            <h3><?= $total ?></h3>
        </div>

        <div class="summary-card hadir">
            <p>Total Hadir</p>
            <h3><?= $total_hadir ?></h3>
        </div>

        <div class="summary-card izin">
            <p>Total Izin</p>
            <h3><?= $total_izin ?></h3>
        </div>

        <div class="summary-card sakit">
            <p>Total Sakit</p>
            <h3><?= $total_sakit ?></h3>
        </div>

        <div class="summary-card alpa">
            <p>Total Alpa</p>
            <h3><?= $total_alpa ?></h3>
        </div>

    </section>

    <section class="rekap-box">

        <div class="table-heading">
            <h3>Tabel Riwayat Kehadiran</h3>
        </div>

        <?php if (count($riwayat) > 0): ?>

            <div class="table-responsive">

                <table class="rekap-table">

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

    </section>

    <footer class="dashboard-footer">
        ABSENKU &copy; <?= date('Y') ?> - SMK ISFI Banjarmasin
    </footer>

</main>

</body>
</html>
