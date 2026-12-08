<?php
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__, 2));
$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$scriptDirectory = dirname($scriptName);
$detectedBaseUrl = basename($scriptDirectory) === 'public' ? dirname($scriptDirectory) : '';
$configuredBaseUrl = getenv('POS_BASE_URL');
define('BASE_URL', rtrim((string) ($configuredBaseUrl !== false ? $configuredBaseUrl : $detectedBaseUrl), '/'));
$documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
$publicRoot = realpath(ROOT_PATH . '/public');
$assetPath = $documentRoot !== false && $publicRoot !== false && $documentRoot === $publicRoot
    ? '/assets'
    : '/public/assets';
define('PUBLIC_ASSET_URL', BASE_URL . $assetPath);
define('DB_HOST', (string) (getenv('POS_DB_HOST') ?: '127.0.0.1'));
define('DB_PORT', (string) (getenv('POS_DB_PORT') ?: '3306'));
define('DB_NAME', (string) (getenv('POS_DB_NAME') ?: 'db_pos'));
define('DB_USER', (string) (getenv('POS_DB_USER') ?: 'root'));
define('DB_PASS', (string) (getenv('POS_DB_PASS') ?: ''));
define('APP_DEBUG', filter_var(getenv('POS_DEBUG') ?: '0', FILTER_VALIDATE_BOOL));

date_default_timezone_set('Asia/Jakarta');
