<?php
require_once 'includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];

$titulo = 'Error';
$texto = 'No se pudo procesar la solicitud.';
$icono = 'error';
$destino = 'usuarios.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    $titulo = 'Acceso denegado';
    $texto = 'No tienes permisos para eliminar usuarios.';
} else {
    $id = (int) $_GET['id'];
    $mi_id = isset($_SESSION['id_usuario']) ? (int) $_SESSION['id_usuario'] : 0;

    try {
        if ($id === $mi_id) {
            throw new Exception("No puedes borrar tu propio usuario.");
        }

        $stmt = $conexion->prepare("SELECT id_usuario, nombre_completo FROM usuarios WHERE id_usuario = ?");
        $stmt->execute([$id]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            throw new Exception("El usuario no existe.");
        }

        $del = $conexion->prepare("DELETE FROM usuarios WHERE id_usuario = ?");
        $del->execute([$id]);

        $titulo = 'Eliminado';
        $texto = 'Usuario eliminado correctamente.';
        $icono = 'success';
    } catch (Exception $e) {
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
