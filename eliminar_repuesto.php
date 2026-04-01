<?php
require_once 'includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];

$titulo = 'Error';
$texto = 'No se pudo procesar la solicitud.';
$icono = 'error';
$destino = 'inventario.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    $titulo = 'Acceso denegado';
    $texto = 'No tienes permisos para eliminar productos.';
} else {
    $id = (int) $_GET['id'];

    try {
        // 1. Obtener datos del producto
        $stmt = $conexion->prepare("SELECT imagen_url, nombre_repuesto FROM repuestos WHERE id_repuesto = ?");
        $stmt->execute([$id]);
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$producto) {
            throw new Exception("El producto no existe.");
        }

        // 2. Eliminar primero de la base de datos
        $stmt_delete = $conexion->prepare("DELETE FROM repuestos WHERE id_repuesto = ?");
        $stmt_delete->execute([$id]);

        // 3. Luego borrar la imagen física si existe
        if (!empty($producto['imagen_url'])) {
            $ruta_imagen = "content/uploads/" . $producto['imagen_url'];
            if (file_exists($ruta_imagen)) {
                @unlink($ruta_imagen);
            }
        }

        $titulo = 'Eliminado';
        $texto = 'Producto eliminado correctamente.';
        $icono = 'success';
    } catch (PDOException $e) {
        $titulo = 'Error';
        $texto = 'No se puede eliminar este producto porque tiene ventas asociadas.';
        $icono = 'error';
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
