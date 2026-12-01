<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['peran']) || ($_SESSION['peran'] != 'pemilik' && $_SESSION['peran'] != 'pegawai')) {
    header("Location: ../index.php");
    exit;
}

$pesan = "";

if (isset($_POST['simpan_masuk'])) {
    $kode_barang = mysqli_real_escape_string($conn, $_POST['kode_barang']);
    $jumlah      = (int)$_POST['jumlah'];
    $tanggal     = mysqli_real_escape_string($conn, $_POST['tanggal']);

    if ($jumlah > 0 && $kode_barang != "") {
        // 1. Catat transaksi ke tabel barang_masuk
        $q1 = mysqli_query($conn, "INSERT INTO barang_masuk (kode_barang, jumlah, tanggal) VALUES ('$kode_barang', $jumlah, '$tanggal')");
        // 2. Include: Otomatis perbarui/tambah stok pada tabel barang
        $q2 = mysqli_query($conn, "UPDATE barang SET stok = stok + $jumlah WHERE kode_barang = '$kode_barang'");

        if ($q1 && $q2) {
            $pesan = "<div class='bg-green-50 border border-green-200 text-green-700 text-xs p-3.5 rounded-2xl mb-4'>Barang masuk berhasil dicatat & stok otomatis bertambah!</div>";
        } else {
            $pesan = "<div class='bg-red-50 text-red-700 text-xs p-3.5 rounded-2xl mb-4'>Gagal mencatat barang masuk.</div>";
        }
    } else {
        $pesan = "<div class='bg-red-50 text-red-700 text-xs p-3.5 rounded-2xl mb-4'>Jumlah barang masuk harus lebih dari 0!</div>";
    }
}

$q_list_barang = mysqli_query($conn, "SELECT * FROM barang ORDER BY nama_barang ASC");
$q_riwayat = mysqli_query($conn, "SELECT bm.*, b.nama_barang, b.satuan FROM barang_masuk bm JOIN barang b ON bm.kode_barang = b.kode_barang ORDER BY bm.id_barang_masuk DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catat Barang Masuk - SRC Bu Elin</title>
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
            <h1 class="text-white text-base font-bold">Catat Barang Masuk</h1>
        </div>

        <div class="px-5 mt-5">
            <?= $pesan; ?>

            <div class="bg-white p-5 rounded-3xl shadow-sm border border-gray-100">
                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Pilih Barang</label>
                        <select name="kode_barang" required class="w-full px-3.5 py-3 text-xs border border-gray-200 rounded-xl focus:outline-none focus:border-red-600">
                            <option value="">-- Pilih Nama Barang --</option>
                            <?php while ($b = mysqli_fetch_assoc($q_list_barang)): ?>
                                <option value="<?= $b['kode_barang']; ?>">
                                    <?= $b['kode_barang']; ?> - <?= htmlspecialchars($b['nama_barang']); ?> (Sisa: <?= $b['stok']; ?> <?= $b['satuan']; ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Jumlah Barang Masuk</label>
                        <input type="number" name="jumlah" min="1" required placeholder="Masukkan jumlah stok masuk" class="w-full px-3.5 py-3 text-xs border border-gray-200 rounded-xl focus:outline-none focus:border-red-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Tanggal Masuk</label>
                        <input type="date" name="tanggal" value="<?= date('Y-m-d'); ?>" required class="w-full px-3.5 py-3 text-xs border border-gray-200 rounded-xl focus:outline-none focus:border-red-600">
                    </div>

                    <button type="submit" name="simpan_masuk" class="w-full bg-src-red hover:bg-red-800 text-white text-xs font-bold py-3.5 rounded-xl shadow-md transition">
                        Simpan & Tambah Stok
                    </button>
                </form>
            </div>

            <!-- Riwayat Barang Masuk Terbaru -->
            <h2 class="text-sm font-bold text-gray-800 mt-6 mb-3">Riwayat Barang Masuk Terbaru</h2>
            <div class="space-y-2.5">
                <?php if (mysqli_num_rows($q_riwayat) > 0): ?>
                    <?php while ($r = mysqli_fetch_assoc($q_riwayat)): ?>
                        <div class="bg-white p-3.5 rounded-2xl border border-gray-100 flex justify-between items-center shadow-sm">
                            <div>
                                <p class="text-xs font-bold text-gray-800"><?= htmlspecialchars($r['nama_barang']); ?></p>
                                <p class="text-[11px] text-gray-400"><?= date('d M Y', strtotime($r['tanggal'])); ?></p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-green-50 text-green-700 text-xs font-bold">
                                +<?= $r['jumlah']; ?> <?= $r['satuan']; ?>
                            </span>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-xs text-gray-400 text-center py-4">Belum ada catatan barang masuk.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</body>
</html>