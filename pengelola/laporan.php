<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['peran']) || ($_SESSION['peran'] != 'pemilik' && $_SESSION['peran'] != 'pegawai')) {
    header("Location: ../index.php");
    exit;
}

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'penjualan';
$tgl_awal  = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-01');
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-d');

// Query Laporan Penjualan
$q_penjualan = mysqli_query($conn, "SELECT * FROM penjualan WHERE DATE(tanggal) BETWEEN '$tgl_awal' AND '$tgl_akhir' ORDER BY tanggal DESC");
$total_omzet = 0;

// Query Laporan Persediaan (Stok saat ini + total masuk + total keluar di periode tsb)
$q_persediaan = mysqli_query($conn, "
    SELECT b.kode_barang, b.nama_barang, b.satuan, b.stok, b.stok_minimum,
        COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE kode_barang=b.kode_barang AND tanggal BETWEEN '$tgl_awal' AND '$tgl_akhir'), 0) AS total_masuk,
        COALESCE((SELECT SUM(dp.jumlah) FROM detail_penjualan dp JOIN penjualan p ON dp.id_penjualan=p.id_penjualan WHERE dp.kode_barang=b.kode_barang AND DATE(p.tanggal) BETWEEN '$tgl_awal' AND '$tgl_akhir'), 0) AS total_keluar
    FROM barang b
    ORDER BY b.nama_barang ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rekap - SRC Bu Elin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f3f4f6; }
        .bg-src-red { background-color: #C8102E; }
        .text-src-red { color: #C8102E; }
    </style>
</head>
<body class="flex justify-center min-h-screen">
    <div class="w-full max-w-md bg-[#FFFBFB] min-h-screen shadow-xl pb-20">
        
        <div class="bg-src-red pt-8 pb-6 px-5 rounded-b-[2rem] shadow-md flex items-center gap-3">
            <a href="dashboard.php" class="w-8 h-8 rounded-full bg-white/20 text-white flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <h1 class="text-white text-base font-bold">Laporan Rekapitulasi</h1>
        </div>

        <div class="px-5 mt-5">
            <!-- Switch Tab Laporan Penjualan / Laporan Persediaan -->
            <div class="grid grid-cols-2 bg-red-50 p-1 rounded-full mb-4">
                <a href="?tab=penjualan&tgl_awal=<?= $tgl_awal; ?>&tgl_akhir=<?= $tgl_akhir; ?>"
                    class="py-2 text-center text-xs font-bold rounded-full <?= $tab=='penjualan' ? 'bg-src-red text-white shadow' : 'text-gray-600'; ?>">
                    Laporan Penjualan
                </a>
                <a href="?tab=persediaan&tgl_awal=<?= $tgl_awal; ?>&tgl_akhir=<?= $tgl_akhir; ?>"
                    class="py-2 text-center text-xs font-bold rounded-full <?= $tab=='persediaan' ? 'bg-src-red text-white shadow' : 'text-gray-600'; ?>">
                    Laporan Persediaan
                </a>
            </div>

            <!-- Filter Rentang Tanggal -->
            <form method="GET" class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm mb-4">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($tab); ?>">
                <div class="grid grid-cols-2 gap-2 mb-3">
                    <div>
                        <label class="text-[10px] font-bold text-gray-500">Dari Tanggal</label>
                        <input type="date" name="tgl_awal" value="<?= $tgl_awal; ?>" class="w-full px-2.5 py-2 text-xs border rounded-xl mt-0.5">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-gray-500">Sampai Tanggal</label>
                        <input type="date" name="tgl_akhir" value="<?= $tgl_akhir; ?>" class="w-full px-2.5 py-2 text-xs border rounded-xl mt-0.5">
                    </div>
                </div>
                <button type="submit" class="w-full bg-src-red text-white text-xs font-bold py-2.5 rounded-xl">Tampilkan Laporan</button>
            </form>

            <?php if ($tab == 'penjualan'): ?>
                <!-- Hasil Laporan Penjualan -->
                <div class="space-y-2.5">
                    <?php if (mysqli_num_rows($q_penjualan) > 0): ?>
                        <?php while ($p = mysqli_fetch_assoc($q_penjualan)): 
                            $total_omzet += $p['total_bayar'];
                        ?>
                            <div class="bg-white p-3.5 rounded-2xl border border-gray-100 shadow-sm flex justify-between items-center">
                                <div>
                                    <p class="text-xs font-bold text-gray-800"><?= $p['id_penjualan']; ?></p>
                                    <p class="text-[10px] text-gray-400"><?= date('d M Y, H:i', strtotime($p['tanggal'])); ?> WIB</p>
                                </div>
                                <span class="text-xs font-bold text-src-red">Rp <?= number_format($p['total_bayar'], 0, ',', '.'); ?></span>
                            </div>
                        <?php endwhile; ?>

                        <div class="bg-red-50 border border-red-200 p-4 rounded-2xl flex justify-between items-center mt-4">
                            <span class="text-xs font-bold text-gray-700">Total Pendapatan</span>
                            <span class="text-base font-bold text-src-red">Rp <?= number_format($total_omzet, 0, ',', '.'); ?></span>
                        </div>
                    <?php else: ?>
                        <div class="bg-white p-6 rounded-2xl border border-gray-100 text-center text-xs text-gray-400">
                            Tidak ada data transaksi pada rentang tanggal tersebut.
                        </div>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <!-- Hasil Laporan Persediaan -->
                <div class="space-y-2.5">
                    <?php while ($s = mysqli_fetch_assoc($q_persediaan)): ?>
                        <div class="bg-white p-3.5 rounded-2xl border border-gray-100 shadow-sm">
                            <div class="flex justify-between items-center mb-1.5">
                                <h3 class="text-xs font-bold text-gray-800"><?= htmlspecialchars($s['nama_barang']); ?></h3>
                                <span class="text-xs font-bold text-src-red">Sisa: <?= $s['stok']; ?> <?= $s['satuan']; ?></span>
                            </div>
                            <div class="flex gap-4 text-[11px] text-gray-500">
                                <span>Masuk: <b class="text-green-600">+<?= $s['total_masuk']; ?></b></span>
                                <span>Terjual: <b class="text-amber-600">-<?= $s['total_keluar']; ?></b></span>
                                <span>Batas Min: <b><?= $s['stok_minimum']; ?></b></span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</body>
</html>