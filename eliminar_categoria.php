<?php
require_once 'includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];

$titulo = 'Error';
$texto = 'No se pudo procesar la solicitud.';
$icono = 'error';
$destino = 'categorias.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    $titulo = 'Acceso denegado';
    $texto = 'No tienes permisos para eliminar categorías.';
} else {
    $id = (int) $_GET['id'];

    try {
        $stmt = $conexion->prepare("DELETE FROM categorias WHERE id_categoria = ?");
        $stmt->execute([$id]);

        $titulo = 'Eliminada';
        $texto = 'La categoría fue eliminada correctamente.';
        $icono = 'success';
    } catch (Exception $e) {
        $titulo = 'No permitido';
        $texto = 'No se puede borrar esta categoría porque contiene productos asociados.';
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
