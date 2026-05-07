<?php

require_once __DIR__ . '/../../config.php';

$email = trim($_POST['email'] ?? '');
$password_user = $_POST['password_user'] ?? '';

if ($email === '' || $password_user === '') {

    $_SESSION['mensaje'] = "Error: credenciales incompletas";
    header('Location: ' . $URL . '/login/');
    exit();
}

$sql = "SELECT id_usuario, email, nombres, password_user 
        FROM tb_usuarios 
        WHERE email = :email LIMIT 1";

$query = $pdo->prepare($sql);
$query->execute(['email' => $email]);

$usuario = $query->fetch(PDO::FETCH_ASSOC);

if ($usuario && password_verify($password_user, $usuario['password_user'])) {

    $_SESSION['sesion_email'] = $email;

    header('Location: ' . $URL . '/index.php');
    exit();
}

$_SESSION['mensaje'] = "Error: datos incorrectos";
header('Location: ' . $URL . '/login/');
exit();