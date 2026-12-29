<?php
declare(strict_types=1);

/**
 * Connexion PDO unique de l'application Répit Santé (base repit_sante_final).
 * Expose getConnection(), get() et connect() pour compatibilité MVC entre tous les modules.
 */
final class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            self::loadEnvFile();

            $host = getenv('REPIT_DB_HOST') ?: getenv('DB_HOST') ?: '127.0.0.1';
            $port = getenv('REPIT_DB_PORT') ?: getenv('DB_PORT') ?: '3306';
            $name = getenv('REPIT_DB_NAME') ?: getenv('DB_NAME') ?: 'repit_sante_final';
            $user = getenv('REPIT_DB_USER') ?: getenv('DB_USER') ?: 'root';
            $password = getenv('REPIT_DB_PASSWORD');
            if ($password === false) {
                $password = getenv('DB_PASSWORD');
            }

            self::$connection = new PDO(
                "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
                $user,
                $password === false ? '' : $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        }

        return self::$connection;
    }

    /** Alias pour les modules Articles / Commentaires / Demande de don. */
    public static function get(): PDO
    {
        return self::getConnection();
    }

    /** Alias pour le module Sponsor & Événement. */
    public static function connect(): PDO
    {
        return self::getConnection();
    }

    private static function loadEnvFile(): void
    {
        $envFile = dirname(__DIR__) . '/.env';
        if (!is_file($envFile) || !is_readable($envFile)) {
            return;
        }
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $trimmed, 2);
            $key = trim($key);
            if ($key !== '' && getenv($key) === false) {
                putenv($key . '=' . trim($value, " \t\"'"));
            }
        }
    }
}
