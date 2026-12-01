<?php
session_start();
include 'config/koneksi.php';

// Jika sudah login, langsung arahkan ke dashboard masing-masing
if (isset($_SESSION['peran'])) {
    if ($_SESSION['peran'] == 'pemilik' || $_SESSION['peran'] == 'pegawai') {
        header("Location: pengelola/dashboard.php");
        exit;
    } elseif ($_SESSION['peran'] == 'pembeli') {
        header("Location: pembeli/harga.php");
        exit;
    }
}

$error = "";

if (isset($_POST['login'])) {
    $kategori_login = $_POST['kategori_login']; // 'pengelola' atau 'pembeli'
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    // Filter query berdasarkan tab yang dipilih di UI
    if ($kategori_login == 'pengelola') {
        $query = "SELECT * FROM pengguna WHERE username='$username' AND password='$password' AND peran IN ('pemilik', 'pegawai')";
    } else {
        $query = "SELECT * FROM pengguna WHERE username='$username' AND password='$password' AND peran='pembeli'";
    }

    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        $_SESSION['id_pengguna']  = $row['id_pengguna'];
        $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
        $_SESSION['username']     = $row['username'];
        $_SESSION['peran']        = $row['peran'];

        if ($row['peran'] == 'pemilik' || $row['peran'] == 'pegawai') {
            header("Location: pengelola/dashboard.php");
        } else {
            header("Location: pembeli/harga.php");
        }
        exit;
    } else {
        $error = "Nama pengguna atau kata sandi salah untuk peran yang dipilih!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SRC Bu Elin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f3f4f6; }
        .bg-src-red { background-color: #C8102E; }
        .text-src-red { color: #C8102E; }
        .border-src-red { border-color: #C8102E; }
    </style>
</head>
<body class="flex justify-center min-h-screen">

    <!-- Container Mobile-First -->
    <div class="w-full max-w-md bg-[#FFFBFB] min-h-screen shadow-xl flex flex-col justify-between relative overflow-hidden">
        
        <!-- Header Merah -->
        <div class="bg-src-red pt-12 pb-24 px-6 text-center rounded-b-[2.5rem] shadow-md">
            <div class="w-16 h-16 bg-white rounded-2xl mx-auto flex items-center justify-center shadow-md mb-4">
                <!-- Ikon Toko -->
                <svg class="w-9 h-9 text-src-red" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 22V12h6v10" />
                </svg>
            </div>
            <h1 class="text-white text-2xl font-bold tracking-wide">SRC Bu Elin</h1>
            <p class="text-red-100 text-xs mt-1">Stok jelas, harga pasti</p>
        </div>

        <!-- Card Form Login -->
        <div class="px-6 -mt-16 z-10 flex-grow">
            <div class="bg-white rounded-3xl shadow-lg p-6 border border-red-50">
                
                <?php if ($error != ""): ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-3 rounded-xl mb-4">
                        <?= $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="kategori_login" id="kategori_login" value="pengelola">

                    <label class="block text-xs font-semibold text-gray-700 mb-2">Masuk sebagai</label>
                    
                    <!-- Toggle Switch Pengelola / Pembeli -->
                    <div class="grid grid-cols-2 bg-red-50 p-1 rounded-full mb-5">
                        <button type="button" id="btn-pengelola" onclick="pilihPeran('pengelola')"
                            class="flex items-center justify-center gap-2 py-2.5 text-xs font-semibold rounded-full bg-src-red text-white shadow transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Pengelola
                        </button>
                        <button type="button" id="btn-pembeli" onclick="pilihPeran('pembeli')"
                            class="flex items-center justify-center gap-2 py-2.5 text-xs font-semibold rounded-full text-gray-600 hover:text-src-red transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            Pembeli
                        </button>
                    </div>

                    <!-- Input Nama Pengguna -->
                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Nama pengguna</label>
                        <input type="text" name="username" required placeholder="Masukkan nama pengguna"
                            class="w-full px-4 py-3 text-sm border border-gray-200 rounded-xl focus:outline-none focus:border-src-red focus:ring-1 focus:ring-red-200 transition">
                    </div>

                    <!-- Input Kata Sandi -->
                    <div class="mb-2">
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Kata sandi</label>
                        <input type="password" name="password" required placeholder="Masukkan kata sandi"
                            class="w-full px-4 py-3 text-sm border border-gray-200 rounded-xl focus:outline-none focus:border-src-red focus:ring-1 focus:ring-red-200 transition">
                    </div>

                    <div class="text-right mb-6">
                        <a href="#" onclick="alert('Hubungi Pemilik Warung (Pak Soleh) untuk reset kata sandi.'); return false;" class="text-xs font-semibold text-src-red hover:underline">Lupa kata sandi?</a>
                    </div>

                    <button type="submit" name="login"
                        class="w-full bg-src-red hover:bg-red-800 text-white font-semibold py-3.5 rounded-xl shadow-md transition duration-200 text-sm">
                        Masuk
                    </button>
                </form>

                <!-- Info Akun Demo untuk Pengujian -->
                <div class="mt-5 pt-4 border-t border-gray-100 text-[11px] text-gray-400 text-center">
                    <p>Akun Demo: <b>pemilik</b> / <b>12345</b> | <b>pegawai</b> / <b>12345</b> | <b>pembeli</b> / <b>12345</b></p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="py-6 text-center text-xs text-gray-500">
            Pembeli belum punya akun? <a href="daftar.php" class="text-src-red font-bold hover:underline">Daftar</a>
        </div>

    </div>

    <script>
        function pilihPeran(peran) {
            document.getElementById('kategori_login').value = peran;
            const btnPengelola = document.getElementById('btn-pengelola');
            const btnPembeli = document.getElementById('btn-pembeli');

            if (peran === 'pengelola') {
                btnPengelola.className = "flex items-center justify-center gap-2 py-2.5 text-xs font-semibold rounded-full bg-src-red text-white shadow transition-all";
                btnPembeli.className = "flex items-center justify-center gap-2 py-2.5 text-xs font-semibold rounded-full text-gray-600 hover:text-src-red transition-all";
            } else {
                btnPembeli.className = "flex items-center justify-center gap-2 py-2.5 text-xs font-semibold rounded-full bg-src-red text-white shadow transition-all";
                btnPengelola.className = "flex items-center justify-center gap-2 py-2.5 text-xs font-semibold rounded-full text-gray-600 hover:text-src-red transition-all";
            }
        }
    </script>
</body>
</html>