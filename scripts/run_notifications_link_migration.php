<?php

require __DIR__ . '/../app/Config/bootstrap.php';

use App\Core\Database;

$pdo = Database::connection();

$sql = file_get_contents(__DIR__ . '/../database/migration_notifications_link.sql');
$pdo->exec($sql);

$check = $pdo->query('SHOW COLUMNS FROM notifications LIKE "link"')->fetchColumn();
if ($check === 'link') {
    echo "OK\nnotifications.link column added.\n";
} else {
    echo "ERROR\nCould not verify notifications.link column.\n";
    exit(1);
}