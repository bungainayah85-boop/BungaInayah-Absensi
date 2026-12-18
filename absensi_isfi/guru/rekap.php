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

$bulan = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember'
];

$bulan_pilih = isset($_GET['bulan']) ? (int) $_GET['bulan'] : (int) date('m');
$tahun = isset($_GET['tahun']) ? (int) $_GET['tahun'] : (int) date('Y');
$tingkat = $_GET['tingkat'] ?? '';
$jurusan = $_GET['jurusan'] ?? '';

$rekap = [];
$total_hadir = 0;
$total_izin = 0;
$total_sakit = 0;
$total_alpa = 0;
$total_belum = 0;

$filter_valid =
    $bulan_pilih >= 1 &&
    $bulan_pilih <= 12 &&
    $tahun >= 2000 &&
    $tahun <= 2100 &&
    in_array($tingkat, $daftar_tingkat, true) &&
    in_array($jurusan, $daftar_jurusan, true);

if ($filter_valid) {
    $tanggal_awal = sprintf('%04d-%02d-01', $tahun, $bulan_pilih);
    $tanggal_akhir = date('Y-m-t', strtotime($tanggal_awal));

    $stmt = $koneksi->prepare(
        "SELECT
            s.id,
            s.nis,
            s.nama,
            COUNT(a.id) AS total_catatan,
            SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS hadir,
            SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) AS izin,
            SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS sakit,
            SUM(CASE WHEN a.status = 'Alpa' THEN 1 ELSE 0 END) AS alpa,
            SUM(CASE WHEN a.status = 'Belum Dikonfirmasi' THEN 1 ELSE 0 END) AS belum
        FROM siswa s
        LEFT JOIN absensi a
            ON a.siswa_id = s.id
            AND a.tanggal BETWEEN ? AND ?
        WHERE s.tingkat = ?
            AND s.jurusan = ?
        GROUP BY s.id, s.nis, s.nama
        ORDER BY s.nama ASC"
    );

    $stmt->bind_param(
        "ssss",
        $tanggal_awal,
        $tanggal_akhir,
        $tingkat,
        $jurusan
    );

    $stmt->execute();
    $hasil = $stmt->get_result();

    while ($row = $hasil->fetch_assoc()) {
        $row['hadir'] = (int) $row['hadir'];
        $row['izin'] = (int) $row['izin'];
        $row['sakit'] = (int) $row['sakit'];
        $row['alpa'] = (int) $row['alpa'];
        $row['belum'] = (int) $row['belum'];

        $total_hadir += $row['hadir'];
        $total_izin += $row['izin'];
        $total_sakit += $row['sakit'];
        $total_alpa += $row['alpa'];
        $total_belum += $row['belum'];

        $rekap[] = $row;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Rekap Kehadiran | ABSENKU</title>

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

        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #dce3ed;
            border-radius: 8px;
            background: white;
            font-size: 13px;
            outline: none;
        }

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

        .btn-print {
            background: #16834a;
            color: white;
        }

        .btn-print:hover {
            background: #11683b;
        }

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

        .summary-card.belum h3 {
            color: #d18a24;
        }

        /* INFORMASI PERIODE */
        .rekap-info {
            color: #718096;
            font-size: 13px;
            margin-bottom: 17px;
        }

        .rekap-info strong {
            color: #1554a5;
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
            text-align: center;
        }

        .rekap-table td {
            padding: 14px;
            border-bottom: 1px solid #edf0f5;
            color: #526176;
            font-size: 13px;
            text-align: center;
        }

        .rekap-table td:nth-child(2),
        .rekap-table td:nth-child(3) {
            text-align: left;
        }

        .rekap-table tbody tr:hover td {
            background: #f9fbff;
        }

        .rekap-table tfoot th {
            background: #edf4ff;
            color: #1554a5;
            border-top: 1px solid #dce8f7;
        }

        .empty-data {
            text-align: center;
            padding: 30px;
            color: #8794a8;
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

            .rekap-info {
                margin-top: 15px;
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

        <a href="rekap.php" class="active">
            <span class="menu-icon">▤</span>
            Rekap Kehadiran
        </a>

        <a href="riwayat.php">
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
            <h2>Rekap Kehadiran</h2>
            <p class="topbar-subtitle">
                Ringkasan kehadiran siswa berdasarkan periode dan kelas.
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

            <h3>Rekap Kehadiran Siswa</h3>

            <p>
                Pantau dan lihat ringkasan kehadiran siswa
                SMK ISFI Banjarmasin berdasarkan periode dan kelas.
            </p>

        </div>

    </section>

    <section class="rekap-heading">

        <h3>Data Rekap Kehadiran</h3>

        <p>
            Pilih periode dan kelas untuk melihat jumlah kehadiran siswa.
        </p>

    </section>

    <section class="rekap-box filter-box">

        <h3>Filter Periode dan Kelas</h3>

        <form method="GET">

            <div class="filter-grid">

                <div class="form-group">
                    <label>Bulan</label>

                    <select name="bulan" required>
                        <?php foreach ($bulan as $nomor => $nama_bulan): ?>
                            <option
                                value="<?= $nomor ?>"
                                <?= $bulan_pilih === $nomor ? 'selected' : '' ?>
                            >
                                <?= $nama_bulan ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Tahun</label>

                    <select name="tahun" required>
                        <?php for ($i = (int) date('Y'); $i >= 2024; $i--): ?>
                            <option
                                value="<?= $i ?>"
                                <?= $tahun === $i ? 'selected' : '' ?>
                            >
                                <?= $i ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Tingkat</label>

                    <select name="tingkat" required>
                        <option value="">Pilih Tingkat</option>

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

                    <select name="jurusan" required>
                        <option value="">Pilih Jurusan</option>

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

            </div>

            <div class="rekap-actions">

                <button type="submit" class="btn-rekap btn-primary">
                    Tampilkan Rekap
                </button>

            </div>

        </form>

    </section>

    <?php if ($filter_valid): ?>

        <div class="rekap-info">
            Periode:
            <strong>
                <?= $bulan[$bulan_pilih] . ' ' . $tahun ?>
            </strong>

            &nbsp; | &nbsp;

            Kelas:
            <strong>
                <?= htmlspecialchars($tingkat . ' - ' . $jurusan) ?>
            </strong>
        </div>

        <section class="summary-grid">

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

            <div class="summary-card belum">
                <p>Belum Dikonfirmasi</p>
                <h3><?= $total_belum ?></h3>
            </div>

        </section>

        <section class="rekap-box">

            <div class="table-heading">

                <h3>Tabel Rekap Kehadiran</h3>

                <button
                    onclick="window.print()"
                    class="btn-rekap btn-print no-print"
                >
                    Cetak Rekap
                </button>

            </div>

            <?php if (count($rekap) > 0): ?>

                <div class="table-responsive">

                    <table class="rekap-table">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>NIS</th>
                                <th>Nama Siswa</th>
                                <th>Hadir</th>
                                <th>Izin</th>
                                <th>Sakit</th>
                                <th>Alpa</th>
                                <th>Belum</th>
                                <th>Total Catatan</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php $no = 1; ?>

                            <?php foreach ($rekap as $data): ?>

                                <tr>
                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= htmlspecialchars($data['nis']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($data['nama']) ?>
                                    </td>

                                    <td><?= $data['hadir'] ?></td>
                                    <td><?= $data['izin'] ?></td>
                                    <td><?= $data['sakit'] ?></td>
                                    <td><?= $data['alpa'] ?></td>
                                    <td><?= $data['belum'] ?></td>
                                    <td><?= $data['total_catatan'] ?></td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                        <tfoot>
                            <tr>
                                <th colspan="8">Total Seluruh Siswa</th>
                                <th><?= count($rekap) ?> Siswa</th>
                            </tr>
                        </tfoot>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty-data">
                    Belum ada siswa pada tingkat dan jurusan tersebut.
                </div>

            <?php endif; ?>

        </section>

    <?php else: ?>

        <section class="rekap-box empty-data">
            Silakan pilih bulan, tahun, tingkat, dan jurusan
            untuk melihat rekap kehadiran.
        </section>

    <?php endif; ?>

    <footer class="dashboard-footer">
        ABSENKU &copy; <?= date('Y') ?> - SMK ISFI Banjarmasin
    </footer>

</main>

</body>
</html>
