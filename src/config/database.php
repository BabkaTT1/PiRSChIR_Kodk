<?php
function getPDO(): PDO {
    $host = getenv('DB_HOST') ?: 'mysql';
    $db   = getenv('DB_NAME') ?: 'catalog_3d';
    $user = getenv('DB_USER') ?: 'catalog_user';
    $pass = getenv('DB_PASS') ?: 'catalog_pass_2024';

    $dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    return new PDO($dsn, $user, $pass, $options);
}