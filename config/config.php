<?php
/**
 * EduCore SMS — core application configuration
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Dhaka');

define('APP_NAME', 'EduCore SMS');
define('APP_TAGLINE', 'School Management System');

// Auto-detect the base URL path so the app works whether it's placed at the
// web root (http://localhost/) or in a sub-folder (http://localhost/educore-sms/).
$__projectRoot   = str_replace('\\', '/', dirname(__DIR__));
$__documentRoot  = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/')) : '';
$__basePath      = ($__documentRoot !== '' && strpos($__projectRoot, $__documentRoot) === 0)
    ? substr($__projectRoot, strlen($__documentRoot))
    : '';
define('BASE_URL', rtrim($__basePath, '/'));
unset($__projectRoot, $__documentRoot, $__basePath);

define('APP_CURRENCY_SYMBOL', '৳');
define('DEFAULT_LATE_FEE_PER_DAY', 5.00);  // library fine per day overdue
define('LIBRARY_LOAN_DAYS', 14);
