<?php
/**
 * Minimal FPDF-compatible PDF Generator (PDF 1.4) untuk Laporan PPDB SMK Nusantara
 * Mendukung AddPage, SetFont, Cell, Ln, Output (I/D/F) sesuai referensi FPDF fajarbaskoro.
 */
class FPDF {
    protected $pages = [];
    protected $currentPage = 0;
    protected $y = 40;
    protected $x = 40;
    protected $fontFamily = 'Helvetica';
    protected $fontStyle = '';
    protected $fontSize = 10;
    protected $orientation = 'L';
    protected $pageWidth = 841.89;  // A4 Landscape in pt
    protected $pageHeight = 595.28;

    public function __construct($orientation = 'L', $unit = 'mm', $size = 'A4') {
        $this->orientation = strtoupper($orientation);
        if ($this->orientation === 'P') {
            $this->pageWidth = 595.28;
            $this->pageHeight = 841.89;
        }
    }

    public function AddPage($orientation = '') {
        $this->currentPage++;
        $this->pages[$this->currentPage] = '';
        $this->x = 36;
        $this->y = 40;
    }

    public function SetFont($family, $style = '', $size = 0) {
        $fam = strtolower($family);
        if ($fam === 'times') $this->fontFamily = 'Times';
        elseif ($fam === 'courier') $this->fontFamily = 'Courier';
        else $this->fontFamily = 'Helvetica';
        $this->fontStyle = strtoupper($style);
        if ($size > 0) $this->fontSize = $size;
    }

    protected function getPdfFontKey() {
        if ($this->fontFamily === 'Times') {
            return strpos($this->fontStyle, 'B') !== false ? '/F4' : '/F3';
        }
        return strpos($this->fontStyle, 'B') !== false ? '/F2' : '/F1';
    }

    protected function escapePdf($txt) {
        $txt = iconv('UTF-8', 'ISO-8859-1//TRANSLIT', (string)$txt);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $txt);
    }

    public function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false) {
        $wPt = $w * 2.83465;
        $hPt = ($h > 0 ? $h : 6) * 2.83465;
        $yBottom = $this->pageHeight - $this->y - $hPt;

        if ($border) {
            $this->pages[$this->currentPage] .= sprintf("0.5 w %.2f %.2f %.2f %.2f re S\n", $this->x, $yBottom, $wPt, $hPt);
        }

        if ($txt !== '') {
            $escaped = $this->escapePdf($txt);
            $textWidth = strlen($txt) * ($this->fontSize * 0.5);
            $tx = $this->x + 4;
            if ($align === 'C') {
                $tx = $this->x + max(2, ($wPt - $textWidth) / 2);
            } elseif ($align === 'R') {
                $tx = $this->x + max(2, $wPt - $textWidth - 4);
            }
            $ty = $yBottom + ($hPt - $this->fontSize) / 2 + 2;
            $fontKey = $this->getPdfFontKey();
            $this->pages[$this->currentPage] .= sprintf("BT %s %.1f Tf %.2f %.2f Td (%s) Tj ET\n", $fontKey, $this->fontSize, $tx, $ty, $escaped);
        }

        if ($ln == 1) {
            $this->x = 36;
            $this->y += $hPt;
            if ($this->y + 40 > $this->pageHeight) {
                $this->AddPage();
            }
        } else {
            $this->x += $wPt;
        }
    }

    public function Ln($h = 6) {
        $this->x = 36;
        $this->y += $h * 2.83465;
    }

    public function Output($dest = 'I', $name = 'doc.pdf') {
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";

        $pageRefs = [];
        $objIdx = 7;
        foreach ($this->pages as $pNum => $content) {
            $pageObj = $objIdx++;
            $contentObj = $objIdx++;
            $pageRefs[] = "$pageObj 0 R";
            $objects[$pageObj] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R >> >> /Contents %d 0 R >>",
                $this->pageWidth, $this->pageHeight, $contentObj
            );
            $objects[$contentObj] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }

        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $pageRefs) . "] /Count " . count($pageRefs) . " >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";
        $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman >>";
        $objects[6] = "<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold >>";

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "$id 0 obj\n$body\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n$xrefPos\n%%EOF";

        if ($dest === 'D') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . basename($name) . '"');
            header('Content-Length: ' . strlen($pdf));
            echo $pdf;
            exit;
        } elseif ($dest === 'I') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($name) . '"');
            header('Content-Length: ' . strlen($pdf));
            echo $pdf;
            exit;
        }
        return $pdf;
    }
}
