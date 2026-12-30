<?php
declare(strict_types=1);
$host = getenv('HIRESWIPE_DB_HOST') ?: '127.0.0.1';
$port = getenv('HIRESWIPE_DB_PORT') ?: '3306';
$name = getenv('HIRESWIPE_DB_NAME') ?: 'hireswipe_db';
$user = getenv('HIRESWIPE_DB_USER') ?: 'root';
$pass = getenv('HIRESWIPE_DB_PASS') ?: '';
try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database unavailable. Import database/hireswipe_db.sql and check config/database.php.');
}
