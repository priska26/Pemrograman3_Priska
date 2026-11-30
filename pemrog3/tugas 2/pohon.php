<?php 
require 'koneksi.php';

// ============================================================
// AMBIL DATA DARI DATABASE
// ============================================================
$alternatif = [];
$q = mysqli_query($conn, "SELECT * FROM alternatif ORDER BY id");
while ($a = mysqli_fetch_assoc($q)) $alternatif[] = $a;

$kriteria = [];
$q = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id");
while ($k = mysqli_fetch_assoc($q)) $kriteria[] = $k;

$penilaian = [];
$q = mysqli_query($conn, "SELECT * FROM penilaian");
while ($p = mysqli_fetch_assoc($q)) {
    $penilaian[$p['id_alternatif']][$p['id_kriteria']] = (int)$p['nilai'];
}

$m = count($alternatif);
$n = count($kriteria);
$cukup_data = ($m >= 3 && $n >= 2);

// ============================================================
// FUNGSI-FUNGSI C4.5 MURNI
// ============================================================

function entropy($data, $target) {
    if (count($data) == 0) return 0;
    $counts = [];
    foreach ($data as $row) {
        $v = $row[$target];
        $counts[$v] = ($counts[$v] ?? 0) + 1;
    }
    $n = count($data);
    $ent = 0;
    foreach ($counts as $c) {
        $p = $c / $n;
        if ($p > 0) $ent -= $p * log($p, 2);
    }
    return $ent;
}

function informationGain($data, $attr, $target) {
    $totalEnt = entropy($data, $target);
    $values = array_unique(array_column($data, $attr));
    $weighted = 0;
    foreach ($values as $v) {
        $subset = array_values(array_filter($data, fn($r) => $r[$attr] === $v));
        if (count($subset) > 0) {
            $weighted += (count($subset) / count($data)) * entropy($subset, $target);
        }
    }
    return $totalEnt - $weighted;
}

function splitInfo($data, $attr) {
    $n = count($data);
    $values = array_unique(array_column($data, $attr));
    $info = 0;
    foreach ($values as $v) {
        $subset = array_filter($data, fn($r) => $r[$attr] === $v);
        $p = count($subset) / $n;
        if ($p > 0) $info -= $p * log($p, 2);
    }
    return $info;
}

function gainRatio($data, $attr, $target) {
    $gain = informationGain($data, $attr, $target);
    $si   = splitInfo($data, $attr);
    return $si > 0 ? $gain / $si : 0;
}

function buildTree($data, $attrs, $target, $depth = 0, $maxDepth = 8, $minSamples = 2) {
    $labels = array_unique(array_column($data, $target));
    if (count($labels) == 1) {
        return ['leaf' => reset($labels)];
    }
    if (count($attrs) == 0 || $depth >= $maxDepth || count($data) < $minSamples) {
        $counts = [];
        foreach ($data as $r) $counts[$r[$target]] = ($counts[$r[$target]] ?? 0) + 1;
        arsort($counts);
        return ['leaf' => array_key_first($counts)];
    }
    $bestAttr = null;
    $bestGR = -1;
    foreach ($attrs as $attr) {
        $gr = gainRatio($data, $attr, $target);
        if ($gr > $bestGR) {
            $bestGR = $gr;
            $bestAttr = $attr;
        }
    }
    if ($bestGR <= 0 || $bestAttr === null) {
        $counts = [];
        foreach ($data as $r) $counts[$r[$target]] = ($counts[$r[$target]] ?? 0) + 1;
        arsort($counts);
        return ['leaf' => array_key_first($counts)];
    }
    $node = ['attribute' => $bestAttr, 'children' => []];
    $remaining = array_values(array_filter($attrs, fn($a) => $a !== $bestAttr));
    $values = array_unique(array_column($data, $bestAttr));
    sort($values);
    foreach ($values as $v) {
        $subset = array_values(array_filter($data, fn($r) => $r[$bestAttr] === $v));
        if (count($subset) == 0) {
            $counts = [];
            foreach ($data as $r) $counts[$r[$target]] = ($counts[$r[$target]] ?? 0) + 1;
            arsort($counts);
            $node['children'][$v] = ['leaf' => array_key_first($counts)];
        } else {
            $node['children'][$v] = buildTree($subset, $remaining, $target, $depth + 1, $maxDepth, $minSamples);
        }
    }
    return $node;
}

function extractRules($node, $path = []) {
    if (isset($node['leaf'])) {
        return [[
            'kondisi' => empty($path) ? 'TRUE' : implode(' DAN ', $path),
            'hasil'   => $node['leaf']
        ]];
    }
    $rules = [];
    foreach ($node['children'] as $val => $child) {
        $newPath = array_merge($path, [$node['attribute'] . ' = ' . $val]);
        $rules = array_merge($rules, extractRules($child, $newPath));
    }
    return $rules;
}

// ============================================================
// BUAT STRUKTUR POHON UNTUK LAYOUT SVG
// ============================================================

/**
 * Bangun flat array semua node dengan ID unik (dari hasil rekursif).
 */
function buildFlatTree(&$allNodes, &$counter, $node, $depth, $parentId, $edgeLabel) {
    $id = $counter++;
    $allNodes[$id] = [
        'id'       => $id,
        'type'     => isset($node['leaf']) ? 'leaf' : 'decision',
        'label'    => isset($node['leaf']) ? $node['leaf'] : $node['attribute'],
        'depth'    => $depth,
        'parent'   => $parentId,
        'edge'     => $edgeLabel,
        'children' => []
    ];
    if (!isset($node['leaf'])) {
        foreach ($node['children'] as $val => $child) {
            $cid = buildFlatTree($allNodes, $counter, $child, $depth + 1, $id, $val);
            $allNodes[$id]['children'][] = $cid;
        }
    }
    return $id;
}

/**
 * Hitung lebar subtree secara rekursif (untuk penataan posisi).
 */
function computeSubtreeWidth(&$allNodes, $id) {
    $node = &$allNodes[$id];
    $nodeWidth = $node['type'] === 'leaf' ? 100 : 160;
    if (empty($node['children'])) {
        $node['subtree_width'] = $nodeWidth;
        return $nodeWidth;
    }
    $gap = 40;
    $childrenWidth = 0;
    foreach ($node['children'] as $i => $cid) {
        if ($i > 0) $childrenWidth += $gap;
        $childrenWidth += computeSubtreeWidth($allNodes, $cid);
    }
    $node['subtree_width'] = max($nodeWidth, $childrenWidth);
    return $node['subtree_width'];
}

/**
 * Assign posisi X (tengah) dan Y (kedalaman) untuk tiap node.
 */
function assignPositions(&$allNodes, $id, $startX, $depth) {
    $rowHeight = 130;
    $node = &$allNodes[$id];
    $node['x']  = $startX + $node['subtree_width'] / 2;
    $node['cy'] = $depth * $rowHeight + 60;
    $node['nodeW'] = $node['type'] === 'leaf' ? 90 : 160;
    $node['nodeH'] = $node['type'] === 'leaf' ? 90 : 55;

    if (!empty($node['children'])) {
        $gap = 40;
        $childrenTotal = 0;
        foreach ($node['children'] as $i => $cid) {
            if ($i > 0) $childrenTotal += $gap;
            $childrenTotal += $allNodes[$cid]['subtree_width'];
        }
        $childStart = $startX + ($node['subtree_width'] - $childrenTotal) / 2;
        foreach ($node['children'] as $cid) {
            assignPositions($allNodes, $cid, $childStart, $depth + 1);
            $childStart += $allNodes[$cid]['subtree_width'] + $gap;
        }
    }
}

/**
 * Render seluruh pohon menjadi SVG (persis gaya gambar).
 */
function renderTreeSVG($allNodes, $rootId) {
    // Ukuran total
    $maxY = 0;
    foreach ($allNodes as $n) {
        $maxY = max($maxY, $n['cy'] + $n['nodeH'] / 2);
    }
    $totalW = $allNodes[$rootId]['subtree_width'] + 80;
    $totalH = $maxY + 80;
    $offsetX = 40;

    $svg  = '<svg viewBox="0 0 ' . $totalW . ' ' . $totalH . '" ';
    $svg .= 'xmlns="http://www.w3.org/2000/svg" ';
    $svg .= 'style="min-width:100%; height:auto; display:block; font-family:\'Segoe UI\',sans-serif;">';

    // ============ GAMBAR EDGES (GARIS) ============
    foreach ($allNodes as $node) {
        foreach ($node['children'] as $cid) {
            $child = $allNodes[$cid];
            $x1 = $offsetX + $node['x'];
            $y1 = $node['cy'] + $node['nodeH'] / 2;
            $x2 = $offsetX + $child['x'];
            $y2 = $child['cy'] - $child['nodeH'] / 2;

            // Garis lurus
            $svg .= '<line x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '" ';
            $svg .= 'stroke="#999" stroke-width="1.3"/>';

            // Label edge (nilai atribut) di tengah garis
            if ($child['edge']) {
                $mx = ($x1 + $x2) / 2;
                $my = ($y1 + $y2) / 2;
                $label = htmlspecialchars($child['edge']);
                $w = max(40, strlen($label) * 8 + 12);

                // Kotak putih di belakang label
                $svg .= '<rect x="' . ($mx - $w / 2) . '" y="' . ($my - 10) . '" ';
                $svg .= 'width="' . $w . '" height="20" fill="white" stroke="#ddd" rx="3"/>';

                // Teks label
                $svg .= '<text x="' . $mx . '" y="' . ($my + 4) . '" ';
                $svg .= 'text-anchor="middle" font-size="11" fill="#333" font-weight="600">';
                $svg .= $label . '</text>';
            }
        }
    }

    // ============ GAMBAR NODES ============
    foreach ($allNodes as $node) {
        $cx = $offsetX + $node['x'];
        $cy = $node['cy'];

        if ($node['type'] === 'leaf') {
            // ===== LINGKARAN HIJAU (LEAF) =====
            $r = $node['nodeH'] / 2;
            $color = '#5cb85c';           // Hijau default
            $border = '#abe4ab';

            $label = strtolower($node['label']);
            if (strpos($label, 'dipertimbangkan') !== false) {
                $color = '#f0ad4e'; $border = '#c68a2e';
            } elseif (strpos($label, 'cadangan') !== false) {
                $color = '#d9534f'; $border = '#a73f3c';
            }

            // Circle
            $svg .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" ';
            $svg .= 'fill="' . $color . '" stroke="' . $border . '" stroke-width="1.5"/>';

            // Teks di dalam circle (wrap 2 baris jika panjang)
            $words = explode(' ', $node['label']);
            $line1 = ''; $line2 = '';
            $full = $node['label'];

            if (strlen($full) <= 12) {
                $svg .= '<text x="' . $cx . '" y="' . ($cy + 4) . '" ';
                $svg .= 'text-anchor="middle" font-size="11" font-weight="700" fill="white">';
                $svg .= htmlspecialchars($full) . '</text>';
            } else {
                // Split jadi 2 baris
                if (count($words) >= 2) {
                    $mid = ceil(count($words) / 2);
                    $line1 = implode(' ', array_slice($words, 0, $mid));
                    $line2 = implode(' ', array_slice($words, $mid));
                } else {
                    $line1 = substr($full, 0, ceil(strlen($full) / 2));
                    $line2 = substr($full, ceil(strlen($full) / 2));
                }
                $svg .= '<text x="' . $cx . '" y="' . ($cy - 2) . '" ';
                $svg .= 'text-anchor="middle" font-size="10" font-weight="700" fill="white">';
                $svg .= htmlspecialchars($line1) . '</text>';
                $svg .= '<text x="' . $cx . '" y="' . ($cy + 11) . '" ';
                $svg .= 'text-anchor="middle" font-size="10" font-weight="700" fill="white">';
                $svg .= htmlspecialchars($line2) . '</text>';
            }

        } else {
            // ===== KOTAK MERAH (DECISION) =====
            $w = $node['nodeW'];
            $h = $node['nodeH'];
            $x = $cx - $w / 2;
            $y = $cy - $h / 2;

            // Rect
            $svg .= '<rect x="' . $x . '" y="' . $y . '" width="' . $w . '" height="' . $h . '" ';
            $svg .= 'fill="#d9534f" stroke="#a73f3c" stroke-width="1.5" rx="6"/>';

            // Text
            $svg .= '<text x="' . $cx . '" y="' . ($cy + 5) . '" ';
            $svg .= 'text-anchor="middle" font-size="13" font-weight="700" fill="white">';
            $svg .= htmlspecialchars($node['label']) . '</text>';
        }
    }

    $svg .= '</svg>';
    return $svg;
}

// ============================================================
// PROSES C4.5
// ============================================================
$tree = null;
$rules = [];
$metrik = [];
$discretized = [];
$ringkasan = [];
$svgTree = '';

if ($cukup_data) {
    // ============================================================
    // 1. HITUNG TOPSIS → KELAS TARGET
    // ============================================================
    $X = [];
    foreach ($alternatif as $i => $a) {
        foreach ($kriteria as $j => $k) {
            $X[$i][$j] = $penilaian[$a['id']][$k['id']] ?? 0;
        }
    }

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
    $Y = [];
    for ($i = 0; $i < $m; $i++) {
        for ($j = 0; $j < $n; $j++) {
            $Y[$i][$j] = $R[$i][$j] * $kriteria[$j]['bobot'];
        }
    }
    $Aplus = []; $Amin = [];
    for ($j = 0; $j < $n; $j++) {
        $col = array_column($Y, $j);
        if ($kriteria[$j]['tipe'] == 'benefit') {
            $Aplus[$j] = max($col); $Amin[$j] = min($col);
        } else {
            $Aplus[$j] = min($col); $Amin[$j] = max($col);
        }
    }
    $Dplus = []; $Dmin = [];
    for ($i = 0; $i < $m; $i++) {
        $sp = 0; $sn = 0;
        for ($j = 0; $j < $n; $j++) {
            $sp += pow($Y[$i][$j] - $Aplus[$j], 2);
            $sn += pow($Y[$i][$j] - $Amin[$j], 2);
        }
        $Dplus[$i] = sqrt($sp);
        $Dmin[$i]  = sqrt($sn);
    }
    $V = [];
    for ($i = 0; $i < $m; $i++) {
        $tot = $Dplus[$i] + $Dmin[$i];
        $V[$i] = $tot > 0 ? $Dmin[$i] / $tot : 0;
    }
    $ranking = $V;
    arsort($ranking);
    $totalAlt = count($ranking);
    $sepertiga = ceil($totalAlt / 3);
    $kelasTarget = [];
    $rank = 1;
    foreach ($ranking as $idx => $v) {
        if ($rank <= $sepertiga) {
            $kelasTarget[$idx] = 'Direkomendasikan';
        } elseif ($rank <= 2 * $sepertiga) {
            $kelasTarget[$idx] = 'Dipertimbangkan';
        } else {
            $kelasTarget[$idx] = 'Cadangan';
        }
        $rank++;
    }

    // ============================================================
    // 2. DISCRETIZATION
    // ============================================================
    function disc($nilai) {
        if ($nilai <= 2) return 'Rendah';
        if ($nilai <= 3) return 'Sedang';
        return 'Tinggi';
    }

    $dataset = [];
    foreach ($alternatif as $i => $a) {
        $row = [
            'nama'   => $a['nama'],
            'kode'   => $a['kode'],
            'target' => $kelasTarget[$i] ?? 'Cadangan'
        ];
        foreach ($kriteria as $j => $k) {
            $row[$k['kode']] = disc($X[$i][$j]);
        }
        $dataset[] = $row;
    }
    $discretized = $dataset;

    // ============================================================
    // 3. METRIK C4.5
    // ============================================================
    $atributNames = array_map(fn($k) => $k['kode'], $kriteria);
    foreach ($atributNames as $attr) {
        $gain = informationGain($dataset, $attr, 'target');
        $si   = splitInfo($dataset, $attr);
        $gr   = $si > 0 ? $gain / $si : 0;
        $krit = current(array_filter($kriteria, fn($k) => $k['kode'] === $attr));
        $metrik[] = [
            'atribut'    => $attr,
            'nama'       => $krit['nama'] ?? '-',
            'gain'       => round($gain, 4),
            'split_info' => round($si, 4),
            'gain_ratio' => round($gr, 4)
        ];
    }
    usort($metrik, fn($a, $b) => $b['gain_ratio'] <=> $a['gain_ratio']);

    // ============================================================
    // 4. BUILD TREE + RULES + SVG
    // ============================================================
    $tree = buildTree($dataset, $atributNames, 'target');
    $rules = extractRules($tree);

    // ---- BUAT STRUKTUR UNTUK SVG ----
    $allNodes = [];
    $counter = 0;
    $rootId = buildFlatTree($allNodes, $counter, $tree, 0, null, null);
    computeSubtreeWidth($allNodes, $rootId);
    assignPositions($allNodes, $rootId, 0, 0);
    $svgTree = renderTreeSVG($allNodes, $rootId);

    // ============================================================
    // 5. RINGKASAN
    // ============================================================
    $distTarget = [];
    foreach ($dataset as $r) {
        $distTarget[$r['target']] = ($distTarget[$r['target']] ?? 0) + 1;
    }
    $ringkasan = [
        'total'  => count($dataset),
        'entropy'=> round(entropy($dataset, 'target'), 3),
        'root'   => $metrik[0]['atribut'] ?? '-',
        'dist'   => $distTarget
    ];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Pohon Keputusan C4.5</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* ========== TREE CONTAINER ========== */
        .tree-container {
            padding: 20px;
            background: #fdfdfd;
            border: 1px solid #e5e5e5;
            border-radius: 10px;
            overflow-x: auto;
            overflow-y: auto;
            max-height: 720px;
            text-align: center;
        }
        .tree-container svg {
            min-width: 100%;
            height: auto;
        }

        /* ========== STATS ========== */
        .mini-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        .mini-stat {
            background: #fff;
            border-radius: 8px;
            padding: 16px;
            text-align: center;
            border-top: 4px solid #357abd;
            box-shadow: 0 2px 6px rgba(0,0,0,.05);
        }
        .mini-stat .val { font-size: 26px; font-weight: 800; color: #1e3c72; }
        .mini-stat .lbl { font-size: 12px; color: #666; font-weight: 600; }

        /* ========== ATURAN ========== */
        .rules-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 12px;
            margin-top: 12px;
        }
        .rule-card {
            background: #fff;
            padding: 15px 18px;
            border-radius: 8px;
            border-left: 5px solid #357abd;
            box-shadow: 0 2px 6px rgba(0,0,0,.05);
        }
        .rule-num {
            display: inline-block;
            background: #357abd;
            color: #fff;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .rule-card p { font-size: 13px; margin: 4px 0; }

        /* ========== BADGE ========== */
        .badge-kelas {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
        }
        .badge-direkomendasikan { background: #d4edda; color: #155724; }
        .badge-dipertimbangkan  { background: #fff3cd; color: #856404; }
        .badge-cadangan         { background: #f8d7da; color: #721c24; }

        .root-highlight {
            background: #fff8e1 !important;
            font-weight: 700;
        }

        /* ========== LEGENDA ========== */
        .legend-tree {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            padding: 12px 16px;
            background: #f9fbfd;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 13px;
            align-items: center;
        }
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: #555;
        }
        .legend-box {
            width: 22px; height: 16px;
            background: #d9534f;
            border-radius: 3px;
            border: 1px solid #a73f3c;
        }
        .legend-circle {
            width: 18px; height: 18px;
            border-radius: 50%;
            border: 1px solid #3d8b3d;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        .empty-icon { font-size: 64px; margin-bottom: 15px; }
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
        <a href="penilaian.php">Penilaian</a>
        <a href="hitung.php">Proses TOPSIS</a>
        <a href="pohon.php" class="active">Pohon Keputusan</a>
    </div>

    <div class="container">

        <div class="card">
            <h2>🌳 Pohon Keputusan C4.5</h2>
            <p style="font-size: 14px; color: #666; margin-bottom: 20px;">
                Pohon dibangun dari <b>data penilaian TOPSIS</b>. Nilai 1-5 di-discretize menjadi 
                <b>Rendah</b> (1-2), <b>Sedang</b> (3), <b>Tinggi</b> (4-5). 
                Kelas target diambil dari perangkingan TOPSIS.
            </p>

            <?php if (!$cukup_data): ?>
                <div class="empty-state">
                    <div class="empty-icon">📭</div>
                    <h3 style="color:#555;">Data Belum Cukup</h3>
                    <p style="color:#888; margin-top: 8px;">
                        Butuh minimal <b>3 alternatif</b> dan <b>2 kriteria</b> beserta penilaiannya.
                        <br>
                        Saat ini: <b><?= $m ?> alternatif</b>, <b><?= $n ?> kriteria</b>.
                    </p>
                    <p style="margin-top: 20px;">
                        <a href="alternatif.php" class="btn btn-primary">Tambah Alternatif</a>
                        <a href="kriteria.php" class="btn btn-primary">Tambah Kriteria</a>
                        <a href="penilaian.php" class="btn btn-success">Isi Penilaian</a>
                    </p>
                </div>
            <?php else: ?>

                <!-- ============ STATISTIK ============ -->
                <div class="mini-stats">
                    <div class="mini-stat">
                        <div class="val"><?= $ringkasan['total'] ?></div>
                        <div class="lbl">Total Sampel</div>
                    </div>
                    <div class="mini-stat">
                        <div class="val"><?= $ringkasan['entropy'] ?></div>
                        <div class="lbl">Entropy Total</div>
                    </div>
                    <div class="mini-stat">
                        <div class="val"><?= $ringkasan['root'] ?></div>
                        <div class="lbl">Root Atribut</div>
                    </div>
                    <div class="mini-stat">
                        <div class="val"><?= count($rules) ?></div>
                        <div class="lbl">Jumlah Aturan</div>
                    </div>
                </div>

                <!-- ============ VISUALISASI POHON (GAYA GAMBAR) ============ -->
                <div class="card">
                    <h2>🌳 Visualisasi Pohon Keputusan</h2>

                    <!-- Legenda -->
                    <div class="legend-tree">
                        <div class="legend-item">
                            <div class="legend-box"></div>
                            <span>Node Keputusan (Atribut)</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-circle" style="background:#5cb85c;"></div>
                            <span>Leaf Direkomendasikan</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-circle" style="background:#f0ad4e;"></div>
                            <span>Leaf Dipertimbangkan</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-circle" style="background:#d9534f;"></div>
                            <span>Leaf Cadangan</span>
                        </div>
                    </div>

                    <div class="tree-container">
                        <?= $svgTree ?>
                    </div>
                </div>

                <!-- ============ METRIK C4.5 ============ -->
                <div class="card">
                    <h2>📐 Metrik C4.5 (Information Gain)</h2>
                    <p style="font-size: 13px; color: #666; margin-bottom: 12px;">
                        Rumus: <code>Entropy(S) = -Σ pᵢ · log₂(pᵢ)</code> · 
                        <code>Gain = Entropy - Σ (|Sv|/|S|) · Entropy(Sv)</code> · 
                        <code>GainRatio = Gain / SplitInfo</code>
                    </p>
                    <table>
                        <thead>
                            <tr>
                                <th>Ranking</th>
                                <th>Kode</th>
                                <th>Kriteria</th>
                                <th>Gain</th>
                                <th>Split Info</th>
                                <th>Gain Ratio</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($metrik as $i => $mt): ?>
                                <tr class="<?= $i === 0 ? 'root-highlight' : '' ?>">
                                    <td><?= $i + 1 ?></td>
                                    <td><b><?= $mt['atribut'] ?></b></td>
                                    <td><?= htmlspecialchars($mt['nama']) ?></td>
                                    <td><?= number_format($mt['gain'], 4) ?></td>
                                    <td><?= number_format($mt['split_info'], 4) ?></td>
                                    <td><b><?= number_format($mt['gain_ratio'], 4) ?></b></td>
                                    <td>
                                        <?php if ($i === 0): ?>
                                            <span class="badge-kelas badge-dipertimbangkan">🌳 ROOT</span>
                                        <?php else: ?>-<?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- ============ ATURAN IF-THEN ============ -->
                <div class="card">
                    <h2>📜 Aturan Keputusan (IF-THEN)</h2>
                    <div class="rules-grid">
                        <?php foreach ($rules as $i => $r): ?>
                            <div class="rule-card">
                                <span class="rule-num">Aturan <?= $i + 1 ?></span>
                                <p><b>JIKA</b> <em><?= htmlspecialchars($r['kondisi']) ?></em></p>
                                <p><b>MAKA</b> →
                                    <span class="badge-kelas badge-<?= strtolower($r['hasil']) ?>">
                                        <?= htmlspecialchars($r['hasil']) ?>
                                    </span>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ============ DATASET ============ -->
                <div class="card">
                    <h2>📋 Dataset Setelah Discretization</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Tempat Magang</th>
                                <?php foreach ($kriteria as $k): ?>
                                    <th><?= $k['kode'] ?><br><small><?= $k['nama'] ?></small></th>
                                <?php endforeach; ?>
                                <th>Kelas Target</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($discretized as $row): ?>
                                <tr>
                                    <td><b><?= htmlspecialchars($row['kode']) ?></b></td>
                                    <td><?= htmlspecialchars($row['nama']) ?></td>
                                    <?php foreach ($kriteria as $k): ?>
                                        <td><?= $row[$k['kode']] ?></td>
                                    <?php endforeach; ?>
                                    <td>
                                        <span class="badge-kelas badge-<?= strtolower($row['target']) ?>">
                                            <?= $row['target'] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>
        </div>

    </div>
</body>
</html>