<?php
/**
 * 
 */
require_once (__DIR__ . '/../../config.php');

if (!isset($pdo)) {
    die("Error: No se pudo conectar a la base de datos.");
}

$id_carrito = $_POST['id_carrito'];

try {
    $pdo->beginTransaction();
    $pdo->exec("SET SESSION foreign_key_checks = 0");

    $sentencia = $pdo->prepare("DELETE FROM tb_carrito WHERE id_carrito=:id_carrito");
    $sentencia->bindParam(':id_carrito', $id_carrito);
    $sentencia->execute();

    $pdo->exec("SET SESSION foreign_key_checks = 1");
    $pdo->commit();
    ?>
    <script>
        location.href = "<?php echo $URL;?>/ventas/create.php";
    </script>
    <?php
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Attempt to reset FK checks just in case
    $pdo->exec("SET SESSION foreign_key_checks = 1");
    
    echo "Error: " . $e->getMessage();
}



