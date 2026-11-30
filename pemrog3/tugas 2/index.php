<?php include 'koneksi.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <title>Sistem Pemilihan Tempat Magang</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="header">
        <h1>🎓 Sistem Pemilihan Tempat Magang </h1>
    </div>
    <div class="nav">
        <a href="index.php" class="active">Dashboard</a>
        <a href="alternatif.php">Data Alternatif</a>
        <a href="kriteria.php">Data Kriteria</a>
        <a href="penilaian.php">Penilaian</a>
        <a href="hitung.php">Proses TOPSIS</a>
        <a href="pohon.php">Pohon Keputusan</a>
    </div>

    <div class="container">
        <div class="card">
            <h2>Selamat Datang</h2>
            <p>Sistem ini digunakan untuk menentukan tempat magang terbaik menggunakan metode TOPSIS (Technique for Order Preference by Similarity to Ideal Solution).</p>
            <br>
            <p>Silakan isi data alternatif, kriteria, dan penilaian, lalu lakukan proses perhitungan pada menu Proses TOPSIS.</p>
        </div>

        <div class="card">
            <h2>Ringkasan Data</h2>
            <table>
                <tr><th>Jumlah Alternatif</th><td>
                    <?php 
                    $q = mysqli_query($conn, "SELECT COUNT(*) as jml FROM alternatif");
                    echo mysqli_fetch_assoc($q)['jml'];
                    ?> Tempat Magang
                </td></tr>
                <tr><th>Jumlah Kriteria</th><td>
                    <?php 
                    $q = mysqli_query($conn, "SELECT COUNT(*) as jml FROM kriteria");
                    echo mysqli_fetch_assoc($q)['jml'];
                    ?> Kriteria
                </td></tr>
                <tr><th>Jumlah Penilaian</th><td>
                    <?php 
                    $q = mysqli_query($conn, "SELECT COUNT(*) as jml FROM penilaian");
                    echo mysqli_fetch_assoc($q)['jml'];
                    ?> Data Nilai
                </td></tr>
            </table>
        </div>
    </div>
</body>
</html>