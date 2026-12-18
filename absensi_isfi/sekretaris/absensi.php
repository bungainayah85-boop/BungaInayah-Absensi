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

$tanggal = $_POST['tanggal'] ?? $_GET['tanggal'] ?? date('Y-m-d');
$tingkat = $_POST['tingkat'] ?? $_GET['tingkat'] ?? '';
$jurusan = $_POST['jurusan'] ?? $_GET['jurusan'] ?? '';

$pesan = '';
$jenis_pesan = '';

$format_tanggal = DateTime::createFromFormat('Y-m-d', $tanggal);

$filter_valid = in_array($tingkat, $daftar_tingkat, true)
    && in_array($jurusan, $daftar_jurusan, true)
    && $format_tanggal
    && $format_tanggal->format('Y-m-d') === $tanggal;

$siswa = [];

if ($filter_valid) {
    $stmt = $koneksi->prepare(
        "SELECT id, nis, nama
         FROM siswa
         WHERE tingkat = ? AND jurusan = ?
         ORDER BY nama ASC"
    );

    $stmt->bind_param("ss", $tingkat, $jurusan);
    $stmt->execute();

    $hasil = $stmt->get_result();

    while ($row = $hasil->fetch_assoc()) {
        $siswa[] = $row;
    }

    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $filter_valid) {

    if (count($siswa) === 0) {
        $pesan = 'Belum ada siswa pada tingkat dan jurusan tersebut.';
        $jenis_pesan = 'warning';

    } else {

        $stmt_cek = $koneksi->prepare(
            "SELECT id FROM absensi WHERE siswa_id = ? AND tanggal = ?"
        );

        $stmt_update = $koneksi->prepare(
            "UPDATE absensi SET status = ? WHERE siswa_id = ? AND tanggal = ?"
        );

        $stmt_insert = $koneksi->prepare(
            "INSERT INTO absensi (siswa_id, tanggal, status) VALUES (?, ?, ?)"
        );

        $berhasil = true;

        foreach ($siswa as $data) {

            $id_siswa = (int) $data['id'];

            $status = $_POST['status'][$id_siswa]
                ?? 'Belum Dikonfirmasi';

            if (!in_array($status, $daftar_status, true)) {
                continue;
            }

            $stmt_cek->bind_param("is", $id_siswa, $tanggal);
            $stmt_cek->execute();

            $hasil_cek = $stmt_cek->get_result();
            $data_absensi = $hasil_cek->fetch_assoc();

            if ($data_absensi) {

                $stmt_update->bind_param(
                    "sis",
                    $status,
                    $id_siswa,
                    $tanggal
                );

                if (!$stmt_update->execute()) {
                    $berhasil = false;
                }

            } else {

                $stmt_insert->bind_param(
                    "iss",
                    $id_siswa,
                    $tanggal,
                    $status
                );

                if (!$stmt_insert->execute()) {
                    $berhasil = false;
                }
            }
        }

        $stmt_cek->close();
        $stmt_update->close();
        $stmt_insert->close();

        if ($berhasil) {
            $pesan = 'Data absensi berhasil disimpan.';
            $jenis_pesan = 'success';
        } else {
            $pesan = 'Ada data yang gagal disimpan. Silakan periksa kembali.';
            $jenis_pesan = 'warning';
        }
    }
}

$absensi_tersimpan = [];

if ($filter_valid) {

    $stmt_absensi = $koneksi->prepare(
        "SELECT a.siswa_id, a.status
         FROM absensi a
         INNER JOIN siswa s ON a.siswa_id = s.id
         WHERE a.tanggal = ?
         AND s.tingkat = ?
         AND s.jurusan = ?"
    );

    $stmt_absensi->bind_param("sss", $tanggal, $tingkat, $jurusan);
    $stmt_absensi->execute();

    $hasil_absensi = $stmt_absensi->get_result();

    while ($row = $hasil_absensi->fetch_assoc()) {
        $absensi_tersimpan[$row['siswa_id']] = $row['status'];
    }

    $stmt_absensi->close();
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Absensi Harian | ABSENKU</title>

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

        .attendance-box {
            width: 100%;
            background: white;
            border: 1px solid #e5ebf3;
            border-radius: 15px;
            padding: 22px;
            margin-bottom: 18px;
            box-shadow: 0 5px 18px rgba(30, 60, 90, .035);
        }

        .attendance-box h3 {
            font-size: 17px;
            color: #173c64;
            margin-bottom: 18px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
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
        .form-group select:focus,
        .attendance-table select:focus {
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

        .btn-save {
            background: #159447;
            color: white;
        }

        .btn-save:hover {
            background: #11783a;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        .attendance-table th,
        .attendance-table td {
            padding: 14px;
            border-bottom: 1px solid #edf0f4;
            text-align: left;
            font-size: 13px;
        }

        .attendance-table th {
            background: #f1f6fc;
            color: #173c64;
            font-weight: 700;
        }

        .attendance-table select {
            padding: 9px 11px;
            border: 1px solid #dce3ec;
            border-radius: 7px;
            width: 100%;
            max-width: 190px;
            background: white;
            font-size: 13px;
        }

        .table-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-top: 20px;
        }

        .student-count {
            color: #718096;
            font-size: 13px;
        }

        .alert {
            padding: 13px 16px;
            border-radius: 9px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .alert-success {
            background: #e8f7ee;
            color: #16733e;
        }

        .alert-warning {
            background: #fff4df;
            color: #95600b;
        }

        .empty-data {
            text-align: center;
            padding: 28px 15px;
            color: #718096;
            font-size: 13px;
        }

        @media (max-width: 850px) {
            .filter-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .table-footer {
                align-items: flex-start;
                flex-direction: column;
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

        <a href="absensi.php" class="active">
            <span class="menu-icon">♙</span>
            Absensi Harian
        </a>

        <a href="riwayat.php">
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
            <h2>Absensi Harian</h2>
            <p class="topbar-subtitle">
                Pencatatan kehadiran siswa setiap hari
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
            <h2>Absensi Harian Siswa</h2>
            <p>Catat dan kelola kehadiran siswa setiap hari.</p>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="alert alert-<?= $jenis_pesan ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <div class="attendance-box">

            <h3>Pilih Kelas dan Tanggal</h3>

            <form method="GET">

                <div class="filter-grid">

                    <div class="form-group">
                        <label>Tanggal Absensi</label>

                        <input
                            type="date"
                            name="tanggal"
                            value="<?= htmlspecialchars($tanggal) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Tingkat Kelas</label>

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
                    Tampilkan Siswa
                </button>

            </form>

        </div>

        <?php if ($filter_valid): ?>

            <div class="attendance-box">

                <h3>
                    Daftar Kehadiran
                    <?= htmlspecialchars($tingkat . ' - ' . $jurusan) ?>
                </h3>

                <?php if (count($siswa) > 0): ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="tanggal"
                            value="<?= htmlspecialchars($tanggal) ?>"
                        >

                        <input
                            type="hidden"
                            name="tingkat"
                            value="<?= htmlspecialchars($tingkat) ?>"
                        >

                        <input
                            type="hidden"
                            name="jurusan"
                            value="<?= htmlspecialchars($jurusan) ?>"
                        >

                        <div class="table-responsive">

                            <table class="attendance-table">

                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>NIS</th>
                                        <th>Nama Siswa</th>
                                        <th>Status Kehadiran</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php $no = 1; ?>

                                    <?php foreach ($siswa as $data): ?>

                                        <?php
                                        $id_siswa = (int) $data['id'];

                                        $status_sekarang =
                                            $absensi_tersimpan[$id_siswa]
                                            ?? 'Belum Dikonfirmasi';
                                        ?>

                                        <tr>

                                            <td><?= $no++ ?></td>

                                            <td>
                                                <?= htmlspecialchars($data['nis']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($data['nama']) ?>
                                            </td>

                                            <td>

                                                <select name="status[<?= $id_siswa ?>]">

                                                    <?php foreach ($daftar_status as $status): ?>

                                                        <option
                                                            value="<?= htmlspecialchars($status) ?>"
                                                            <?= $status_sekarang === $status ? 'selected' : '' ?>
                                                        >
                                                            <?= htmlspecialchars($status) ?>
                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                        <div class="table-footer">

                            <span class="student-count">
                                Total siswa: <?= count($siswa) ?> orang
                            </span>

                            <button type="submit" class="btn btn-save">
                                Simpan Absensi
                            </button>

                        </div>

                    </form>

                <?php else: ?>

                    <div class="empty-data">
                        Belum ada data siswa untuk tingkat dan jurusan ini.
                        Silakan tambahkan siswa melalui menu Data Siswa.
                    </div>

                <?php endif; ?>

            </div>

        <?php else: ?>

            <div class="attendance-box empty-data">
                Silakan pilih tanggal, tingkat, dan jurusan terlebih dahulu
                untuk menampilkan daftar siswa.
            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
