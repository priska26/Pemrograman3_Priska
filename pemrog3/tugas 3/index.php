<?php require 'koneksi.php'; // Panggil file koneksi ke database ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Clustering Mahasiswa</title>
    <link rel="stylesheet" href="style.css">  <!-- File CSS utama -->
</head>
<body>

<!-- ============================================================
     NAVBAR — Menu navigasi di atas halaman
     ============================================================ -->
<nav class="navbar">
    <div class="nav-container">
        <a href="index.php" class="nav-brand">◉ Geospatial Clustering</a>
        <ul class="nav-menu">
            <li><a href="index.php" class="nav-link active">Beranda</a></li>
            <li><a href="hasil.php" class="nav-link">Hasil</a></li>
            <li><a href="peta.php" class="nav-link">Peta</a></li>
        </ul>
    </div>
</nav>

<div class="container">

    <!-- ============================================================
         HERO — Judul & penjelasan singkat aplikasi
         ============================================================ -->
    <section class="hero">
        <h1 class="hero-title">Sistem Pengelompokan Mahasiswa</h1>
        <p class="hero-subtitle">
            Clustering berbasis <strong>Seeded K-Means</strong> + analisis <strong>Geospasial</strong>
            untuk mengategorikan mahasiswa ke dalam <em>Desain Grafis</em>, <em>Pemrograman</em>, dan <em>Analisis</em>.
        </p>
    </section>

    <?php
    // ============================================================
    // HITUNG STATISTIK UNTUK KARTU DI BAWAH
    // Query ke database: hitung jumlah total, Kelas A, dan Kelas B
    // ============================================================
    $total  = $conn->query("SELECT COUNT(*) c FROM mahasiswa")->fetch_assoc()['c'];
    $kelasA = $conn->query("SELECT COUNT(*) c FROM mahasiswa WHERE kelas='A'")->fetch_assoc()['c'];
    $kelasB = $conn->query("SELECT COUNT(*) c FROM mahasiswa WHERE kelas='B'")->fetch_assoc()['c'];
    ?>

    <!-- ============================================================
         STATISTIK — 4 kartu: total, kelas A, kelas B, kategori
         ============================================================ -->
    <section class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-blue">👥</div>
            <div class="stat-value"><?= $total ?></div>
            <div class="stat-label">Total Mahasiswa</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-green">🎓</div>
            <div class="stat-value"><?= $kelasA ?></div>
            <div class="stat-label">Kelas A (Seed)</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-orange">📋</div>
            <div class="stat-value"><?= $kelasB ?></div>
            <div class="stat-label">Kelas B (Target)</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-purple">🎯</div>
            <div class="stat-value">3</div>
            <div class="stat-label">Kategori</div>
        </div>
    </section>

    <!-- ============================================================
         CARD AKSI — Penjelasan & tombol mulai clustering
         ============================================================ -->
    <section class="card">
        <h2 class="card-title">🚀 Jalankan Proses Clustering</h2>
        <p class="card-text">
            Sistem akan menggunakan <strong>10 mahasiswa Kelas A</strong> sebagai seed centroid,
            lalu mengelompokkan <strong>25 mahasiswa Kelas B</strong> ke dalam 3 kategori.
        </p>

        <!-- Penjelasan tiap kategori -->
        <div class="kategori-list">
            <div class="kategori-item">
                <span class="dot dot-blue"></span>
                <div><strong>Desain Grafis</strong><small>Nilai desain dominan</small></div>
            </div>
            <div class="kategori-item">
                <span class="dot dot-green"></span>
                <div><strong>Pemrograman</strong><small>Nilai pemrograman dominan</small></div>
            </div>
            <div class="kategori-item">
                <span class="dot dot-red"></span>
                <div><strong>Analisis</strong><small>Nilai analisis dominan</small></div>
            </div>
        </div>

        <!-- Tombol untuk memulai proses clustering (pindah ke proses.php) -->
        <a href="proses.php" class="btn btn-primary">▶ Mulai Clustering</a>
    </section>
</div>

<!-- FOOTER -->
<footer class="footer">
    <p>© 2025 Sistem Clustering Mahasiswa · PHP + MySQL</p>
</footer>

</body>
</html>