<?php

// Iniciar sesión solo si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['sesion_email'])) {

    $email_sesion = $_SESSION['sesion_email'];

    $sql = "SELECT 
                us.id_usuario AS id_usuario, 
                us.email AS email, 
                rol.id_rol AS id_rol,  
                CONCAT(us.nombres, ' ', us.apellidos) AS nombres,
                rol.rol AS nombre_rol
            FROM tb_usuarios AS us 
            INNER JOIN tb_roles AS rol 
                ON us.id_rol = rol.id_rol 
            WHERE us.email = :email_sesion";

    $query = $pdo->prepare($sql);
    $query->execute([
        'email_sesion' => $email_sesion
    ]);

    $usuario = $query->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {

        // Guardar datos en sesión
        $_SESSION['id_usuario']  = $usuario['id_usuario'];
        $_SESSION['nombre_rol']  = $usuario['nombre_rol'];

        $rol_id         = $usuario['id_rol'];
        $nombres_sesion = $usuario['nombres'];

        // Consultar módulos permitidos
        $query = $pdo->prepare("
            SELECT LOWER(m.nombre) AS nombre
            FROM tb_modulos m
            INNER JOIN tb_permisos p 
                ON m.id_modulo = p.id_modulo
            WHERE 
                p.id_rol = :rol_id 
                AND p.estado = 'activo'
        ");

        $query->execute([
            'rol_id' => $rol_id
        ]);

        $modulos_permitidos = $query->fetchAll(PDO::FETCH_COLUMN);

    } else {

        // Usuario no encontrado
        header('Location: ' . $URL . '/login');
        exit();

    }

} else {

    // No hay sesión
    header('Location: ' . $URL . '/login');
    exit();

}