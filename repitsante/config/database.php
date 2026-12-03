<?php
/**
 * config/database.php
 * Connexion PDO sécurisée (Singleton)
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=localhost;dbname=repit_sante_rdv;charset=utf8mb4',
                    'root',
                    '', // mot de passe MySQL si nécessaire
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
            } catch (PDOException $e) {
                die('Erreur de connexion à la base de données.');
            }
        }
        return self::$pdo;
    }
}
