<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['peran']) || $_SESSION['peran'] != 'pembeli') {
    header("Location: ../index.php");
    exit;
}

$terpanggil = false;

if (isset($_POST['panggil_penjaga'])) {
    $waktu = date('Y-m-d H:i:s');
    mysqli_query($conn, "INSERT INTO panggilan_bantuan (waktu, status) VALUES ('$waktu', 'menunggu')");
    $terpanggil = true;
}

// Ambil daftar barang habis & terbatas hari ini
$q_habis = mysqli_query($conn, "SELECT * FROM barang WHERE stok <= stok_minimum ORDER BY stok ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bantuan Pembeli - SRC Bu Elin</title>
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
            <div class="bg-src-red pt-8 pb-6 px-5 rounded-b-[2rem] shadow-md flex items-center gap-3">
                <a href="harga.php" class="w-8 h-8 rounded-full bg-white/20 text-white flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </a>
                <h1 class="text-white text-base font-bold">Bantuan</h1>
            </div>

            <div class="px-5 mt-5">
                <!-- Card Panggil Penjaga -->
                <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm text-center">
                    <div class="w-14 h-14 rounded-full bg-red-50 text-src-red flex items-center justify-center mx-auto mb-3">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                    </div>
                    <h2 class="text-base font-bold text-gray-800">Butuh dilayani?</h2>
                    <p class="text-xs text-gray-500 mt-1 mb-5 leading-relaxed">
                        Tekan tombol di bawah jika tidak ada penjaga di warung. Pengelola akan menerima pemberitahuan.
                    </p>

                    <form method="POST">
                        <button type="submit" name="panggil_penjaga"
                            class="w-full bg-src-red hover:bg-red-800 text-white text-xs font-bold py-3.5 rounded-xl shadow-md flex items-center justify-center gap-2 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            Panggil Penjaga
                        </button>
                    </form>

                    <?php if ($terpanggil): ?>
                        <div class="mt-4 bg-red-50 border border-red-200 rounded-2xl p-3 flex items-center gap-3 text-left">
                            <div class="w-6 h-6 rounded-full bg-src-red text-white flex items-center justify-center shrink-0 text-xs font-bold">✓</div>
                            <div>
                                <p class="text-xs font-bold text-src-red">Penjaga sudah dipanggil.</p>
                                <p class="text-[11px] text-gray-600">Mohon tunggu sebentar.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Section Barang Habis Hari Ini -->
                <div class="flex justify-between items-center mt-6 mb-3">
                    <h3 class="text-xs font-bold text-gray-800">Barang habis hari ini</h3>
                    <span class="text-[10px] text-gray-400">Diperbarui <?= date('H.i'); ?></span>
                </div>

                <div class="space-y-2.5">
                    <?php while ($h = mysqli_fetch_assoc($q_habis)): ?>
                        <div class="bg-white p-3.5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-red-50 text-src-red flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                    </svg>
                                </div>
                                <span class="text-xs font-bold text-gray-800"><?= htmlspecialchars($h['nama_barang']); ?></span>
                            </div>
                            <?php if ($h['stok'] == 0): ?>
                                <span class="px-2.5 py-1 rounded-full bg-src-red text-white text-[10px] font-bold">✕ Habis</span>
                            <?php else: ?>
                                <span class="px-2.5 py-1 rounded-full bg-red-50 text-src-red border border-red-200 text-[10px] font-bold">● Terbatas</span>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>

                <p class="text-center text-[10px] text-gray-400 mt-5">Diambil dari papan "barang habis hari ini" pengelola.</p>
            </div>
        </div>

        <!-- Bottom Navigation Pembeli -->
        <div class="fixed bottom-0 w-full max-w-md bg-white border-t border-gray-200 px-12 py-2.5 flex justify-around items-center z-20">
            <a href="harga.php" class="flex flex-col items-center text-gray-400 hover:text-src-red">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                <span class="text-[10px] font-medium mt-1">Harga</span>
            </a>
            <a href="bantuan.php" class="flex flex-col items-center text-src-red">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a6 6 0 00-6 6v3.586l-.707.707A1 1 0 004 14h12a1 1 0 00.707-1.707L16 11.586V8a6 6 0 00-6-6zM10 18a3 3 0 01-3-3h6a3 3 0 01-3 3z"/></svg>
                <span class="text-[10px] font-bold mt-1">Bantuan</span>
            </a>
        </div>

    </div>
</body>
</html>