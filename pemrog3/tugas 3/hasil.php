<?php require 'koneksi.php'; // Koneksi ke database ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Hasil Clustering</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="nav-container">
        <a href="index.php" class="nav-brand">◉ Geospatial Clustering</a>
        <ul class="nav-menu">
            <li><a href="index.php" class="nav-link">Beranda</a></li>
            <li><a href="hasil.php" class="nav-link active">Hasil</a></li>
            <li><a href="peta.php" class="nav-link">Peta</a></li>
        </ul>
    </div>
</nav>

<div class="container">
    <h1 class="page-title">📊 Hasil Clustering</h1>

    <?php
    // ============================================================
    // CEK: Apakah sudah ada hasil clustering?
    // Kalau belum ada → tampilkan pesan kosong
    // ============================================================
    $cek = $conn->query("SELECT COUNT(*) c FROM hasil_clustering")->fetch_assoc()['c'];
    if ($cek == 0): ?>
        <div class="card empty-state">
            <div class="empty-icon">📭</div>
            <h2>Belum ada hasil clustering</h2>
            <p>Silakan klik <a href="index.php">Mulai Clustering</a> terlebih dahulu.</p>
        </div>
    <?php else:  // Kalau sudah ada → tampilkan semua data

    // ============================================================
    // AMBIL DATA UNTUK RINGKASAN
    // ============================================================

    // 1. Rekap per kategori: berapa Kelas A & Kelas B di tiap kategori
    $rekap = [];
    $q = $conn->query("
        SELECT 
            h.kategori_prediksi,
            SUM(CASE WHEN m.kelas='A' THEN 1 ELSE 0 END) AS jumlah_a,
            SUM(CASE WHEN m.kelas='B' THEN 1 ELSE 0 END) AS jumlah_b,
            COUNT(*) AS total
        FROM hasil_clustering h
        JOIN mahasiswa m ON h.nim = m.nim
        GROUP BY h.kategori_prediksi
    ");
    while ($r = $q->fetch_assoc()) $rekap[$r['kategori_prediksi']] = $r;

    // 2. Akurasi: berapa banyak Kelas A yang hasilnya SAMA dengan kategori_awal
    // (uji balik, harusnya 100% karena Kelas A = seed)
    $acc = $conn->query("
        SELECT 
            SUM(CASE WHEN m.kategori_awal = h.kategori_prediksi THEN 1 ELSE 0 END) AS benar,
            COUNT(*) AS total
        FROM hasil_clustering h
        JOIN mahasiswa m ON h.nim = m.nim
        WHERE m.kelas = 'A'
    ")->fetch_assoc();
    $akurasi = $acc['total'] > 0 ? round(($acc['benar'] / $acc['total']) * 100, 1) : 0;

    // 3. Rata-rata nilai asli per kategori
    $rata = [];
    $q = $conn->query("
        SELECT 
            h.kategori_prediksi,
            ROUND(AVG(m.nilai_desain), 1)      AS desain,
            ROUND(AVG(m.nilai_pemrograman), 1) AS pemrograman,
            ROUND(AVG(m.nilai_analisis), 1)    AS analisis
        FROM hasil_clustering h
        JOIN mahasiswa m ON h.nim = m.nim
        GROUP BY h.kategori_prediksi
    ");
    while ($r = $q->fetch_assoc()) $rata[$r['kategori_prediksi']] = $r;

    // Urutan kategori yang selalu konsisten untuk tampilan
    $urutanKat = ['Desain Grafis', 'Pemrograman', 'Analisis'];
    $warnaKat  = ['Desain Grafis'=>'stat-blue', 'Pemrograman'=>'stat-green', 'Analisis'=>'stat-red'];
    ?>

    <!-- ============================================================
         KESIMPULAN — Ringkasan hasil 
         ============================================================ -->
    <section class="card kesimpulan">
        <h2 class="card-title">🎯 Kesimpulan</h2>
        <p class="card-text">
            Dari <strong>35 mahasiswa</strong>, sistem berhasil mengelompokkan 
            <strong>25 mahasiswa Kelas B</strong> ke dalam 3 kategori berdasarkan kemiripan nilai.
            Kelas A (10 mahasiswa) dipakai sebagai acuan awal, dan 
            <strong>akurasi pengujian ulang Kelas A = <?= $akurasi ?>%</strong>.
        </p>
    </section>

    <!-- ============================================================
         STATISTIK — 3 kartu untuk tiap kategori
         ============================================================ -->
    <section class="stats-grid">
        <?php foreach ($urutanKat as $kat): 
            $jml = isset($rekap[$kat]) ? $rekap[$kat]['total'] : 0;
            $ja  = isset($rekap[$kat]) ? $rekap[$kat]['jumlah_a'] : 0;
            $jb  = isset($rekap[$kat]) ? $rekap[$kat]['jumlah_b'] : 0;
        ?>
            <div class="stat-card">
                <div class="stat-icon <?= $warnaKat[$kat] ?>">●</div>
                <div class="stat-value"><?= $jml ?></div>
                <div class="stat-label"><?= $kat ?></div>
                <div class="stat-detail">
                    <span class="stat-chip">A: <?= $ja ?></span>
                    <span class="stat-chip">B: <?= $jb ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- ============================================================
         PROFIL NILAI — Rata-rata nilai per kategori
         ============================================================ -->
    <section class="card">
        <h2 class="card-title">📌 Profil Nilai per Kategori</h2>
        <p class="card-text">
            Rata-rata nilai asli untuk tiap kategori. Kategori dengan nilai tertinggi 
            menunjukkan ciri utama kelompok tersebut.
        </p>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Desain</th>
                        <th>Pemrograman</th>
                        <th>Analisis</th>
                        <th>Ciri Dominan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($urutanKat as $kat):
                        if (!isset($rata[$kat])) continue;
                        $r = $rata[$kat];
                        // Bandingkan 3 nilai, cari yang tertinggi
                        $nilai = ['Desain'=>$r['desain'], 'Pemrograman'=>$r['pemrograman'], 'Analisis'=>$r['analisis']];
                        arsort($nilai);  // Urutkan dari besar ke kecil
                        $dominan = array_key_first($nilai);  // Ambil yang tertinggi
                    ?>
                    <tr>
                        <td><strong><?= $kat ?></strong></td>
                        <!-- Highlight nilai yang dominan -->
                        <td<?= $dominan=='Desain' ? ' class="td-highlight"' : '' ?>><?= $r['desain'] ?></td>
                        <td<?= $dominan=='Pemrograman' ? ' class="td-highlight"' : '' ?>><?= $r['pemrograman'] ?></td>
                        <td<?= $dominan=='Analisis' ? ' class="td-highlight"' : '' ?>><?= $r['analisis'] ?></td>
                        <td><span class="badge badge-<?= $kat=='Desain Grafis' ? 'blue' : ($kat=='Pemrograman' ? 'green' : 'red') ?>">⭐ <?= $dominan ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ============================================================
         TABEL DETAIL — Semua mahasiswa + hasil clustering
         ============================================================ -->
    <section class="card">
        <h2 class="card-title">🧾 Detail Hasil per Mahasiswa</h2>

        <!-- Tombol filter -->
        <div class="filter-bar">
            <button class="filter-btn active" onclick="filter('all', this)">Semua (35)</button>
            <button class="filter-btn" onclick="filter('A', this)">Kelas A (10)</button>
            <button class="filter-btn" onclick="filter('B', this)">Kelas B (25)</button>
            <button class="filter-btn" onclick="filter('B-Desain Grafis', this)">🔵 Desain Grafis</button>
            <button class="filter-btn" onclick="filter('B-Pemrograman', this)">🟢 Pemrograman</button>
            <button class="filter-btn" onclick="filter('B-Analisis', this)">🔴 Analisis</button>
        </div>

        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Desain</th>
                        <th>Pemrograman</th>
                        <th>Analisis</th>
                        <th>Kategori Hasil</th>
                        <th>Ciri Dominan</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                // Ambil semua mahasiswa + hasil clustering
                $q = $conn->query("
                    SELECT m.nim, m.nama, m.kelas,
                           m.nilai_desain, m.nilai_pemrograman, m.nilai_analisis,
                           h.kategori_prediksi
                    FROM mahasiswa m
                    LEFT JOIN hasil_clustering h ON m.nim = h.nim
                    ORDER BY m.kelas, h.kategori_prediksi, m.nim
                ");
                while ($r = $q->fetch_assoc()):
                    // Tentukan warna badge sesuai kategori
                    $kat = $r['kategori_prediksi'] ?? '-';
                    $badge = $kat=='Desain Grafis' ? 'badge-blue'
                           : ($kat=='Pemrograman' ? 'badge-green'
                           : ($kat=='Analisis' ? 'badge-red' : ''));

                    // Cari ciri dominan (nilai tertinggi)
                    $nilai = [
                        'Desain'      => $r['nilai_desain'],
                        'Pemrograman' => $r['nilai_pemrograman'],
                        'Analisis'    => $r['nilai_analisis']
                    ];
                    arsort($nilai);
                    $ciri = array_key_first($nilai);
                ?>
                    <!-- data-kelas & data-kategori dipakai filter JS -->
                    <tr data-kelas="<?= $r['kelas'] ?>" data-kategori="<?= $r['kelas'].'-'.$kat ?>">
                        <td><?= $r['nim'] ?></td>
                        <td><?= htmlspecialchars($r['nama']) ?></td>
                        <td><span class="badge badge-<?= $r['kelas'] ?>"><?= $r['kelas'] ?></span></td>
                        <td<?= $ciri=='Desain' ? ' class="td-highlight"' : '' ?>><?= $r['nilai_desain'] ?></td>
                        <td<?= $ciri=='Pemrograman' ? ' class="td-highlight"' : '' ?>><?= $r['nilai_pemrograman'] ?></td>
                        <td<?= $ciri=='Analisis' ? ' class="td-highlight"' : '' ?>><?= $r['nilai_analisis'] ?></td>
                        <td><span class="badge <?= $badge ?>"><?= $kat ?></span></td>
                        <td><small class="ciri-label"><?= $ciri ?></small></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php endif; ?>
</div>

<footer class="footer"><p>© 2025 Sistem Clustering Mahasiswa</p></footer>

<script>
// ============================================================
// FUNGSI FILTER TABEL
// Menyembunyikan baris yang tidak cocok dengan filter
// Parameter: kelas = "all" / "A" / "B" / "B-Desain Grafis" dst
// ============================================================
function filter(kelas, btn) {
    // Hapus class "active" dari semua tombol, tambahkan ke tombol yang diklik
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    // Loop semua baris tabel
    document.querySelectorAll('tbody tr').forEach(tr => {
        let match = false;

        if (kelas === 'all') {
            // Tampilkan semua
            match = true;
        } else if (kelas === 'A' || kelas === 'B') {
            // Filter berdasarkan kelas
            match = (tr.dataset.kelas === kelas);
        } else {
            // Filter kombinasi "B-Desain Grafis"
            match = (tr.dataset.kategori === kelas);
        }

        // Tampilkan atau sembunyikan baris
        tr.style.display = match ? '' : 'none';
    });
}
</script>
</body>
</html>