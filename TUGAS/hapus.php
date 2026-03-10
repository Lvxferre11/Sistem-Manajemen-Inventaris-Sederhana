<?php
include 'config.php';

// Ambil ID dan validasi
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

try {
    $koneksi->beginTransaction();

    // 1. Ambil info foto sebelum dihapus dari DB
    $query_select = "SELECT foto FROM tabel_barang WHERE id_barang = :id";
    $stmt_select = $koneksi->prepare($query_select);
    $stmt_select->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt_select->execute();
    $data = $stmt_select->fetch();

    if ($data) {
        // 2. Hapus file foto dari folder uploads jika ada
        $upload_dir = "uploads/";
        if ($data['foto'] && file_exists($upload_dir . $data['foto'])) {
            if (!unlink($upload_dir . $data['foto'])) {
                throw new Exception("Gagal menghapus file foto.");
            }
        }

        // 3. Hapus data dari database
        $query_delete = "DELETE FROM tabel_barang WHERE id_barang = :id";
        $stmt_delete = $koneksi->prepare($query_delete);
        $stmt_delete->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt_delete->execute();

        $koneksi->commit();

        echo "<script>alert('Data berhasil dihapus!'); window.location.href='index.php';</script>";
    } else {
        // Jika data tidak ditemukan, rollback (meskipun tidak ada perubahan)
        $koneksi->rollBack();
        echo "<script>alert('Data tidak ditemukan!'); window.location.href='index.php';</script>";
    }

} catch (Exception $e) {
    // Rollback transaksi jika terjadi error
    $koneksi->rollBack();
    die("Error: " . $e->getMessage());
}
?>
