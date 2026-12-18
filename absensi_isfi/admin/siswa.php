<?php
session_start();
require_once '../config/database.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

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

$pesan = '';
$edit = null;


if (isset($_POST['simpan'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $nis = trim($_POST['nis'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $tingkat = $_POST['tingkat'] ?? '';
    $jurusan = $_POST['jurusan'] ?? '';

    if (
        $nis === '' ||
        $nama === '' ||
        !in_array($tingkat, $daftar_tingkat, true) ||
        !in_array($jurusan, $daftar_jurusan, true)
    ) {
        $pesan = 'Mohon lengkapi data dengan benar!';
    } else {
        try {
            if ($id > 0) {
                $stmt = mysqli_prepare(
                    $koneksi,
                    "UPDATE siswa SET nis=?, nama=?, tingkat=?, jurusan=? WHERE id=?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssssi",
                    $nis,
                    $nama,
                    $tingkat,
                    $jurusan,
                    $id
                );
            } else {
                $stmt = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO siswa (nis, nama, tingkat, jurusan) VALUES (?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssss",
                    $nis,
                    $nama,
                    $tingkat,
                    $jurusan
                );
            }

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            header('Location: siswa.php?status=berhasil');
            exit;

        } catch (mysqli_sql_exception $e) {
            if (isset($stmt)) {
                mysqli_stmt_close($stmt);
            }

            if ((int) $e->getCode() === 1062) {
                $pesan = 'NIS tersebut sudah terdaftar! Gunakan NIS yang berbeda.';
            } else {
                $pesan = 'Data gagal disimpan. Periksa kembali database.';
            }
        }
    }
}

if (isset($_POST['hapus'])) {
    $id = (int) ($_POST['id'] ?? 0);

    try {
        $stmt = mysqli_prepare(
            $koneksi,
            "DELETE FROM siswa WHERE id=?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $terhapus = mysqli_stmt_affected_rows($stmt);

        mysqli_stmt_close($stmt);

        if ($terhapus > 0) {
            header('Location: siswa.php?status=dihapus');
            exit;
        } else {
            $pesan = 'Data siswa tidak ditemukan.';
        }

    } catch (mysqli_sql_exception $e) {
        if (isset($stmt)) {
            mysqli_stmt_close($stmt);
        }

        if ((int) $e->getCode() === 1451) {
            $pesan = 'Data siswa tidak dapat dihapus karena sudah memiliki riwayat absensi.';
        } else {
            $pesan = 'Terjadi kesalahan saat menghapus data siswa.';
        }
    }
}

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM siswa WHERE id=?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $edit = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($stmt);

    if (!$edit) {
        header('Location: siswa.php');
        exit;
    }
}

// Pencarian data siswa
$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {
    $keyword = "%$cari%";

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM siswa
         WHERE nis LIKE ? OR nama LIKE ?
         OR tingkat LIKE ? OR jurusan LIKE ?
         ORDER BY tingkat, jurusan, nama"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $keyword,
        $keyword,
        $keyword,
        $keyword
    );
} else {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM siswa ORDER BY tingkat, jurusan, nama"
    );
}

mysqli_stmt_execute($stmt);
$hasil_siswa = mysqli_stmt_get_result($stmt);
$total = mysqli_num_rows($hasil_siswa);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa | ABSENKU</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css?v=admin-dashboard-2">
</head>

<body class="admin-page">

<aside class="sidebar admin-sidebar">

    <div class="brand">
        <img src="../assets/img/logo-isfi.png"
             alt="Logo SMK ISFI"
             class="brand-logo">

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

        <a href="siswa.php" class="active">
            <span class="menu-icon">♙</span>
            Data Siswa
        </a>

        <a href="kelas.php">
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
            <h2>Data Siswa</h2>
            <p class="topbar-subtitle">
                Pengelolaan data siswa SMK ISFI Banjarmasin
            </p>
        </div>

        <div class="user-info">
            <span class="user-avatar">A</span>

            <div>
                <strong><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin') ?></strong>
                <small>Administrator</small>
            </div>
        </div>
    </header>

    <section class="welcome">
        <div class="welcome-content">
            <span class="welcome-label">MANAJEMEN DATA SISWA</span>

            <h3>Kelola Data Siswa</h3>

            <p>
                Tambahkan, perbarui, dan kelola informasi siswa
                SMK ISFI Banjarmasin melalui halaman ini.
            </p>
        </div>
    </section>

    <section class="section-heading">
        <div>
            <h3>Pengelolaan Siswa</h3>
            <p>Tambahkan data siswa atau perbarui informasi yang sudah tersimpan.</p>
        </div>
    </section>

    <?php if (isset($_GET['status'])): ?>
        <div class="alert success">
            <?= $_GET['status'] === 'dihapus'
                ? 'Data siswa berhasil dihapus.'
                : 'Data siswa berhasil disimpan.' ?>
        </div>
    <?php endif; ?>

    <?php if ($pesan !== ''): ?>
        <div class="alert error">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section class="panel student-form">

        <div class="panel-heading">
            <div>
                <h3><?= $edit ? 'Edit Data Siswa' : 'Tambah Siswa' ?></h3>
                <p>
                    <?= $edit
                        ? 'Perbarui informasi siswa pada formulir berikut.'
                        : 'Isi informasi siswa untuk menambahkan data baru.' ?>
                </p>
            </div>
        </div>

        <form method="POST" action="siswa.php">

            <input type="hidden"
                   name="id"
                   value="<?= $edit ? (int) $edit['id'] : 0 ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label>NIS</label>

                    <input
                        type="text"
                        name="nis"
                        placeholder="Masukkan NIS siswa"
                        value="<?= htmlspecialchars($edit['nis'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Nama Siswa</label>

                    <input
                        type="text"
                        name="nama"
                        placeholder="Masukkan nama siswa"
                        value="<?= htmlspecialchars($edit['nama'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Tingkatan Kelas</label>

                    <select name="tingkat" required>
                        <option value="">Pilih tingkatan</option>

                        <?php foreach ($daftar_tingkat as $tingkat): ?>
                            <option
                                value="<?= $tingkat ?>"
                                <?= ($edit['tingkat'] ?? '') === $tingkat ? 'selected' : '' ?>
                            >
                                <?= $tingkat ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Jurusan</label>

                    <select name="jurusan" required>
                        <option value="">Pilih jurusan</option>

                        <?php foreach ($daftar_jurusan as $jurusan): ?>
                            <option
                                value="<?= htmlspecialchars($jurusan) ?>"
                                <?= ($edit['jurusan'] ?? '') === $jurusan ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($jurusan) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <div class="form-actions">

                <button type="submit" name="simpan" class="btn-primary">
                    <?= $edit ? 'Simpan Perubahan' : 'Tambah Siswa' ?>
                </button>

                <?php if ($edit): ?>
                    <a href="siswa.php" class="btn-cancel">Batal</a>
                <?php endif; ?>

            </div>

        </form>

    </section>

    <section class="panel student-table">

        <div class="table-heading">

            <div>
                <h3>Daftar Siswa</h3>
                <p>Total <?= $total ?> siswa terdaftar</p>
            </div>

            <form method="GET" class="search-form">
                <input
                    type="text"
                    name="cari"
                    placeholder="Cari siswa..."
                    value="<?= htmlspecialchars($cari) ?>"
                >

                <button type="submit" class="btn-search">
                    Cari
                </button>
            </form>

        </div>

        <div class="table-responsive">

            <table class="student-list">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th>Tingkat</th>
                        <th>Jurusan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($total > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($hasil_siswa)): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= htmlspecialchars($row['nis']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nama']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['tingkat']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['jurusan']) ?>
                                </td>

                                <td>
                                    <div class="action-buttons">

                                        <a
                                            class="btn-edit"
                                            href="siswa.php?edit=<?= (int) $row['id'] ?>"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="siswa.php"
                                            onsubmit="return confirm('Yakin ingin menghapus siswa ini?')"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int) $row['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="hapus"
                                                class="btn-delete"
                                            >
                                                Hapus
                                            </button>

                                        </form>

                                    </div>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-data">
                                Belum ada data siswa.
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

<?php
mysqli_stmt_close($stmt);
?>
