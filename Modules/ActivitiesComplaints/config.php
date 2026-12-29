<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';

if (!class_exists('config')) {
    final class config
    {
        public static function getConnexion(): PDO
        {
            return Database::getConnection();
        }
    }
}
