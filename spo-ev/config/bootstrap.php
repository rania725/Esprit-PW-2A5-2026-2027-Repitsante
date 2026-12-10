<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../model/Evenement.php';
require_once __DIR__ . '/../model/Sponsor.php';
require_once __DIR__ . '/../controller/EvenementController.php';
require_once __DIR__ . '/../controller/SponsorController.php';

$pdo = Database::connect();w