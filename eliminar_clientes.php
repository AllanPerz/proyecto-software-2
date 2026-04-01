<?php
require_once 'includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];

$titulo = 'Error';
$texto = 'No se pudo procesar la solicitud.';
$icono = 'error';
$destino = 'clientes.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    $titulo = 'Acceso denegado';
    $texto = 'No tienes permisos para eliminar clientes.';
} else {
    $id = (int) $_GET['id'];

    try {
        // Proteger CONSUMIDOR FINAL
        $stmtCheck = $conexion->prepare("SELECT nombre_cliente FROM clientes WHERE id_cliente = ?");
        $stmtCheck->execute([$id]);
        $nombre = $stmtCheck->fetchColumn();

        if (!$nombre) {
            throw new Exception("El cliente no existe.");
        }

        if (strtoupper(trim($nombre)) === 'CONSUMIDOR FINAL') {
            throw new Exception("El cliente CONSUMIDOR FINAL no se puede eliminar.");
        }

        $stmt = $conexion->prepare("DELETE FROM clientes WHERE id_cliente = ?");
        $stmt->execute([$id]);

        $titulo = 'Eliminado';
        $texto = 'Cliente eliminado correctamente.';
        $icono = 'success';
    } catch (Exception $e) {
        $titulo = 'Error';
        $texto = $e->getMessage();

        // Mensaje más amigable si tiene facturas asociadas
        if (stripos($texto, 'foreign key') !== false || stripos($texto, 'constraint') !== false) {
            $texto = 'No se puede borrar: este cliente tiene facturas asociadas.';
        }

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
