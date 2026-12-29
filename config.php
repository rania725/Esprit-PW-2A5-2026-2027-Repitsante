<?php
declare(strict_types=1);

/**
 * Fichier pont racine — redirige vers la connexion PDO unique `config/database.php`.
 * Aucune classe Database dupliquée.
 */
require_once __DIR__ . '/config/database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
