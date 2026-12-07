<?php
/**
 * Fungsi bantu yang dipakai bersama oleh beranda, katalog, dan halaman pengurus.
 */

/** Escape teks untuk HTML. */
function e($teks): string
{
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

/** Format angka menjadi rupiah, contoh: Rp 350.000 */
function rupiah($angka): string
{
    return 'Rp ' . number_format((int)$angka, 0, ',', '.');
}

/**
 * Menentukan URL gambar barang (relatif terhadap folder yang memanggil).
 * Urutan: foto unggahan pengurus -> gambar bawaan berdasarkan nama barang -> gambar netral.
 *
 * @param array  $barang  Baris tabel barang (minimal nama_barang, kategori; opsional gambar)
 * @param string $prefix  Awalan path, mis. '' (beranda) atau '../' (folder penyewa/pengurus)
 */
function gambar_barang(array $barang, string $prefix = ''): string
{
    $akar = dirname(__DIR__);

    if (!empty($barang['gambar'])) {
        $nama = basename($barang['gambar']);
        if (is_file($akar . '/uploads/barang/' . $nama)) {
            return $prefix . 'uploads/barang/' . rawurlencode($nama);
        }
    }

    if (!empty($barang['foto'])) {
        $path = ltrim(str_replace('\\', '/', $barang['foto']), '/');
        if (is_file($akar . '/' . $path)) {
            return $prefix . $path;
        }
    }

    $nama = strtolower($barang['nama_barang'] ?? '');
    $kategori = strtolower($barang['kategori'] ?? '');
    $peta = [
        'bass'      => 'produk-bass.jpg',
        'drum'      => 'produk-drum.jpg',
        'gitar'     => 'produk-gitar.jpg',
        'guitar'    => 'produk-gitar.jpg',
        'piano'     => 'produk-piano.jpg',
        'keyboard'  => 'produk-piano.jpg',
        'kamera'    => 'produk-kamera.png',
        'camera'    => 'produk-kamera.png',
        'proyektor' => 'produk-proyektor.png',
        'projector' => 'produk-proyektor.png',
        'tenda'     => 'produk-tenda.png',
        'kursi'     => 'produk-kursi.png',
        'sound'     => 'produk-speaker.png',
        'speaker'   => 'produk-speaker.png',
        'band'      => 'produk-band.jpg',
    ];
    foreach ($peta as $kata => $berkas) {
        if (strpos($nama, $kata) !== false) {
            return $prefix . 'assets/img/' . $berkas;
        }
    }
    return $prefix . 'assets/img/produk-placeholder.svg';
}

/**
 * Menyimpan foto barang yang diunggah pengurus.
 * Mengembalikan [nama_berkas|null, pesan_error|null]. Jika tidak ada file diunggah, hasilnya [null, null].
 */
function simpan_foto_barang(?array $berkas): array
{
    if (!$berkas || ($berkas['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($berkas['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Foto gagal diunggah. Coba lagi dengan file lain.'];
    }
    if ($berkas['size'] > 2 * 1024 * 1024) {
        return [null, 'Ukuran foto maksimal 2 MB.'];
    }

    $jenis = (new finfo(FILEINFO_MIME_TYPE))->file($berkas['tmp_name']);
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$jenis] ?? null;
    if ($ekstensi === null) {
        return [null, 'Format foto harus JPG, PNG, atau WEBP.'];
    }

    $folder = dirname(__DIR__) . '/uploads/barang';
    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        return [null, 'Folder penyimpanan foto tidak dapat dibuat.'];
    }
    $nama = bin2hex(random_bytes(8)) . '.' . $ekstensi;
    if (!move_uploaded_file($berkas['tmp_name'], $folder . '/' . $nama)) {
        return [null, 'Foto gagal disimpan di server.'];
    }
    return [$nama, null];
}

/** Hapus foto unggahan barang dan abaikan path di luar folder uploads/barang. */
function hapus_foto_barang(?string $nama): void
{
    if (!$nama) return;
    $nama = str_replace('\\', '/', trim($nama));
    if (strpos($nama, '/') !== false && strpos($nama, 'uploads/barang/') !== 0) {
        return;
    }

    $path = dirname(__DIR__) . '/uploads/barang/' . basename($nama);
    if (is_file($path)) @unlink($path);
}

/** Menyimpan surat pengajuan PDF wajib (maksimal 5 MB). */
function simpan_surat_pengajuan(?array $berkas): array
{
    if (!$berkas || !isset($berkas['error']) || $berkas['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, 'Surat resmi penyewaan wajib diunggah dalam format PDF.'];
    }
    if ($berkas['error'] === UPLOAD_ERR_INI_SIZE || $berkas['error'] === UPLOAD_ERR_FORM_SIZE) {
        return [null, 'Ukuran surat maksimal 5 MB.'];
    }
    if ($berkas['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Surat gagal diunggah. Silakan coba lagi.'];
    }
    if (!isset($berkas['tmp_name'], $berkas['size']) ||
        !is_uploaded_file($berkas['tmp_name'])) {
        return [null, 'Berkas unggahan tidak valid. Silakan pilih ulang surat PDF.'];
    }
    if ((int) $berkas['size'] <= 0 || (int) $berkas['size'] > 5 * 1024 * 1024) {
        return [null, 'Ukuran surat harus lebih dari 0 dan maksimal 5 MB.'];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($berkas['tmp_name']);
    $header = file_get_contents($berkas['tmp_name'], false, null, 0, 5);
    if ($mime !== 'application/pdf' || $header !== '%PDF-') {
        return [null, 'Format surat harus berupa file PDF yang valid.'];
    }

    $folder = dirname(__DIR__) . '/uploads/dokumen';
    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
        return [null, 'Folder penyimpanan surat tidak dapat dibuat.'];
    }

    $nama = bin2hex(random_bytes(16)) . '.pdf';
    if (!move_uploaded_file($berkas['tmp_name'], $folder . '/' . $nama)) {
        return [null, 'Surat gagal disimpan di server. Silakan coba lagi.'];
    }
    return [$nama, null];
}

/** Menghapus surat yang baru diunggah jika penyimpanan pengajuan gagal. */
function hapus_surat_pengajuan(?string $nama): void
{
    if (!$nama || !preg_match('/\A[a-f0-9]{32}\.pdf\z/', $nama)) {
        return;
    }
    $path = dirname(__DIR__) . '/uploads/dokumen/' . $nama;
    if (is_file($path) && !unlink($path)) {
        error_log('Gagal menghapus surat pengajuan sementara: ' . $nama);
    }
}

/** Tandai transaksi yang lewat tanggal rencana kembali sebagai "terlambat". */
function perbarui_status_terlambat(mysqli $conn): void
{
    $conn->query(
        "UPDATE transaksi SET status_transaksi = 'terlambat'
         WHERE status_transaksi = 'berlangsung'
           AND tanggal_pengembalian IS NULL
           AND tanggal_rencana_kembali < CURRENT_DATE"
    );
}

/** Hanya izinkan tujuan redirect internal yang aman setelah login. */
function tujuan_setelah_login(string $next): ?string
{
    if (preg_match('#^penyewa/pengajuan_tambah\.php\?id=\d+$#', $next)) {
        return $next;
    }
    return null;
}
