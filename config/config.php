<?php
declare(strict_types=1);
define('APP_NAME', 'HireSwipe');
define('BASE_URL', '/HireSwipe');
define('UPLOAD_DIR', dirname(__DIR__) . '/storage/uploads');
if (is_file(__DIR__ . '/local.php')) { require_once __DIR__ . '/local.php'; }
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_start();
}
