<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

final class config
{
    public static function getConnexion(): PDO
    {
        return Database::getConnection();
    }
}
