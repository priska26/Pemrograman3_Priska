<?php require 'koneksi.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Peta Geospasial</title>
    <link rel="stylesheet" href="style.css">
    <!-- Leaflet CSS — library peta open source -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <!-- Leaflet JS — dijalankan setelah ini -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="nav-container">
        <a href="index.php" class="nav-brand">◉ Geospatial Clustering</a>
        <ul class="nav-menu">
            <li><a href="index.php" class="nav-link">Beranda</a></li>
            <li><a href="hasil.php" class="nav-link">Hasil</a></li>
            <li><a href="peta.php" class="nav-link active">Peta</a></li>
        </ul>
    </div>
</nav>

<div class="container">
    <h1 class="page-title">🗺️ Peta Sebaran Mahasiswa</h1>

    <section class="card">
        <!-- LEGEND — keterangan warna & ukuran marker -->
        <div class="map-legend">
            <div class="legend-item"><span class="dot dot-blue"></span> Desain Grafis</div>
            <div class="legend-item"><span class="dot dot-green"></span> Pemrograman</div>
            <div class="legend-item"><span class="dot dot-red"></span> Analisis</div>
            <div class="legend-item"><span class="dot dot-gray"></span> Belum</div>
            <div class="legend-sep"></div>
            <div class="legend-item"><span class="circle-lg"></span> Kelas A</div>
            <div class="legend-item"><span class="circle-sm"></span> Kelas B</div>
        </div>
        <!-- Container peta — Leaflet akan mengisi div ini -->
        <div id="map" class="map"></div>
    </section>
</div>

<script>
// ============================================================
// BAGIAN 1: RUMUS VINCENTY (INVERSE PROBLEM)
// Menghitung jarak 2 titik di permukaan bumi dengan model WGS-84
// Input : lat1, lon1, lat2, lon2 (derajat)
// Output: jarak dalam METER
// ============================================================
function vincenty(lat1, lon1, lat2, lon2) {
    // Konstanta ellipsoid WGS-84 (standar GPS)
    const a = 6378137.0;                 // Jari-jari ekuator (meter)
    const f = 1 / 298.257223563;         // Flattening (penyempitan kutub)
    const b = (1 - f) * a;               // Jari-jari kutub

    // Konversi derajat → radian
    const φ1 = lat1 * Math.PI / 180;
    const φ2 = lat2 * Math.PI / 180;
    const L  = (lon2 - lon1) * Math.PI / 180;

    // Reduced latitude
    const U1 = Math.atan((1 - f) * Math.tan(φ1));
    const U2 = Math.atan((1 - f) * Math.tan(φ2));
    const sinU1 = Math.sin(U1), cosU1 = Math.cos(U1);
    const sinU2 = Math.sin(U2), cosU2 = Math.cos(U2);

    let λ = L, λPrev;               // λ = bujur bantu
    let iterLimit = 200;            // Maks iterasi konvergensi
    let sinσ, cosσ, σ, sinα, cosSqα, cos2σM, C;

    // Iterasi sampai konvergen (perbedaan λ < 1e-12)
    do {
        const sinλ = Math.sin(λ), cosλ = Math.cos(λ);
        const sinSqσ = (cosU2 * sinλ) ** 2 +
                       (cosU1 * sinU2 - sinU1 * cosU2 * cosλ) ** 2;
        sinσ = Math.sqrt(sinSqσ);
        if (sinσ === 0) return 0; // Titik sama, jarak = 0

        cosσ = sinU1 * sinU2 + cosU1 * cosU2 * cosλ;
        σ = Math.atan2(sinσ, cosσ);
        sinα = cosU1 * cosU2 * sinλ / sinσ;
        cosSqα = 1 - sinα * sinα;
        cos2σM = cosSqα !== 0 ? cosσ - 2 * sinU1 * sinU2 / cosSqα : 0;
        C = f / 16 * cosSqα * (4 + f * (4 - 3 * cosSqα));

        λPrev = λ;
        λ = L + (1 - C) * f * sinα *
            (σ + C * sinσ * (cos2σM + C * cosσ * (-1 + 2 * cos2σM * cos2σM)));
    } while (Math.abs(λ - λPrev) > 1e-12 && --iterLimit > 0);

    if (iterLimit === 0) return null; // Tidak konvergen

    // Hitung koefisien ekspansi seri
    const uSq = cosSqα * (a * a - b * b) / (b * b);
    const A = 1 + uSq / 16384 * (4096 + uSq * (-768 + uSq * (320 - 175 * uSq)));
    const B = uSq / 1024 * (256 + uSq * (-128 + uSq * (74 - 47 * uSq)));

    const Δσ = B * sinσ * (cos2σM + B / 4 *
              (cosσ * (-1 + 2 * cos2σM * cos2σM) -
               B / 6 * cos2σM * (-3 + 4 * sinσ * sinσ) *
               (-3 + 4 * cos2σM * cos2σM)));

    return b * A * (σ - Δσ); // Hasil akhir dalam meter
}

// Helper format jarak (meter → "12.3 m" atau "1.234 km")
function fmtJarak(m) {
    if (m === null || isNaN(m)) return '—';
    if (m < 1000) return m.toFixed(1) + ' m';
    return (m / 1000).toFixed(3) + ' km';
}

// ============================================================
// BAGIAN 2: INISIALISASI PETA
// ============================================================
const KAMPUS = { lat: -10.155721, lng: 123.628150, nama: 'STIKOM Artha Buana' };

// Buat peta & set posisi awal di kampus, zoom level 18
const map = L.map('map').setView([KAMPUS.lat, KAMPUS.lng], 18);

// Tambahkan tile layer (gambar peta dari OpenStreetMap)
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
}).addTo(map);

// Warna untuk setiap kategori
const colors = {
    'Desain Grafis': '#3b82f6',
    'Pemrograman':   '#10b981',
    'Analisis':      '#ef4444',
    'Belum':         '#9ca3af'
};

// Buat pane khusus → marker Kelas A selalu tampil di atas Kelas B
map.createPane('paneB'); map.getPane('paneB').style.zIndex = 400;
map.createPane('paneA'); map.getPane('paneA').style.zIndex = 500;

// ============================================================
// BAGIAN 3: STORAGE GLOBAL
// ============================================================
const dataMhs = [];      // Data semua mahasiswa (untuk info panel)
const markers = {};      // Kumpulan marker by NIM (untuk lookup)
const layerKampus = L.layerGroup().addTo(map);      // Layer marker kampus
const layerRadius = L.layerGroup().addTo(map);      // Layer lingkaran radius
const layerMarkerA = L.layerGroup().addTo(map);     // Layer marker Kelas A
const layerMarkerB = L.layerGroup().addTo(map);     // Layer marker Kelas B

// ============================================================
// BAGIAN 4: MARKER KAMPUS
// ============================================================
L.marker([KAMPUS.lat, KAMPUS.lng], {
    icon: L.divIcon({
        className: '',
        html: `<div style="
            background:#f59e0b;color:white;width:34px;height:34px;
            border-radius:50%;border:3px solid white;
            box-shadow:0 2px 8px rgba(0,0,0,0.3);
            display:flex;align-items:center;justify-content:center;
            font-size:18px">🏫</div>`,
        iconSize: [34, 34],
        iconAnchor: [17, 17]
    })
}).addTo(layerKampus).bindPopup(`<b>${KAMPUS.nama}</b><br><small>Pusat referensi Vincenty</small>`);

// ============================================================
// BAGIAN 5: LINGKARAN RADIUS 50m / 100m / 200m dari kampus
// ============================================================
[50, 100, 200].forEach((r, i) => {
    L.circle([KAMPUS.lat, KAMPUS.lng], {
        radius: r,                                     // Radius dalam meter
        color: ['#f59e0b', '#f97316', '#ef4444'][i],   // Warna bertingkat
        weight: 1,
        dashArray: '5,5',                              // Garis putus-putus
        fill: false,                                   // Tidak diisi warna
        opacity: 0.5
    }).addTo(layerRadius).bindPopup(`Radius ${r} meter dari kampus`);
});

// ============================================================
// BAGIAN 6: MARKER MAHASISWA
// Loop PHP: setiap mahasiswa dibuat 1 marker
// ============================================================
<?php
// Query gabungan mahasiswa + hasil clustering
$q = $conn->query("
    SELECT m.nim, m.nama, m.kelas, m.latitude, m.longitude,
           COALESCE(h.kategori_prediksi,'Belum') AS kategori_prediksi
    FROM mahasiswa m
    LEFT JOIN hasil_clustering h ON m.nim=h.nim
");
while ($r = $q->fetch_assoc()):
    $kat  = addslashes($r['kategori_prediksi']);
    $nama = addslashes($r['nama']);
?>
// --- Marker untuk <?= $r['nim'] ?> (<?= $nama ?>) ---
(function() {
    // Bungkus object mahasiswa
    const mhs = {
        nim: '<?= $r['nim'] ?>',
        nama: '<?= $nama ?>',
        kelas: '<?= $r['kelas'] ?>',
        kategori: '<?= $kat ?>',
        lat: <?= $r['latitude'] ?>,
        lng: <?= $r['longitude'] ?>
    };

    // Hitung jarak ke kampus pakai Vincenty
    mhs.jarak = vincenty(KAMPUS.lat, KAMPUS.lng, mhs.lat, mhs.lng);

    const warna = colors[mhs.kategori] || '#9ca3af';
    const isA = mhs.kelas === 'A';

    // Buat marker bulat
    const marker = L.circleMarker([mhs.lat, mhs.lng], {
        pane: isA ? 'paneA' : 'paneB',      // Layer sesuai kelas
        radius: isA ? 10 : 7,               // Kelas A lebih besar
        fillColor: warna,                   // Warna sesuai kategori
        color: '#fff',                      // Border putih
        weight: isA ? 3 : 2,
        opacity: 1,
        fillOpacity: isA ? 0.95 : 0.7
    });

    // Popup saat marker diklik
    marker.bindPopup(`
        <div style="font-family:system-ui;min-width:220px">
            <strong>${mhs.nim} — ${mhs.nama}</strong>
            <hr style="margin:6px 0;border:0;border-top:1px solid #e5e7eb">
            <div>Kelas: <b style="color:${isA ? '#1e40af' : '#92400e'}">${mhs.kelas}</b></div>
            <div>Kategori: <b style="color:${warna}">${mhs.kategori}</b></div>
            <div style="margin-top:6px;padding-top:6px;border-top:1px dashed #e5e7eb">
                <span style="color:#6b7280">Jarak dari kampus:</span><br>
                <b style="color:#f59e0b;font-size:15px">📏 ${fmtJarak(mhs.jarak)}</b>
            </div>
        </div>
    `);

    // Masukkan ke layer group yang tepat
    marker.addTo(isA ? layerMarkerA : layerMarkerB);

    // Simpan ke object global untuk dipakai fitur lain
    markers[mhs.nim] = marker;
    dataMhs.push(mhs);
})();
<?php endwhile; ?>

// ============================================================
// BAGIAN 7: POLYGON SEBARAN (Convex Hull)
// Membuat polygon pembatas area tiap kategori
// ============================================================

// Algoritma Convex Hull (Monotone Chain)
// Input: array titik [lat,lng]; Output: titik-titik pembatas
function convexHull(points) {
    if (points.length < 3) return points;    // Butuh minimal 3 titik

    // Konversi ke [x,y] = [lng,lat] untuk perhitungan 2D
    const pts = points.map(p => [p[1], p[0]]);
    pts.sort((a, b) => a[0] - b[0] || a[1] - b[1]);

    // Cross product — cek apakah titik belok kiri/kanan
    const cross = (o, a, b) =>
        (a[0] - o[0]) * (b[1] - o[1]) - (a[1] - o[1]) * (b[0] - o[0]);

    // Bangun lower hull (bawah)
    const lower = [];
    for (const p of pts) {
        while (lower.length >= 2 &&
               cross(lower[lower.length-2], lower[lower.length-1], p) <= 0)
            lower.pop();
        lower.push(p);
    }

    // Bangun upper hull (atas)
    const upper = [];
    for (let i = pts.length - 1; i >= 0; i--) {
        const p = pts[i];
        while (upper.length >= 2 &&
               cross(upper[upper.length-2], upper[upper.length-1], p) <= 0)
            upper.pop();
        upper.push(p);
    }

    upper.pop();
    lower.pop();

    // Gabung & konversi balik ke [lat,lng]
    return lower.concat(upper).map(p => [p[1], p[0]]);
}

// Kumpulkan titik per kategori dari data mahasiswa
const kategoriTitik = {
    'Desain Grafis': [],
    'Pemrograman':   [],
    'Analisis':      []
};

dataMhs.forEach(m => {
    if (kategoriTitik[m.kategori]) {
        kategoriTitik[m.kategori].push([m.lat, m.lng]);
    }
});

// Warna polygon
const warnaPolygon = {
    'Desain Grafis': '#3b82f6',
    'Pemrograman':   '#10b981',
    'Analisis':      '#ef4444'
};

const layerPolygon = L.layerGroup().addTo(map);

// Buat polygon untuk setiap kategori
Object.entries(kategoriTitik).forEach(([kat, titik]) => {
    if (titik.length < 3) return;    // Skip kalau < 3 titik

    const hull = convexHull(titik);

    L.polygon(hull, {
        color: warnaPolygon[kat],
        weight: 2.5,
        fillColor: warnaPolygon[kat],
        fillOpacity: 0.15,          // Transparan
        dashArray: '6,4'
    }).addTo(layerPolygon).bindPopup(`
        <div style="font-family:system-ui;min-width:150px">
            <b style="color:${warnaPolygon[kat]};font-size:14px">● ${kat}</b><br>
            <hr style="margin:6px 0;border:0;border-top:1px solid #e5e7eb">
            <div style="font-size:12px">
                Mahasiswa: <b>${titik.length}</b><br>
                Titik batas: <b>${hull.length}</b>
            </div>
        </div>
    `);
});

// ============================================================
// BAGIAN 8: LAYER CONTROL — toggle on/off layer
// ============================================================
L.control.layers(null, {
    '🏫 Marker Kampus': layerKampus,
    '⭕ Radius 50/100/200m': layerRadius,
    '🔺 Polygon Sebaran': layerPolygon,
    '🅰️ Marker Kelas A': layerMarkerA,
    '🅱️ Marker Kelas B': layerMarkerB
}, {
    position: 'topright',
    collapsed: false
}).addTo(map);

// ============================================================
// BAGIAN 9: TOOL UKUR JARAK VINCENTY
// ============================================================
const measureMode = { aktif: false, titik: [] };
let measureLine = null;

// Custom control: tombol 📏 di kiri atas
const MeasureControl = L.Control.extend({
    options: { position: 'topleft' },
    onAdd: function() {
        const btn = L.DomUtil.create('button', 'leaflet-bar');
        btn.innerHTML = '📏';
        btn.title = 'Aktifkan mode ukur jarak (klik 2 titik)';
        btn.style.cssText = `
            width:34px;height:34px;background:white;border:2px solid #ccc;
            border-radius:6px;cursor:pointer;font-size:16px;
            display:flex;align-items:center;justify-content:center;
        `;
        // Toggle mode aktif/tidak saat diklik
        L.DomEvent.on(btn, 'click', L.DomEvent.stopPropagation)
                  .on(btn, 'click', () => {
            measureMode.aktif = !measureMode.aktif;
            btn.style.background = measureMode.aktif ? '#4f46e5' : 'white';
            btn.style.color = measureMode.aktif ? 'white' : 'black';
            // Reset kalau dimatikan
            if (!measureMode.aktif) {
                measureMode.titik = [];
                if (measureLine) { map.removeLayer(measureLine); measureLine = null; }
            }
        });
        return btn;
    }
});
map.addControl(new MeasureControl());

// Handler saat peta diklik (mode ukur)
map.on('click', (e) => {
    if (!measureMode.aktif) return;    // Abaikan kalau mode off

    measureMode.titik.push(e.latlng);  // Simpan titik

    // Tampilkan titik sementara
    L.circleMarker(e.latlng, {
        radius: 5, fillColor: '#4f46e5', color: '#fff', weight: 2, fillOpacity: 1
    }).addTo(map);

    // Kalau sudah 2 titik → hitung jarak
    if (measureMode.titik.length === 2) {
        const [p1, p2] = measureMode.titik;
        const jarak = vincenty(p1.lat, p1.lng, p2.lat, p2.lng);

        // Gambar garis + popup hasil
        measureLine = L.polyline([p1, p2], {
            color: '#4f46e5', weight: 3, dashArray: '8,6'
        }).addTo(map).bindPopup(`
            <div style="font-family:system-ui;min-width:180px">
                <b>📏 Jarak Vincenty</b>
                <hr style="margin:6px 0;border:0;border-top:1px solid #e5e7eb">
                <div style="font-size:18px;color:#4f46e5;font-weight:700">
                    ${fmtJarak(jarak)}
                </div>
            </div>
        `).openPopup();

        measureMode.titik = [];   // Reset untuk pengukuran baru
    }
});

// ============================================================
// BAGIAN 10: LEGEND (kanan bawah)
// ============================================================
const legend = L.control({ position: 'bottomright' });
legend.onAdd = function() {
    const div = L.DomUtil.create('div', 'info legend');
    div.style.cssText = `
        background:white;padding:10px 14px;border-radius:8px;
        box-shadow:0 2px 8px rgba(0,0,0,0.15);font-size:12px;line-height:1.6;
    `;
    div.innerHTML = `
        <b style="display:block;margin-bottom:6px">Keterangan</b>
        <div><span style="display:inline-block;width:12px;height:12px;background:#3b82f6;border-radius:50%;margin-right:6px"></span>Desain Grafis</div>
        <div><span style="display:inline-block;width:12px;height:12px;background:#10b981;border-radius:50%;margin-right:6px"></span>Pemrograman</div>
        <div><span style="display:inline-block;width:12px;height:12px;background:#ef4444;border-radius:50%;margin-right:6px"></span>Analisis</div>
        <hr style="margin:6px 0;border:0;border-top:1px solid #e5e7eb">
        <div>◉ Besar = Kelas A</div>
        <div>◉ Kecil = Kelas B</div>
        <hr style="margin:6px 0;border:0;border-top:1px solid #e5e7eb">
        <div><span style="color:#f59e0b;font-weight:700">📏 Vincenty</span> — klik 2 titik</div>
    `;
    return div;
};
legend.addTo(map);

// ============================================================
// BAGIAN 11: INFO PANEL — Ranking jarak ke kampus (kiri bawah)
// ============================================================
const infoControl = L.control({ position: 'bottomleft' });
infoControl.onAdd = function() {
    const div = L.DomUtil.create('div', 'info-jarak');
    div.style.cssText = `
        background:white;padding:10px;border-radius:8px;
        box-shadow:0 2px 8px rgba(0,0,0,0.15);font-size:12px;
        max-height:280px;overflow-y:auto;min-width:220px;
    `;

    // Urutkan mahasiswa dari terdekat ke terjauh
    const sorted = [...dataMhs].sort((a, b) => a.jarak - b.jarak);
    const list = sorted.map(m => `
        <div style="padding:3px 0;border-bottom:1px solid #f3f4f6;
                    display:flex;justify-content:space-between;align-items:center">
            <span style="color:${colors[m.kategori]}">●</span>
            <span style="flex:1;margin-left:6px;font-size:11px">${m.nim}</span>
            <b style="color:#f59e0b;font-size:11px">${fmtJarak(m.jarak)}</b>
        </div>
    `).join('');

    div.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <b style="color:#4f46e5;font-size:12px">📏 Jarak ke Kampus</b>
        </div>
        <div class="list-body">${list}</div>
    `;

    // Cegah klik di panel ikut mengaktifkan peta
    L.DomEvent.disableClickPropagation(div);
    return div;
};
infoControl.addTo(map);
</script>

<footer class="footer"><p>© 2025 Sistem Clustering Mahasiswa</p></footer>
</body>
</html>