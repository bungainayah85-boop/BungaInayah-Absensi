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

$bulan_pilih = isset($_GET['bulan'])
    ? (int) $_GET['bulan']
    : (int) date('m');

$tahun = isset($_GET['tahun'])
    ? (int) $_GET['tahun']
    : (int) date('Y');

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

    $tanggal_awal = sprintf(
        '%04d-%02d-01',
        $tahun,
        $bulan_pilih
    );

    $tanggal_akhir = date(
        'Y-m-t',
        strtotime($tanggal_awal)
    );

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

    if ($stmt) {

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
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Rekap Bulanan | ABSENKU</title>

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

        .rekap-box {
            width: 100%;
            background: white;
            border: 1px solid #e5ebf3;
            border-radius: 15px;
            padding: 22px;
            margin-bottom: 18px;
            box-shadow: 0 5px 18px rgba(30, 60, 90, .035);
            box-sizing: border-box;
        }

        .rekap-box h3 {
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

        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #dce3ec;
            border-radius: 8px;
            background: white;
            color: #26364a;
            font-size: 14px;
            box-sizing: border-box;
        }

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

        .btn-print {
            background: #159447;
            color: white;
        }

        .btn-print:hover {
            background: #11783a;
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
            color: #718096;
            font-size: 12px;
            margin-bottom: 9px;
        }

        .summary-card h3 {
            font-size: 23px;
            color: #263445;
        }

        .rekap-info {
            color: #718096;
            font-size: 13px;
            margin-bottom: 15px;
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

        .rekap-table th,
        .rekap-table td {
            padding: 14px;
            border-bottom: 1px solid #edf0f4;
            text-align: center;
            font-size: 13px;
        }

        .rekap-table th {
            background: #f1f6fc;
            color: #173c64;
            font-weight: 700;
        }

        .rekap-table td:nth-child(2),
        .rekap-table td:nth-child(3) {
            text-align: left;
        }

        .rekap-table tfoot th {
            background: #f1f6fc;
            color: #173c64;
            font-weight: 700;
        }

        .empty-data {
            text-align: center;
            padding: 28px 15px;
            color: #718096;
            font-size: 13px;
        }

        .rekap-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }

        .rekap-header h3 {
            margin: 0;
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

            .rekap-header {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        @media print {

            @page {
                size: landscape;
                margin: 12mm;
            }

            body {
                background: white !important;
            }

            body * {
                visibility: hidden !important;
            }

            #print-area,
            #print-area * {
                visibility: visible !important;
            }

            #print-area {
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                background: white !important;
            }

            #print-area .rekap-header {
                display: none !important;
            }

            .table-responsive {
                width: 100% !important;
                overflow: visible !important;
            }

            .rekap-table {
                width: 100% !important;
                min-width: 0 !important;
                border-collapse: collapse !important;
            }

            .rekap-table th,
            .rekap-table td {
                padding: 10px 8px !important;
                font-size: 11px !important;
                color: black !important;
                border: 1px solid #ccc !important;
            }

            .rekap-table th,
            .rekap-table tfoot th {
                background: #eeeeee !important;
                color: black !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .rekap-table tr {
                page-break-inside: avoid;
            }

            .empty-data {
                color: black !important;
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

        <a href="riwayat.php">
            <span class="menu-icon">▤</span>
            Riwayat Absensi
        </a>

        <a href="rekap.php" class="active">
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
            <h2>Rekap Bulanan</h2>

            <p class="topbar-subtitle">
                Rekapitulasi kehadiran siswa setiap bulan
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

            <h2>Rekap Kehadiran Siswa</h2>

            <p>
                Lihat jumlah kehadiran siswa berdasarkan periode dan kelas.
            </p>

        </div>


        <div class="rekap-box filter-box">

            <h3>Pilih Periode dan Kelas</h3>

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
                                    <?= htmlspecialchars($nama_bulan) ?>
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

                <button type="submit" class="btn btn-primary">
                    Tampilkan Rekap
                </button>

            </form>

        </div>

        <?php if ($filter_valid): ?>

            <div class="rekap-info">

                Periode:
                <strong>
                    <?= htmlspecialchars($bulan[$bulan_pilih] . ' ' . $tahun) ?>
                </strong>

                |

                Kelas:
                <strong>
                    <?= htmlspecialchars($tingkat . ' - ' . $jurusan) ?>
                </strong>

            </div>

            <div class="summary-grid">

                <div class="summary-card">
                    <p>Total Hadir</p>
                    <h3><?= $total_hadir ?></h3>
                </div>

                <div class="summary-card">
                    <p>Total Izin</p>
                    <h3><?= $total_izin ?></h3>
                </div>

                <div class="summary-card">
                    <p>Total Sakit</p>
                    <h3><?= $total_sakit ?></h3>
                </div>

                <div class="summary-card">
                    <p>Total Alpa</p>
                    <h3><?= $total_alpa ?></h3>
                </div>

                <div class="summary-card">
                    <p>Belum Dikonfirmasi</p>
                    <h3><?= $total_belum ?></h3>
                </div>

            </div>


            <div class="rekap-box" id="print-area">

                <div class="rekap-header">

                    <h3>Tabel Rekap Kehadiran</h3>

                    <button
                        onclick="window.print()"
                        class="btn btn-print no-print"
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

            </div>

        <?php else: ?>

            <div class="rekap-box empty-data">

                Silakan pilih bulan, tahun, tingkat, dan jurusan
                untuk melihat rekap.

            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
```
