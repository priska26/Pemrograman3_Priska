<?php
// ============================================================
// PROSES CLUSTERING — Seeded K-Means
// File ini dijalankan saat user klik tombol "Mulai Clustering"
// Alur: ambil data → normalisasi → seed dari Kelas A → K-Means → simpan
// ============================================================

require 'koneksi.php';

// Daftar fitur yang dipakai untuk clustering
$FITUR = ['nilai_desain', 'nilai_pemrograman', 'nilai_analisis'];

// Daftar kategori output
$KATEGORI = ['Desain Grafis', 'Pemrograman', 'Analisis'];

// ============================================================
// LANGKAH 1: AMBIL SEMUA DATA MAHASISWA
// ============================================================
$data = [];
$res = $conn->query("SELECT * FROM mahasiswa");
while ($row = $res->fetch_assoc()) $data[] = $row;
// Sekarang $data berisi array 35 mahasiswa

// ============================================================
// LANGKAH 2: NORMALISASI MIN-MAX
// Tujuan: ubah nilai (misal 50-93) jadi rentang 0-1
// Rumus: (nilai - min) / (max - min)
// ============================================================
$min = []; $max = [];
foreach ($FITUR as $f) {
    $vals = array_column($data, $f);
    $min[$f] = min($vals);   // Nilai minimum kolom tsb
    $max[$f] = max($vals);   // Nilai maksimum kolom tsb
}

$scaled = []; // Array untuk data yang sudah dinormalisasi
foreach ($data as $d) {
    foreach ($FITUR as $f) {
        $range = $max[$f] - $min[$f];
        // Hindari pembagian dengan nol
        $d[$f . '_s'] = $range > 0 ? ($d[$f] - $min[$f]) / $range : 0;
    }
    $scaled[] = $d;
}

// ============================================================
// LANGKAH 3: HITUNG SEED CENTROID DARI KELAS A
// Rata-rata nilai Kelas A per kategori jadi titik awal (seed)
// ============================================================
$seed = [];
foreach ($KATEGORI as $kat) {
    $sum = ['nilai_desain_s'=>0, 'nilai_pemrograman_s'=>0, 'nilai_analisis_s'=>0];
    $n = 0;
    foreach ($scaled as $d) {
        // Kalau mahasiswa Kelas A DAN kategorinya = $kat
        if ($d['kelas'] == 'A' && $d['kategori_awal'] == $kat) {
            foreach ($sum as $k => $v) $sum[$k] += $d[$k]; // Jumlahkan
            $n++;                                          // Hitung jumlah
        }
    }
    // Rata-rata = total / jumlah
    foreach ($sum as $k => $v) $sum[$k] = $n > 0 ? $v / $n : 0;
    $seed[$kat] = $sum;
}

// ============================================================
// LANGKAH 4: SEEDED K-MEANS
// Iterasi: assign ke centroid terdekat → update centroid → ulangi
// ============================================================
$centroids = $seed;   // Titik pusat (mulai dari seed)
$labels = [];         // Label kategori tiap mahasiswa

// --- Assign awal: setiap mahasiswa masuk ke centroid TERDEKAT ---
foreach ($scaled as $i => $d) {
    $best = null; $bestDist = PHP_FLOAT_MAX;
    foreach ($KATEGORI as $kat) {
        // Hitung jarak Euclidean 3D (desain, pemrograman, analisis)
        $dist = sqrt(
            pow($d['nilai_desain_s']      - $centroids[$kat]['nilai_desain_s'], 2) +
            pow($d['nilai_pemrograman_s'] - $centroids[$kat]['nilai_pemrograman_s'], 2) +
            pow($d['nilai_analisis_s']    - $centroids[$kat]['nilai_analisis_s'], 2)
        );
        // Simpan kalau jaraknya lebih dekat dari sebelumnya
        if ($dist < $bestDist) { $bestDist = $dist; $best = $kat; }
    }
    $labels[$i] = $best;
}

// --- Iterasi sampai stabil (maks 50x) ---
for ($iter = 0; $iter < 50; $iter++) {

    // Update centroid: rata-rata dari anggota cluster
    $newCentroids = [];
    foreach ($KATEGORI as $kat) {
        $sum = ['nilai_desain_s'=>0, 'nilai_pemrograman_s'=>0, 'nilai_analisis_s'=>0];
        $n = 0;
        foreach ($scaled as $i => $d) {
            if ($labels[$i] == $kat) {
                foreach ($sum as $k => $v) $sum[$k] += $d[$k];
                $n++;
            }
        }
        foreach ($sum as $k => $v) $sum[$k] = $n > 0 ? $v / $n : $centroids[$kat][$k];
        $newCentroids[$kat] = $sum;
    }

    // Reassign: cek apakah ada yang pindah cluster
    $changed = false;
    foreach ($scaled as $i => $d) {
        $best = null; $bestDist = PHP_FLOAT_MAX;
        foreach ($KATEGORI as $kat) {
            $dist = sqrt(
                pow($d['nilai_desain_s']      - $newCentroids[$kat]['nilai_desain_s'], 2) +
                pow($d['nilai_pemrograman_s'] - $newCentroids[$kat]['nilai_pemrograman_s'], 2) +
                pow($d['nilai_analisis_s']    - $newCentroids[$kat]['nilai_analisis_s'], 2)
            );
            if ($dist < $bestDist) { $bestDist = $dist; $best = $kat; }
        }
        // Kalau pindah cluster → tandai berubah
        if ($labels[$i] != $best) { $labels[$i] = $best; $changed = true; }
    }

    $centroids = $newCentroids;
    // Kalau tidak ada perubahan → sudah stabil, stop iterasi
    if (!$changed) break;
}

// ============================================================
// LANGKAH 5: SIMPAN HASIL KE DATABASE
// ============================================================
// Bersihkan hasil lama (biar tidak duplikat)
$conn->query("DELETE FROM hasil_clustering");
$conn->query("DELETE FROM centroid");

// Mapping nama kategori → ID (untuk kolom cluster)
$kategoriId = ['Desain Grafis' => 0, 'Pemrograman' => 1, 'Analisis' => 2];

foreach ($scaled as $i => $d) {
    $kat = $labels[$i];  // Kategori hasil clustering
    $nim = $d['nim'];

    // Hitung jarak ke tiap centroid (untuk simpan di database)
    $jd = sqrt(pow($d['nilai_desain_s']      - $centroids['Desain Grafis']['nilai_desain_s'], 2) +
               pow($d['nilai_pemrograman_s'] - $centroids['Desain Grafis']['nilai_pemrograman_s'], 2) +
               pow($d['nilai_analisis_s']    - $centroids['Desain Grafis']['nilai_analisis_s'], 2));
    $jp = sqrt(pow($d['nilai_desain_s']      - $centroids['Pemrograman']['nilai_desain_s'], 2) +
               pow($d['nilai_pemrograman_s'] - $centroids['Pemrograman']['nilai_pemrograman_s'], 2) +
               pow($d['nilai_analisis_s']    - $centroids['Pemrograman']['nilai_analisis_s'], 2));
    $ja = sqrt(pow($d['nilai_desain_s']      - $centroids['Analisis']['nilai_desain_s'], 2) +
               pow($d['nilai_pemrograman_s'] - $centroids['Analisis']['nilai_pemrograman_s'], 2) +
               pow($d['nilai_analisis_s']    - $centroids['Analisis']['nilai_analisis_s'], 2));

    // Insert ke tabel hasil_clustering
    // Format "sisddd" = string, integer, string, double, double, double
    //                 (nim,   cid,     kat,    jd,     jp,     ja)
    $stmt = $conn->prepare("INSERT INTO hasil_clustering 
        (nim, cluster, kategori_prediksi, jarak_desain, jarak_pemrograman, jarak_analisis) 
        VALUES (?, ?, ?, ?, ?, ?)");
    $cid = $kategoriId[$kat];
    $stmt->bind_param("sisddd", $nim, $cid, $kat, $jd, $jp, $ja);
    $stmt->execute();

    // Update kategori_awal di tabel mahasiswa untuk Kelas B
    // (biar Kelas B punya label permanen)
    if ($d['kelas'] == 'B') {
        $conn->query("UPDATE mahasiswa SET kategori_awal='$kat' WHERE nim='$nim'");
    }
}

// Simpan centroid akhir ke tabel centroid
foreach ($KATEGORI as $kat) {
    $c = $centroids[$kat];
    $stmt = $conn->prepare("INSERT INTO centroid VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sddd", $kat, $c['nilai_desain_s'], $c['nilai_pemrograman_s'], $c['nilai_analisis_s']);
    $stmt->execute();
}

$conn->close();

// Setelah selesai, redirect ke halaman hasil
header("Location: hasil.php?status=sukses");
exit;
?>