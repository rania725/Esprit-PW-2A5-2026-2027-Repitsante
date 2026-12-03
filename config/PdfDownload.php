<?php
declare(strict_types=1);

class PdfDownload
{
    public static function send(array $prescription): never
    {
        $lines = [
            'REPIT SANTE - ORDONNANCE (DEMONSTRATION)',
            'Ordonnance no ' . $prescription['id_ordonnance'],
            'Date : ' . $prescription['date'],
            'Fiche medicale no ' . $prescription['id_fiche'],
            'Groupe sanguin : ' . $prescription['type_sanguin'],
            '',
            'Medicaments :',
            $prescription['medicaments'],
            '',
            'Conseils :',
            $prescription['conseils'],
            '',
            'Document de demonstration - donnees fictives.',
        ];

        $text = "BT\n/F1 11 Tf\n50 790 Td\n";
        foreach ($lines as $index => $line) {
            if ($index > 0) {
                $text .= "0 -20 Td\n";
            }
            $line = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $line) ?: '';
            $line = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $line) ?? '';
            $line = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $text .= '(' . $line . ") Tj\n";
        }
        $text .= "ET";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length ' . strlen($text) . " >>\nstream\n" . $text . "\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="ordonnance-' . (int) $prescription['id_ordonnance'] . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }
}
