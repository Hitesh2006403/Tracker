<?php
declare(strict_types=1);

// Choose Yourself — Database & App Configuration
// Matches default XAMPP MySQL settings (no password for root).
define('CY_DB_HOST', getenv('CY_DB_HOST') ?: '127.0.0.1');
define('CY_DB_PORT', (int)(getenv('CY_DB_PORT') ?: 3306));
define('CY_DB_NAME', getenv('CY_DB_NAME') ?: 'choose_yourself');
define('CY_DB_USER', getenv('CY_DB_USER') ?: 'root');
define('CY_DB_PASS', getenv('CY_DB_PASS') !== false ? (string)getenv('CY_DB_PASS') : '');
define('CY_DB_CHARSET', 'utf8mb4');

define('CY_APP_NAME', 'Choose Yourself');

// Auto-detect base URL path so app works at BOTH:
//   http://localhost/choose-yourself/   (XAMPP htdocs)
//   http://127.0.0.1:8080/              (PHP built-in server)
if (!defined('CY_BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(dirname($scriptName), '/');
    // Strip trailing /api or /includes if invoked from subfolder
    $dir = (string)preg_replace('#/(api|includes)$#', '', $dir);
    define('CY_BASE_URL', $dir === '' || $dir === '.' ? '' : $dir);
}

/** Build an internal URL honoring CY_BASE_URL. */
function cy_url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return CY_BASE_URL !== '' ? CY_BASE_URL . '/' : '/';
    }
    return (CY_BASE_URL !== '' ? CY_BASE_URL : '') . '/' . $clean;
}

/** Safe HTML escaping helper. */
function cy_e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
