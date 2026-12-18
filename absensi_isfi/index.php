
<?php
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ABSENKU | SMK ISFI Banjarmasin</title>
    <link rel="stylesheet" href="assets/css/landing.css?v=20261125-9">
</head>
<body>

<!-- NAVBAR -->
<header class="navbar">
    <div class="nav-container">

        <a href="index.php" class="brand">
            <img src="assets/img/logo-isfi.png" alt="Logo SMK ISFI">
            <div class="brand-school">
                <strong>SMK ISFI</strong>
                <span>BANJARMASIN</span>
            </div>
            <div class="brand-divider"></div>
            <h2>ABSENKU</h2>
        </a>

        <nav class="nav-menu">
            <a href="#beranda" class="active" aria-current="location">Beranda</a>
            <a href="#fitur">Fitur</a>
            <a href="#tentang">Tentang</a>
            <a href="#pengguna">Pengguna</a>
            <a href="#kontak">Informasi Bantuan</a>
        </nav>

        <a href="login.php" class="nav-login">
            <span>↪</span> Login
        </a>

    </div>
</header>

<!-- HERO -->
<section class="hero" id="beranda">

    <div class="hero-overlay"></div>

    <div class="hero-content">

        <div class="hero-label">
            <span>✦</span> Sistem Informasi Kehadiran Siswa
        </div>

        <h1>
            SMK ISFI Banjarmasin
            <span>ABSENKU</span>
        </h1>

        <h3>Mencatat Kehadiran, Membangun Prestasi</h3>

        <p>
            Sistem absensi modern yang membantu pengelolaan
            data kehadiran siswa secara mudah, cepat, dan terstruktur.
        </p>

        <a href="login.php" class="hero-button">
            <span>➜</span> Masuk ke ABSENKU
        </a>

    </div>

    <div class="hero-wave"></div>

</section>

<!-- FITUR ABSENKU -->
<section class="features-section" id="fitur">
    <div class="section-heading">
        <span></span>
        <h2>Fitur ABSENKU</h2>
        <span></span>
    </div>

    <p class="section-description">
        Semua kebutuhan pencatatan kehadiran siswa tersedia dalam satu sistem.
    </p>

    <div class="features-grid">
        <article class="detail-feature-card">
            <div class="detail-feature-number">01</div>
            <h3>Absensi Harian</h3>
            <p>Catat kehadiran siswa dengan alur yang ringkas dan data yang tersusun rapi.</p>
        </article>

        <article class="detail-feature-card">
            <div class="detail-feature-number">02</div>
            <h3>Rekap Kehadiran</h3>
            <p>Tinjau rekap kehadiran berdasarkan periode untuk membantu pemantauan.</p>
        </article>

        <article class="detail-feature-card">
            <div class="detail-feature-number">03</div>
            <h3>Data Siswa</h3>
            <p>Kelola informasi siswa dan kelas melalui akun dengan hak akses yang sesuai.</p>
        </article>

        <article class="detail-feature-card">
            <div class="detail-feature-number">04</div>
            <h3>Riwayat Absensi</h3>
            <p>Lihat catatan kehadiran sebelumnya untuk memudahkan pemeriksaan data.</p>
        </article>
    </div>
</section>

<!-- TENTANG ABSENKU -->
<section class="about-section" id="tentang">

    <div class="about-image">
        <img src="assets/img/sekolah.jpg" alt="Lingkungan SMK ISFI Banjarmasin">
        <div class="image-caption">
            <span>SMK ISFI BANJARMASIN</span>
            <strong>Lingkungan Pendidikan</strong>
        </div>
    </div>

    <div class="about-content">

        <span class="section-label">TENTANG ABSENKU</span>

        <h2>
            Solusi Digital untuk
            <span>Pengelolaan Kehadiran</span>
        </h2>

        <p>
            ABSENKU merupakan sistem informasi yang dirancang
            untuk mempermudah pencatatan, pengelolaan, dan
            pemantauan kehadiran siswa di SMK ISFI Banjarmasin.
        </p>

        <div class="about-note">
            <span class="note-icon">◎</span>
            <p>
                Tujuan kami adalah mendukung pengelolaan
                absensi yang lebih teratur, akurat, dan mudah diakses
                oleh pengguna yang memiliki hak akses.
            </p>
        </div>

        <a href="#pengguna" class="about-link">
            Pelajari Lebih Lanjut →
        </a>

    </div>

    <div class="about-quote">
        <span>“</span>
        Disiplin Hari Ini,
        Prestasi Esok Nanti
        <span>”</span>
    </div>

</section>

<!-- HAK AKSES PENGGUNA -->
<section class="user-section" id="pengguna">

    <div class="section-heading">
        <span></span>
        <h2>Hak Akses Pengguna</h2>
        <span></span>
    </div>

    <p class="section-description">
        ABSENKU menyediakan akses sesuai dengan peran masing-masing pengguna.
    </p>

    <div class="user-cards">

        <div class="user-card">
            <div class="user-icon">♙</div>
            <div>
                <h3>Admin</h3>
                <p>Mengelola data siswa, kelas, dan pengguna.</p>
            </div>
        </div>

        <div class="user-card">
            <div class="user-icon">♧</div>
            <div>
                <h3>Sekretaris</h3>
                <p>Mencatat dan merekap absensi siswa.</p>
            </div>
        </div>

        <div class="user-card">
            <div class="user-icon">♙</div>
            <div>
                <h3>Guru</h3>
                <p>Melihat informasi dan perkembangan kehadiran siswa.</p>
            </div>
        </div>

    </div>

</section>

<!-- ALUR PENGGUNAAN -->
<section class="process-section">

    <div class="section-heading">
        <span></span>
        <h2>Alur Penggunaan ABSENKU</h2>
        <span></span>
    </div>

    <p class="section-description">
        Penggunaan sistem dilakukan melalui beberapa langkah sederhana.
    </p>

    <div class="process-cards">

        <div class="process-card">
            <div class="process-number">01</div>
            <h3>Login</h3>
            <p>Pengguna masuk menggunakan username dan password.</p>
        </div>

        <div class="process-arrow">→</div>

        <div class="process-card">
            <div class="process-number">02</div>
            <h3>Akses Dashboard</h3>
            <p>Pengguna diarahkan ke dashboard sesuai perannya.</p>
        </div>

        <div class="process-arrow">→</div>

        <div class="process-card">
            <div class="process-number">03</div>
            <h3>Kelola Kehadiran</h3>
            <p>Pengguna mengakses fitur sesuai hak akses masing-masing.</p>
        </div>

    </div>

</section>

<!-- CTA -->
<section class="cta-section">

    <div>
        <span class="section-label">ABSENKU</span>
        <h2>Kelola Kehadiran dengan Lebih Mudah</h2>
        <p>Mulai gunakan sistem informasi kehadiran siswa SMK ISFI Banjarmasin.</p>
    </div>

    <a href="login.php" class="cta-button">
        Masuk ke ABSENKU →
    </a>

</section>

<!-- INFORMASI BANTUAN -->
<section class="contact-section" id="kontak">

    <div class="contact-copy">
        <span class="section-label">INFORMASI BANTUAN</span>
        <h2>Butuh Bantuan Menggunakan ABSENKU?</h2>
        <p>
            Jika mengalami kendala saat menggunakan ABSENKU,
            seperti lupa username atau password maupun kesulitan saat login,
            silakan meminta bantuan kepada admin sekolah.
        </p>
    </div>

  <div class="contact-card">
    <div class="contact-mark" aria-hidden="true">ISFI</div>
    <div>
        <span class="contact-caption">PENGELOLA SISTEM</span>
        <h3>SMK ISFI Banjarmasin</h3>
        <p>Admin sekolah membantu pengguna yang mengalami kendala akun atau kesulitan dalam penggunaan ABSENKU.</p>

        <p>
            WhatsApp Admin:
            <a href="https://wa.me/6281329676408" target="_blank">
                081329676408
            </a>
        </p>
    </div>
</div>

</section>

<!-- FOOTER -->
<footer class="footer">

    <div class="footer-main">

        <div class="footer-brand">
            <img src="assets/img/logo-isfi.png" alt="Logo SMK ISFI">
            <div>
                <h3>SMK ISFI Banjarmasin</h3>
                <p>ABSENKU - Sistem Informasi Kehadiran Siswa</p>
            </div>
        </div>

        <div class="footer-links">
            <h3>Navigasi</h3>
            <a href="#beranda">Beranda</a>
            <a href="#tentang">Tentang</a>
            <a href="#fitur">Fitur</a>
            <a href="#pengguna">Pengguna</a>
        </div>

        <div class="footer-links">
            <h3>Akses Sistem</h3>
            <a href="login.php">Login ABSENKU</a>
        </div>

    </div>

    <div class="footer-bottom">
        © 2026 SMK ISFI Banjarmasin. ABSENKU.
    </div>

</footer>

<script>
(() => {
    const menu = document.querySelector('.nav-menu');
    if (!menu) return;

    const links = [...menu.querySelectorAll('a[href^="#"]')];
    const sections = links
        .map((link) => document.querySelector(link.getAttribute('href')))
        .filter(Boolean);

    function setActive(sectionId) {
        links.forEach((link) => {
            const isActive = link.getAttribute('href') === `#${sectionId}`;
            link.classList.toggle('active', isActive);

            if (isActive) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    function updateActiveLink() {
        const marker = window.scrollY + menu.getBoundingClientRect().height + 100;

        const reachedSections = sections.filter((section) =>
            section.getBoundingClientRect().top + window.scrollY <= marker
        );

        const currentSection = reachedSections.reduce(
            (nearest, section) =>
                section.offsetTop > nearest.offsetTop ? section : nearest,
            sections[0]
        );

        if (currentSection) setActive(currentSection.id);
    }

    links.forEach((link) => {
        link.addEventListener('click', () => {
            const sectionId = link.getAttribute('href').slice(1);
            setActive(sectionId);
        });
    });

    let ticking = false;

    window.addEventListener('scroll', () => {
        if (ticking) return;

        ticking = true;

        window.requestAnimationFrame(() => {
            updateActiveLink();
            ticking = false;
        });
    }, { passive: true });

    window.addEventListener('hashchange', updateActiveLink);
    updateActiveLink();
})();
</script>

</body>
</html>
