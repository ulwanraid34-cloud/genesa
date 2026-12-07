<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/pdf_sederhana.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'penyewa') {
    header('Location: ../login.php'); exit;
}
$id = (int)($_GET['id'] ?? 0);
$user_id = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT p.*, u.nama, u.email, u.no_hp FROM pengajuan p JOIN users u ON u.id=p.user_id WHERE p.id=? AND p.user_id=? AND p.status='disetujui'");
$stmt->bind_param('ii', $id, $user_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$data) { http_response_code(404); exit('Surat tidak ditemukan atau pengajuan belum disetujui.'); }
$stmt = $conn->prepare("SELECT b.nama_barang, d.jumlah FROM detail_pengajuan d JOIN barang b ON b.id=d.barang_id WHERE d.pengajuan_id=?");
$stmt->bind_param('i', $id); $stmt->execute(); $res=$stmt->get_result();
$items=[]; while($r=$res->fetch_assoc()) $items[]=$r; $stmt->close();
$baris = [
    'UKM GENESA', 'SURAT PENYEWAAN BARANG', 'Nomor: GENESA/' . str_pad((string)$id, 4, '0', STR_PAD_LEFT) . '/' . date('m/Y'), '',
    'Dengan ini menerangkan bahwa pengajuan berikut telah DISETUJUI oleh pengurus UKM GENESA.', '',
    'Nama penyewa : ' . $data['nama'], 'Email : ' . ($data['email'] ?: '-'), 'Nomor HP : ' . ($data['no_hp'] ?: '-'),
    'Tanggal pengajuan : ' . $data['tanggal_pengajuan'],
    'Tanggal penggunaan : ' . $data['tanggal_mulai'], 'Rencana pengembalian : ' . $data['tanggal_rencana_kembali'], '',
    'DAFTAR BARANG:'
];
foreach($items as $i=>$item) $baris[] = ($i+1) . '. ' . $item['nama_barang'] . ' - jumlah: ' . $item['jumlah'];
$baris = array_merge($baris, ['', 'Barang wajib dikembalikan sesuai tanggal rencana dan dalam kondisi yang dapat dipertanggungjawabkan.', '', 'Semarang, ' . date('d-m-Y')]);
buat_pdf_sederhana('SURAT PENYEWAAN BARANG UKM GENESA', $baris, 'surat-penyewaan-genesa-' . $id . '.pdf');
