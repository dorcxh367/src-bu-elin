<?php
include 'config/koneksi.php';
$sukses = "";
$error = "";

if (isset($_POST['daftar'])) {
    $nama     = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $cek = mysqli_query($conn, "SELECT * FROM pengguna WHERE username='$username'");
    if (mysqli_num_rows($cek) > 0) {
        $error = "Nama pengguna sudah dipakai, pilih yang lain.";
    } else {
        $simpan = mysqli_query($conn, "INSERT INTO pengguna (nama_lengkap, username, password, peran) VALUES ('$nama', '$username', '$password', 'pembeli')");
        if ($simpan) {
            $sukses = "Pendaftaran berhasil! Silakan masuk.";
        } else {
            $error = "Gagal mendaftar.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pembeli - SRC Bu Elin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f3f4f6; }
        .bg-src-red { background-color: #C8102E; }
        .text-src-red { color: #C8102E; }
    </style>
</head>
<body class="flex justify-center min-h-screen">
    <div class="w-full max-w-md bg-[#FFFBFB] min-h-screen shadow-xl flex flex-col">
        <div class="bg-src-red pt-10 pb-16 px-6 text-center rounded-b-[2.5rem]">
            <h1 class="text-white text-xl font-bold">Daftar Akun Pembeli</h1>
            <p class="text-red-100 text-xs mt-1">Cek harga & ketersediaan barang SRC Bu Elin</p>
        </div>

        <div class="px-6 -mt-10">
            <div class="bg-white rounded-3xl shadow-lg p-6 border border-red-50">
                <?php if ($error): ?>
                    <div class="bg-red-50 text-red-700 text-xs p-3 rounded-xl mb-4"><?= $error; ?></div>
                <?php endif; ?>
                <?php if ($sukses): ?>
                    <div class="bg-green-50 text-green-700 text-xs p-3 rounded-xl mb-4"><?= $sukses; ?> <a href="index.php" class="font-bold underline">Login di sini</a></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" required placeholder="Contoh: Siti Aminah" class="w-full px-4 py-3 text-sm border border-gray-200 rounded-xl focus:outline-none focus:border-red-600">
                    </div>
                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Nama Pengguna (Username)</label>
                        <input type="text" name="username" required placeholder="Buat username" class="w-full px-4 py-3 text-sm border border-gray-200 rounded-xl focus:outline-none focus:border-red-600">
                    </div>
                    <div class="mb-6">
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Kata Sandi</label>
                        <input type="password" name="password" required placeholder="Buat kata sandi" class="w-full px-4 py-3 text-sm border border-gray-200 rounded-xl focus:outline-none focus:border-red-600">
                    </div>
                    <button type="submit" name="daftar" class="w-full bg-src-red text-white font-semibold py-3.5 rounded-xl shadow-md text-sm">Daftar Sekarang</button>
                </form>
            </div>
            <div class="mt-6 text-center text-xs text-gray-500">
                Sudah punya akun? <a href="index.php" class="text-src-red font-bold hover:underline">Masuk</a>
            </div>
        </div>
    </div>
</body>
</html>