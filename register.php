<?php
require 'config.php';
$msg = '';

if (isset($_POST['register'])) {
    $nama = $_POST['nama'];
    $username = $_POST['username'];
    $password = md5($_POST['password']);
    
    $cek = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
    if(mysqli_num_rows($cek) > 0){
        $msg = "<div class='error' style='margin-bottom:15px;'>Mohon maaf, username ini sudah digunakan!</div>";
    } else {
        $insert = mysqli_query($conn, "INSERT INTO users (username, password, nama_lengkap, role) VALUES ('$username', '$password', '$nama', 'anggota')");
        if ($insert) {
            $msg = "<div class='success' style='margin-bottom:15px;'>Pendaftaran Mahasiswa Berhasil! Silakan login sekarang.</div>";
        } else {
            $msg = "<div class='error' style='margin-bottom:15px;'>Sistem gagal mendaftarkan data.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Anggota - Perpustakaan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-login">
    <div class="login-container" style="width: 400px;">
        <h2>Daftar Anggota Baru</h2>
        <?php echo $msg; ?>
        <form method="POST">
            <div class="input-group">
                <label>Nama Lengkap (Sesuai ID)</label>
                <input type="text" name="nama" required>
            </div>
            <div class="input-group">
                <label>Username Baru</label>
                <input type="text" name="username" required>
            </div>
            <div class="input-group">
                <label>Buat Password</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" name="register" class="btn" style="width:100%; margin-top:5px;">Konfirmasi Pendaftaran</button>
        </form>
        <p class="mt-2 text-center" style="font-size:14px;">Sudah punya akun? <a href="index.php" style="color: #27ae60; text-decoration:none; font-weight:600;">Kembali ke Login</a></p>
    </div>
</body>
</html>
