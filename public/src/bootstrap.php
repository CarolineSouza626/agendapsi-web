<?php

declare(strict_types=1);

$sessionDirectory = dirname(__DIR__) . '/database/sessions';
if (!is_dir($sessionDirectory)) {
    mkdir($sessionDirectory, 0775, true);
}
session_save_path($sessionDirectory);
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);
session_start();

date_default_timezone_set('America/Cuiaba');

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/helpers.php';

$pdo = database();
