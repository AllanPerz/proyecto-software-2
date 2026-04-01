<?php
require_once 'includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];

$titulo = 'Error';
$texto = 'Ocurrió un problema inesperado.';
$icono = 'error';
$destino = 'historial.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    $titulo = 'Acceso denegado';
    $texto = 'No tienes permisos para anular ventas.';
} else {
    $id_venta = (int) $_GET['id'];

    try {
        $conexion->beginTransaction();

        // 1. Validar que la venta exista
        $stmt = $conexion->prepare("SELECT id_venta, estado FROM ventas WHERE id_venta = ? LIMIT 1");
        $stmt->execute([$id_venta]);
        $venta = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$venta) {
            throw new Exception("La venta no existe.");
        }

        if ($venta['estado'] === 'ANULADA') {
            throw new Exception("Esta venta ya estaba anulada.");
        }

        // 2. Obtener detalle de venta
        $stmt_det = $conexion->prepare("SELECT id_repuesto, cantidad FROM detalle_ventas WHERE id_venta = ?");
        $stmt_det->execute([$id_venta]);
        $detalles = $stmt_det->fetchAll(PDO::FETCH_ASSOC);

        if (!$detalles) {
            throw new Exception("La venta no tiene detalle para restaurar stock.");
        }

        // 3. Restaurar stock
        $stmt_upd = $conexion->prepare("UPDATE repuestos SET stock_actual = stock_actual + ? WHERE id_repuesto = ?");
        foreach ($detalles as $item) {
            $stmt_upd->execute([$item['cantidad'], $item['id_repuesto']]);
        }

        // 4. Marcar como anulada
        $stmt_anular = $conexion->prepare("UPDATE ventas SET estado = 'ANULADA' WHERE id_venta = ?");
        $stmt_anular->execute([$id_venta]);

        $conexion->commit();

        $titulo = 'Anulada';
        $texto = "Venta #{$id_venta} anulada correctamente. El stock ha sido restaurado.";
        $icono = 'success';
    } catch (Exception $e) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }

        $titulo = 'Error';
        $texto = $e->getMessage();
        $icono = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Procesando...</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body style="background:#111;">
<script>
Swal.fire({
    title: <?php echo json_encode($titulo); ?>,
    text: <?php echo json_encode($texto); ?>,
    icon: <?php echo json_encode($icono); ?>,
    background: '#1a1a1a',
    color: '#fff',
    confirmButtonColor: '#dc3545',
    allowOutsideClick: false,
    allowEscapeKey: false
}).then(() => {
    window.location.href = <?php echo json_encode($destino); ?>;
});
</script>
</body>
</html>
