<?php
if (!defined('BASE_PATH')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

$dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
$dotenv->load();

$dotenv->required(['MAIL_HOST', 'MAIL_PORT', 'MAIL_USERNAME', 'MAIL_PASSWORD']);

define('SMTP_HOST', $_ENV['MAIL_HOST']);
define('SMTP_PORT', (int) $_ENV['MAIL_PORT']);
define('SMTP_USER', $_ENV['MAIL_USERNAME']);
define('SMTP_PASS', $_ENV['MAIL_PASSWORD']);
define('SMTP_FROM_EMAIL', $_ENV['MAIL_USERNAME']);
define('SMTP_FROM_NAME', APP_NAME);
