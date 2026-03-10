CREATE DATABASE IF NOT EXISTS db_inventaris;
USE db_inventaris;

CREATE TABLE IF NOT EXISTS tabel_barang (
    id_barang INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(50) UNIQUE NOT NULL,
    nama_barang VARCHAR(150) NOT NULL,
    satuan VARCHAR(50),
    harga_beli DECIMAL(15,2),
    harga_jual DECIMAL(15,2),
    jumlah INT,
    tanggal_masuk DATE,
    keterangan TEXT,
    foto VARCHAR(100)
);
