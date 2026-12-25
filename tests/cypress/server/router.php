<?php

declare(strict_types=1);

/**
 * Router for the web server of PHP: does what www/.htaccess does on a real server.
 */

$root = (string) $_SERVER['DOCUMENT_ROOT'];
$file = realpath($root . rawurldecode((string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH)));

if ($file !== false && is_file($file) && str_starts_with($file, (string) realpath($root)) && !str_ends_with($file, '.php')) {
    // The web server sends the file
    return false;
}

$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['PHP_SELF']        = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';

require $root . '/index.php';
