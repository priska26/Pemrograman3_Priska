<?php 
include 'koneksi.php';

// Simpan penilaian
if (isset($_POST['simpan'])) {
    $_SESSION['alternatif_dipilih'] = $_POST['pilih_alt'] ?? [];

    foreach ($_POST['nilai'] as $id_alt => $kriteria_arr) {
        if (!in_array($id_alt, $_SESSION['alternatif_dipilih'])) {
            continue;
        }
        foreach ($kriteria_arr as $id_krit => $nilai) {
            $cek = mysqli_query($conn, "SELECT id FROM penilaian WHERE id_alternatif=$id_alt AND id_kriteria=$id_krit");
            if (mysqli_num_rows($cek) > 0) {
                mysqli_query($conn, "UPDATE penilaian SET nilai=$nilai WHERE id_alternatif=$id_alt AND id_kriteria=$id_krit");
            } else {
                mysqli_query($conn, "INSERT INTO penilaian (id_alternatif, id_kriteria, nilai) VALUES ($id_alt, $id_krit, $nilai)");
            }
        }
    }
    header("Location: penilaian.php?sukses=1");
    exit;
}

// Ambil data
$q = mysqli_query($conn, "SELECT * FROM alternatif ORDER BY id");
$alt_list = [];
while ($a = mysqli_fetch_assoc($q)) $alt_list[] = $a;

$q = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id");
$krit_list = [];
while ($k = mysqli_fetch_assoc($q)) $krit_list[] = $k;

// Ambil pilihan dari session
$dipilih = $_SESSION['alternatif_dipilih'] ?? [];
if (empty($dipilih)) {
    $dipilih = array_column($alt_list, 'id'); // default: semua
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Penilaian Alternatif</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .checkbox-cell { text-align: center; background: #f7f9fc; }
        .checkbox-cell input[type="checkbox"] { width: 20px; height: 20px; cursor: pointer; margin: 0; }
        .row-terpilih { background: #f0f8ff; }
        .info-box {
            background: #e3f2fd; border-left: 4px solid #357abd;
            padding: 12px 16px; border-radius: 6px;
            margin-bottom: 15px; font-size: 14px;
        }
        .toolbar { display: flex; gap: 10px; margin-bottom: 15px; flex-wrap: wrap; }
        .toolbar button {
            padding: 6px 14px; border-radius: 6px; border: 1px solid #ccc;
            background: #fff; cursor: pointer; font-size: 13px;
        }
        .toolbar button:hover { background: #357abd; color: #fff; border-color: #357abd; }
        .alert-sukses {
            background: #d4edda; color: #155724; border-left: 4px solid #28a745;
            padding: 12px 16px; border-radius: 6px;
            margin-bottom: 15px; font-size: 14px;
        }
        input[type="number"]:disabled { background: #f0f0f0; cursor: not-allowed; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🎓 Sistem Pemilihan Tempat Magang - Metode TOPSIS</h1>
    </div>
    <div class="nav">
        <a href="index.php">Dashboard</a>
        <a href="alternatif.php">Data Alternatif</a>
        <a href="kriteria.php">Data Kriteria</a>
        <a href="penilaian.php" class="active">Penilaian</a>
        <a href="hitung.php">Proses TOPSIS</a>
        <a href="pohon.php">Pohon Keputusan</a>
    </div>

    <div class="container">
        <?php if (isset($_GET['sukses'])): ?>
            <div class="alert-sukses">
                ✅ Penilaian berhasil disimpan.
                <b><?= count($dipilih) ?> alternatif</b> dipilih untuk perhitungan TOPSIS.
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>📝 Penilaian Alternatif (Skala 1-5)</h2>

            <div class="info-box">
                ℹ️ <b>Centang minimal 2 alternatif</b> yang ingin dibandingkan.
                Alternatif yang tidak dicentang tidak akan ikut dihitung.
            </div>

            <div class="toolbar">
                <button type="button" onclick="pilihSemua(true)">✅ Pilih Semua</button>
                <button type="button" onclick="pilihSemua(false)">⬜ Kosongkan</button>
                <button type="button" onclick="pilihMinimal3()">🔢 Pilih 3 Pertama</button>
                <span id="hitung-terpilih" style="margin-left:auto; padding:6px 12px; background:#357abd; color:#fff; border-radius:6px; font-size:13px;">
                    Terpilih: 0
                </span>
            </div>

            <form method="post" id="formPenilaian">
                <table>
                    <tr>
                        <th style="width:50px; text-align:center;">Pilih</th>
                        <th>Alternatif</th>
                        <?php foreach ($krit_list as $k): ?>
                            <th><?= $k['kode'] ?><br><small><?= $k['nama'] ?></small></th>
                        <?php endforeach; ?>
                    </tr>
                    <?php foreach ($alt_list as $a): 
                        $checked = in_array($a['id'], $dipilih) ? 'checked' : '';
                    ?>
                    <tr>
                        <td class="checkbox-cell">
                            <input type="checkbox" 
                                   name="pilih_alt[]" 
                                   value="<?= $a['id'] ?>"
                                   class="chk-alt"
                                   <?= $checked ?>
                                   onchange="updateTerpilih()">
                        </td>
                        <td><b><?= $a['kode'] ?></b> - <?= $a['nama'] ?></td>
                        <?php foreach ($krit_list as $k): ?>
<td>
    <input type="number" min="1" max="5" 
           name="nilai[<?= $a['id'] ?>][<?= $k['id'] ?>]" 
           value="" 
           placeholder="0"
           required
           style="width:70px; padding:5px;">
</td>
<?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <br>
                <button type="submit" name="simpan" class="btn btn-success">💾 Simpan Penilaian</button>
                <a href="hitung.php" class="btn btn-primary">➡️ Lanjut ke Proses TOPSIS</a>
            </form>
        </div>
    </div>

    <script>
        function updateTerpilih() {
            const checks = document.querySelectorAll('.chk-alt');
            let count = 0;
            checks.forEach(chk => {
                const row = chk.closest('tr');
                const inputs = row.querySelectorAll('input[type="number"]');
                if (chk.checked) {
                    count++;
                    row.classList.add('row-terpilih');
                    inputs.forEach(i => i.disabled = false);
                } else {
                    row.classList.remove('row-terpilih');
                    inputs.forEach(i => i.disabled = true);
                }
            });
            const badge = document.getElementById('hitung-terpilih');
            badge.textContent = 'Terpilih: ' + count;
            badge.style.background = count < 2 ? '#dc3545' : '#357abd';
        }
        function pilihSemua(status) {
            document.querySelectorAll('.chk-alt').forEach(chk => chk.checked = status);
            updateTerpilih();
        }
        function pilihMinimal3() {
            document.querySelectorAll('.chk-alt').forEach((chk, i) => {
                chk.checked = (i < 3);
            });
            updateTerpilih();
        }
        document.getElementById('formPenilaian').addEventListener('submit', function(e) {
            const dipilih = document.querySelectorAll('.chk-alt:checked').length;
            if (dipilih < 2) {
                e.preventDefault();
                alert('⚠️ Pilih minimal 2 alternatif untuk dibandingkan!');
                return false;
            }
        });
        updateTerpilih();
    </script>
</body>
</html>