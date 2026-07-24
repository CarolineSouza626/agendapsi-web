<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

if (currentUser()) {
    audit($pdo, 'logout', 'sessao');
}

$_SESSION = [];
session_destroy();
redirect('login.php');
