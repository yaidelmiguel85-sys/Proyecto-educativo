<?php
// TutorMaster Pro Configuration
define('SITE_NAME', 'TutorMaster Pro');
define('SITE_URL', 'http://localhost/tutormaster');
define('DB_PATH', __DIR__ . '/data/tutormaster.db');
define('TIMEZONE', 'America/New_York');
define('DEBUG', true);
define('UPLOAD_PATH', __DIR__ . '/assets/uploads');

// Roles
define('ROLE_ADMIN', 'admin');
define('ROLE_INSTRUCTOR', 'instructor');
define('ROLE_STUDENT', 'student');

// Test types
$test_types = ['SAT', 'ACT', 'PSAT', 'SHSAT', 'Custom'];

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Manejo de errores
if (DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Configurar zona horaria
date_default_timezone_set(TIMEZONE);
?>
