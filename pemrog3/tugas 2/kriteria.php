<?php 
include 'koneksi.php';

if (isset($_POST['tambah'])) {
    $kode  = $_POST['kode'];
    $nama  = $_POST['nama'];
    $tipe  = $_POST['tipe'];
    $bobot = $_POST['bobot'];
    mysqli_query($conn, "INSERT INTO kriteria (kode, nama, tipe, bobot) VALUES ('$kode', '$nama', '$tipe', '$bobot')");
    header("Location: kriteria.php");
}

if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM kriteria WHERE id=$id");
    header("Location: kriteria.php");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Data Kriteria</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="header">
        <h1>🎓 Sistem Pemilihan Tempat Magang - Metode TOPSIS</h1>
    </div>
    <div class="nav">
        <a href="index.php">Dashboard</a>
        <a href="alternatif.php">Data Alternatif</a>
        <a href="kriteria.php" class="active">Data Kriteria</a>
        <a href="penilaian.php">Penilaian</a>
        <a href="hitung.php">Proses TOPSIS</a>
        <a href="pohon.php">Pohon Keputusan</a>
    </div>

    <div class="container">
        <div class="card">
            <h2>Tambah Kriteria</h2>
            <form method="post">
                <div class="form-row">
                    <div>
                        <label>Kode</label>
                        <input type="text" name="kode" placeholder="C1" required>
                    </div>
                    <div>
                        <label>Nama Kriteria</label>
                        <input type="text" name="nama" placeholder="Jarak" required>
                    </div>
                    <div>
                        <label>Tipe</label>
                        <select name="tipe" required>
                            <option value="benefit">Benefit</option>
                            <option value="cost">Cost</option>
                        </select>
                    </div>
                    <div>
                        <label>Bobot (0-1)</label>
                        <input type="number" step="0.01" name="bobot" placeholder="0.25" required>
                    </div>
                </div>
                <button type="submit" name="tambah" class="btn btn-primary">Tambah</button>
            </form>
        </div>

        <div class="card">
            <h2>Daftar Kriteria</h2>
            <table>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Tipe</th>
                    <th>Bobot</th>
                    <th>Aksi</th>
                </tr>
                <?php
                $no = 1;
                $total = 0;
                $q = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id");
                while ($d = mysqli_fetch_assoc($q)) {
                    $total += $d['bobot'];
                    echo "<tr>
                        <td>{$no}</td>
                        <td>{$d['kode']}</td>
                        <td>{$d['nama']}</td>
                        <td>{$d['tipe']}</td>
                        <td>{$d['bobot']}</td>
                        <td><a href='kriteria.php?hapus={$d['id']}' class='btn btn-danger' onclick=\"return confirm('Hapus data?')\">Hapus</a></td>
                    </tr>";
                    $no++;
                }
                echo "<tr><th colspan='4'>Total Bobot</th><th colspan='2'>" . number_format($total, 2) . "</th></tr>";
                ?>
            </table>
        </div>
    </div>
</body>
</html>