<?php
// IMPORTANTE: Este archivo debe estar en UTF-8 sin BOM
// No debe haber espacios antes de <?php

// =======================
// INICIAR SESIÓN
// =======================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =======================
// BASE DE DATOS
// =======================
define('SERVIDOR', 'localhost');
define('USUARIO',  'c2840648_sistema');
define('PASSWORD','neWUfaso95');
define('BD',       'c2840648_sistema');

$dsn = "mysql:host=" . SERVIDOR . ";dbname=" . BD . ";charset=utf8";

try {

    $pdo = new PDO(
        $dsn,
        USUARIO,
        PASSWORD,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    error_log($e->getMessage());
    die('Error al conectar con la base de datos');

}

// =======================
// URL DEL SISTEMA
// =======================
$URL = "https://xn--hermanosfro-xcb.com";

// SMTP (correo - Ferozo)
define('SMTP_HOST', 'c2840648.ferozo.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'dpto_sistemas@xn--hermanosfro-xcb.com');
define('SMTP_PASS', 'HrnosFrios2026*');
define('SMTP_FROM_NAME', 'Departamento de Sistemas');


// =======================
// ZONA HORARIA
// =======================
date_default_timezone_set("America/Guayaquil");

$fechaHora = date('Y-m-d H:i:s');