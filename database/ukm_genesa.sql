-- Database UKM GENESA
CREATE DATABASE IF NOT EXISTS ukm_genesha
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ukm_genesha;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(120) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(190) DEFAULT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  no_hp VARCHAR(30) DEFAULT NULL,
  asal_instansi VARCHAR(150) DEFAULT NULL,
  asal_organisasi VARCHAR(150) DEFAULT NULL,
  alamat TEXT DEFAULT NULL,
  role ENUM('penyewa','pengurus') NOT NULL DEFAULT 'penyewa',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS barang (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_barang VARCHAR(150) NOT NULL,
  kategori VARCHAR(100) NOT NULL,
  deskripsi TEXT DEFAULT NULL,
  harga_sewa INT UNSIGNED NOT NULL DEFAULT 0,
  foto VARCHAR(255) DEFAULT NULL,
  stok_total INT UNSIGNED NOT NULL DEFAULT 0,
  stok_tersedia INT UNSIGNED NOT NULL DEFAULT 0,
  kondisi ENUM('Baik','Rusak Ringan','Rusak Berat') NOT NULL DEFAULT 'Baik',
  status_barang ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_barang_status (status_barang),
  CONSTRAINT chk_stok_barang CHECK (stok_tersedia <= stok_total)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pengajuan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  jenis_pengajuan VARCHAR(50) NOT NULL,
  tanggal_pengajuan DATE NOT NULL,
  tanggal_mulai DATE NOT NULL,
  tanggal_rencana_kembali DATE NOT NULL,
  status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  catatan TEXT DEFAULT NULL,
  surat_peminjaman VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pengajuan_user (user_id),
  INDEX idx_pengajuan_status (status),
  CONSTRAINT fk_pengajuan_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detail_pengajuan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengajuan_id INT UNSIGNED NOT NULL,
  barang_id INT UNSIGNED NOT NULL,
  jumlah INT UNSIGNED NOT NULL,
  CONSTRAINT fk_detail_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_barang FOREIGN KEY (barang_id) REFERENCES barang(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_detail_pengajuan (pengajuan_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS keputusan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengajuan_id INT UNSIGNED NOT NULL,
  pengurus_id INT UNSIGNED NOT NULL,
  status_keputusan ENUM('disetujui','ditolak') NOT NULL,
  catatan TEXT DEFAULT NULL,
  tanggal_keputusan TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_keputusan_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_keputusan_pengurus FOREIGN KEY (pengurus_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_keputusan_pengajuan (pengajuan_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transaksi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengajuan_id INT UNSIGNED NOT NULL,
  tanggal_disetujui DATE NOT NULL,
  tanggal_rencana_kembali DATE NOT NULL,
  tanggal_pengembalian DATE DEFAULT NULL,
  status_transaksi ENUM('berlangsung','selesai','terlambat','bermasalah') NOT NULL DEFAULT 'berlangsung',
  catatan_pengembalian TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_transaksi_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  UNIQUE KEY uq_transaksi_pengajuan (pengajuan_id)
) ENGINE=InnoDB;

-- Data awal katalog barang.
INSERT INTO barang
  (nama_barang, kategori, deskripsi, harga_sewa, foto, stok_total, stok_tersedia, kondisi, status_barang)
VALUES
  ('Gitar Akustik', 'Alat Musik', 'Gitar biasa', 20000, 'assets/alat_musik/gitar-akustik.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Gitar Listrik', 'Alat Musik', 'Gitar tenaga listrik', 30000, 'assets/alat_musik/gitar-listrik.JPEG', 2, 2, 'Baik', 'aktif'),
  ('Bass', 'Alat Musik', 'Bass tenaga listrik', 30000, 'assets/alat_musik/bass.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Keyboard', 'Alat Musik', 'Keyboard Yamaha dengan tambahan stand serta pijakan', 30000, 'assets/alat_musik/keyboard.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Saron', 'Alat Musik', 'Saron tradisional, tidak termasuk pemukul', 15000, 'assets/alat_musik/saron.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Efek Gitar', 'Alat Musik', 'Efek untuk gitar listrik', 30000, 'assets/alat_musik/efek-gitar.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Drum Elektrik', 'Alat Musik', 'Drum tenaga listrik', 50000, 'assets/alat_musik/drum-elektrik.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Geber Besar', 'Alat Teater', 'Backdrop berwarna hitam dengan ukuran 3x4 meter', 10000, 'assets/alat_teater/geber-besar.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Geber Suwing', 'Alat Teater', 'Backdrop berwarna hitam dengan ukuran 2x6 meter', 5000, 'assets/alat_teater/geber-suwing.JPEG', 4, 4, 'Baik', 'aktif'),
  ('Geber Besar Kuning', 'Alat Teater', 'Backdrop berwarna kuning dengan ukuran 3x4 meter', 15000, 'assets/alat_teater/geber-besar-kuning.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Tikar', 'Alat Teater', 'Tikar bervariasi jenis dengan ukuran 180x280 meter', 5000, 'assets/alat_teater/tikar.JPEG', 6, 6, 'Baik', 'aktif'),
  ('Kabel Mentah', 'Alat Teater', 'Kabel listrik tembaga dengan ukuran panjang 2 meter', 5000, 'assets/alat_teater/kabel-mentah.JPEG', 2, 2, 'Baik', 'aktif'),
  ('Sound Pasif', 'Sound System', 'Sound system pasif dengan satu speaker dan amplifier internal', 40000, 'assets/sound_system/sound-pasif.JPEG', 2, 2, 'Baik', 'aktif'),
  ('Sound Aktif', 'Sound System', 'Sound system aktif dengan satu speaker dengan fitur bluetooth, bisa disambungkan dengan dua microphone, dan baterai yang bisa dicharger', 40000, 'assets/sound_system/sound-aktif.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Set Michrophone Wireless', 'Sound System', 'Dua microphone tenaga baterai tanpa terbatas kabel', 30000, 'assets/sound_system/microphone-wireless.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Mixer', 'Sound System', 'Pusat kontrol untuk semua sound system jika digunakan secara bersamaan', 50000, 'assets/sound_system/mixer.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Kabel Jack', 'Sound System', 'Kabel untuk menyambungkan alat musik menuju sound system', 5000, 'assets/sound_system/kabel-jack.JPEG', 8, 8, 'Baik', 'aktif'),
  ('Kabel SLR', 'Sound System', 'Kabel untuk menyambungkan sound system ke mixer atau untuk menyambungkan lampu parled ke dimmernya', 7000, 'assets/sound_system/kabel-slr.JPEG', 5, 5, 'Baik', 'aktif'),
  ('Lampu Spotlight', 'Lighting', 'Lampu yang cahayanya menyorot', 10000, 'assets/lighting/lampu-spotlight.JPEG', 2, 2, 'Baik', 'aktif'),
  ('Lampu Flood', 'Lighting', 'Mirip seperti lampu spotlight, tetapi memberikan cahaya yang lebih luas', 10000, 'assets/lighting/lampu-flood.JPEG', 2, 2, 'Baik', 'aktif'),
  ('Lampu Halogen Tabung', 'Lighting', 'Lampu utama digunakan untuk menyinari seluruh panggung', 10000, 'assets/lighting/halogen-tabung.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Lampu Halogen LED', 'Lighting', 'Lampu halogen berbasis LED, fungsinya masih sama', 10000, 'assets/lighting/halogen-led.JPEG', 2, 2, 'Baik', 'aktif'),
  ('Lampu Parled', 'Lighting', 'Lampu sorot dengan warna cahaya yang beragam', 15000, 'assets/lighting/lampu-parled.JPEG', 4, 4, 'Baik', 'aktif'),
  ('Dimmer', 'Lighting', 'Alat untuk mengontrol intensitas cahaya lampu spotlight, flood, dan halogen', 10000, 'assets/lighting/dimmer.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Dimmer Parled', 'Lighting', 'Alat untuk mengontrol intensitas cahaya lampu parled', 15000, 'assets/lighting/dimmer-parled.JPEG', 1, 1, 'Baik', 'aktif'),
  ('Tobong', 'Lighting', 'Wadah bagi lampu spotlight, dan flood agar cahanya bisa lebih berfokus di satu titik', 5000, 'assets/lighting/tobong.JPEG', 2, 2, 'Baik', 'aktif');
