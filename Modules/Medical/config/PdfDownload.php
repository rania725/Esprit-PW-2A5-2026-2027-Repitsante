<?php
declare(strict_types=1);

$composerAutoload = dirname(__DIR__, 3) . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
}

class PdfDownload
{
    public static function send(array $prescription): never
    {
        self::render(
            self::prescriptionHtml($prescription),
            'ordonnance-' . (int) $prescription['id_ordonnance'] . '.pdf'
        );
    }

    public static function sendMedicalRecord(array $record, array $prescriptions): never
    {
        self::render(
            self::medicalRecordHtml($record, $prescriptions),
            'fiche-medicale-' . (int) $record['id_fiche'] . '.pdf'
        );
    }

    private static function render(string $html, string $filename): never
    {
        if (!extension_loaded('gd')) {
            error_log('PdfDownload requires the PHP GD extension to render the PNG logo.');
            http_response_code(503);
            exit('La génération PDF requiert l’extension PHP GD. Activez extension=gd dans le php.ini d’Apache, puis redémarrez Apache.');
        }

        if (!class_exists(\Dompdf\Dompdf::class)) {
            error_log('PdfDownload Dompdf dependency is missing.');
            http_response_code(503);
            exit('La génération PDF est indisponible. Installez les dépendances Composer du projet.');
        }

        $options = new \Dompdf\Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        try {
            $dompdf->render();
            $pdf = $dompdf->output();
        } catch (\Exception $exception) {
            error_log('PdfDownload rendering error: ' . $exception->getMessage());
            http_response_code(503);
            exit('Le document PDF n’a pas pu être généré. Vérifiez les données puis réessayez.');
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-store');
        echo $pdf;
        exit;
    }

    private static function medicalRecordHtml(array $record, array $prescriptions): string
    {
        $number = str_pad((string) (int) $record['id_fiche'], 4, '0', STR_PAD_LEFT);
        $sections = '<section class="section"><h2>Informations du patient</h2><div class="info-grid">'
            . self::infoCard('Identifiant du compte', '#' . (int) $record['id_user'])
            . self::infoCard('Groupe sanguin', (string) $record['type_sanguin'], true)
            . self::infoCard('Date de la fiche', self::formatDate((string) $record['date']))
            . '</div></section>'
            . '<section class="section"><h2>Antécédents médicaux</h2><div class="text-card">'
            . self::paragraph((string) $record['maladies'])
            . '</div></section>'
            . '<section class="section"><h2>Description médicale</h2><div class="text-card">'
            . self::paragraph((string) $record['description'])
            . '</div></section>'
            . '<section class="section"><h2>Ordonnances associées</h2>';

        if (!$prescriptions) {
            $sections .= '<div class="text-card muted">Aucune ordonnance associée enregistrée.</div>';
        } else {
            foreach ($prescriptions as $prescription) {
                $sections .= '<article class="prescription-card"><div class="prescription-heading">'
                    . '<strong>Ordonnance n°' . self::escape(str_pad((string) (int) $prescription['id_ordonnance'], 4, '0', STR_PAD_LEFT)) . '</strong>'
                    . '<span>&nbsp;&nbsp;' . self::escape(self::formatDate((string) $prescription['date'])) . '</span></div>'
                    . '<h3>Médicaments enregistrés</h3>' . self::paragraph((string) $prescription['medicaments'])
                    . '<h3>Conseils consignés</h3>' . self::paragraph((string) $prescription['conseils'])
                    . '</article>';
            }
        }
        $sections .= '</section>';

        return self::document(
            'Fiche médicale',
            'Fiche médicale n°' . $number,
            self::formatDate((string) $record['date']),
            $sections
        );
    }

    private static function prescriptionHtml(array $prescription): string
    {
        $number = str_pad((string) (int) $prescription['id_ordonnance'], 4, '0', STR_PAD_LEFT);
        $sections = '<section class="section"><h2>Informations du patient</h2><div class="info-grid">'
            . self::infoCard('Identifiant du compte', '#' . (int) $prescription['id_user'])
            . self::infoCard('Groupe sanguin', (string) $prescription['type_sanguin'], true)
            . self::infoCard('Fiche médicale', 'N° ' . str_pad((string) (int) $prescription['id_fiche'], 4, '0', STR_PAD_LEFT))
            . '</div></section>'
            . '<section class="section"><h2>Médicaments prescrits</h2><div class="text-card">'
            . self::paragraph((string) $prescription['medicaments'])
            . '</div></section>'
            . '<section class="section"><h2>Conseils consignés</h2><div class="text-card">'
            . self::paragraph((string) $prescription['conseils'])
            . '</div></section>';

        return self::document(
            'Ordonnance',
            'Ordonnance n°' . $number,
            self::formatDate((string) $prescription['date']),
            $sections
        );
    }

    private static function document(string $title, string $number, string $date, string $sections): string
    {
        $logoPath = dirname(__DIR__, 3) . '/Views/assets/img/logo-repit-sante.png';
        if (!is_readable($logoPath)) {
            error_log('PdfDownload official logo asset is missing or unreadable.');
            http_response_code(503);
            exit('Le logo officiel est indisponible. Le document PDF n’a pas été généré.');
        }
        $logoContents = file_get_contents($logoPath);
        if (!is_string($logoContents) || $logoContents === '') {
            error_log('PdfDownload could not read official logo asset.');
            http_response_code(503);
            exit('Le logo officiel est indisponible. Le document PDF n’a pas été généré.');
        }
        $logo = 'data:image/png;base64,' . base64_encode($logoContents);

        return '<!doctype html><html lang="fr"><head><meta charset="utf-8"><style>' . self::styles() . '</style></head><body>'
            . '<div class="top-band"></div><img class="watermark" src="' . $logo . '" alt="">'
            . '<header class="pdf-header"><img src="' . $logo . '" alt="Répit Santé — logo complet">'
            . '<div class="pdf-header-label"><strong>DOCUMENT MÉDICAL</strong></div></header>'
            . '<main class="document-content"><div class="document-title">' . self::escape($title) . '</div>'
            . '<div class="document-meta"><span><strong>Document</strong>&nbsp;&nbsp;' . self::escape($number) . '</span>'
            . '<span><strong>Date du document</strong>&nbsp;&nbsp;' . self::escape($date) . '</span>'
            . '<span><strong>Émis le</strong>&nbsp;&nbsp;' . self::escape(date('d/m/Y')) . '</span></div>'
            . $sections
            . '</main><footer class="pdf-footer"><span>Répit Santé · Parcours médical coordonné</span>'
            . '<strong>&nbsp;&nbsp;·&nbsp;&nbsp;Document de test — Vérification professionnelle requise</strong></footer><div class="bottom-band"></div>'
            . '</body></html>';
    }

    private static function styles(): string
    {
        return <<<'CSS'
@page { size: A4 portrait; margin: 54mm 16mm 27mm; }
* { box-sizing: border-box; }
body { margin: 0; color: #243b5d; font-family: "DejaVu Sans", sans-serif; font-size: 10pt; line-height: 1.55; }
.top-band, .bottom-band { position: fixed; left: -16mm; width: 210mm; height: 3mm; background: #f32972; }
.top-band { top: -54mm; }
.bottom-band { bottom: -27mm; }
.pdf-header { position: fixed; top: -49mm; left: 0; right: 0; height: 31mm; display: flex; align-items: center; justify-content: space-between; }
.pdf-header img { display: block; width: 30mm; height: auto; object-fit: contain; }
.pdf-header-label { display: block; color: #082653; text-align: right; line-height: 1.25; }
.pdf-header-label strong, .pdf-header-label span { display: block; }
.pdf-header-label strong { font-size: 9pt; letter-spacing: 1pt; }
.pdf-header-label span { margin-top: 1.5mm; color: #69758b; font-size: 8pt; }
.watermark { position: fixed; top: 88mm; left: 50mm; z-index: -1; width: 110mm; height: auto; opacity: .055; }
.document-content { position: relative; z-index: 1; }
.document-title { margin-bottom: 5mm; padding: 4mm 5mm; color: #fff; background: #082653; border-radius: 2mm; font-size: 15pt; font-weight: bold; text-transform: uppercase; }
.document-meta { margin-bottom: 8mm; padding: 3mm 0; display: flex; justify-content: space-between; gap: 4mm; border-bottom: .3mm solid #f2c4d8; color: #69758b; font-size: 8pt; }
.document-meta span { display: grid; gap: 1mm; }
.document-meta strong { color: #f32972; font-size: 7pt; text-transform: uppercase; letter-spacing: .4pt; }
.section { margin: 0 0 7mm; page-break-inside: avoid; }
.section h2 { margin: 0 0 3mm; padding-bottom: 2mm; color: #f32972; border-bottom: .4mm solid #f5c9dd; font-size: 11pt; }
.info-grid { display: flex; gap: 3mm; }
.info-card { min-width: 0; flex: 1; padding: 3mm; background: #f7f9fc; border: .25mm solid #e2e8f1; border-radius: 2mm; }
.info-card span { display: block; margin-bottom: 1mm; color: #69758b; font-size: 7.5pt; }
.info-card strong { color: #082653; font-size: 10pt; }
.info-card .pink { color: #f32972; }
.text-card, .prescription-card { padding: 4mm; background: #fbfcfe; border: .25mm solid #e2e8f1; border-left: 1mm solid #f32972; border-radius: 2mm; page-break-inside: avoid; }
.text-card p, .prescription-card p { margin: 0; overflow-wrap: anywhere; }
.muted { color: #69758b; }
.prescription-card { margin-bottom: 4mm; }
.prescription-heading { display: flex; justify-content: space-between; gap: 4mm; padding-bottom: 2mm; border-bottom: .25mm solid #e2e8f1; color: #082653; }
.prescription-heading span { color: #69758b; font-size: 8pt; }
.prescription-card h3 { margin: 3mm 0 1mm; color: #f32972; font-size: 8.5pt; }
.pdf-footer { position: fixed; right: 0; bottom: -20mm; left: 0; display: flex; justify-content: space-between; gap: 4mm; padding-top: 2mm; color: #69758b; border-top: .25mm solid #f5c9dd; font-size: 7pt; }
.pdf-footer strong { color: #082653; font-weight: normal; }
CSS;
    }

    private static function infoCard(string $label, string $value, bool $pink = false): string
    {
        return '<div class="info-card"><span>' . self::escape($label) . '</span><strong'
            . ($pink ? ' class="pink"' : '') . '>' . self::escape($value) . '</strong></div>';
    }

    private static function paragraph(string $value): string
    {
        return '<p>' . nl2br(self::escape($value)) . '</p>';
    }

    private static function formatDate(string $value): string
    {
        $timestamp = strtotime($value);
        return $timestamp === false ? $value : date('d/m/Y', $timestamp);
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
