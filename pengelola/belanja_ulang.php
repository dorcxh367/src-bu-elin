<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['peran']) || ($_SESSION['peran'] != 'pemilik' && $_SESSION['peran'] != 'pegawai')) {
    header("Location: ../index.php");
    exit;
}

$q_beli = mysqli_query($conn, "SELECT * FROM barang WHERE stok <= stok_minimum ORDER BY stok ASC");
$total_item = mysqli_num_rows($q_beli);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Belanja Ulang - SRC Bu Elin</title>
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
                <a href="dashboard.php" class="w-8 h-8 rounded-full bg-white/20 text-white flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </a>
                <h1 class="text-white text-base font-bold">Belanja Ulang</h1>
            </div>

            <div class="px-5 mt-5">
                <div class="bg-white p-3.5 rounded-2xl border border-gray-100 flex justify-between items-center mb-4 shadow-sm">
                    <div>
                        <p class="text-xs font-bold text-gray-800"><?= $total_item; ?> barang perlu dibeli</p>
                        <p class="text-[10px] text-gray-400">Diperbarui hari ini, <?= date('H.i'); ?> WIB</p>
                    </div>
                    <button type="button" onclick="pilihSemua()" class="text-xs font-bold text-src-red hover:underline">Pilih semua</button>
                </div>

                <div class="space-y-2.5" id="daftarBelanja">
                    <?php while ($b = mysqli_fetch_assoc($q_beli)): 
                        $rekomendasi = max(10, $b['stok_minimum'] * 2);
                    ?>
                    <div class="bg-white p-3.5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between gap-3 item-row">
                        <div class="flex items-center gap-3">
                            <input type="checkbox" checked class="chk-item w-4 h-4 accent-[#C8102E] rounded"
                                data-nama="<?= htmlspecialchars($b['nama_barang']); ?>"
                                data-satuan="<?= htmlspecialchars($b['satuan']); ?>">
                            <div>
                                <h3 class="text-xs font-bold text-gray-800"><?= htmlspecialchars($b['nama_barang']); ?></h3>
                                <p class="text-[10px] text-gray-400">Sisa <?= $b['stok']; ?> · Min <?= $b['stok_minimum']; ?></p>
                                <?php if ($b['stok'] == 0): ?>
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded bg-src-red text-white text-[9px] font-bold">Habis</span>
                                <?php else: ?>
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded bg-red-50 text-src-red text-[9px] font-bold">Menipis</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 border border-gray-200 rounded-xl px-2.5 py-1.5 bg-gray-50">
                            <input type="number" value="<?= $rekomendasi; ?>" min="1" class="qty-item w-10 text-xs font-bold text-center bg-transparent focus:outline-none">
                            <span class="text-[11px] text-gray-500"><?= htmlspecialchars($b['satuan']); ?></span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>

                <!-- Tombol Kirim WA & Salin Daftar -->
                <div class="mt-6 space-y-2.5">
                    <button onclick="kirimWA()" class="w-full bg-src-red hover:bg-red-800 text-white text-xs font-bold py-3.5 rounded-xl shadow-md flex items-center justify-center gap-2 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        Kirim Daftar ke WhatsApp
                    </button>
                    <button onclick="salinDaftar()" class="w-full bg-white border border-red-200 text-src-red text-xs font-bold py-3.5 rounded-xl hover:bg-red-50 transition">
                        Salin Daftar
                    </button>
                </div>
            </div>
        </div>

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
            <a href="belanja_ulang.php" class="flex flex-col items-center text-src-red">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/><path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd"/></svg>
                <span class="text-[10px] font-bold mt-1">Belanja</span>
            </a>
            <a href="../logout.php" class="flex flex-col items-center text-gray-400 hover:text-src-red">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span class="text-[10px] font-medium mt-1">Keluar</span>
            </a>
        </div>

    </div>

    <script>
        function pilihSemua() {
            const checkboxes = document.querySelectorAll('.chk-item');
            const semuaTercentang = Array.from(checkboxes).every(c => c.checked);
            checkboxes.forEach(c => c.checked = !semuaTercentang);
        }

        function buatTeksDaftar() {
            let teks = "*DAFTAR BELANJA ULANG - WARUNG SRC BU ELIN*\nTanggal: <?= date('d/m/Y'); ?>\n\n";
            let nomor = 1;
            document.querySelectorAll('.item-row').forEach(row => {
                const chk = row.querySelector('.chk-item');
                const qty = row.querySelector('.qty-item').value;
                if (chk.checked) {
                    teks += `${nomor}. ${chk.dataset.nama} (${qty} ${chk.dataset.satuan})\n`;
                    nomor++;
                }
            });
            return nomor === 1 ? "" : teks;
        }

        function kirimWA() {
            const teks = buatTeksDaftar();
            if (!teks) return alert("Pilih minimal 1 barang terlebih dahulu!");
            window.open(`https://wa.me/?text=${encodeURIComponent(teks)}`, '_blank');
        }

        function salinDaftar() {
            const teks = buatTeksDaftar();
            if (!teks) return alert("Pilih minimal 1 barang terlebih dahulu!");
            navigator.clipboard.writeText(teks);
            alert("Daftar belanja berhasil disalin ke clipboard!");
        }
    </script>
</body>
</html>