<?php
/** PDF sederhana tanpa library eksternal (A4, font Helvetica). */
function pdf_teks_aman(string $teks): string {
    $teks = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $teks);
    return str_replace(["\\", "(", ")", "\r", "\n"], ["\\\\", "\\(", "\\)", " ", " "], $teks);
}

function buat_pdf_sederhana(string $judul, array $baris, string $namaFile): void {
    $konten = "BT\n/F1 16 Tf\n50 790 Td\n(" . pdf_teks_aman($judul) . ") Tj\n/F1 10 Tf\n";
    $y = 755;
    foreach ($baris as $barisTeks) {
        $barisTeks = (string)$barisTeks;
        $potongan = explode("\n", wordwrap($barisTeks, 92, "\n", true));
        foreach ($potongan as $potong) {
            if ($y < 55) {
                break 2;
            }
            $konten .= "1 0 0 1 50 {$y} Tm\n(" . pdf_teks_aman($potong) . ") Tj\n";
            $y -= 17;
        }
    }
    $konten .= "ET";

    $objek = [];
    $objek[] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objek[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
    $objek[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>';
    $objek[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objek[] = '<< /Length ' . strlen($konten) . " >>\nstream\n" . $konten . "\nendstream";

    $pdf = "%PDF-1.4\n%GENESA\n";
    $offset = [0];
    foreach ($objek as $i => $isi) {
        $nomor = $i + 1;
        $offset[$nomor] = strlen($pdf);
        $pdf .= "{$nomor} 0 obj\n{$isi}\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 6\n0000000000 65535 f \n";
    for ($i = 1; $i <= 5; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offset[$i]);
    }
    $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $namaFile) . '"');
    header('Content-Length: ' . strlen($pdf));
    echo $pdf;
    exit;
}
