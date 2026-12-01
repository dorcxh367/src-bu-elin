<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['peran']) || ($_SESSION['peran'] != 'pemilik' && $_SESSION['peran'] != 'pegawai')) {
    header("Location: ../index.php");
    exit;
}

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

$pesan = "";
$struk_transaksi = null;

// 1. Tambah Item ke Keranjang Belanja (Cek Stok Otomatis)
if (isset($_POST['tambah_item'])) {
    $kode = mysqli_real_escape_string($conn, $_POST['kode_barang']);
    $qty  = (int)$_POST['jumlah'];

    $q_brg = mysqli_query($conn, "SELECT * FROM barang WHERE kode_barang='$kode'");
    if ($brg = mysqli_fetch_assoc($q_brg)) {
        $qty_sekarang = isset($_SESSION['keranjang'][$kode]) ? $_SESSION['keranjang'][$kode]['jumlah'] : 0;
        if (($qty_sekarang + $qty) > $brg['stok']) {
            $pesan = "<div class='bg-red-50 border border-red-200 text-red-700 text-xs p-3 rounded-xl mb-3'>Stok <b>{$brg['nama_barang']}</b> tidak mencukupi! Sisa stok: {$brg['stok']}.</div>";
        } elseif ($qty > 0) {
            $_SESSION['keranjang'][$kode] = [
                'kode_barang'  => $brg['kode_barang'],
                'nama_barang'  => $brg['nama_barang'],
                'harga_satuan' => $brg['harga_jual'],
                'jumlah'       => $qty_sekarang + $qty
            ];
        }
    }
}

// 2. Hapus Item dari Keranjang
if (isset($_GET['hapus_item'])) {
    $kode_hapus = $_GET['hapus_item'];
    unset($_SESSION['keranjang'][$kode_hapus]);
    header("Location: penjualan.php");
    exit;
}

// Hitung Total Pembayaran
$total_bayar = 0;
foreach ($_SESSION['keranjang'] as $item) {
    $total_bayar += $item['harga_satuan'] * $item['jumlah'];
}

// 3. Simpan Transaksi, Kurangi Stok, & Siapkan Struk
if (isset($_POST['simpan_transaksi']) && !empty($_SESSION['keranjang'])) {
    $nominal_bayar = (int)$_POST['nominal_bayar'];

    if ($nominal_bayar < $total_bayar) {
        $pesan = "<div class='bg-red-50 border border-red-200 text-red-700 text-xs p-3 rounded-xl mb-3'>Nominal uang bayar kurang dari total belanja!</div>";
    } else {
        $id_penjualan = "TRX" . date("YmdHis");
        $tanggal      = date("Y-m-d H:i:s");
        $kembalian    = $nominal_bayar - $total_bayar;

        // Simpan ke tabel penjualan
        mysqli_query($conn, "INSERT INTO penjualan (id_penjualan, tanggal, total_bayar, nominal_bayar, kembalian) VALUES ('$id_penjualan', '$tanggal', $total_bayar, $nominal_bayar, $kembalian)");

        // Simpan detail penjualan & kurangi stok otomatis
        $items_struk = $_SESSION['keranjang'];
        foreach ($items_struk as $item) {
            $kd  = $item['kode_barang'];
            $jml = $item['jumlah'];
            $hrg = $item['harga_satuan'];
            $sub = $hrg * $jml;

            mysqli_query($conn, "INSERT INTO detail_penjualan (id_penjualan, kode_barang, jumlah, harga_satuan, subtotal) VALUES ('$id_penjualan', '$kd', $jml, $hrg, $sub)");
            mysqli_query($conn, "UPDATE barang SET stok = stok - $jml WHERE kode_barang = '$kd'");
        }

        // Data untuk cetak struk
        $struk_transaksi = [
            'id'        => $id_penjualan,
            'tanggal'   => $tanggal,
            'kasir'     => $_SESSION['nama_lengkap'],
            'items'     => $items_struk,
            'total'     => $total_bayar,
            'bayar'     => $nominal_bayar,
            'kembalian' => $kembalian
        ];

        // Kosongkan keranjang
        $_SESSION['keranjang'] = [];
        $total_bayar = 0;
    }
}

$q_barang = mysqli_query($conn, "SELECT * FROM barang WHERE stok > 0 ORDER BY nama_barang ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir Penjualan - SRC Bu Elin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f3f4f6; }
        .bg-src-red { background-color: #C8102E; }
        .text-src-red { color: #C8102E; }
        @media print {
            body * { visibility: hidden; }
            #areaStruk, #areaStruk * { visibility: visible; }
            #areaStruk { position: fixed; left: 0; top: 0; width: 100%; box-shadow: none; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="flex justify-center min-h-screen">
    <div class="w-full max-w-md bg-[#FFFBFB] min-h-screen shadow-xl pb-24">
        
        <div class="bg-src-red pt-8 pb-6 px-5 rounded-b-[2rem] shadow-md flex items-center gap-3">
            <a href="dashboard.php" class="w-8 h-8 rounded-full bg-white/20 text-white flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <h1 class="text-white text-base font-bold">Transaksi Penjualan (Kasir)</h1>
        </div>

        <div class="px-5 mt-5">
            <?= $pesan; ?>

            <!-- Form Tambah Barang ke Keranjang -->
            <div class="bg-white p-4 rounded-3xl shadow-sm border border-gray-100 mb-4">
                <form method="POST" class="space-y-3">
                    <div>
                        <label class="block text-[11px] font-bold text-gray-700 mb-1">Pilih Barang</label>
                        <select name="kode_barang" required class="w-full px-3 py-2.5 text-xs border border-gray-200 rounded-xl focus:outline-none focus:border-red-600">
                            <option value="">-- Pilih Barang Tersedia --</option>
                            <?php while ($b = mysqli_fetch_assoc($q_barang)): ?>
                                <option value="<?= $b['kode_barang']; ?>">
                                    <?= htmlspecialchars($b['nama_barang']); ?> - Rp <?= number_format($b['harga_jual'], 0, ',', '.'); ?> (Stok: <?= $b['stok']; ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <input type="number" name="jumlah" value="1" min="1" required class="w-24 px-3 py-2.5 text-xs border border-gray-200 rounded-xl text-center font-bold">
                        <button type="submit" name="tambah_item" class="flex-1 bg-red-50 text-src-red border border-red-200 hover:bg-red-100 text-xs font-bold py-2.5 rounded-xl transition">
                            + Tambah ke Daftar
                        </button>
                    </div>
                </form>
            </div>

            <!-- Daftar Keranjang Belanja -->
            <div class="bg-white p-4 rounded-3xl shadow-sm border border-gray-100 mb-4">
                <h2 class="text-xs font-bold text-gray-800 mb-3">Rincian Belanja</h2>
                <?php if (!empty($_SESSION['keranjang'])): ?>
                    <div class="space-y-2.5 border-b border-gray-100 pb-3 mb-3">
                        <?php foreach ($_SESSION['keranjang'] as $kd => $item): ?>
                            <div class="flex justify-between items-center text-xs">
                                <div>
                                    <p class="font-bold text-gray-800"><?= htmlspecialchars($item['nama_barang']); ?></p>
                                    <p class="text-[11px] text-gray-400"><?= $item['jumlah']; ?> x Rp <?= number_format($item['harga_satuan'], 0, ',', '.'); ?></p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="font-bold text-gray-800">Rp <?= number_format($item['harga_satuan'] * $item['jumlah'], 0, ',', '.'); ?></span>
                                    <a href="?hapus_item=<?= $kd; ?>" class="text-red-500 font-bold text-sm hover:text-red-700">&times;</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="flex justify-between items-center mb-4">
                        <span class="text-xs font-semibold text-gray-500">Total Pembayaran</span>
                        <span class="text-lg font-bold text-src-red">Rp <?= number_format($total_bayar, 0, ',', '.'); ?></span>
                    </div>

                    <form method="POST" class="space-y-3">
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Nominal Uang Tunai (Rp)</label>
                            <input type="number" name="nominal_bayar" min="<?= $total_bayar; ?>" required placeholder="Contoh: 50000"
                                class="w-full px-3.5 py-2.5 text-sm font-bold border border-gray-200 rounded-xl focus:outline-none focus:border-red-600">
                        </div>
                        <button type="submit" name="simpan_transaksi" class="w-full bg-src-red hover:bg-red-800 text-white text-xs font-bold py-3.5 rounded-xl shadow-md transition">
                            Proses Bayar & Cetak Struk
                        </button>
                    </form>
                <?php else: ?>
                    <p class="text-xs text-gray-400 text-center py-6">Belum ada barang di keranjang.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Modal Struk Pembayaran (Muncul otomatis setelah transaksi selesai) -->
        <?php if ($struk_transaksi): ?>
        <div class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
            <div id="areaStruk" class="bg-white w-full max-w-xs rounded-2xl p-5 shadow-2xl font-mono text-xs text-gray-800">
                <div class="text-center border-b border-dashed border-gray-300 pb-3 mb-3">
                    <h3 class="font-bold text-sm">WARUNG SRC BU ELIN</h3>
                    <p class="text-[10px] text-gray-500">Kel. Tuguraja, Cihideung, Tasikmalaya</p>
                    <p class="text-[10px] text-gray-500 mt-1">No: <?= $struk_transaksi['id']; ?></p>
                    <p class="text-[10px] text-gray-500"><?= date('d/m/Y H:i', strtotime($struk_transaksi['tanggal'])); ?> | Kasir: <?= $struk_transaksi['kasir']; ?></p>
                </div>

                <div class="space-y-1.5 border-b border-dashed border-gray-300 pb-3 mb-3">
                    <?php foreach ($struk_transaksi['items'] as $it): ?>
                        <div>
                            <p class="font-bold"><?= htmlspecialchars($it['nama_barang']); ?></p>
                            <div class="flex justify-between text-[11px] text-gray-600">
                                <span><?= $it['jumlah']; ?> x <?= number_format($it['harga_satuan'], 0, ',', '.'); ?></span>
                                <span><?= number_format($it['jumlah'] * $it['harga_satuan'], 0, ',', '.'); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="space-y-1 text-[11px] border-b border-dashed border-gray-300 pb-3 mb-4">
                    <div class="flex justify-between font-bold">
                        <span>TOTAL</span>
                        <span>Rp <?= number_format($struk_transaksi['total'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span>TUNAI</span>
                        <span>Rp <?= number_format($struk_transaksi['bayar'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="flex justify-between font-bold">
                        <span>KEMBALIAN</span>
                        <span>Rp <?= number_format($struk_transaksi['kembalian'], 0, ',', '.'); ?></span>
                    </div>
                </div>

                <p class="text-center text-[10px] text-gray-500 mb-4">Terima kasih telah berbelanja!</p>

                <div class="flex gap-2 no-print font-sans">
                    <button onclick="window.print()" class="flex-1 bg-src-red text-white text-xs font-bold py-2.5 rounded-xl">Cetak Struk</button>
                    <a href="penjualan.php" class="flex-1 bg-gray-100 text-gray-700 text-xs font-bold py-2.5 rounded-xl text-center">Selesai</a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Bottom Navigation -->
        <div class="fixed bottom-0 w-full max-w-md bg-white border-t border-gray-200 px-6 py-2.5 flex justify-between items-center z-20">
            <a href="dashboard.php" class="flex flex-col items-center text-gray-400 hover:text-src-red">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span class="text-[10px] font-medium mt-1">Beranda</span>
            </a>
            <a href="stok.php" class="flex flex-col items-center text-gray-400 hover:text-src-red">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span class="text-[10px] font-medium mt-1">Stok</span>
            </a>
            <a href="penjualan.php" class="flex flex-col items-center text-src-red">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/><path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd"/></svg>
                <span class="text-[10px] font-bold mt-1">Kasir</span>
            </a>
            <a href="../logout.php" class="flex flex-col items-center text-gray-400 hover:text-src-red">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span class="text-[10px] font-medium mt-1">Keluar</span>
            </a>
        </div>
    </div>
</body>
</html>