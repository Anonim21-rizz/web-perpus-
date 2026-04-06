<?php
session_start();
require 'config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') { header("Location: index.php"); exit; }

$menu = isset($_GET['menu']) ? $_GET['menu'] : 'dashboard';

// ===== LOGIKA CRUD BUKU =====
if (isset($_POST['add_buku'])) {
    $j = $_POST['judul']; $p = $_POST['pengarang']; $pn = $_POST['penerbit']; $t = $_POST['tahun']; $s = $_POST['stok'];
    mysqli_query($conn, "INSERT INTO buku (judul, pengarang, penerbit, tahun_terbit, stok) VALUES ('$j','$p','$pn','$t','$s')");
    $msg = "Buku berhasil ditambahkan!";
}
if (isset($_GET['del_buku'])) {
    $id = $_GET['del_buku'];
    mysqli_query($conn, "DELETE FROM buku WHERE id_buku='$id'");
    header("Location: admin.php?menu=buku");
}

// ===== LOGIKA CRUD ANGGOTA =====
if (isset($_GET['del_anggota'])) {
    $id = $_GET['del_anggota'];
    mysqli_query($conn, "DELETE FROM users WHERE id_user='$id'");
    header("Location: admin.php?menu=anggota");
}

// ===== LOGIKA CRUD TRANSAKSI / KEMBALIKAN BUKU ADMIN =====
if (isset($_GET['setujui_transaksi'])) {
    $id = $_GET['setujui_transaksi'];
    mysqli_query($conn, "UPDATE transaksi SET status='dipinjam', tanggal_pinjam=CURDATE() WHERE id_transaksi='$id' AND status='menunggu'");
    header("Location: admin.php?menu=transaksi");
}
if (isset($_GET['tolak_transaksi'])) {
    $id = $_GET['tolak_transaksi'];
    $t = mysqli_query($conn, "SELECT id_buku FROM transaksi WHERE id_transaksi='$id' AND status='menunggu'");
    if(mysqli_num_rows($t) > 0) {
        $row = mysqli_fetch_assoc($t);
        mysqli_query($conn, "UPDATE transaksi SET status='ditolak' WHERE id_transaksi='$id'");
        mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id_buku='".$row['id_buku']."'");
    }
    header("Location: admin.php?menu=transaksi");
}
if (isset($_GET['kembali_transaksi'])) {
    $id = $_GET['kembali_transaksi'];
    $t = mysqli_query($conn, "SELECT id_buku FROM transaksi WHERE id_transaksi='$id' AND status='dipinjam'");
    if(mysqli_num_rows($t) > 0) {
        $row = mysqli_fetch_assoc($t);
        mysqli_query($conn, "UPDATE transaksi SET status='dikembalikan', tanggal_kembali=CURDATE() WHERE id_transaksi='$id'");
        mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id_buku='".$row['id_buku']."'");
    }
    header("Location: admin.php?menu=transaksi");
}
if (isset($_GET['del_transaksi'])) {
    $id = $_GET['del_transaksi'];
    mysqli_query($conn, "DELETE FROM transaksi WHERE id_transaksi='$id'");
    header("Location: admin.php?menu=transaksi");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin Perpustakaan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="sidebar">
        <h2>Panel Administrator</h2>
        <a href="?menu=dashboard" class="<?php echo $menu=='dashboard'?'active':''; ?>">Beranda Utama</a>
        <a href="?menu=buku" class="<?php echo $menu=='buku'?'active':''; ?>">Kelola Data Buku</a>
        <a href="?menu=anggota" class="<?php echo $menu=='anggota'?'active':''; ?>">Kelola Data Anggota</a>
        <a href="?menu=transaksi" class="<?php echo $menu=='transaksi'?'active':''; ?>">Kelola Peminjaman</a>
        <a href="logout.php" class="text-danger">Log Out</a>
    </div>
    
    <div class="content">
        <div class="header">
            <h3>Monitoring Central Perpus</h3>
            <span style="font-weight:600; color:#27ae60;">Admin: <?php echo $_SESSION['nama']; ?></span>
        </div>
        
        <?php if(isset($msg)) echo "<div class='success mb-2'>$msg</div>"; ?>
        
        <?php if($menu == 'dashboard'): ?>
            <div class="card">
                <h4>Selamat Datang di Hub Adminisrator</h4>
                <p>Klik menu sidebar disamping untuk melakukan CRUD data inventori buku, mengelola data anggota Siswa yang sudah Register, dan me-review atau melakukan force pengembalian buku di Menu Kelola Peminjaman.</p>
            </div>
            
        <?php elseif($menu == 'buku'): 
            $search = isset($_GET['q']) ? $_GET['q'] : '';
            $filter = $search != '' ? "WHERE judul LIKE '%$search%' OR pengarang LIKE '%$search%'" : '';
        ?>
            <div class="card">
                <h4>Database Tambah Buku</h4>
                <form method="POST" class="form-inline mb-2">
                    <input type="text" name="judul" placeholder="Judul Buku" required>
                    <input type="text" name="pengarang" placeholder="Nama Pengarang" required>
                    <input type="number" name="tahun" placeholder="Tahun" style="max-width: 90px;" required>
                    <input type="text" name="penerbit" placeholder="Nama Penerbit" required>
                    <input type="number" name="stok" placeholder="Qty Stok" style="max-width: 90px;" required>
                    <button type="submit" name="add_buku" class="btn">Add Buku</button>
                </form>
                
                <h4 style="margin-top:40px;">List Katalog & CRUD</h4>
                <form method="GET" class="form-inline mb-2" style="max-width: 400px;">
                    <input type="hidden" name="menu" value="buku">
                    <input type="text" name="q" placeholder="Cari berdasarkan judul / penulis..." value="<?php echo $search; ?>">
                    <button type="submit" class="btn">Filter Cari</button>
                </form>
                <table>
                    <tr><th>#ID</th><th>Judul</th><th>Penulis & Penerbit</th><th>Stok</th><th>Opsi</th></tr>
                    <?php 
                    $q = mysqli_query($conn, "SELECT * FROM buku $filter");
                    while($r = mysqli_fetch_assoc($q)): ?>
                    <tr>
                        <td style="font-weight:600;">BK-<?php echo $r['id_buku']; ?></td>
                        <td><strong><?php echo $r['judul']; ?></strong></td>
                        <td><?php echo $r['pengarang']; ?> <br><small style="color:#7f8c8d;"><?php echo $r['penerbit']; ?> / <?php echo $r['tahun_terbit']; ?></small></td>
                        <td><?php echo $r['stok']; ?></td>
                        <td><a href="?menu=buku&del_buku=<?php echo $r['id_buku']; ?>" class="btn-danger" onclick="return confirm('Yakin hapus buku ini?')">Hapus List</a></td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>

        <?php elseif($menu == 'anggota'): ?>
            <div class="card">
                <h4>Database Anggota Murid</h4>
                <table>
                    <tr><th>#UID</th><th>Nama Lengkap Siswa</th><th>Username Akses</th><th>Kontrol Administratif</th></tr>
                    <?php 
                    $q = mysqli_query($conn, "SELECT * FROM users WHERE role='anggota'");
                    while($r = mysqli_fetch_assoc($q)): ?>
                    <tr>
                        <td>USR-00<?php echo $r['id_user']; ?></td>
                        <td style="font-weight: 600;"><?php echo $r['nama_lengkap']; ?></td>
                        <td>@<?php echo $r['username']; ?></td>
                        <td><a href="?menu=anggota&del_anggota=<?php echo $r['id_user']; ?>" class="btn-danger" onclick="return confirm('Hapus Akun Siswa Ini?')">Cabut Akses Siswa</a></td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>

        <?php elseif($menu == 'transaksi'): ?>
            <div class="card">
                <h4>Manajemen Log Peminjaman</h4>
                <table>
                    <tr><th>TGL Pinjam</th><th>Siswinya</th><th>Buku Dipinjam</th><th>TGL Kembali</th><th>Status Log</th><th>Verifikasi Admin</th></tr>
                    <?php 
                    $q = mysqli_query($conn, "SELECT t.*, u.nama_lengkap, b.judul FROM transaksi t JOIN users u ON t.id_user = u.id_user JOIN buku b ON t.id_buku = b.id_buku ORDER BY t.status DESC, t.id_transaksi DESC");
                    while($r = mysqli_fetch_assoc($q)): ?>
                    <tr>
                        <td><small><?php echo date('d M Y', strtotime($r['tanggal_pinjam'])); ?></small></td>
                        <td style="font-weight: 600; color:#2980b9;"><?php echo $r['nama_lengkap']; ?></td>
                        <td><?php echo $r['judul']; ?></td>
                        <td><?php echo $r['tanggal_kembali'] ? date('d M Y', strtotime($r['tanggal_kembali'])) : '<span style="color:#e67e22;">(Belum)</span>'; ?></td>
                        <td>
                            <?php 
                            if($r['status'] == 'menunggu') echo "<strong style='color:#f39c12; background:#fef5e7; padding:4px 8px; border-radius:4px;'>Menunggu ACC</strong>"; 
                            elseif($r['status'] == 'dipinjam') echo "<strong style='color:#3498db; background:#ebf5fb; padding:4px 8px; border-radius:4px;'>Sedang Dipinjam</strong>"; 
                            elseif($r['status'] == 'ditolak') echo "<strong style='color:#e74c3c; background:#fdedec; padding:4px 8px; border-radius:4px;'>Ditolak</strong>"; 
                            else echo "<strong style='color:#27ae60; background:#eaeded; padding:4px 8px; border-radius:4px;'>Selesai</strong>"; 
                            ?>
                        </td>
                        <td>
                            <?php if($r['status'] == 'menunggu'): ?>
                                <a href="?menu=transaksi&setujui_transaksi=<?php echo $r['id_transaksi']; ?>" class="btn btn-sm" style="background:#2ecc71; margin-bottom:5px; display:inline-block;">Setujui</a>
                                <a href="?menu=transaksi&tolak_transaksi=<?php echo $r['id_transaksi']; ?>" class="btn-danger btn-sm" onclick="return confirm('Tolak Peminjaman?')" style="margin-bottom:5px; display:inline-block;">Tolak</a>
                            <?php elseif($r['status'] == 'dipinjam'): ?>
                                <a href="?menu=transaksi&kembali_transaksi=<?php echo $r['id_transaksi']; ?>" class="btn btn-sm" style="margin-bottom:5px; display:inline-block;">Terima Buku</a>
                            <?php endif; ?>
                            <a href="?menu=transaksi&del_transaksi=<?php echo $r['id_transaksi']; ?>" class="btn-danger btn-sm" onclick="return confirm('Hapus Riwayat?')">Hapus Log</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
