<?php
session_start();
require_once '../config/database.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$daftar_role = ['admin', 'sekretaris', 'guru'];
$pesan = '';
$edit = null;

if (isset($_POST['simpan'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if (
        $username === '' ||
        $nama === '' ||
        !in_array($role, $daftar_role, true) ||
        ($id === 0 && $password === '')
    ) {
        $pesan = 'Mohon lengkapi semua data dengan benar!';
    } else {
        try {
            if ($id > 0) {
                if ($password !== '') {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = mysqli_prepare(
                        $koneksi,
                        "UPDATE users
                         SET username=?, nama=?, password=?, role=?
                         WHERE id=?"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssssi",
                        $username,
                        $nama,
                        $password_hash,
                        $role,
                        $id
                    );
                } else {
                    $stmt = mysqli_prepare(
                        $koneksi,
                        "UPDATE users
                         SET username=?, nama=?, role=?
                         WHERE id=?"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "sssi",
                        $username,
                        $nama,
                        $role,
                        $id
                    );
                }
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO users (username, password, nama, role)
                     VALUES (?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssss",
                    $username,
                    $password_hash,
                    $nama,
                    $role
                );
            }

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            header('Location: pengguna.php?status=berhasil');
            exit;

        } catch (mysqli_sql_exception $e) {
            if (isset($stmt)) {
                mysqli_stmt_close($stmt);
            }

            if ((int) $e->getCode() === 1062) {
                $pesan = 'Username tersebut sudah digunakan!';
            } else {
                $pesan = 'Data pengguna gagal disimpan. Periksa kembali database.';
            }
        }
    }
}

if (isset($_POST['hapus'])) {
    $id = (int) ($_POST['id'] ?? 0);

    if ($id === (int) $_SESSION['user_id']) {
        $pesan = 'Akun yang sedang digunakan tidak dapat dihapus!';
    } else {
        try {
            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT role FROM users WHERE id=?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $hasil = mysqli_stmt_get_result($stmt);
            $pengguna_hapus = mysqli_fetch_assoc($hasil);

            mysqli_stmt_close($stmt);

            if (!$pengguna_hapus) {
                $pesan = 'Pengguna tidak ditemukan.';
            } else {
                if ($pengguna_hapus['role'] === 'admin') {
                    $hasil_admin = mysqli_query(
                        $koneksi,
                        "SELECT COUNT(*) AS total FROM users WHERE role='admin'"
                    );

                    $data_admin = mysqli_fetch_assoc($hasil_admin);

                    if ((int) $data_admin['total'] <= 1) {
                        $pesan = 'Admin terakhir tidak dapat dihapus!';
                    }
                }

                if ($pesan === '') {
                    $stmt = mysqli_prepare(
                        $koneksi,
                        "DELETE FROM users WHERE id=?"
                    );

                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);

                    mysqli_stmt_close($stmt);

                    header('Location: pengguna.php?status=dihapus');
                    exit;
                }
            }
        } catch (mysqli_sql_exception $e) {
            if (isset($stmt)) {
                mysqli_stmt_close($stmt);
            }

            $pesan = 'Terjadi kesalahan saat menghapus pengguna.';
        }
    }
}

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id, username, nama, role FROM users WHERE id=?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $edit = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($stmt);

    if (!$edit) {
        header('Location: pengguna.php');
        exit;
    }
}

$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {
    $keyword = "%$cari%";

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id, username, nama, role
         FROM users
         WHERE username LIKE ? OR nama LIKE ? OR role LIKE ?
         ORDER BY nama"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $keyword,
        $keyword,
        $keyword
    );
} else {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id, username, nama, role
         FROM users
         ORDER BY nama"
    );
}

mysqli_stmt_execute($stmt);
$hasil_pengguna = mysqli_stmt_get_result($stmt);
$total = mysqli_num_rows($hasil_pengguna);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Pengguna | ABSENKU</title>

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

        <a href="kelas.php">
            <span class="menu-icon">▤</span>
            Data Kelas
        </a>

        <a href="pengguna.php" class="active">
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
            <h2>Data Pengguna</h2>

            <p class="topbar-subtitle">
                Pengelolaan akun pengguna sistem ABSENKU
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
                MANAJEMEN AKUN PENGGUNA
            </span>

            <h3>Kelola Akun Pengguna</h3>

            <p>
                Tambahkan dan kelola akun Admin, Sekretaris, dan Guru
                untuk mengakses sistem informasi absensi siswa.
            </p>

        </div>

    </section>

    <?php if (isset($_GET['status'])): ?>
        <div class="alert success">
            <?= $_GET['status'] === 'dihapus'
                ? 'Akun pengguna berhasil dihapus.'
                : 'Data pengguna berhasil disimpan.' ?>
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
                <h3>
                    <?= $edit ? 'Edit Akun Pengguna' : 'Tambah Pengguna' ?>
                </h3>

                <p>
                    <?= $edit
                        ? 'Perbarui informasi akun pengguna berikut.'
                        : 'Masukkan informasi untuk membuat akun pengguna baru.' ?>
                </p>
            </div>

        </div>

        <form method="POST" action="pengguna.php">

            <input
                type="hidden"
                name="id"
                value="<?= $edit ? (int) $edit['id'] : 0 ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label>Nama Lengkap</label>

                    <input
                        type="text"
                        name="nama"
                        placeholder="Masukkan nama lengkap"
                        value="<?= htmlspecialchars($edit['nama'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Username</label>

                    <input
                        type="text"
                        name="username"
                        placeholder="Masukkan username"
                        value="<?= htmlspecialchars($edit['username'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>
                        Password
                        <?= $edit ? '(Kosongkan jika tidak diubah)' : '' ?>
                    </label>

                    <input
                        type="password"
                        name="password"
                        placeholder="<?= $edit
                            ? 'Masukkan password baru jika ingin mengubah'
                            : 'Masukkan password' ?>"
                        <?= $edit ? '' : 'required' ?>
                    >
                </div>

                <div class="form-group">
                    <label>Role Pengguna</label>

                    <select name="role" required>

                        <option value="">Pilih role</option>

                        <?php foreach ($daftar_role as $role): ?>
                            <option
                                value="<?= $role ?>"
                                <?= ($edit['role'] ?? '') === $role ? 'selected' : '' ?>
                            >
                                <?= ucfirst($role) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

            </div>

            <div class="form-actions">

                <button type="submit" name="simpan" class="btn-primary">
                    <?= $edit ? 'Simpan Perubahan' : 'Tambah Pengguna' ?>
                </button>

                <?php if ($edit): ?>
                    <a href="pengguna.php" class="btn-cancel">
                        Batal
                    </a>
                <?php endif; ?>

            </div>

        </form>

    </section>

    <section class="panel student-table">

        <div class="table-heading">

            <div>
                <h3>Daftar Pengguna</h3>

                <p>
                    Total <?= $total ?> akun pengguna terdaftar
                </p>
            </div>

            <form method="GET" class="search-form">

                <input
                    type="text"
                    name="cari"
                    placeholder="Cari pengguna..."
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
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($total > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($hasil_pengguna)): ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td>
                                    <?= htmlspecialchars($row['nama']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['username']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(ucfirst($row['role'])) ?>
                                </td>

                                <td>

                                    <div class="action-buttons">

                                        <a
                                            class="btn-edit"
                                            href="pengguna.php?edit=<?= (int) $row['id'] ?>"
                                        >
                                            Edit
                                        </a>

                                        <?php if ((int) $row['id'] !== (int) $_SESSION['user_id']): ?>

                                            <form
                                                method="POST"
                                                action="pengguna.php"
                                                onsubmit="return confirm('Yakin ingin menghapus akun ini?')"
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

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty-data">
                                Belum ada data pengguna.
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
