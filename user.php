<?php
session_start();
require 'config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'anggota') { header("Location: index.php"); exit; }

$id_user = $_SESSION['id_user'];
$menu = isset($_GET['menu']) ? $_GET['menu'] : 'buku';
$msg = '';

// ===== KODE PINJAM =====
if (isset($_GET['pinjam'])) {
    $id_buku = $_GET['pinjam'];
    
    // Cek Stok Realtime Buku apakah diatas 0
    $cb = mysqli_query($conn, "SELECT stok FROM buku WHERE id_buku='$id_buku'");
    $b = mysqli_fetch_assoc($cb);
    if($b['stok'] > 0){
        // Cek Siswa Sedang Pinjam Buku Yang Sama ga?
        $cp = mysqli_query($conn, "SELECT * FROM transaksi WHERE id_user='$id_user' AND id_buku='$id_buku' AND status IN ('dipinjam', 'menunggu')");
        if(mysqli_num_rows($cp) == 0){
            mysqli_query($conn, "INSERT INTO transaksi (id_user, id_buku, tanggal_pinjam, status) VALUES ('$id_user', '$id_buku', CURDATE(), 'menunggu')");
            mysqli_query($conn, "UPDATE buku SET stok = stok - 1 WHERE id_buku='$id_buku'"); // Kurangi stok di DB!
            $msg = "<div class='success mb-2'>Request Pinjam Terkirim! Silakan tunggu ACC Verifikasi dari Admin agar buku bisa diraih.</div>";
        } else {
            $msg = "<div class='error mb-2'>Anda sedang meminjam (atau sedang menunggu verifikasi) buku ini! Kembalikan dahulu.</div>";
        }
    } else {
        $msg = "<div class='error mb-2'>Mohon maaf, Stok buku fisik sedang habis dipinjam Siswa lain.</div>";
    }
}

// ===== FLOW PENGEMBALIAN SISWA SENDIRI =====
if (isset($_GET['kembali'])) {
    $id_transaksi = $_GET['kembali'];
    $t = mysqli_query($conn, "SELECT id_buku FROM transaksi WHERE id_transaksi='$id_transaksi' AND id_user='$id_user' AND status='dipinjam'");
    if(mysqli_num_rows($t) > 0) {
        $row = mysqli_fetch_assoc($t);
        mysqli_query($conn, "UPDATE transaksi SET status='dikembalikan', tanggal_kembali=CURDATE() WHERE id_transaksi='$id_transaksi'");
        mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id_buku='".$row['id_buku']."'"); // Kembalikan stok!
        $msg = "<div class='success mb-2'>Terima kasih! Buku berhasil dikembalikan di sistem. Serahkan fisik buku ke Admin.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Siswa Panel - Perpustakaan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="sidebar" style="background:#1f4037;">
        <h2>E-Library Siswa</h2>
        <a href="?menu=buku" class="<?php echo $menu=='buku'?'active':''; ?>">Eksplorasi Buku Baru</a>
        <a href="?menu=transaksi" class="<?php echo $menu=='transaksi'?'active':''; ?>">Buku Yang Saya Pinjam</a>
        <a href="logout.php" class="text-danger" style="margin-top: 100px;">Keluar Sistem (Log Out)</a>
    </div>
    
    <div class="content">
        <div class="header">
            <h3>Portal Modul Siswa</h3>
            <span style="font-weight:600; color:#27ae60;">Hai Siswa, <?php echo $_SESSION['nama']; ?>!</span>
        </div>
        
        <?php echo $msg; ?>
        
        <?php if($menu == 'buku'): 
            $search = isset($_GET['q']) ? $_GET['q'] : '';
            $filter = $search != '' ? "WHERE judul LIKE '%$search%' OR pengarang LIKE '%$search%'" : '';
        ?>
            <div class="card">
                <h4>Katalog Karya Terbaik Pustaka Sekolah</h4>
                <p style="color:#7f8c8d; font-size:13px;">Temukan pinjaman buku untuk menemanimu! Siswa dilarang meminjam 2 judul yang persis secara bersamaan demi teman lainnya.</p>
                <form method="GET" class="form-inline mb-2" style="max-width:400px; margin-bottom: 20px;">
                    <input type="hidden" name="menu" value="buku">
                    <input type="text" name="q" placeholder="Pencarian Judul/Karya spesifik..." value="<?php echo $search; ?>">
                    <button type="submit" class="btn">Search</button>
                    <a href="?menu=buku" class="btn" style="background:#bdc3c7; color:#333;">Reset</a>
                </form>
                
                <table>
                    <tr><th>Judul & Sampul</th><th>Info Buku & Penulis</th><th>Status Rak Fisik</th><th>Aksi Request</th></tr>
                    <?php 
                    $q = mysqli_query($conn, "SELECT * FROM buku $filter");
                    while($r = mysqli_fetch_assoc($q)): ?>
                    <tr>
                        <td style="font-weight:700; font-size:15px; color:#2c3e50;"><?php echo $r['judul']; ?></td>
                        <td>Oleh: <strong><?php echo $r['pengarang']; ?></strong><br><small style="color:#7f8c8d;">Penerbit: <?php echo $r['penerbit']; ?></small></td>
                        <td>
                            <?php if($r['stok'] > 0): ?>
                                <span style="color:#27ae60; font-weight:bold; font-size:13px; background:#eaeded; padding:4px 8px; border-radius:4px;">Ada (<?php echo $r['stok']; ?> Buku)</span>
                            <?php else: ?>
                                <span style="color:#e74c3c; font-weight:bold; font-size:13px; background:#fdedec; padding:4px 8px; border-radius:4px;">Dipinjam Semua / Kosong!</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($r['stok'] > 0): ?>
                                <a href="?menu=buku&pinjam=<?php echo $r['id_buku']; ?>" class="btn" onclick="return confirm('Proses Pinjam Buku Ini ke Admin sekarang?')">Tentukan Pinjam</a>
                            <?php else: ?>
                                <button class="btn btn-disabled" disabled>Tunggu Seseorang Mengembalikan</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>

        <?php elseif($menu == 'transaksi'): ?>
            <div class="card">
                <h4>Catatan Pinjam Akademik Saya</h4>
                <p style="color:#7f8c8d; font-size:13px;">Berikut rekapitulasi histori literasi Anda. Jangan lupa jaga kondisi buku saat mengembalikan yak.</p>
                <table>
                    <tr><th>Judul Literasi</th><th>Waktu Dipinjam</th><th>Tanggal Balik</th><th>Status Saya</th><th>Aksi Return</th></tr>
                    <?php 
                    $q = mysqli_query($conn, "SELECT t.*, b.judul FROM transaksi t JOIN buku b ON t.id_buku = b.id_buku WHERE t.id_user='$id_user' ORDER BY t.status DESC, t.id_transaksi DESC");
                    while($r = mysqli_fetch_assoc($q)): ?>
                    <tr>
                        <td style="font-weight:700;"><?php echo $r['judul']; ?></td>
                        <td><small><?php echo date('d M Y', strtotime($r['tanggal_pinjam'])); ?></small></td>
                        <td><?php echo $r['tanggal_kembali'] ? date('d M Y', strtotime($r['tanggal_kembali'])) : '-'; ?></td>
                        <td>
                            <?php 
                            if($r['status'] == 'menunggu') echo "<strong style='color:#f39c12;'>Menunggu ACC Admin ⏳</strong>"; 
                            elseif($r['status'] == 'dipinjam') echo "<strong style='color:#3498db;'>Sedang Dibaca 📖</strong>"; 
                            elseif($r['status'] == 'ditolak') echo "<strong style='color:#e74c3c;'>Ditolak ❌</strong>"; 
                            else echo "<strong style='color:#27ae60;'>Telah Kembali ✅</strong>"; 
                            ?>
                        </td>
                        <td>
                            <?php if($r['status'] == 'dipinjam'): ?>
                                <a href="?menu=transaksi&kembali=<?php echo $r['id_transaksi']; ?>" class="btn btn-sm" style="background:#f39c12;" onclick="return confirm('Kirim Laporan Pengembalian?')">Kembalikan Sekarang</a>
                            <?php elseif($r['status'] == 'menunggu'): ?>
                                <span style="font-size:12px; color:#aaa;">Pending...</span>
                            <?php else: ?>
                                <span style="font-size:12px; color:#aaa;">Selesai</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
