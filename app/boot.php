<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server' ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/data/hata.log');
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/market.php';
require __DIR__ . '/harita.php';
require __DIR__ . '/endeks.php';
require __DIR__ . '/sayac.php';
db();
