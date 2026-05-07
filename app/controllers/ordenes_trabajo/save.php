<?php
include('../../config.php');

// Habilitar logging de errores
error_log("=== INICIO GUARDAR ORDEN ===");
error_log("POST recibido: " . print_r($_POST, true));

// Capturar los datos del formulario (mismos nombres que ya usas)
$fecha_orden        = $_POST['fecha_orden'] ?? null;
$numero_factura     = $_POST['numero_factura'] ?? null;
$cedula             = $_POST['cedula'] ?? null;
$nombre             = $_POST['nombre'] ?? null;
$correo             = $_POST['correo'] ?? null;
$id_horario_tecnico = $_POST['tecnico_id'] ?? null;
$fecha_instalacion  = $_POST['fecha_instalacion'] ?? null;

$id_producto        = $_POST['id_producto'] ?? null;
$iva_porcentaje     = $_POST['iva_porcentaje'] ?? 0.00;
$precio_venta       = $_POST['precio_venta'] ?? 0.00;
$valor_iva          = $_POST['valor_iva'] ?? 0.00;
$total_con_iva      = $_POST['total_con_iva'] ?? 0.00;
$datos_extras       = $_POST['datos_extras'] ?? null;

$fyh_creacion       = date('Y-m-d H:i:s');

error_log("Datos capturados:");
error_log("  fecha_orden: $fecha_orden");
error_log("  numero_factura: $numero_factura");
error_log("  cedula: $cedula");
error_log("  nombre: $nombre");
error_log("  correo: $correo");
error_log("  id_horario_tecnico: $id_horario_tecnico");
error_log("  fecha_instalacion: $fecha_instalacion");
error_log("  id_producto: $id_producto");
error_log("  iva_porcentaje: $iva_porcentaje");
error_log("  precio_venta: $precio_venta");
error_log("  valor_iva: $valor_iva");
error_log("  total_con_iva: $total_con_iva");
error_log("  datos_extras: " . substr($datos_extras, 0, 100));

try {
    error_log("Iniciando validaciones...");
    
    if (!$fecha_instalacion) {
        error_log("ERROR: fecha_instalacion está vacía");
        throw new Exception('La fecha de instalación/mantenimiento es obligatoria');
    }

    // Validar campos obligatorios
    if (!$fecha_orden) {
        error_log("ERROR: fecha_orden está vacía");
        throw new Exception('La fecha de orden es obligatoria');
    }
    if (!$numero_factura) {
        error_log("ERROR: numero_factura está vacío");
        throw new Exception('El número de factura es obligatorio');
    }
    if (!$id_horario_tecnico) {
        error_log("ERROR: id_horario_tecnico está vacío");
        throw new Exception('Debe seleccionar un técnico');
    }

    // Normaliza "YYYY-MM-DDTHH:MM" -> "YYYY-MM-DD HH:MM" y fija segundos a :00
    $fmNorm = str_replace('T', ' ', $fecha_instalacion);
    $dt = DateTime::createFromFormat('Y-m-d H:i', $fmNorm)
       ?: DateTime::createFromFormat('Y-m-d H:i:s', $fmNorm)
       ?: new DateTime($fmNorm);
    if (!$dt) {
        error_log("ERROR: Formato de fecha inválido: $fecha_instalacion");
        throw new Exception('Formato de fecha_instalacion inválido');
    }
    $fecha_instalacion_sql = $dt->format('Y-m-d H:i:00');
    error_log("Fecha instalación normalizada: $fecha_instalacion_sql");

    // Decodificar datos_extras para obtener los items del carrito
    $items_data = json_decode($datos_extras, true);
    error_log("Items decodificados: " . print_r($items_data, true));
    
    if (!$items_data || !isset($items_data['items']) || !is_array($items_data['items'])) {
        error_log("ERROR: No se encontraron items en datos_extras o formato inválido");
        throw new Exception('No se encontraron productos en la orden');
    }

    $items = $items_data['items'];
    error_log("Total de items a guardar: " . count($items));

    // INSERT para cada producto del carrito
    // NOTA: ordenes_instalacion NO tiene la columna fecha_proximo_mantenimiento (solo ordenes_mantenimiento la tiene)
    $sql = "INSERT INTO ordenes_instalacion (
                fecha_orden, numero_factura, cedula, nombre_cliente, correo_cliente, id_horario_tecnico,
                fecha_instalacion,
                id_producto, iva_porcentaje, precio_venta, valor_iva, total_con_iva, datos_extras, fyh_creacion
            ) VALUES (
                :fecha_orden, :numero_factura, :cedula, :nombre_cliente, :correo_cliente, :id_horario_tecnico,
                :fecha_instalacion,
                :id_producto, :iva_porcentaje, :precio_venta, :valor_iva, :total_con_iva, :datos_extras, :fyh_creacion
            )";

    $stmt = $pdo->prepare($sql);
    $registros_guardados = 0;

    foreach ($items as $item) {
        // Calcular valores por item
        $subtotal_item = $item['precio'] * $item['cantidad'];
        $iva_item = $subtotal_item * ($item['ivaPorcentaje'] / 100);
        $total_item = $subtotal_item + $iva_item;

        error_log("Guardando item: id={$item['id']}, nombre={$item['nombre']}, cantidad={$item['cantidad']}, precio={$item['precio']}");

        $resultado = $stmt->execute([
            ':fecha_orden'                 => $fecha_orden,
            ':numero_factura'              => $numero_factura,
            ':cedula'                      => $cedula,
            ':nombre_cliente'              => $nombre,
            ':correo_cliente'              => $correo,
            ':id_horario_tecnico'          => $id_horario_tecnico,
            ':fecha_instalacion'           => $fecha_instalacion_sql,
            ':id_producto'                 => $item['id'],
            ':iva_porcentaje'              => $item['ivaPorcentaje'],
            ':precio_venta'                => $subtotal_item,
            ':valor_iva'                   => $iva_item,
            ':total_con_iva'               => $total_item,
            ':datos_extras'                => json_encode($item),
            ':fyh_creacion'                => $fyh_creacion
        ]);

        if ($resultado) {
            $registros_guardados++;
            error_log("Item guardado exitosamente. ID insertado: " . $pdo->lastInsertId());
        } else {
            error_log("ERROR al guardar item: " . print_r($stmt->errorInfo(), true));
        }
    }

    error_log("Total de registros guardados: $registros_guardados de " . count($items));
    
    if ($registros_guardados === 0) {
        throw new Exception('No se pudo guardar ningún registro');
    }

    // Mantengo exactamente tu salida original
    echo "Guardado correctamente";
    error_log("=== FIN GUARDAR ORDEN - ÉXITO ===");

} catch (PDOException $e) {
    http_response_code(500);
    error_log("ERROR PDO: " . $e->getMessage());
    error_log("SQL Error Info: " . print_r($e->errorInfo ?? [], true));
    error_log("=== FIN GUARDAR ORDEN - ERROR PDO ===");
    echo "Error al guardar: " . $e->getMessage();
} catch (Exception $e) {
    http_response_code(500);
    error_log("ERROR Exception: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    error_log("=== FIN GUARDAR ORDEN - ERROR EXCEPTION ===");
    echo "Error inesperado: " . $e->getMessage();
} catch (Error $e) {
    http_response_code(500);
    error_log("ERROR Fatal: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    error_log("=== FIN GUARDAR ORDEN - ERROR FATAL ===");
    echo "Error fatal: " . $e->getMessage();
}
