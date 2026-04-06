<?php
$conn = mysqli_connect("localhost", "root", "", "perpustakaan");
if (!$conn) {
    die("Koneksi Database gagal: " . mysqli_connect_error());
}
?>
