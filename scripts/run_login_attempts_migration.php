<?php

require __DIR__ . '/../app/Config/bootstrap.php';

use App\Core\Database;

$pdo = Database::connection();

$sql = file_get_contents(__DIR__ . '/../database/migration_login_attempts.sql');
$pdo->exec($sql);

$check = $pdo->query('SHOW TABLES LIKE "login_attempts"')->fetchColumn();
if ($check === 'login_attempts') {
    echo "OK\nlogin_attempts table created.\n";
} else {
    echo "ERROR\nCould not verify login_attempts table.\n";
    exit(1);
}