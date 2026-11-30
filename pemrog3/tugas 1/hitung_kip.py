"""
============================================================
SISTEM PENDUKUNG KEPUTUSAN KIP KULIAH - VERSI LENGKAP
============================================================
Menggabungkan:
  1. C4.5 MURNI (Information Gain + Split Info + Gain Ratio + Pruning)
  2. DATA SPASIAL (Koordinat lintang/bujur 6 kecamatan Kupang)
  3. CLUSTERING (K-Means untuk prioritas wilayah)
  4. SISTEM OPTIMASI SAW (Simple Additive Weighting)
  5. EVALUASI MODEL (Confusion Matrix, Akurasi, Precision, Recall, F1)

Output: hasil_kip_lengkap.json
============================================================

ALUR EKSEKUSI SCRIPT INI (saat `python hitung_kip.py` dijalankan):

  [1] Import library       → pandas, numpy, sklearn, math, json
  [2] Buat dataset         → DataFrame 30 mahasiswa × 8 kolom
  [3] Hitung entropy       → ukur ketidakpastian total
  [4] Hitung information gain  → ukur kontribusi tiap atribut
  [5] Hitung split info    → ukur 'lebar' pemisahan atribut
  [6] Hitung gain ratio    → GANGGABUNGAN gain & split (ciri C4.5)
  [7] Bangun pohon C4.5    → rekursif, pakai gain ratio
  [8] Ekstrak aturan       → ubah pohon jadi IF-THEN
  [9] Evaluasi model       → confusion matrix, akurasi, cross-val
 [10] Data spasial         → tambah lat/lng 6 kecamatan
 [11] Clustering K-Means   → 3 cluster prioritas wilayah
 [12] SAW                  → normalisasi + bobot + ranking
 [13] Simpan JSON          → hasil_kip_lengkap.json
 [14] Print ringkasan      → tampilkan di terminal
============================================================
"""

# ------------------------------------------------------------
# [1] IMPORT LIBRARY
# ------------------------------------------------------------
# pandas      → manipulasi tabel (DataFrame)
# numpy       → operasi numerik (mean, array)
# math.log2   → logaritma basis 2 (untuk entropy)
# json        → simpan hasil ke file .json
# sklearn.*   → KMeans, StandardScaler, DecisionTree, metrics
# ------------------------------------------------------------
import pandas as pd
import numpy as np
from math import log2
import json
from sklearn.cluster import KMeans
from sklearn.preprocessing import StandardScaler
from sklearn.model_selection import train_test_split, cross_val_score
from sklearn.metrics import confusion_matrix, classification_report, accuracy_score
from sklearn.tree import DecisionTreeClassifier


# ============================================================
# [2] BAGIAN 1: DATASET 30 MAHASISWA
# ============================================================
# Proses: Membuat dict 'data' yang berisi 9 kolom.
# Setiap kolom = list berisi 30 nilai (satu per mahasiswa).
# Setelah dict dibuat, ubah ke DataFrame 'df' agar mudah diolah.
#
# Kolom: No, Ekonomi, Penghasilan, Tanggungan, Bansos,
#        Data, Akademik, Rekomendasi, Kelas (target)
# ============================================================

# ============================================================
# BAGIAN 1: DATASET 30 MAHASISWA (DENGAN NAMA & NIM)
# ============================================================
data = {
    'No': list(range(1, 31)),
    # ✨ TAMBAHAN: Nama & NIM
    'Nama': [
        'Ahmad Fauzi', 'Siti Nurhaliza', 'Budi Santoso', 'Dewi Lestari', 'Eko Prasetyo',
        'Fitri Handayani', 'Gilang Ramadhan', 'Hesti Purnama', 'Irfan Maulana', 'Jihan Amelia',
        'Kevin Wijaya', 'Linda Marlina', 'Muhamad Rizki', 'Nadia Safira', 'Oki Setiawan',
        'Putri Anggraini', 'Qori Amelia', 'Rendra Pratama', 'Sari Wulandari', 'Taufik Hidayat',
        'Umi Kalsum', 'Vina Marlina', 'Wahyu Saputra', 'Xena Adelia', 'Yoga Pratama',
        'Zahra Aulia', 'Andi Firmansyah', 'Bella Safitri', 'Candra Kusuma', 'Dian Puspita'
    ],
    'NIM': [
        '2024001', '2024002', '2024003', '2024004', '2024005',
        '2024006', '2024007', '2024008', '2024009', '2024010',
        '2024011', '2024012', '2024013', '2024014', '2024015',
        '2024016', '2024017', '2024018', '2024019', '2024020',
        '2024021', '2024022', '2024023', '2024024', '2024025',
        '2024026', '2024027', '2024028', '2024029', '2024030'
    ],
    'Ekonomi': ['Rendah']*7 + ['Sedang']*8 + ['Tinggi']*5 + ['Rendah','Rendah','Sedang','Sedang','Tinggi','Rendah','Sedang','Tinggi','Rendah','Sedang'],
    'Penghasilan': ['Rendah','Rendah','Sedang','Rendah','Sedang','Rendah','Sedang','Sedang','Sedang','Rendah','Sedang','Sedang','Tinggi','Sedang','Tinggi','Tinggi','Tinggi','Tinggi','Sedang','Tinggi','Rendah','Sedang','Sedang','Sedang','Tinggi','Rendah','Rendah','Sedang','Sedang','Tinggi'],
    'Tanggungan': ['Banyak','Banyak','Banyak','Sedang','Banyak','Banyak','Sedang','Sedang','Sedang','Sedang','Banyak','Sedikit','Banyak','Sedang','Sedikit','Sedikit','Sedikit','Sedang','Sedikit','Sedikit','Banyak','Banyak','Banyak','Sedang','Sedikit','Sedang','Sedang','Sedikit','Banyak','Sedang'],
    'Bansos': ['Ya','Ya','Ya','Ya','Ya','Tidak','Ya','Ya','Tidak','Ya','Ya','Tidak','Tidak','Tidak','Tidak','Tidak','Tidak','Tidak','Tidak','Tidak','Ya','Ya','Ya','Tidak','Tidak','Ya','Tidak','Tidak','Ya','Tidak'],
    'Data': ['Lengkap','Lengkap','Lengkap','Lengkap','Lengkap','Lengkap','Lengkap','Lengkap','Lengkap','Cukup','Cukup','Lengkap','Lengkap','Cukup','Lengkap','Lengkap','Lengkap','Lengkap','Lengkap','Lengkap','Lengkap','Lengkap','Lengkap','Lengkap','Lengkap','Lengkap','Cukup','Lengkap','Lengkap','Lengkap'],
    'Akademik': ['Baik','Baik','Baik','Baik','Cukup','Baik','Cukup','Baik','Cukup','Cukup','Baik','Baik','Baik','Cukup','Baik','Baik','Baik','Baik','Cukup','Cukup','Cukup','Baik','Cukup','Baik','Baik','Baik','Cukup','Baik','Cukup','Cukup'],
    'Rekomendasi': ['Ya','Ya','Ya','Ya','Ya','Ya','Ya','Ya','Ya','Ya','Ya','Ya','Tidak','Ya','Tidak','Tidak','Tidak','Tidak','Tidak','Tidak','Ya','Ya','Ya','Ya','Tidak','Ya','Ya','Tidak','Ya','Tidak'],
    'Kelas': ['Layak']*7 + ['Cukup Layak']*7 + ['Tidak Layak']*6 + ['Layak','Layak','Cukup Layak','Cukup Layak','Tidak Layak','Layak','Cukup Layak','Tidak Layak','Layak','Cukup Layak']
}
df = pd.DataFrame(data)



# ============================================================
# [3-6] BAGIAN 2: C4.5 MURNI
# ============================================================
# Fungsi-fungsi ini adalah INTI dari algoritma C4.5.
# Dipanggil berkali-kali selama proses pembangunan pohon.
# ============================================================

def entropy(data, target='Kelas'):
    """
    [3] HITUNG ENTROPY
    Rumus: H(S) = -Σ pᵢ · log₂(pᵢ)
    Semakin tinggi entropy → data semakin 'campur aduk'.
    Jika semua kelas sama → entropy = 0.
    Dipanggil saat: menghitung entropy total & per cabang.
    """
    if len(data) == 0:
        return 0
    counts = data[target].value_counts()   # hitung jumlah per kelas
    probs = counts / len(data)             # ubah jadi probabilitas
    return -sum(p * log2(p) for p in probs if p > 0)

def information_gain(data, attr, target='Kelas'):
    """
    [4] HITUNG INFORMATION GAIN
    Rumus: Gain(S,A) = Entropy(S) - Σ (|Sv|/|S|) · Entropy(Sv)
    Mengukur seberapa besar 'pengurangan ketidakpastian'
    jika kita membelah data berdasarkan atribut A.
    Dipanggil saat: memilih atribut terbaik per node.
    """
    total_ent = entropy(data, target)      # entropy sebelum split
    weighted = 0
    for v in data[attr].unique():          # loop tiap nilai unik
        subset = data[data[attr] == v]
        weighted += (len(subset) / len(data)) * entropy(subset, target)
    return total_ent - weighted

def split_info(data, attr):
    """
    [5] HITUNG SPLIT INFO
    Rumus: SplitInfo(S,A) = -Σ (|Sv|/|S|) · log₂(|Sv|/|S|)
    Mengukur 'lebar' pemisahan yang dihasilkan.
    Atribut dengan banyak nilai unik → SplitInfo tinggi.
    Dipanggil saat: sebelum gain ratio.
    """
    n = len(data)
    info = 0
    for v in data[attr].unique():
        subset = data[data[attr] == v]
        p = len(subset) / n
        if p > 0:
            info -= p * log2(p)
    return info

def gain_ratio(data, attr, target='Kelas'):
    """
    [6] HITUNG GAIN RATIO — CIRI KHAS C4.5
    Rumus: GainRatio(S,A) = Gain(S,A) / SplitInfo(S,A)
    Ini yang membedakan C4.5 dengan ID3 (yang cuma pakai Gain).
    Dipanggil saat: memilih atribut terbaik di setiap node.
    """
    gain = information_gain(data, attr, target)
    si = split_info(data, attr)
    return gain / si if si > 0 else 0


# ------------------------------------------------------------
# [3b-6b] EKSEKUSI: Hitung metrik untuk semua atribut
# ------------------------------------------------------------
# Proses:
#   - S_entropy = entropy seluruh dataset
#   - Untuk setiap atribut (7 atribut), hitung:
#     gain, split_info, gain_ratio
#   - Simpan ke list 'metrik'
#   - Urutkan berdasar gain_ratio tertinggi
#   - Ambil atribut teratas → root pohon
# ------------------------------------------------------------
atribut = ['Ekonomi', 'Penghasilan', 'Tanggungan', 'Bansos',
           'Data', 'Akademik', 'Rekomendasi']

S_entropy = entropy(df)
metrik = []
for attr in atribut:
    g = information_gain(df, attr)
    si = split_info(df, attr)
    gr = gain_ratio(df, attr)
    metrik.append({
        'atribut': attr,
        'gain': round(g, 4),
        'split_info': round(si, 4),
        'gain_ratio': round(gr, 4)
    })

metrik_sorted = sorted(metrik, key=lambda x: -x['gain_ratio'])
root = metrik_sorted[0]['atribut']
# Setelah baris ini: root = 'Ekonomi' (gain ratio tertinggi 0.9064)


# ============================================================
# [7] BAGIAN 3: POHON KEPUTUSAN C4.5 + PRUNING
# ============================================================
# Kelas Node  → merepresentasikan 1 node di pohon.
# build_tree() → rekursif, membangun pohon dari data training.
# tree_to_dict() → ubah objek Node ke dict (agar bisa jadi JSON).
# extract_rules() → ubah pohon jadi aturan IF-THEN.
# MIN_SAMPLES = 3 → pruning: jika node < 3 sampel, jadikan leaf.
# ============================================================

class Node:
    """Satu node di pohon: bisa atribut (punya anak) atau leaf (label)."""
    def __init__(self, attr=None, label=None):
        self.attr = attr
        self.label = label
        self.children = {}
    def is_leaf(self):
        return self.label is not None

MIN_SAMPLES = 3  # pruning: jika < 3 sampel, jadikan leaf

def build_tree(data, attributes, target='Kelas', depth=0, max_depth=10):
    """
    [7] BANGUN POHON SECARA REKURSIF
    Langkah tiap pemanggilan:
      a. Cek kondisi berhenti (semua kelas sama / habis atribut / depth maks)
      b. Pilih atribut terbaik berdasarkan GAIN RATIO
      c. Buat node dengan atribut tersebut
      d. Untuk setiap nilai unik atribut → panggil rekursif
    """
    # a. Kondisi berhenti
    if len(data[target].unique()) == 1:
        return Node(label=data[target].iloc[0])
    if len(attributes) == 0 or depth >= max_depth or len(data) < MIN_SAMPLES:
        return Node(label=data[target].mode()[0])

    # b. Pilih atribut terbaik
    best_attr, best_gr = None, -1
    for attr in attributes:
        gr = gain_ratio(data, attr, target)
        if gr > best_gr:
            best_gr, best_attr = gr, attr

    if best_gr <= 0:
        return Node(label=data[target].mode()[0])

    # c. Buat node
    node = Node(attr=best_attr)
    remaining = [a for a in attributes if a != best_attr]

    # d. Rekursif untuk tiap cabang
    for val in sorted(data[best_attr].unique()):
        subset = data[data[best_attr] == val]
        if len(subset) == 0:
            node.children[val] = Node(label=data[target].mode()[0])
        else:
            node.children[val] = build_tree(subset, remaining, target, depth+1, max_depth)
    return node

def tree_to_dict(node):
    """Ubah objek Node ke dict — dibutuhkan agar bisa disimpan ke JSON."""
    if node.is_leaf():
        return {'leaf': node.label}
    return {
        'attribute': node.attr,
        'children': {k: tree_to_dict(v) for k, v in node.children.items()}
    }

def extract_rules(node, path=None):
    """[8] Ubah pohon jadi aturan IF-THEN (rekursif DFS)."""
    if path is None:
        path = []
    if node.is_leaf():
        return [{'kondisi': ' DAN '.join(path) if path else 'TRUE', 'hasil': node.label}]
    rules = []
    for val, child in node.children.items():
        rules.extend(extract_rules(child, path + [f"{node.attr} = {val}"]))
    return rules

# Eksekusi: bangun pohon & ekstrak aturan
fitur = ['Ekonomi', 'Penghasilan', 'Tanggungan', 'Bansos',
         'Data', 'Akademik', 'Rekomendasi']
tree = build_tree(df.copy(), fitur)   # ← INI PROSES PEMBANGUNAN POHON
rules = extract_rules(tree)


# ============================================================
# [9] BAGIAN 4: EVALUASI MODEL
# ============================================================
# Proses:
#   1. Encode data kategorikal → angka (karena sklearn butuh angka)
#   2. Split train/test (70%:30%)
#   3. Latih DecisionTreeClassifier (criterion='entropy')
#   4. Prediksi data test
#   5. Hitung akurasi, confusion matrix
#   6. Cross-validation 5-fold
#   7. Classification report (precision, recall, f1)
# ============================================================

# Encode kategori → angka
df_encoded = df[fitur + ['Kelas']].copy()
for col in fitur:
    df_encoded[col] = df_encoded[col].astype('category').cat.codes
df_encoded['Kelas'] = df_encoded['Kelas'].astype('category').cat.codes

X = df_encoded[fitur].values
y = df_encoded['Kelas'].values

# Split 70:30
X_train, X_test, y_train, y_test = train_test_split(
    X, y, test_size=0.3, random_state=42, stratify=y
)

# Latih classifier
clf = DecisionTreeClassifier(criterion='entropy', random_state=42, max_depth=10)
clf.fit(X_train, y_train)           # ← PROSES TRAINING
y_pred = clf.predict(X_test)        # ← PROSES PREDIKSI

# Hitung metrik
akurasi = accuracy_score(y_test, y_pred)
cm = confusion_matrix(y_test, y_pred).tolist()
cv_scores = cross_val_score(clf, X, y, cv=5).tolist()

report = classification_report(
    y_test, y_pred,
    target_names=['Cukup Layak', 'Layak', 'Tidak Layak'],
    output_dict=True, zero_division=0
)

evaluasi = {
    'akurasi': round(akurasi, 4),
    'confusion_matrix': cm,
    'labels': ['Cukup Layak', 'Layak', 'Tidak Layak'],
    'cross_val_mean': round(np.mean(cv_scores), 4),
    'cross_val_scores': [round(s, 4) for s in cv_scores],
    'precision': {k: round(v['precision'], 4) for k, v in report.items() if isinstance(v, dict)},
    'recall': {k: round(v['recall'], 4) for k, v in report.items() if isinstance(v, dict)},
    'f1_score': {k: round(v['f1-score'], 4) for k, v in report.items() if isinstance(v, dict)}
}


# ============================================================
# [10] BAGIAN 5: DATA SPASIAL — KOORDINAT 6 KECAMATAN
# ============================================================
# Proses: buat DataFrame berisi 6 kecamatan + koordinat lat/lng.
# Koordinat dipakai oleh peta.html (Leaflet) untuk marker.
# ============================================================
data_wilayah = pd.DataFrame({
    'Kecamatan': ['Alak', 'Maulafa', 'Oebobo', 'Kelapa Lima', 'Kota Raja', 'Kota Lama'],
    'Latitude':  [-10.1776, -10.1958, -10.1736, -10.1585, -10.1864, -10.1545],
    'Longitude': [123.5478, 123.6067, 123.5989, 123.6205, 123.5935, 123.6013],
    'Ekonomi_Rendah': [4, 3, 1, 2, 1, 0],
    'Ekonomi_Sedang': [2, 2, 3, 2, 2, 2],
    'Ekonomi_Tinggi': [0, 1, 1, 1, 1, 2],
    'Layak': [4, 3, 1, 2, 1, 0],
    'Cukup_Layak': [2, 2, 3, 2, 2, 2],
    'Tidak_Layak': [0, 1, 1, 1, 1, 2]
})


# ============================================================
# [11] BAGIAN 6: CLUSTERING K-MEANS
# ============================================================
# Proses:
#   1. Ambil 6 kolom numerik sebagai fitur clustering
#   2. StandardScaler → normalisasi (mean=0, std=1)
#   3. KMeans(n_clusters=3) → bagi 6 kecamatan jadi 3 kelompok
#   4. Urutkan cluster berdasarkan rata-rata Ekonomi_Rendah
#   5. Map cluster → label prioritas (C1/C2/C3)
# ============================================================
X_cluster = data_wilayah[[
    'Ekonomi_Rendah','Ekonomi_Sedang','Ekonomi_Tinggi',
    'Layak','Cukup_Layak','Tidak_Layak'
]].values
X_scaled = StandardScaler().fit_transform(X_cluster)  # ← normalisasi
kmeans = KMeans(n_clusters=3, random_state=42, n_init=10)
data_wilayah['Cluster'] = kmeans.fit_predict(X_scaled)  # ← proses clustering

cluster_means = data_wilayah.groupby('Cluster')['Ekonomi_Rendah'].mean().sort_values(ascending=False)
priority_map = {
    cluster_means.index[0]: 'C1 - Prioritas Tinggi',
    cluster_means.index[1]: 'C2 - Prioritas Sedang',
    cluster_means.index[2]: 'C3 - Prioritas Rendah'
}
data_wilayah['Prioritas'] = data_wilayah['Cluster'].map(priority_map)


# ============================================================
# [12] BAGIAN 7: SISTEM OPTIMASI SAW
# ============================================================
# Proses:
#   1. Definisikan bobot 7 kriteria (total = 100%)
#   2. Buat DataFrame 5 calon mahasiswa
#   3. Mapping nilai kategorikal → angka (mis. Rendah=3, Sedang=2)
#   4. Normalisasi: setiap kolom dibagi nilai maksimumnya
#   5. Hitung Nilai_SAW = Σ (bobot × nilai_normalisasi)
#   6. Urutkan → Ranking
# ============================================================
bobot = {
    'Kondisi_Ekonomi': 0.30,
    'Penghasilan_Ortu': 0.20,
    'Jumlah_Tanggungan': 0.15,
    'Bantuan_Sosial': 0.10,
    'Kondisi_Rumah': 0.10,
    'Akademik': 0.10,
    'Prioritas_Wilayah': 0.05
}

calon = pd.DataFrame({
    'Nama': ['Ahmad Fauzi', 'Hesti Purnama', 'Muhamad Rizki', 'Putri Anggraini', 'Zahra Aulia'],
    'Ekonomi': ['Rendah', 'Sedang', 'Sedang', 'Tinggi', 'Rendah'],
    'Penghasilan': ['Rendah', 'Sedang', 'Tinggi', 'Tinggi', 'Rendah'],
    'Tanggungan': ['Banyak', 'Sedang', 'Banyak', 'Sedikit', 'Sedang'],
    'Bansos': ['Ya', 'Ya', 'Tidak', 'Tidak', 'Ya'],
    'Kondisi_Rumah': ['Tidak Layak', 'Cukup', 'Cukup', 'Layak', 'Tidak Layak'],
    'Akademik': ['Baik', 'Baik', 'Baik', 'Baik', 'Baik'],
    'Wilayah': ['Alak', 'Maulafa', 'Oebobo', 'Kelapa Lima', 'Kota Raja']
})

mapping = {
    'Ekonomi': {'Rendah':3,'Sedang':2,'Tinggi':1},
    'Penghasilan': {'Rendah':3,'Sedang':2,'Tinggi':1},
    'Tanggungan': {'Banyak':3,'Sedang':2,'Sedikit':1},
    'Bansos': {'Ya':2,'Tidak':1},
    'Kondisi_Rumah': {'Tidak Layak':3,'Cukup':2,'Layak':1},
    'Akademik': {'Baik':2,'Cukup':1}
}
wilayah_prioritas = {'Alak':3,'Maulafa':3,'Oebobo':2,'Kelapa Lima':2,'Kota Raja':2,'Kota Lama':1}

def norm(s): return s / s.max()   # normalisasi: bagi dengan nilai max

calon['n_Ekonomi'] = norm(calon['Ekonomi'].map(mapping['Ekonomi']))
calon['n_Penghasilan'] = norm(calon['Penghasilan'].map(mapping['Penghasilan']))
calon['n_Tanggungan'] = norm(calon['Tanggungan'].map(mapping['Tanggungan']))
calon['n_Bansos'] = norm(calon['Bansos'].map(mapping['Bansos']))
calon['n_Kondisi_Rumah'] = norm(calon['Kondisi_Rumah'].map(mapping['Kondisi_Rumah']))
calon['n_Akademik'] = norm(calon['Akademik'].map(mapping['Akademik']))
calon['n_Wilayah'] = norm(calon['Wilayah'].map(wilayah_prioritas))

# Hitung nilai SAW total
calon['Nilai_SAW'] = (
    bobot['Kondisi_Ekonomi'] * calon['n_Ekonomi'] +
    bobot['Penghasilan_Ortu'] * calon['n_Penghasilan'] +
    bobot['Jumlah_Tanggungan'] * calon['n_Tanggungan'] +
    bobot['Bantuan_Sosial'] * calon['n_Bansos'] +
    bobot['Kondisi_Rumah'] * calon['n_Kondisi_Rumah'] +
    bobot['Akademik'] * calon['n_Akademik'] +
    bobot['Prioritas_Wilayah'] * calon['n_Wilayah']
)
calon = calon.sort_values('Nilai_SAW', ascending=False).reset_index(drop=True)
calon['Ranking'] = calon.index + 1


# ============================================================
# [13] BAGIAN 8: SIMPAN KE JSON
# ============================================================
# Proses:
#   1. Bangun dict 'hasil' berisi semua output
#   2. json.dump() ke file 'hasil_kip_lengkap.json'
# File ini nanti dibaca oleh script.js (via fetch).
# ============================================================
hasil = {
    'ringkasan': {
        'total_mahasiswa': len(df),
        'layak': int((df['Kelas'] == 'Layak').sum()),
        'cukup_layak': int((df['Kelas'] == 'Cukup Layak').sum()),
        'tidak_layak': int((df['Kelas'] == 'Tidak Layak').sum()),
        'entropy_total': round(S_entropy, 3),
        'root_atribut': root,
        'root_gain': round([m for m in metrik if m['atribut']==root][0]['gain'], 3),
        'root_gain_ratio': round([m for m in metrik if m['atribut']==root][0]['gain_ratio'], 3)
    },
    'dataset': df.to_dict(orient='records'),
    'metrik_c45': metrik_sorted,
    'pohon': tree_to_dict(tree),
    'aturan': rules,
    'wilayah': data_wilayah.to_dict(orient='records'),
    'bobot': [{'kriteria': k.replace('_',' '), 'bobot': f"{int(v*100)}%"} for k, v in bobot.items()],
    'saw': calon[['Ranking','Nama','Wilayah','Nilai_SAW']].round(3).to_dict(orient='records'),
    'evaluasi': evaluasi
}

# Proses: buka file dengan mode write ('w'), tulis JSON, tutup otomatis
with open('hasil_kip_lengkap.json', 'w', encoding='utf-8') as f:
    json.dump(hasil, f, indent=2, ensure_ascii=False)


# ============================================================
# [14] TAMPILKAN RINGKASAN DI TERMINAL
# ============================================================
# Proses: cetak hasil ke layar (bukan file) — untuk konfirmasi.
# ============================================================
print("=" * 65)
print("✅ PERHITUNGAN LENGKAP SELESAI!")
print("=" * 65)
print(f"Total mahasiswa       : {len(df)}")
print(f"Layak / Cukup / Tidak : {hasil['ringkasan']['layak']} / {hasil['ringkasan']['cukup_layak']} / {hasil['ringkasan']['tidak_layak']}")
print(f"Entropy Total         : {hasil['ringkasan']['entropy_total']}")
print(f"Root (Gain Ratio)     : {root} (GR={hasil['ringkasan']['root_gain_ratio']})")
print("-" * 65)
print("📊 EVALUASI MODEL:")
print(f"   Akurasi            : {evaluasi['akurasi']*100:.2f}%")
print(f"   Cross-Val (5-fold) : {evaluasi['cross_val_mean']*100:.2f}%")
print(f"   Confusion Matrix   : {evaluasi['confusion_matrix']}")
print("-" * 65)
print("📄 Output: hasil_kip_lengkap.json")