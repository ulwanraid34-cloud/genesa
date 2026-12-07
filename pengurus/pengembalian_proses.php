<?php
session_start(); require_once '../config/koneksi.php';
if(!isset($_SESSION['user_id'])){header('Location: ../login.php');exit;}
if(($_SESSION['role']??'')!=='pengurus'){header('Location: ../penyewa/dashboard.php');exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: pengembalian.php');exit;}
$tid=(int)($_POST['transaksi_id']??0);$kondisi=$_POST['kondisi']??'';$catatan=trim($_POST['catatan']??'');
if($tid<=0||!in_array($kondisi,['Baik','Rusak Ringan','Rusak Berat'],true)){header('Location: pengembalian.php?pesan=Data kondisi tidak valid');exit;}
try{$conn->begin_transaction();
$stmt=$conn->prepare("SELECT pengajuan_id,status_transaksi FROM transaksi WHERE id=? FOR UPDATE");$stmt->bind_param('i',$tid);$stmt->execute();$t=$stmt->get_result()->fetch_assoc();$stmt->close();
if(!$t||!in_array($t['status_transaksi'],['berlangsung','terlambat'],true))throw new Exception('Transaksi tidak ditemukan atau sudah dikembalikan.');
$pid=(int)$t['pengajuan_id'];
$stmt=$conn->prepare("SELECT barang_id,jumlah FROM detail_pengajuan WHERE pengajuan_id=?");$stmt->bind_param('i',$pid);$stmt->execute();$r=$stmt->get_result();$items=[];while($x=$r->fetch_assoc())$items[]=$x;$stmt->close();
if(!$items)throw new Exception('Detail barang tidak ditemukan.');
if($kondisi==='Baik'){$up=$conn->prepare("UPDATE barang SET stok_tersedia=LEAST(stok_total,stok_tersedia+?) WHERE id=?");foreach($items as $x){$qty=(int)$x['jumlah'];$bid=(int)$x['barang_id'];$up->bind_param('ii',$qty,$bid);$up->execute();}$up->close();}
$status=($kondisi==='Baik')?'selesai':'bermasalah';$catatanFinal='Kondisi: '.$kondisi.($catatan!==''?'. '.$catatan:'');
$stmt=$conn->prepare("UPDATE transaksi SET tanggal_pengembalian=CURRENT_DATE,status_transaksi=?,catatan_pengembalian=? WHERE id=?");$stmt->bind_param('ssi',$status,$catatanFinal,$tid);$stmt->execute();$stmt->close();
if($kondisi!=='Baik'){$stmt=$conn->prepare("UPDATE barang SET kondisi=? WHERE id=?");foreach($items as $x){$bid=(int)$x['barang_id'];$stmt->bind_param('si',$kondisi,$bid);$stmt->execute();}$stmt->close();}
$conn->commit();header('Location: pengembalian.php?pesan='.urlencode('Pengembalian berhasil dicatat.'));exit;
}catch(Throwable $e){$conn->rollback();header('Location: pengembalian.php?pesan='.urlencode('Gagal: '.$e->getMessage()));exit;}
