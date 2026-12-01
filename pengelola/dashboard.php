<?php
session_start();
include '../config/koneksi.php';

// Proteksi halaman: hanya pemilik atau pegawai yang bisa masuk
if (!isset($_SESSION['peran']) || ($_SESSION['peran'] != 'pemilik' && $_SESSION['peran'] != 'pegawai')) {
    header("Location: ../index.php");
    exit;
}

$nama_user = $_SESSION['nama_lengkap'];
$peran_user = $_SESSION['peran'];
// Ambil inisial nama (misal: Pak Soleh -> PS)
$words = explode(" ", $nama_user);
$inisial = "";
foreach ($words as $w) {
    $inisial .= strtoupper($w[0]);
}
$inisial = substr($inisial, 0, 2);

// Tandai panggilan penjaga selesai jika tombol diklik
if (isset($_GET['selesai_panggilan'])) {
    $id_p = (int)$_GET['selesai_panggilan'];
    mysqli_query($conn, "UPDATE panggilan_bantuan SET status='selesai' WHERE id_panggilan=$id_p");
    header("Location: dashboard.php");
    exit;
}

// Query Statistik Barang
$q_total = mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang");
$total_barang = mysqli_fetch_assoc($q_total)['total'];

$q_menipis = mysqli_query($conn, "SELECT COUNT(*) AS menipis FROM barang WHERE stok > 0 AND stok <= stok_minimum");
$total_menipis = mysqli_fetch_assoc($q_menipis)['menipis'];

$q_habis = mysqli_query($conn, "SELECT COUNT(*) AS habis FROM barang WHERE stok = 0");
$total_habis = mysqli_fetch_assoc($q_habis)['habis'];

// Query Daftar Barang "Perlu dibeli ulang" (Habis & Menipis)
$q_perlu_beli = mysqli_query($conn, "SELECT * FROM barang WHERE stok <= stok_minimum ORDER BY stok ASC LIMIT 5");

// Query Notifikasi Panggilan Penjaga dari Pembeli
$q_panggilan = mysqli_query($conn, "SELECT * FROM panggilan_bantuan WHERE status='menunggu' ORDER BY waktu DESC");
$jumlah_panggilan = mysqli_num_rows($q_panggilan);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Pengelola - SRC Bu Elin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f3f4f6; }
        .bg-src-red { background-color: #C8102E; }
        .text-src-red { color: #C8102E; }
    </style>
</head>
<body class="flex justify-center min-h-screen">

    <div class="w-full max-w-md bg-[#FFFBFB] min-h-screen shadow-xl flex flex-col justify-between pb-24 relative">
        
        <!-- Header Merah & Kartu Ringkasan -->
        <div>
            <div class="bg-src-red pt-8 pb-20 px-6 rounded-b-[2rem] shadow-md">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-full bg-white/20 border border-white/40 text-white font-bold flex items-center justify-center text-sm">
                            <?= $inisial; ?>
                        </div>
                        <div>
                            <p class="text-red-100 text-[11px] capitalize">Pengelola (<?= $peran_user; ?>)</p>
                            <h1 class="text-white text-base font-bold">Halo, <?= htmlspecialchars($nama_user); ?></h1>
                        </div>
                    </div>
                    <!-- Tombol Notifikasi Panggilan Pembeli -->
                    <button onclick="document.getElementById('modalNotif').classList.toggle('hidden')" class="relative w-10 h-10 rounded-full bg-white/15 flex items-center justify-center text-white hover:bg-white/25 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <?php if ($jumlah_panggilan > 0): ?>
                            <span class="absolute -top-1 -right-1 bg-yellow-400 text-red-900 text-[10px] font-bold w-5 h-5 rounded-full flex items-center justify-center animate-bounce">
                                <?= $jumlah_panggilan; ?>
                            </span>
                        <?php endif; ?>
                    </button>
                </div>
            </div>

            <!-- 3 Kartu Statistik (Total Barang, Menipis, Habis) -->
            <div class="px-5 -mt-14">
                <div class="grid grid-cols-3 gap-3">
                    <div class="bg-white p-3.5 rounded-2xl shadow-md border border-gray-100">
                        <p class="text-[11px] text-gray-500 font-medium">Total barang</p>
                        <p class="text-2xl font-bold text-gray-800 mt-1"><?= $total_barang; ?></p>
                    </div>
                    <div class="bg-red-50 p-3.5 rounded-2xl shadow-md border border-red-100">
                        <p class="text-[11px] text-src-red font-medium">Menipis</p>
                        <p class="text-2xl font-bold text-src-red mt-1"><?= $total_menipis; ?></p>
                    </div>
                    <div class="bg-src-red p-3.5 rounded-2xl shadow-md text-white">
                        <p class="text-[11px] text-red-100 font-medium">Habis</p>
                        <p class="text-2xl font-bold mt-1"><?= $total_habis; ?></p>
                    </div>
                </div>
            </div>

            <!-- Alert Panggilan Pembeli Jika Ada -->
            <?php if ($jumlah_panggilan > 0): ?>
            <div class="px-5 mt-4">
                <div class="bg-amber-50 border border-amber-300 rounded-2xl p-3.5 flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-ping"></span>
                        <div>
                            <p class="text-xs font-bold text-amber-900">Pembeli Memanggil Penjaga!</p>
                            <p class="text-[11px] text-amber-700"><?= $jumlah_panggilan; ?> permintaan bantuan menunggu</p>
                        </div>
                    </div>
                    <button onclick="document.getElementById('modalNotif').classList.remove('hidden')" class="text-xs font-bold text-amber-900 underline">Lihat</button>
                </div>
            </div>
            <?php endif; ?>

            <!-- Section: Perlu dibeli ulang (Warning Stok Menipis) -->
            <div class="px-5 mt-6">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-bold text-gray-800">Perlu dibeli ulang</h2>
                    <a href="belanja_ulang.php" class="text-xs font-semibold text-src-red hover:underline">Lihat semua</a>
                </div>

                <div class="space-y-2.5">
                    <?php if (mysqli_num_rows($q_perlu_beli) > 0): ?>
                        <?php while ($item = mysqli_fetch_assoc($q_perlu_beli)): ?>
                            <div class="bg-white p-3.5 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-red-50 text-src-red flex items-center justify-center">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-xs font-bold text-gray-800"><?= htmlspecialchars($item['nama_barang']); ?></h3>
                                        <p class="text-[11px] text-gray-400 mt-0.5">Sisa <?= $item['stok']; ?> · Min <?= $item['stok_minimum']; ?></p>
                                    </div>
                                </div>
                                <?php if ($item['stok'] == 0): ?>
                                    <span class="px-2.5 py-1 rounded-full bg-src-red text-white text-[10px] font-bold flex items-center gap-1">
                                        ✕ Habis
                                    </span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 rounded-full bg-red-50 text-src-red border border-red-200 text-[10px] font-bold">
                                        ● Menipis
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="bg-green-50 text-green-700 text-xs p-4 rounded-2xl text-center">
                            Semua stok barang dalam kondisi aman!
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Section: Menu Cepat (Sinkron Mockup + Fitur UML) -->
            <div class="px-5 mt-6">
                <h2 class="text-sm font-bold text-gray-800 mb-3">Menu cepat</h2>
                <div class="grid grid-cols-2 gap-3">
                    
                    <a href="stok.php" class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center hover:border-red-200 transition">
                        <div class="w-10 h-10 rounded-full bg-red-50 text-src-red flex items-center justify-center mb-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <span class="text-xs font-bold text-gray-700">Cek Stok</span>
                    </a>

                    <a href="barang_masuk.php" class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center hover:border-red-200 transition">
                        <div class="w-10 h-10 rounded-full bg-red-50 text-src-red flex items-center justify-center mb-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                        </div>
                        <span class="text-xs font-bold text-gray-700">Catat Barang Masuk</span>
                    </a>

                    <a href="belanja_ulang.php" class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center hover:border-red-200 transition">
                        <div class="w-10 h-10 rounded-full bg-red-50 text-src-red flex items-center justify-center mb-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        </div>
                        <span class="text-xs font-bold text-gray-700">Belanja Ulang</span>
                    </a>

                    <a href="penjualan.php" class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center hover:border-red-200 transition">
                        <div class="w-10 h-10 rounded-full bg-red-50 text-src-red flex items-center justify-center mb-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <span class="text-xs font-bold text-gray-700">Kasir / Penjualan</span>
                    </a>

                    <a href="stok.php?mode=harga" class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center hover:border-red-200 transition">
                        <div class="w-10 h-10 rounded-full bg-red-50 text-src-red flex items-center justify-center mb-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                            </svg>
                        </div>
                        <span class="text-xs font-bold text-gray-700">Atur Harga</span>
                    </a>

                    <a href="laporan.php" class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center hover:border-red-200 transition">
                        <div class="w-10 h-10 rounded-full bg-red-50 text-src-red flex items-center justify-center mb-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <span class="text-xs font-bold text-gray-700">Laporan Rekap</span>
                    </a>

                </div>
            </div>
        </div>

        <!-- Bottom Navigation Bar (Persis Mockup) -->
        <div class="fixed bottom-0 w-full max-w-md bg-white border-t border-gray-200 px-6 py-2.5 flex justify-between items-center z-20">
            <a href="dashboard.php" class="flex flex-col items-center text-src-red">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/></svg>
                <span class="text-[10px] font-bold mt-1">Beranda</span>
            </a>
            <a href="stok.php" class="flex flex-col items-center text-gray-400 hover:text-src-red">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span class="text-[10px] font-medium mt-1">Stok</span>
            </a>
            <a href="penjualan.php" class="flex flex-col items-center text-gray-400 hover:text-src-red">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                <span class="text-[10px] font-medium mt-1">Kasir</span>
            </a>
            <a href="../logout.php" onclick="return confirm('Keluar dari akun pengelola?')" class="flex flex-col items-center text-gray-400 hover:text-src-red">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span class="text-[10px] font-medium mt-1">Keluar</span>
            </a>
        </div>

        <!-- Modal Notifikasi Panggilan Penjaga -->
        <div id="modalNotif" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
            <div class="bg-white w-full max-w-sm rounded-3xl p-5 shadow-xl">
                <div class="flex justify-between items-center mb-3">
                    <h3 class="text-sm font-bold text-gray-800">Notifikasi Bantuan Pembeli</h3>
                    <button onclick="document.getElementById('modalNotif').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-lg font-bold">&times;</button>
                </div>
                <?php if ($jumlah_panggilan > 0): ?>
                    <div class="space-y-2.5 max-h-60 overflow-y-auto">
                        <?php mysqli_data_seek($q_panggilan, 0); while ($p = mysqli_fetch_assoc($q_panggilan)): ?>
                            <div class="bg-red-50 p-3 rounded-xl flex justify-between items-center">
                                <div>
                                    <p class="text-xs font-bold text-gray-800">Pembeli butuh dilayani</p>
                                    <p class="text-[10px] text-gray-500">Pukul <?= date('H:i', strtotime($p['waktu'])); ?> WIB</p>
                                </div>
                                <a href="?selesai_panggilan=<?= $p['id_panggilan']; ?>" class="bg-src-red text-white text-[10px] font-bold px-3 py-1.5 rounded-lg">Layani</a>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-xs text-gray-500 text-center py-6">Tidak ada panggilan baru dari pembeli.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</body>
</html>