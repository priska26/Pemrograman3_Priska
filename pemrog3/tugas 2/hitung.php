<?php 
include 'koneksi.php';

// ========================================
// Ambil alternatif yang dipilih (dari session)
// ========================================
$dipilih = $_SESSION['alternatif_dipilih'] ?? [];

if (empty($dipilih)) {
    echo "<script>alert('⚠️ Belum ada alternatif yang dipilih! Silakan pilih di menu Penilaian.'); window.location='penilaian.php';</script>";
    exit;
}

if (count($dipilih) < 2) {
    echo "<script>alert('⚠️ Minimal pilih 2 alternatif!'); window.location='penilaian.php';</script>";
    exit;
}

$filter = implode(',', array_map('intval', $dipilih));

// ========================================
// Ambil data dari database
// ========================================
$alternatif = [];
$q = mysqli_query($conn, "SELECT * FROM alternatif WHERE id IN ($filter) ORDER BY id");
while ($a = mysqli_fetch_assoc($q)) $alternatif[] = $a;

$kriteria = [];
$q = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id");
while ($k = mysqli_fetch_assoc($q)) $kriteria[] = $k;

$m = count($alternatif);
$n = count($kriteria);

// ========================================
// 1. Matriks Keputusan (X)
// ========================================
$X = [];
foreach ($alternatif as $i => $a) {
    foreach ($kriteria as $j => $k) {
        $q = mysqli_query($conn, "SELECT nilai FROM penilaian WHERE id_alternatif={$a['id']} AND id_kriteria={$k['id']}");
        $d = mysqli_fetch_assoc($q);
        $X[$i][$j] = $d ? (int)$d['nilai'] : 0;
    }
}

// ========================================
// 2. Normalisasi (R)
// ========================================
$pembagi = [];
for ($j = 0; $j < $n; $j++) {
    $sum = 0;
    for ($i = 0; $i < $m; $i++) $sum += pow($X[$i][$j], 2);
    $pembagi[$j] = sqrt($sum);
}

$R = [];
for ($i = 0; $i < $m; $i++) {
    for ($j = 0; $j < $n; $j++) {
        $R[$i][$j] = $pembagi[$j] > 0 ? $X[$i][$j] / $pembagi[$j] : 0;
    }
}

// ========================================
// 3. Matriks Terbobot (Y)
// ========================================
$Y = [];
for ($i = 0; $i < $m; $i++) {
    for ($j = 0; $j < $n; $j++) {
        $Y[$i][$j] = $R[$i][$j] * $kriteria[$j]['bobot'];
    }
}

// ========================================
// 4. Solusi Ideal (A+ dan A-)
// ========================================
$Aplus = [];
$Amin  = [];
for ($j = 0; $j < $n; $j++) {
    $col = array_column($Y, $j);
    if ($kriteria[$j]['tipe'] == 'benefit') {
        $Aplus[$j] = max($col);
        $Amin[$j]  = min($col);
    } else {
        $Aplus[$j] = min($col);
        $Amin[$j]  = max($col);
    }
}

// ========================================
// 5. Jarak D+ dan D-
// ========================================
$Dplus = [];
$Dmin  = [];
for ($i = 0; $i < $m; $i++) {
    $sumP = 0; $sumN = 0;
    for ($j = 0; $j < $n; $j++) {
        $sumP += pow($Y[$i][$j] - $Aplus[$j], 2);
        $sumN += pow($Y[$i][$j] - $Amin[$j], 2);
    }
    $Dplus[$i] = sqrt($sumP);
    $Dmin[$i]  = sqrt($sumN);
}

// ========================================
// 6. Nilai Preferensi (V)
// ========================================
$V = [];
for ($i = 0; $i < $m; $i++) {
    $total = $Dplus[$i] + $Dmin[$i];
    $V[$i] = $total > 0 ? $Dmin[$i] / $total : 0;
}

// Ranking
$ranking = $V;
arsort($ranking);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Hasil TOPSIS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="header">
        <h1>🎓 Sistem Pemilihan Tempat Magang - Metode TOPSIS</h1>
    </div>
    <div class="nav">
        <a href="index.php">Dashboard</a>
        <a href="alternatif.php">Data Alternatif</a>
        <a href="kriteria.php">Data Kriteria</a>
        <a href="penilaian.php">Penilaian</a>
        <a href="hitung.php" class="active">Proses TOPSIS</a>
        <a href="pohon.php">Pohon Keputusan</a>
    </div>

    <div class="container">

        <!-- Info Perhitungan -->
        <div class="card" style="background:#e3f2fd;">
            <h2>ℹ️ Informasi Perhitungan</h2>
            <p>Menghitung <b><?= count($alternatif) ?> alternatif</b> yang dipilih:</p>
            <ul style="margin-left:20px; margin-top:8px;">
                <?php foreach ($alternatif as $a): ?>
                    <li><b><?= $a['kode'] ?></b> - <?= $a['nama'] ?></li>
                <?php endforeach; ?>
            </ul>
            <p style="margin-top:10px; font-size:13px; color:#666;">
                Ingin mengubah pilihan? <a href="penilaian.php" style="color:#357abd;">Kembali ke Penilaian</a>
            </p>
        </div>

        <!-- 1. Matriks Keputusan -->
        <div class="card">
            <h2>1. Matriks Keputusan</h2>
            <table>
                <tr>
                    <th>Alternatif</th>
                    <?php foreach ($kriteria as $k) echo "<th>{$k['kode']}</th>"; ?>
                </tr>
                <?php foreach ($alternatif as $i => $a): ?>
                <tr>
                    <td><b><?= $a['kode'] ?></b> - <?= $a['nama'] ?></td>
                    <?php for ($j = 0; $j < $n; $j++) echo "<td>" . number_format($X[$i][$j], 2) . "</td>"; ?>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- 2. Normalisasi -->
        <div class="card">
            <h2>2. Matriks Normalisasi</h2>
            <table>
                <tr>
                    <th>Alternatif</th>
                    <?php foreach ($kriteria as $k) echo "<th>{$k['kode']}</th>"; ?>
                </tr>
                <?php foreach ($alternatif as $i => $a): ?>
                <tr>
                    <td><b><?= $a['kode'] ?></b></td>
                    <?php for ($j = 0; $j < $n; $j++) echo "<td>" . number_format($R[$i][$j], 4) . "</td>"; ?>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- 3. Matriks Terbobot -->
        <div class="card">
            <h2>3. Matriks Terbobot</h2>
            <table>
                <tr>
                    <th>Alternatif</th>
                    <?php foreach ($kriteria as $k) echo "<th>{$k['kode']} ({$k['bobot']})</th>"; ?>
                </tr>
                <?php foreach ($alternatif as $i => $a): ?>
                <tr>
                    <td><b><?= $a['kode'] ?></b></td>
                    <?php for ($j = 0; $j < $n; $j++) echo "<td>" . number_format($Y[$i][$j], 4) . "</td>"; ?>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- 4. Solusi Ideal -->
        <div class="card">
            <h2>4. Solusi Ideal Positif (A+) dan Negatif (A-)</h2>
            <table>
                <tr>
                    <th>Kriteria</th>
                    <?php foreach ($kriteria as $k) echo "<th>{$k['kode']}</th>"; ?>
                </tr>
                <tr>
                    <td><b>A+</b></td>
                    <?php for ($j = 0; $j < $n; $j++) echo "<td>" . number_format($Aplus[$j], 4) . "</td>"; ?>
                </tr>
                <tr>
                    <td><b>A-</b></td>
                    <?php for ($j = 0; $j < $n; $j++) echo "<td>" . number_format($Amin[$j], 4) . "</td>"; ?>
                </tr>
            </table>
        </div>

        <!-- 5. Jarak D+ dan D- -->
        <div class="card">
            <h2>5. Jarak D+ dan D-</h2>
            <table>
                <tr><th>Alternatif</th><th>D+</th><th>D-</th></tr>
                <?php foreach ($alternatif as $i => $a): ?>
                <tr>
                    <td><b><?= $a['kode'] ?></b> - <?= $a['nama'] ?></td>
                    <td><?= number_format($Dplus[$i], 4) ?></td>
                    <td><?= number_format($Dmin[$i], 4) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- 6. Nilai Preferensi & Ranking -->
        <div class="card">
            <h2>6. Nilai Preferensi (V) dan Perankingan</h2>
            <table>
                <tr><th>Ranking</th><th>Alternatif</th><th>Nilai V</th><th>Status</th></tr>
                <?php 
                $rank = 1;
                foreach ($ranking as $i => $val): 
                    $cls = ($rank == 1) ? "class='rank-1'" : "";
                ?>
                <tr <?= $cls ?>>
                    <td><?= $rank ?></td>
                    <td><b><?= $alternatif[$i]['kode'] ?></b> - <?= $alternatif[$i]['nama'] ?></td>
                    <td><?= number_format($val, 4) ?></td>
                    <td><?= ($rank == 1) ? "🥇 Rekomendasi Terbaik" : "" ?></td>
                </tr>
                <?php 
                $rank++;
                endforeach; 
                ?>
            </table>
        </div>

        <!-- Kesimpulan -->
        <div class="card" style="background:#e8f5e9;">
            <h2>✅ Kesimpulan</h2>
            <?php $best = array_key_first($ranking); ?>
            <p style="font-size:16px;">
                Tempat magang terbaik berdasarkan metode TOPSIS adalah:
                <br><br>
                <b style="font-size:20px; color:#2e7d32;">
                    <?= $alternatif[$best]['kode'] ?> - <?= $alternatif[$best]['nama'] ?>
                </b>
                <br>
                dengan nilai preferensi <b><?= number_format($ranking[$best], 4) ?></b>
            </p>
        </div>

    </div>
</body>
</html>