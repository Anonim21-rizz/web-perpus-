<?php
session_start();
require 'config.php';

if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'admin') header("Location: admin.php");
    else header("Location: user.php");
    exit;
}

$error = '';
if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = md5($_POST['password']);
    
    $query = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND password='$password'");
    if (mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
        $_SESSION['id_user'] = $data['id_user'];
        $_SESSION['username'] = $data['username'];
        $_SESSION['role'] = $data['role'];
        $_SESSION['nama'] = $data['nama_lengkap'];
        
        if ($data['role'] == 'admin') header("Location: admin.php");
        else header("Location: user.php");
        exit;
    } else {
        $error = "Username atau password Anda salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Perpustakaan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-login">
    <div class="login-container">
        <h2>E-Library Sekolah</h2>
        <?php if($error != '') echo "<div class='error' style='margin-bottom:15px;'>$error</div>"; ?>
        <form method="POST">
            <div class="input-group">
                <label>Username</label>
                <input type="text" name="username" required>
            </div>
            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" name="login" class="btn" style="width:100%; margin-top:5px;">Masuk Aplikasi</button>
        </form>
        <p class="mt-2 text-center" style="font-size:14px;">Belum memiliki akun siswa? <a href="register.php" style="color: #27ae60; text-decoration:none; font-weight:700;">Daftar Disini</a></p>
    </div>
</body>
</html>
