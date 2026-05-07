<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vaciar sesión
$_SESSION = [];

// Destruir sesión
session_destroy();

// Redirigir al login
header("Location: $URL/login/");
exit;