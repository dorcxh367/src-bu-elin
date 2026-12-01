<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['peran']) || ($_SESSION['peran'] != 'pemilik' && $_SESSION['peran'] != 'pegawai')) {
    header("Location: ../index.php");
    exit;
}

$peran = $_SESSION['peran'];
$pesan = "";

// 1. Proses Tambah Barang Baru (Khusus Pemilik)
if (isset($_POST['tambah_barang']) && $peran == 'pemilik') {
    $kode  = mysqli_real_escape_string($conn, strtoupper($_POST['kode_barang']));
    $nama  = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    $kat   = mysqli_real_escape_string($conn, $_POST['kategori']);
    $sat   = mysqli_real_escape_string($conn, $_POST['satuan']);
    $harga = (int)$_POST['harga_jual'];
    $stok  = (int)$_POST['stok'];
    $min   = (int)$_POST['stok_minimum'];

    $cek = mysqli_query($conn, "SELECT * FROM barang WHERE kode_barang='$kode'");
    if (mysqli_num_rows($cek) > 0) {
        $pesan = "<div class='bg-red-50 text-red-700 text-xs p-3 rounded-xl mb-4'>Kode barang sudah terdaftar!</div>";
    } else {
        mysqli_query($conn, "INSERT INTO barang VALUES ('$kode', '$nama', '$kat', '$sat', $harga, $stok, $min)");
        $pesan = "<div class='bg-green-50 text-green-700 text-xs p-3 rounded-xl mb-4'>Barang baru berhasil ditambahkan!</div>";
    }
}

// 2. Proses Update Harga / Data Barang (Khusus Pemilik)
if (isset($_POST['edit_barang']) && $peran == 'pemilik') {
    $kode  = mysqli_real_escape_string($conn, $_POST['kode_barang']);
    $nama  = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    $harga = (int)$_POST['harga_jual'];
    $min   = (int)$_POST['stok_minimum'];

    mysqli_query($conn, "UPDATE barang SET nama_barang='$nama', harga_jual=$harga, stok_minimum=$min WHERE kode_barang='$kode'");
    $pesan = "<div class='bg-green-50 text-green-700 text-xs p-3 rounded-xl mb-4'>Data & harga barang diperbarui!</div>";
}

// 3. Proses Tombol Cepat (+) dan (-) Stok (Khusus Pemilik)
if (isset($_GET['aksi_stok']) && isset($_GET['kode']) && $peran == 'pemilik') {
    $kode = mysqli_real_escape_string($conn, $_GET['kode']);
    if ($_GET['aksi_stok'] == 'tambah') {
        mysqli_query($conn, "UPDATE barang SET stok = stok + 1 WHERE kode_barang='$kode'");
    } elseif ($_GET['aksi_stok'] == 'kurang') {
        mysqli_query($conn, "UPDATE barang SET stok = GREATEST(0, stok - 1) WHERE kode_barang='$kode'");
    }
    header("Location: stok.php");
    exit;
}

// Hitung jumlah tab filter
$c_semua   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM barang"))['c'];
$c_menipis = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM barang WHERE stok > 0 AND stok <= stok_minimum"))['c'];
$c_habis   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM barang WHERE stok = 0"))['c'];

// Filter Query
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'semua';
$cari   = isset($_GET['cari']) ? mysqli_real_escape_string($conn, $_GET['cari']) : '';

$where = "WHERE 1=1";
if ($filter == 'menipis') {
    $where .= " AND stok > 0 AND stok <= stok_minimum";
} elseif ($filter == 'habis') {
    $where .= " AND stok = 0";
}
if ($cari != '') {
    $where .= " AND (nama_barang LIKE '%$cari%' OR kode_barang LIKE '%$cari%')";
}

$q_barang = mysqli_query($conn, "SELECT * FROM barang $where ORDER BY nama_barang ASC");

// Kode otomatis untuk barang baru
$q_last = mysqli_query($conn, "SELECT kode_barang FROM barang ORDER BY kode_barang DESC LIMIT 1");
$last_kode = mysqli_fetch_assoc($q_last)['kode_barang'] ?? 'BRG000';
$num = (int)substr($last_kode, 3) + 1;
$next_kode = "BRG" . str_pad($num, 3, "0", STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Stok - SRC Bu Elin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f3f4f6; }
        .bg-src-red { background-color: #C8102E; }
        .text-src-red { color: #C8102E; }
    </style>
</head>
<body class="flex justify-center min-h-screen">

    <div class="w-full max-w-md bg-[#FFFBFB] min-h-screen shadow-xl flex flex-col justify-between pb-28 relative">
        
        <div>
            <!-- Header & Search Bar -->
            <div class="bg-src-red pt-8 pb-6 px-5 rounded-b-[2rem] shadow-md">
                <div class="flex items-center gap-3 mb-4">
                    <a href="dashboard.php" class="w-8 h-8 rounded-full bg-white/20 text-white flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </a>
                    <h1 class="text-white text-base font-bold"><?= (isset($_GET['mode']) && $_GET['mode']=='harga') ? 'Atur Harga & Barang' : 'Cek Stok'; ?></h1>
                </div>

                <form method="GET" action="">
                    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter); ?>">
                    <div class="relative">
                        <input type="text" name="cari" value="<?= htmlspecialchars($cari); ?>" placeholder="Cari nama barang..."
                            class="w-full bg-white text-xs text-gray-700 pl-10 pr-4 py-3 rounded-xl shadow-sm focus:outline-none">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </form>
            </div>

            <!-- Filter Pills (Semua, Menipis, Habis) -->
            <div class="px-5 mt-4 flex gap-2 overflow-x-auto">
                <a href="?filter=semua" class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap <?= $filter=='semua' ? 'bg-src-red text-white shadow' : 'bg-white text-gray-600 border border-gray-200'; ?>">
                    Semua <?= $c_semua; ?>
                </a>
                <a href="?filter=menipis" class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap <?= $filter=='menipis' ? 'bg-src-red text-white shadow' : 'bg-white text-gray-600 border border-gray-200'; ?>">
                    Menipis <?= $c_menipis; ?>
                </a>
                <a href="?filter=habis" class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap <?= $filter=='habis' ? 'bg-src-red text-white shadow' : 'bg-white text-gray-600 border border-gray-200'; ?>">
                    Habis <?= $c_habis; ?>
                </a>
            </div>

            <!-- Daftar Barang -->
            <div class="px-5 mt-4 space-y-3">
                <?= $pesan; ?>

                <?php while ($b = mysqli_fetch_assoc($q_barang)): 
                    // Hitung persentase progress bar stok
                    $max_bar = max($b['stok_minimum'] * 2, 10);
                    $persen = min(100, ($b['stok'] / $max_bar) * 100);
                ?>
                <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100">
                    <div class="flex justify-between items-start">
                        <div>
                            <h3 class="text-sm font-bold text-gray-800"><?= htmlspecialchars($b['nama_barang']); ?></h3>
                            <p class="text-[11px] text-gray-400 mt-0.5">
                                Sisa <?= $b['stok']; ?> · Min <?= $b['stok_minimum']; ?> · <span class="text-gray-600 font-semibold">Rp <?= number_format($b['harga_jual'], 0, ',', '.'); ?></span>
                            </p>
                        </div>

                        <?php if ($b['stok'] == 0): ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-src-red text-white text-[10px] font-bold">✕ Habis</span>
                        <?php elseif ($b['stok'] <= $b['stok_minimum']): ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-red-50 text-src-red border border-red-200 text-[10px] font-bold">● Menipis</span>
                        <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-green-50 text-green-700 border border-green-200 text-[10px] font-bold">✓ Aman</span>
                        <?php endif; ?>
                    </div>

                    <div class="flex items-center justify-between mt-3 gap-4">
                        <!-- Progress Bar Merah -->
                        <div class="w-full bg-gray-100 h-1.5 rounded-full overflow-hidden">
                            <div class="bg-src-red h-full rounded-full" style="width: <?= $persen; ?>%"></div>
                        </div>

                        <!-- Kontrol Stok (+) (-) & Edit Harga (Khusus Pemilik) -->
                        <?php if ($peran == 'pemilik'): ?>
                        <div class="flex items-center gap-2 shrink-0">
                            <button onclick="bukaModalEdit('<?= $b['kode_barang']; ?>', '<?= htmlspecialchars($b['nama_barang'], ENT_QUOTES); ?>', <?= $b['harga_jual']; ?>, <?= $b['stok_minimum']; ?>)"
                                class="text-[10px] text-gray-500 underline mr-1 hover:text-src-red">Edit</button>
                            <a href="?aksi_stok=kurang&kode=<?= $b['kode_barang']; ?>" class="w-7 h-7 rounded-full border border-red-200 text-src-red flex items-center justify-center font-bold text-sm hover:bg-red-50">-</a>
                            <span class="text-xs font-bold text-gray-800 w-5 text-center"><?= $b['stok']; ?></span>
                            <a href="?aksi_stok=tambah&kode=<?= $b['kode_barang']; ?>" class="w-7 h-7 rounded-full border border-red-200 text-src-red flex items-center justify-center font-bold text-sm hover:bg-red-50">+</a>
                        </div>
                        <?php else: ?>
                        <span class="text-xs font-bold text-gray-700 shrink-0">Stok: <?= $b['stok']; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Floating Button (+ Barang Baru) Khusus Pemilik -->
        <?php if ($peran == 'pemilik'): ?>
        <div class="fixed bottom-20 w-full max-w-md px-5 flex justify-end pointer-events-none z-20">
            <button onclick="document.getElementById('modalTambah').classList.remove('hidden')"
                class="pointer-events-auto bg-src-red hover:bg-red-800 text-white text-xs font-bold px-4 py-3 rounded-full shadow-lg flex items-center gap-1.5 transition">
                <span class="text-base leading-none">+</span> Barang Baru
            </button>
        </div>
        <?php endif; ?>

        <!-- Bottom Navigation -->
        <div class="fixed bottom-0 w-full max-w-md bg-white border-t border-gray-200 px-6 py-2.5 flex justify-between items-center z-20">
            <a href="dashboard.php" class="flex flex-col items-center text-gray-400 hover:text-src-red">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span class="text-[10px] font-medium mt-1">Beranda</span>
            </a>
            <a href="stok.php" class="flex flex-col items-center text-src-red">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M4 3a2 2 0 100 4h12a2 2 0 100-4H4z"/><path fill-rule="evenodd" d="M3 8h14v7a2 2 0 01-2 2H5a2 2 0 01-2-2V8zm5 3a1 1 0 011-1h2a1 1 0 110 2H9a1 1 0 01-1-1z" clip-rule="evenodd"/></svg>
                <span class="text-[10px] font-bold mt-1">Stok</span>
            </a>
            <a href="penjualan.php" class="flex flex-col items-center text-gray-400 hover:text-src-red">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                <span class="text-[10px] font-medium mt-1">Kasir</span>
            </a>
            <a href="../logout.php" class="flex flex-col items-center text-gray-400 hover:text-src-red">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span class="text-[10px] font-medium mt-1">Keluar</span>
            </a>
        </div>

        <!-- Modal Tambah Barang Baru -->
        <div id="modalTambah" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
            <div class="bg-white w-full max-w-sm rounded-3xl p-5 shadow-xl">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-bold text-gray-800">Tambah Barang Baru</h3>
                    <button onclick="document.getElementById('modalTambah').classList.add('hidden')" class="text-gray-400 font-bold text-lg">&times;</button>
                </div>
                <form method="POST" class="space-y-3">
                    <div>
                        <label class="text-[11px] font-semibold text-gray-600">Kode Barang</label>
                        <input type="text" name="kode_barang" value="<?= $next_kode; ?>" required class="w-full px-3 py-2 text-xs border rounded-xl bg-gray-50">
                    </div>
                    <div>
                        <label class="text-[11px] font-semibold text-gray-600">Nama Barang</label>
                        <input type="text" name="nama_barang" required placeholder="Contoh: Tepung Terigu 1 kg" class="w-full px-3 py-2 text-xs border rounded-xl">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[11px] font-semibold text-gray-600">Kategori</label>
                            <select name="kategori" class="w-full px-3 py-2 text-xs border rounded-xl">
                                <option value="Sembako">Sembako</option>
                                <option value="Minuman">Minuman</option>
                                <option value="Mie & Snack">Mie & Snack</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-[11px] font-semibold text-gray-600">Satuan</label>
                            <input type="text" name="satuan" required placeholder="kg / btl / pcs" class="w-full px-3 py-2 text-xs border rounded-xl">
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="text-[11px] font-semibold text-gray-600">Harga Jual</label>
                            <input type="number" name="harga_jual" required placeholder="15000" class="w-full px-3 py-2 text-xs border rounded-xl">
                        </div>
                        <div>
                            <label class="text-[11px] font-semibold text-gray-600">Stok Awal</label>
                            <input type="number" name="stok" required value="10" class="w-full px-3 py-2 text-xs border rounded-xl">
                        </div>
                        <div>
                            <label class="text-[11px] font-semibold text-gray-600">Batas Min</label>
                            <input type="number" name="stok_minimum" required value="5" class="w-full px-3 py-2 text-xs border rounded-xl">
                        </div>
                    </div>
                    <button type="submit" name="tambah_barang" class="w-full bg-src-red text-white text-xs font-bold py-3 rounded-xl mt-2">Simpan Barang</button>
                </form>
            </div>
        </div>

        <!-- Modal Edit Harga & Barang -->
        <div id="modalEdit" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
            <div class="bg-white w-full max-w-sm rounded-3xl p-5 shadow-xl">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-bold text-gray-800">Atur Harga & Batas Minimum</h3>
                    <button onclick="document.getElementById('modalEdit').classList.add('hidden')" class="text-gray-400 font-bold text-lg">&times;</button>
                </div>
                <form method="POST" class="space-y-3">
                    <input type="hidden" name="kode_barang" id="edit_kode">
                    <div>
                        <label class="text-[11px] font-semibold text-gray-600">Nama Barang</label>
                        <input type="text" name="nama_barang" id="edit_nama" required class="w-full px-3 py-2 text-xs border rounded-xl">
                    </div>
                    <div>
                        <label class="text-[11px] font-semibold text-gray-600">Harga Jual (Rp)</label>
                        <input type="number" name="harga_jual" id="edit_harga" required class="w-full px-3 py-2 text-xs border rounded-xl">
                    </div>
                    <div>
                        <label class="text-[11px] font-semibold text-gray-600">Batas Stok Minimum</label>
                        <input type="number" name="stok_minimum" id="edit_min" required class="w-full px-3 py-2 text-xs border rounded-xl">
                    </div>
                    <button type="submit" name="edit_barang" class="w-full bg-src-red text-white text-xs font-bold py-3 rounded-xl mt-2">Simpan Perubahan</button>
                </form>
            </div>
        </div>

    </div>

    <script>
        function bukaModalEdit(kode, nama, harga, min) {
            document.getElementById('edit_kode').value = kode;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_harga').value = harga;
            document.getElementById('edit_min').value = min;
            document.getElementById('modalEdit').classList.remove('hidden');
        }
    </script>
</body>
</html>