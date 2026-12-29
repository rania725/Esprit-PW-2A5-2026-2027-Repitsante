<?php
declare(strict_types=1);

/**
 * [RECONSTRUIT — Aziz / medazizabdelleoui]
 * Service d'envoi d'e-mails via PHPMailer avec journalisation dans `don_email_notifications`.
 * Aucune clé/mot de passe SMTP codé en dur : lit les variables d'environnement / .env.
 */

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}
require_once __DIR__ . '/private.php';
require_once __DIR__ . '/database.php';

use PHPMailer\PHPMailer\PHPMailer;

final class DonMailer
{
    public static function isConfigured(): bool
    {
        $host = trim((string) getenv('SMTP_HOST'));
        $user = trim((string) getenv('SMTP_USER'));
        $pass = trim((string) getenv('SMTP_PASS'));
        $from = trim((string) (getenv('SMTP_FROM') ?: getenv('REPIT_MAIL_FROM')));
        return class_exists(PHPMailer::class)
            && $host !== ''
            && $host !== 'smtp.example.com'
            && $user !== ''
            && $pass !== ''
            && filter_var($from, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function send(string $recipient, string $subject, string $htmlBody, ?string $textBody = null): bool
    {
        $recipient = trim($recipient);
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            self::logNotification($recipient, $subject, 'failed', 'Adresse destinataire invalide.');
            return false;
        }

        if (!self::isConfigured()) {
            self::logNotification($recipient, $subject, 'failed', 'SMTP non configuré dans l’environnement local.');
            return false;
        }

        try {
            $mail = new PHPMailer(true);
            $mail->CharSet = 'UTF-8';
            $mail->isSMTP();
            $mail->Host = (string) getenv('SMTP_HOST');
            $mail->Port = (int) (getenv('SMTP_PORT') ?: 587);
            $mail->SMTPAuth = true;
            $mail->Username = (string) getenv('SMTP_USER');
            $mail->Password = (string) getenv('SMTP_PASS');
            $sec = strtolower(trim((string) (getenv('SMTP_SECURITY') ?: '')));
            $mail->SMTPSecure = ($sec === 'smtps' || $mail->Port === 465)
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;

            $from = (string) (getenv('SMTP_FROM') ?: getenv('REPIT_MAIL_FROM'));
            $mail->setFrom($from, 'Répit Santé');
            $mail->addAddress($recipient);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody ?? strip_tags($htmlBody);

            $mail->send();
            self::logNotification($recipient, $subject, 'sent', null);
            return true;
        } catch (Throwable $e) {
            self::logNotification($recipient, $subject, 'failed', mb_substr($e->getMessage(), 0, 240));
            return false;
        }
    }

    public static function notifyDonationStatus(string $recipient, string $nom, string $typeSang, string $statut): bool
    {
        $libelle = match ($statut) {
            'validee' => 'validée',
            'rejetee' => 'rejetée',
            default => 'en attente de vérification',
        };
        $subject = "Mise à jour de votre demande de don ({$typeSang})";
        $safeNom = htmlspecialchars($nom, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = "<p>Bonjour {$safeNom},</p><p>Votre demande de don de sang <strong>{$typeSang}</strong> est désormais <strong>{$libelle}</strong>.</p><p>Merci de votre solidarité.<br>L’équipe Répit Santé</p>";
        return self::send($recipient, $subject, $html);
    }

    public static function listNotifications(int $limit = 50): array
    {
        $st = Database::getConnection()->prepare(
            'SELECT id, recipient, subject, status, error_message, created_at
             FROM don_email_notifications
             ORDER BY created_at DESC
             LIMIT :lim'
        );
        $st->bindValue(':lim', max(1, min(200, $limit)), PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    private static function logNotification(string $recipient, string $subject, string $status, ?string $error): void
    {
        try {
            $st = Database::getConnection()->prepare(
                'INSERT INTO don_email_notifications (recipient, subject, status, error_message)
                 VALUES (:recipient, :subject, :status, :error)'
            );
            $st->execute([
                'recipient' => mb_substr($recipient, 0, 190),
                'subject' => mb_substr($subject, 0, 190),
                'status' => $status === 'sent' ? 'sent' : 'failed',
                'error' => $error,
            ]);
        } catch (Throwable $e) {
            error_log('DonMailer log error: ' . $e->getMessage());
        }
    }
}
