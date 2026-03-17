<?php
include 'config.php';

// Ambil data dari database menggunakan PDO Prepared Statement
$query = "SELECT * FROM tabel_barang ORDER BY id_barang DESC";
$stmt = $koneksi->prepare($query);
$stmt->execute();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Inventaris Sederhana</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { 
            background-color: #f8f9fa; 
            color: #212529; /* Warna teks utama yang seragam */
        }
        .container { margin-top: 50px; }
        .table-container { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .btn-tambah { margin-bottom: 20px; }
        .img-thumbnail-custom { width: 80px; height: 80px; object-fit: cover; }
        .keterangan-container {
            max-width: 250px;
            position: relative;
            transition: all 0.4s ease-in-out;
        }
        .keterangan-content {
            max-height: 4.5em; /* Sekitar 3 baris */
            overflow: hidden;
            line-height: 1.5;
            position: relative;
            transition: max-height 0.4s ease-in-out;
            font-size: 0.95rem;
            /* color: #030303ff; <-- Dihapus untuk mengikuti warna body */
        }
        .keterangan-content.expanded {
            max-height: 1000px; /* Nilai besar agar bisa menampung teks panjang */
        }
        .keterangan-fade {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 1.5em;
            background: linear-gradient(to bottom, transparent, white);
            pointer-events: none;
            transition: opacity 0.3s ease;
        }
        .expanded .keterangan-fade {
            opacity: 0;
        }
        .btn-read-more {
            padding: 0;
            font-size: 0.85rem;
            color: #0d6efd;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
            margin-top: 5px;
            cursor: pointer;
        }
        .btn-read-more:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="container">
    <h2 class="text-center mb-4">Daftar Inventaris Barang</h2>
    
    <div class="table-container">
        <a href="tambah.php" class="btn btn-primary btn-tambah">+ Tambah Barang Baru</a>
        
        <div class="table-responsive">
            <table class="table table-hover table-bordered">
                <thead class="table-dark text-center">
                    <tr>
                        <th>No</th>
                        <th>Foto</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Satuan</th>
                        <th>Harga Beli</th>
                        <th>Harga Jual</th>
                        <th>Stok</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    if ($stmt->rowCount() > 0) {
                        while($row = $stmt->fetch()) { ?>
                        <tr>
                            <td class="text-center"><?php echo $no++; ?></td>
                            <td class="text-center">
                                <?php if($row['foto']): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($row['foto']); ?>" class="img-thumbnail-custom" alt="Foto Barang">
                                <?php else: ?>
                                    <span class="text-muted">No Photo</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['kode_barang']); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_barang']); ?></td>
                            <td><?php echo htmlspecialchars($row['satuan']); ?></td>
                            <td>Rp <?php echo number_format($row['harga_beli'], 0, ',', '.'); ?></td>
                            <td>Rp <?php echo number_format($row['harga_jual'], 0, ',', '.'); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars($row['jumlah']); ?></td>
                            <td>
                                <div class="keterangan-container">
                                    <div class="keterangan-content" id="ket-<?php echo htmlspecialchars($row['id_barang']); ?>">
                                        <?php echo nl2br(htmlspecialchars($row['keterangan'] ?: '-')); ?>
                                        <div class="keterangan-fade"></div>
                                    </div>
                                    <?php if (strlen($row['keterangan']) > 60): ?>
                                        <a class="btn-read-more" onclick="toggleKeterangan(<?php echo htmlspecialchars($row['id_barang']); ?>, this)">Lihat Selengkapnya</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="text-center">
                                <a href="edit.php?id=<?php echo htmlspecialchars($row['id_barang']); ?>" class="btn btn-warning btn-sm">Edit</a>
                                <a href="hapus.php?id=<?php echo htmlspecialchars($row['id_barang']); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus data ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php } 
                    } else { ?>
                        <tr>
                            <td colspan="10" class="text-center">Belum ada data barang.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleKeterangan(id, btn) {
        const content = document.getElementById('ket-' + id);
        const isExpanded = content.classList.contains('expanded');
        
        if (isExpanded) {
            content.classList.remove('expanded');
            btn.innerText = 'Lihat Selengkapnya';
        } else {
            content.classList.add('expanded');
            btn.innerText = 'Sembunyikan';
        }
    }
</script>
</body>
</html>
