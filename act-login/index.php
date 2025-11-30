<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pradita ACT</title>

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/theme-pradita-dark.css">

</head>

<body>

<?php include __DIR__ . '/components/navbar.php'; ?>
<?php include __DIR__ . '/components/flash.php'; ?>


<main class="hero-wrapper">

    <!-- HERO SECTION -->
    <section id="home" class="hero">
        <div class="hero-text">
            <span class="pill-label">PRADITA ACT • ACTIVITY & CLEARANCE TRACKING</span>

            <h1>
                Satu Sistem untuk<br>
                <span class="accent">Perizinan Kegiatan Siswa</span>
                Pradita Dirgantara
            </h1>

            <p class="hero-subtitle">
                Pradita ACT membantu mengelola perizinan rapat, kegiatan, dan peminjaman ruang 
                secara terpusat. Tidak ada lagi formulir kertas tercecer, chat yang tenggelam, 
                atau status izin yang tidak jelas.
            </p>

            <div class="hero-actions">
                <a href="login.php" class="btn primary">Login Sekarang</a>
                <a href="create_request.php" class="btn secondary">Buat Pengajuan Izin</a>
            </div>

            <p class="hero-roles">
                Mendukung role: <strong>Admin</strong> &amp; <strong>Client</strong>.
            </p>
        </div>

        <div class="hero-card">
            <div class="hero-card-header">Kenapa Pradita ACT?</div>
            <div class="hero-card-bar"></div>
            <p class="hero-card-text">
                Setiap izin tercatat, dapat dilacak, dan terdokumentasi. 
                Admin dapat memonitor seluruh pengajuan dalam satu dashboard,
                sementara siswa dapat melihat status perizinan mereka secara real-time.
            </p>
        </div>
    </section>

    <!-- STATS SECTION -->
    <section class="stats-section">
        <div class="stat-card">
            <span class="stat-label">SIMULATED REQUESTS</span>
            <span class="stat-number">27+</span>
            <span class="stat-desc">Pengajuan kegiatan & peminjaman ruang (demonstrasi).</span>
        </div>

        <div class="stat-card">
            <span class="stat-label">REGISTERED USERS</span>
            <span class="stat-number">30+</span>
            <span class="stat-desc">Admin dan client yang terdaftar pada sistem.</span>
        </div>

        <div class="stat-card">
            <span class="stat-label">PROCESSING EFFICIENCY</span>
            <span class="stat-number">6×</span>
            <span class="stat-desc">Lebih cepat dibanding proses manual berbasis kertas.</span>
        </div>
    </section>

    <!-- ABOUT SECTION -->
    <section id="about" class="about-section">
        <h2>About Pradita ACT</h2>

        <p>
            <strong>Pradita ACT (Activity & Clearance Tracking)</strong> 
            adalah platform digital untuk mengelola seluruh perizinan kegiatan 
            di SMA Pradita Dirgantara—mulai dari rapat, kegiatan organisasi, hingga peminjaman ruang.
        </p>

        <p>
            Setiap pengajuan dilakukan secara online, sehingga admin dapat meninjau, memutuskan,
            dan mendokumentasikan seluruh izin tanpa proses manual yang rumit.
        </p>

        <p>
            Sistem ini meningkatkan profesionalitas, transparansi, dan efisiensi dalam pengelolaan kegiatan.
        </p>
    </section>

</main>

<?php include __DIR__ . '/components/footer.php'; ?>

</body>
</html>
