<?php
include 'config.php';
require_once 'Validator.php';

// Ambil ID dari URL dan validasi
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Ambil data lama menggunakan PDO Prepared Statement
try {
    $query_select = "SELECT * FROM tabel_barang WHERE id_barang = :id";
    $stmt_select = $koneksi->prepare($query_select);
    $stmt_select->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt_select->execute();
    $data = $stmt_select->fetch();
} catch (PDOException $e) {
    die("Error mengambil data: " . $e->getMessage());
}

if (!$data) {
    echo "<script>alert('Data tidak ditemukan!'); window.location.href='index.php';</script>";
    exit;
}

if (isset($_POST['update'])) {
    $validator = new Validator($_POST);
    
    // Validasi input
    $kode_barang    = $validator->validate('kode_barang', 'Kode barang', 'required|min_length:3');
    $nama_barang    = $validator->validate('nama_barang', 'Nama barang', 'required|alpha_spaces');
    $satuan         = $validator->validate('satuan', 'Satuan', 'required');
    $harga_beli     = (float)$validator->validate('harga_beli', 'Harga beli', 'required|positive_numeric');
    $harga_jual     = (float)$validator->validate('harga_jual', 'Harga jual', 'required|positive_numeric');
    $jumlah         = (int)$validator->validate('jumlah', 'Jumlah stok', 'required|positive_numeric');
    $tanggal_masuk  = $validator->validate('tanggal_masuk', 'Tanggal masuk', 'required');
    $keterangan     = $validator->validate('keterangan', 'Keterangan', '');

    $errors = $validator->getAllErrorMessages();

    $foto_db = $data['foto']; // Default ke foto lama

    // Cek apakah user mengupload foto baru
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0 && $_FILES['foto']['size'] > 0) {
        $foto_name = $_FILES['foto']['name'];
        $foto_tmp  = $_FILES['foto']['tmp_name'];
        $foto_size = $_FILES['foto']['size'];
        
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($foto_name, PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed_ext)) {
            $errors[] = "Format foto tidak didukung.";
        }
        
        if ($foto_size > 2 * 1024 * 1024) { // 2MB
            $errors[] = "Ukuran foto terlalu besar (Max 2MB).";
        }

        if (empty($errors)) {
            $new_foto_name = uniqid('IMG-', true) . '.' . $ext;
            $upload_dir = "uploads/";

            // Hapus foto lama jika ada
            if ($data['foto'] && file_exists($upload_dir . $data['foto'])) {
                unlink($upload_dir . $data['foto']);
            }

            if (move_uploaded_file($foto_tmp, $upload_dir . $new_foto_name)) {
                $foto_db = $new_foto_name;
            } else {
                $errors[] = "Gagal mengupload foto baru.";
            }
        }
    }

    if (empty($errors)) {
        try {
            // Gunakan transaksi untuk keamanan dan konsistensi
            $koneksi->beginTransaction();

            $query_update = "UPDATE tabel_barang SET 
                             kode_barang = :kode, nama_barang = :nama, satuan = :satuan, 
                             harga_beli = :beli, harga_jual = :jual, jumlah = :jml, 
                             tanggal_masuk = :tgl, keterangan = :ket, foto = :foto
                             WHERE id_barang = :id";

            $stmt_update = $koneksi->prepare($query_update);

            $stmt_update->bindParam(':kode', $kode_barang);
            $stmt_update->bindParam(':nama', $nama_barang);
            $stmt_update->bindParam(':satuan', $satuan);
            $stmt_update->bindParam(':beli', $harga_beli);
            $stmt_update->bindParam(':jual', $harga_jual);
            $stmt_update->bindParam(':jml', $jumlah, PDO::PARAM_INT);
            $stmt_update->bindParam(':tgl', $tanggal_masuk);
            $stmt_update->bindParam(':ket', $keterangan);
            $stmt_update->bindParam(':foto', $foto_db);
            $stmt_update->bindParam(':id', $id, PDO::PARAM_INT);

            $stmt_update->execute();
            
            // Commit transaksi jika berhasil
            $koneksi->commit();

            echo "<script>alert('Data berhasil diperbarui!'); window.location.href='index.php';</script>";
            exit;

        } catch (PDOException $e) {
            // Rollback jika terjadi kegagalan
            if ($koneksi->inTransaction()) {
                $koneksi->rollBack();
            }
            $errors[] = "Database error: " . $e->getMessage();
        }
    }

    if (!empty($errors)) {
        echo "<script>alert('" . implode("\n", $errors) . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data Barang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #ffc107; /* Warna utama untuk halaman edit (sesuai tombol update) */
            --text-color: #212529;
            --bg-light: #f8f9fa;
            --border-color: #ced4da;
            --input-focus-shadow: rgba(255, 193, 7, 0.25);
            --placeholder-color: #6c757d;
        }

        body { 
            background-color: var(--bg-light); 
            color: var(--text-color); /* Warna teks utama yang seragam */
        }
        
        .form-container { 
            background: white; 
            padding: 30px; 
            border-radius: 10px; 
            margin-top: 50px; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.1); 
            max-width: 600px; 
            margin-left: auto; 
            margin-right: auto; 
        }

        /* Custom Input Styling */
        .form-control, .form-select {
            border: 1px solid var(--border-color);
            color: var(--text-color);
            background-color: #ffffff;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .form-control::placeholder {
            color: #495057; /* Warna abu-abu yang lebih gelap dan solid */
            opacity: 1; /* Pastikan tidak ada transparansi */
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            outline: 0;
            box-shadow: 0 0 0 0.25rem var(--input-focus-shadow);
            color: var(--text-color);
        }

        .form-label {
            font-weight: 600;
            color: var(--text-color);
        }

        .img-preview { width: 100px; margin-bottom: 10px; border: 1px solid #ddd; padding: 5px; border-radius: 5px; }
    </style>
</head>
<body>

<div class="container">
    <div class="form-container">
        <h2 class="text-center mb-4">Form Edit Barang</h2>
        <form action="" method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="kode_barang" class="form-label">Kode Barang</label>
                <input type="text" class="form-control" name="kode_barang" id="kode_barang" value="<?php echo htmlspecialchars($data['kode_barang']); ?>" required minlength="3">
                <div class="form-text">Minimal 3 karakter.</div>
            </div>
            <div class="mb-3">
                <label for="nama_barang" class="form-label">Nama Barang</label>
                <input type="text" class="form-control" name="nama_barang" id="nama_barang" value="<?php echo htmlspecialchars($data['nama_barang']); ?>" required pattern="^[a-zA-Z\s]+$" title="Hanya huruf dan spasi yang diperbolehkan">
                <div class="form-text">Hanya huruf dan spasi.</div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="satuan" class="form-label">Satuan</label>
                    <select class="form-select" name="satuan" id="satuan" required>
                        <option value="Pcs" <?php echo ($data['satuan'] == 'Pcs') ? 'selected' : ''; ?>>Pcs</option>
                        <option value="Box" <?php echo ($data['satuan'] == 'Box') ? 'selected' : ''; ?>>Box</option>
                        <option value="Unit" <?php echo ($data['satuan'] == 'Unit') ? 'selected' : ''; ?>>Unit</option>
                        <option value="Kg" <?php echo ($data['satuan'] == 'Kg') ? 'selected' : ''; ?>>Kg</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="jumlah" class="form-label">Jumlah (Stok)</label>
                    <input type="number" class="form-control" name="jumlah" id="jumlah" value="<?php echo htmlspecialchars($data['jumlah']); ?>" required min="0">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="harga_beli" class="form-label">Harga Beli (Rp)</label>
                    <input type="number" step="0.01" class="form-control" name="harga_beli" id="harga_beli" value="<?php echo htmlspecialchars($data['harga_beli']); ?>" required min="0">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="harga_jual" class="form-label">Harga Jual (Rp)</label>
                    <input type="number" step="0.01" class="form-control" name="harga_jual" id="harga_jual" value="<?php echo htmlspecialchars($data['harga_jual']); ?>" required min="0">
                </div>
            </div>
            <div class="mb-3">
                <label for="tanggal_masuk" class="form-label">Tanggal Masuk</label>
                <input type="date" class="form-control" name="tanggal_masuk" id="tanggal_masuk" value="<?php echo htmlspecialchars($data['tanggal_masuk']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="keterangan" class="form-label">Keterangan</label>
                <textarea class="form-control" name="keterangan" id="keterangan" rows="3" placeholder="Masukkan deskripsi barang secara detail..."><?php echo htmlspecialchars($data['keterangan']); ?></textarea>
            </div>
            <div class="mb-3">
                <label for="foto" class="form-label">Foto Barang</label>
                <br>
                <?php if($data['foto']): ?>
                    <img src="uploads/<?php echo htmlspecialchars($data['foto']); ?>" class="img-preview" alt="Foto Lama">
                    <br>
                    <small class="text-muted">Biarkan kosong jika tidak ingin mengganti foto.</small>
                <?php endif; ?>
                <input type="file" class="form-control mt-2" name="foto" id="foto" accept="image/*">
            </div>
            
            <div class="d-grid gap-2">
                <button type="submit" name="update" class="btn btn-warning">Update Data</button>
                <a href="index.php" class="btn btn-secondary">Kembali</a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
