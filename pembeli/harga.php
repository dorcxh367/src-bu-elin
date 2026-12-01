<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['peran']) || $_SESSION['peran'] != 'pembeli') {
    header("Location: ../index.php");
    exit;
}

$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : 'Semua';
$cari     = isset($_GET['cari']) ? mysqli_real_escape_string($conn, $_GET['cari']) : '';

$where = "WHERE 1=1";
if ($kategori != 'Semua') {
    $kat_esc = mysqli_real_escape_string($conn, $kategori);
    $where .= " AND kategori = '$kat_esc'";
}
if ($cari != '') {
    $where .= " AND nama_barang LIKE '%$cari%'";
}

$q_barang = mysqli_query($conn, "SELECT * FROM barang $where ORDER BY nama_barang ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Harga - SRC Bu Elin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f3f4f6; }
        .bg-src-red { background-color: #C8102E; }
        .text-src-red { color: #C8102E; }
    </style>
</head>
<body class="flex justify-center min-h-screen">

    <div class="w-full max-w-md bg-[#FFFBFB] min-h-screen shadow-xl flex flex-col justify-between pb-24">
        
        <div>
            <!-- Header Merah Pembeli -->
            <div class="bg-src-red pt-8 pb-6 px-5 rounded-b-[2rem] shadow-md">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center shadow">
                            <svg class="w-6 h-6 text-src-red" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 22V12h6v10" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-red-100 text-[11px]">Selamat datang</p>
                            <h1 class="text-white text-base font-bold">SRC Bu Elin</h1>
                        </div>
                    </div>
                    <a href="../logout.php" onclick="return confirm('Keluar dari halaman pembeli?')" class="bg-white/20 hover:bg-white/30 text-white text-xs font-semibold px-3.5 py-1.5 rounded-full transition">
                        Keluar
                    </a>
                </div>

                <!-- Search Bar -->
                <form method="GET">
                    <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori); ?>">
                    <div class="relative">
                        <input type="text" name="cari" value="<?= htmlspecialchars($cari); ?>" placeholder="Cari nama barang..."
                            class="w-full bg-white text-xs text-gray-700 pl-10 pr-4 py-3 rounded-xl shadow-sm focus:outline-none">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </form>
            </div>

            <!-- Filter Kategori -->
            <div class="px-5 mt-4 flex gap-2 overflow-x-auto pb-1">
                <?php 
                $list_kat = ['Semua', 'Sembako', 'Minuman', 'Mie & Snack'];
                foreach ($list_kat as $k): 
                ?>
                    <a href="?kategori=<?= urlencode($k); ?>"
                        class="px-4 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition <?= $kategori == $k ? 'bg-src-red text-white shadow' : 'bg-white text-gray-600 border border-gray-200 hover:border-red-200'; ?>">
                        <?= $k; ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Daftar Harga Barang -->
            <div class="px-5 mt-4 space-y-2.5">
                <?php if (mysqli_num_rows($q_barang) > 0): ?>
                    <?php while ($b = mysqli_fetch_assoc($q_barang)): ?>
                        <div class="bg-white p-3.5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-red-50 text-src-red flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-xs font-bold text-gray-800"><?= htmlspecialchars($b['nama_barang']); ?></h3>
                                    <div class="mt-1">
                                        <?php if ($b['stok'] == 0): ?>
                                            <span class="px-2 py-0.5 rounded-full bg-src-red text-white text-[10px] font-bold">✕ Habis</span>
                                        <?php elseif ($b['stok'] <= $b['stok_minimum']): ?>
                                            <span class="px-2 py-0.5 rounded-full bg-red-50 text-src-red border border-red-200 text-[10px] font-bold">● Terbatas</span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded-full bg-green-50 text-green-700 border border-green-200 text-[10px] font-bold">✓ Tersedia</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <p class="text-sm font-bold text-src-red shrink-0">Rp <?= number_format($b['harga_jual'], 0, ',', '.'); ?></p>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-xs text-gray-400 text-center py-8">Barang tidak ditemukan.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bottom Navigation Pembeli (Harga & Bantuan) -->
        <div class="fixed bottom-0 w-full max-w-md bg-white border-t border-gray-200 px-12 py-2.5 flex justify-around items-center z-20">
            <a href="harga.php" class="flex flex-col items-center text-src-red">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M17.707 9.293a1 1 0 010 1.414l-7 7a1 1 0 01-1.414 0l-7-7A.997.997 0 012 10V5a3 3 0 013-3h5c.256 0 .512.098.707.293l7 7zM5 6a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
                <span class="text-[10px] font-bold mt-1">Harga</span>
            </a>
            <a href="bantuan.php" class="flex flex-col items-center text-gray-400 hover:text-src-red">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                <span class="text-[10px] font-medium mt-1">Bantuan</span>
            </a>
        </div>

    </div>
</body>
</html>