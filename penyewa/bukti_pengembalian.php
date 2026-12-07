<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/pdf_sederhana.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'penyewa') { header('Location: ../login.php'); exit; }
$id=(int)($_GET['id']??0); $uid=(int)$_SESSION['user_id'];
$stmt=$conn->prepare("SELECT p.*, u.nama, t.tanggal_pengembalian, t.status_transaksi, t.catatan_pengembalian FROM pengajuan p JOIN users u ON u.id=p.user_id JOIN transaksi t ON t.pengajuan_id=p.id WHERE p.id=? AND p.user_id=? AND t.tanggal_pengembalian IS NOT NULL");
$stmt->bind_param('ii',$id,$uid); $stmt->execute(); $d=$stmt->get_result()->fetch_assoc(); $stmt->close();
if(!$d){http_response_code(404);exit('Bukti pengembalian belum tersedia.');}
$stmt=$conn->prepare("SELECT b.nama_barang, dp.jumlah FROM detail_pengajuan dp JOIN barang b ON b.id=dp.barang_id WHERE dp.pengajuan_id=?"); $stmt->bind_param('i',$id);$stmt->execute();$r=$stmt->get_result();$items=[];while($x=$r->fetch_assoc())$items[]=$x;$stmt->close();
$lines=['UKM GENESA','BUKTI PENGEMBALIAN BARANG','Nomor transaksi: '.str_pad((string)$id,4,'0',STR_PAD_LEFT),'','Nama penyewa: '.$d['nama'],'Tanggal pengembalian: '.$d['tanggal_pengembalian'],'Status: '.strtoupper($d['status_transaksi']),'','Barang yang dikembalikan:'];
foreach($items as $i=>$x)$lines[]=($i+1).'. '.$x['nama_barang'].' - jumlah: '.$x['jumlah'];
$lines=array_merge($lines,['','Kondisi / catatan pengembalian: '.($d['catatan_pengembalian']?:'-'),'','Dokumen ini merupakan bukti bahwa proses pengembalian telah dicatat oleh pengurus UKM GENESA.','','Semarang, '.date('d-m-Y')]);
buat_pdf_sederhana('BUKTI PENGEMBALIAN BARANG', $lines, 'bukti-pengembalian-genesa-'.$id.'.pdf');
