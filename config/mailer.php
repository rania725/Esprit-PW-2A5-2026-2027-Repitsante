<?php
declare(strict_types=1);

require_once __DIR__ . '/private.php';
require_once __DIR__ . '/DonMailer.php';

/**
 * Configuration e-mail centralisée — utilise PHPMailer v7.5.2 via DonMailer.
 * Ne considère JAMAIS un e-mail comme envoyé si SMTP n'est pas configuré ou si PHPMailer échoue.
 */
function passwordResetEmailConfigured(): bool
{
    return DonMailer::isConfigured();
}

function sendPasswordResetCode(string $email, string $code, bool $registration = false): bool
{
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || preg_match('/\A[0-9]{6}\z/D', $code) !== 1) {
        error_log('Password reset email rejected: invalid email or code format.');
        return false;
    }

    $subject = $registration
        ? 'Confirmation de votre adresse Répit Santé'
        : 'Code de réinitialisation Répit Santé';
    $bodyHtml = '<p>Bonjour,</p>'
        . '<p>Votre code de vérification Répit Santé est : <strong style="font-size:20px;letter-spacing:2px;color:#082653">'
        . htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        . '</strong></p>'
        . '<p>Ce code est valable pendant <strong>10 minutes</strong> et ne peut être utilisé qu’une seule fois.</p>'
        . '<p>Si vous n’êtes pas à l’origine de cette demande, ignorez cet e-mail.</p>';
    $bodyText = "Votre code de vérification Répit Santé est : {$code}\nValable 10 minutes (usage unique).";

    return DonMailer::send($email, $subject, $bodyHtml, $bodyText);
}

function sendAppointmentNotification(string $email, string $patientName, string $date, string $heure, string $statusLabel): bool
{
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return false;
    }
    $safeName = htmlspecialchars($patientName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $subject = 'Rendez-vous Répit Santé — ' . $statusLabel;
    $html = "<p>Bonjour {$safeName},</p>"
        . "<p>Votre rendez-vous prévu le <strong>" . htmlspecialchars($date, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        . "</strong> à <strong>" . htmlspecialchars($heure, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        . "</strong> est désormais : <strong>" . htmlspecialchars($statusLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</strong>.</p>"
        . "<p>Cordialement,<br>L’équipe Répit Santé</p>";
    return DonMailer::send($email, $subject, $html);
}
