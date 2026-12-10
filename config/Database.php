<?php
/** Connexion PDO unique (singleton). Adapter les identifiants à votre environnement. */
class Database
{
    private const DSN  = 'mysql:host=localhost;dbname=sante_inclusive;charset=utf8mb4';
    private const USER = 'root';
    private const PASS = '';

    private static ?PDO $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = new PDO(self::DSN, self::USER, self::PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }
}
