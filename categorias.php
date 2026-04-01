<?php
$page_title = "Categorías de Repuestos";
require_once 'includes/header.php';

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>
        Swal.fire({
            title: 'Acceso denegado',
            text: 'Solo un administrador puede ver las categorías.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='dashboard.php');
    </script>";
    exit;
}
?>

<div class="action-bar">
    <div>
        <h2 style="margin:0;"><i class="fas fa-tags"></i> Categorías</h2>
        <p style="color:#888;">Organización del inventario</p>
    </div>
    <a href="agregar_categoria.php" class="btn btn-success">
        <i class="fas fa-plus"></i> Nueva Categoría
    </a>
</div>

<div class="table-container">
    <table class="datatable">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre de Categoría</th>
                <th>Productos Asociados</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql = "SELECT c.*, COUNT(r.id_repuesto) AS cantidad_productos
                    FROM categorias c
                    LEFT JOIN repuestos r ON c.id_categoria = r.id_categoria
                    GROUP BY c.id_categoria
                    ORDER BY c.nombre_categoria ASC";
            $stmt = $conexion->query($sql);

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
            ?>
            <tr>
                <td><?php echo $row['id_categoria']; ?></td>
                <td><strong><?php echo htmlspecialchars($row['nombre_categoria']); ?></strong></td>
                <td>
                    <?php if ((int)$row['cantidad_productos'] > 0): ?>
                        <span class="badge badge-ok"><?php echo $row['cantidad_productos']; ?> Repuestos</span>
                    <?php else: ?>
                        <span class="badge" style="background:#444; color:#aaa;">Vacía</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="editar_categoria.php?id=<?php echo $row['id_categoria']; ?>" class="btn btn-small btn-edit" title="Editar">
                        <i class="fas fa-pencil-alt"></i>
                    </a>

                    <?php if ((int)$row['cantidad_productos'] === 0): ?>
                        <a href="#" onclick="confirmarBorrado(<?php echo $row['id_categoria']; ?>)" class="btn btn-small btn-delete" title="Eliminar">
                            <i class="fas fa-trash"></i>
                        </a>
                    <?php else: ?>
                        <button class="btn btn-small" style="background:#555; cursor:not-allowed;" title="No se puede borrar porque tiene productos">
                            <i class="fas fa-trash"></i>
                        </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<script>
function confirmarBorrado(id) {
    Swal.fire({
        title: '¿Eliminar categoría?',
        html: 'La categoría será eliminada permanentemente.<br><b>Esta acción no se puede deshacer.</b>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        background: '#1a1a1a',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `eliminar_categoria.php?id=${id}`;
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
