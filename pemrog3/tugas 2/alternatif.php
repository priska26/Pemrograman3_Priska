<?php 
include 'koneksi.php';

// Tambah
if (isset($_POST['tambah'])) {
    $kode = $_POST['kode'];
    $nama = $_POST['nama'];
    mysqli_query($conn, "INSERT INTO alternatif (kode, nama) VALUES ('$kode', '$nama')");
    header("Location: alternatif.php");
}

// Hapus
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM alternatif WHERE id=$id");
    header("Location: alternatif.php");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Data Alternatif</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="header">
        <h1>🎓 Sistem Pemilihan Tempat Magang - Metode TOPSIS</h1>
    </div>
    <div class="nav">
        <a href="index.php">Dashboard</a>
        <a href="alternatif.php" class="active">Data Alternatif</a>
        <a href="kriteria.php">Data Kriteria</a>
        <a href="penilaian.php">Penilaian</a>
        <a href="hitung.php">Proses TOPSIS</a>
        <a href="pohon.php">Pohon Keputusan</a>
    </div>

    <div class="container">
        <div class="card">
            <h2>Tambah Alternatif (Tempat Magang)</h2>
            <form method="post">
                <div class="form-row">
                    <div>
                        <label>Kode</label>
                        <input type="text" name="kode" placeholder="A1" required>
                    </div>
                    <div>
                        <label>Nama Tempat Magang</label>
                        <input type="text" name="nama" placeholder="Dinas Pertanian" required>
                    </div>
                </div>
                <button type="submit" name="tambah" class="btn btn-primary">Tambah</button>
            </form>
        </div>

        <div class="card">
            <h2>Daftar Alternatif</h2>
            <table>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Tempat Magang</th>
                    <th>Aksi</th>
                </tr>
                <?php
                $no = 1;
                $q = mysqli_query($conn, "SELECT * FROM alternatif ORDER BY id");
                while ($d = mysqli_fetch_assoc($q)) {
                    echo "<tr>
                        <td>{$no}</td>
                        <td>{$d['kode']}</td>
                        <td>{$d['nama']}</td>
                        <td><a href='alternatif.php?hapus={$d['id']}' class='btn btn-danger' onclick=\"return confirm('Hapus data?')\">Hapus</a></td>
                    </tr>";
                    $no++;
                }
                ?>
            </table>
        </div>
    </div>
</body>
</html>