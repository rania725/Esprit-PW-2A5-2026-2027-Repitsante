<?php
declare(strict_types=1);

/**
 * Charge la configuration privée locale depuis :
 * 1) C:\xampp\repit-private\Projet-Final.ini (hors racine web — recommandé)
 * 2) .env à la racine du projet (protégé par .htaccess & .gitignore)
 * Les variables d'environnement Apache/système restent prioritaires.
 */
(static function (): void {
    $allowed = '/^(?:REPIT_DB_(?:HOST|PORT|NAME|USER|PASSWORD)|DB_(?:HOST|PORT|NAME|USER|PASSWORD)|REPIT_VERIFY_REGISTRATION|REPIT_MAIL_FROM|ADMIN_EMAIL|GEMINI_(?:API_KEY|MODEL)|OPENFDA_API_KEY|SMTP_(?:HOST|PORT|USER|PASS|FROM|SECURITY)|TWILIO_(?:ACCOUNT_SID|AUTH_TOKEN|FROM|MESSAGING_SERVICE_SID)|RECAPTCHA_(?:SITE_KEY|SECRET_KEY))$/D';

    $iniFile = getenv('REPIT_PRIVATE_CONFIG')
        ?: dirname(__DIR__, 3) . '/repit-private/' . basename(dirname(__DIR__)) . '.ini';
    if (is_file($iniFile) && is_readable($iniFile)) {
        $values = @parse_ini_file($iniFile, false, INI_SCANNER_RAW);
        if (is_array($values)) {
            foreach ($values as $key => $value) {
                $v = trim((string) $value);
                if ($v !== '' && preg_match($allowed, (string) $key) === 1 && getenv((string) $key) === false) {
                    putenv($key . '=' . $v);
                }
            }
        }
    }

    $envFile = dirname(__DIR__) . '/.env';
    if (is_file($envFile) && is_readable($envFile)) {
        $lines = @file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (is_array($lines)) {
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                    continue;
                }
                [$key, $value] = explode('=', $trimmed, 2);
                $key = trim($key);
                $val = trim($value, " \t\"'");
                if ($val !== '' && preg_match($allowed, $key) === 1 && getenv($key) === false) {
                    putenv($key . '=' . $val);
                }
            }
        }
    }
})();
