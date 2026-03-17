<?php
include 'config.php';
require_once 'Validator.php';

if (isset($_POST['submit'])) {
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

    // Proses Upload Foto
    $new_foto_name = null;
    $upload_dir = "uploads/";

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
        $foto_name = $_FILES['foto']['name'];
        $foto_tmp  = $_FILES['foto']['tmp_name'];
        $foto_size = $_FILES['foto']['size'];
        
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($foto_name, PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed_ext)) {
            $errors[] = "Format foto tidak didukung (Gunakan: jpg, jpeg, png, gif).";
        }
        
        if ($foto_size > 2 * 1024 * 1024) { // 2MB
            $errors[] = "Ukuran foto terlalu besar (Max 2MB).";
        }

        if (empty($errors)) {
            $new_foto_name = uniqid('IMG-', true) . '.' . $ext;

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            if (!move_uploaded_file($foto_tmp, $upload_dir . $new_foto_name)) {
                $errors[] = "Gagal memindahkan file foto.";
                $new_foto_name = null; // Set null jika gagal
            }
        }
    } else {
        $errors[] = "Foto wajib diunggah.";
    }

    // Jika tidak ada error, lanjutkan dengan transaksi database
    if (empty($errors)) {
        try {
            $koneksi->beginTransaction();

            $query = "INSERT INTO tabel_barang (kode_barang, nama_barang, satuan, harga_beli, harga_jual, jumlah, tanggal_masuk, keterangan, foto) 
                      VALUES (:kode, :nama, :satuan, :beli, :jual, :jml, :tgl, :ket, :foto)";
            
            $stmt = $koneksi->prepare($query);
            
            $stmt->bindParam(':kode', $kode_barang);
            $stmt->bindParam(':nama', $nama_barang);
            $stmt->bindParam(':satuan', $satuan);
            $stmt->bindParam(':beli', $harga_beli);
            $stmt->bindParam(':jual', $harga_jual);
            $stmt->bindParam(':jml', $jumlah, PDO::PARAM_INT);
            $stmt->bindParam(':tgl', $tanggal_masuk);
            $stmt->bindParam(':ket', $keterangan);
            $stmt->bindParam(':foto', $new_foto_name);
            
            $stmt->execute();

            $koneksi->commit();

            echo "<script>alert('Data berhasil ditambahkan!'); window.location.href='index.php';</script>";
            exit;

        } catch (PDOException $e) {
            $koneksi->rollBack();
            // Hapus file yang sudah terupload jika transaksi gagal
            if ($new_foto_name && file_exists($upload_dir . $new_foto_name)) {
                unlink($upload_dir . $new_foto_name);
            }
            $errors[] = "Database error: " . $e->getMessage();
        }
    }

    // Tampilkan semua error jika ada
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
    <title>Tambah Barang Baru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0d6efd;
            --text-color: #212529;
            --bg-light: #f8f9fa;
            --border-color: #ced4da;
            --input-focus-shadow: rgba(13, 110, 253, 0.25);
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
    </style>
</head>
<body>

<div class="container">
    <div class="form-container">
        <h2 class="text-center mb-4">Form Tambah Barang</h2>
        <form action="" method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="kode_barang" class="form-label">Kode Barang</label>
                <input type="text" class="form-control" name="kode_barang" id="kode_barang" required minlength="3">
                <div class="form-text">Minimal 3 karakter.</div>
            </div>
            <div class="mb-3">
                <label for="nama_barang" class="form-label">Nama Barang</label>
                <input type="text" class="form-control" name="nama_barang" id="nama_barang" required pattern="^[a-zA-Z\s]+$" title="Hanya huruf dan spasi yang diperbolehkan">
                <div class="form-text">Hanya huruf dan spasi.</div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="satuan" class="form-label">Satuan</label>
                    <select class="form-select" name="satuan" id="satuan" required>
                        <option value="">Pilih Satuan</option>
                        <option value="Pcs">Pcs</option>
                        <option value="Box">Box</option>
                        <option value="Unit">Unit</option>
                        <option value="Kg">Kg</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="jumlah" class="form-label">Jumlah (Stok)</label>
                    <input type="number" class="form-control" name="jumlah" id="jumlah" required min="0">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="harga_beli" class="form-label">Harga Beli (Rp)</label>
                    <input type="number" step="0.01" class="form-control" name="harga_beli" id="harga_beli" required min="0">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="harga_jual" class="form-label">Harga Jual (Rp)</label>
                    <input type="number" step="0.01" class="form-control" name="harga_jual" id="harga_jual" required min="0">
                </div>
            </div>
            <div class="mb-3">
                <label for="tanggal_masuk" class="form-label">Tanggal Masuk</label>
                <input type="date" class="form-control" name="tanggal_masuk" id="tanggal_masuk" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="mb-3">
                <label for="keterangan" class="form-label">Keterangan</label>
                <textarea class="form-control" name="keterangan" id="keterangan" rows="3" placeholder="Masukkan deskripsi barang secara detail..."></textarea>
            </div>
            <div class="mb-3">
                <label for="foto" class="form-label">Foto Barang (Wajib)</label>
                <input type="file" class="form-control" name="foto" id="foto" accept="image/*" required>
            </div>
            
            <div class="d-grid gap-2">
                <button type="submit" name="submit" class="btn btn-success">Simpan Data</button>
                <a href="index.php" class="btn btn-secondary">Kembali</a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
