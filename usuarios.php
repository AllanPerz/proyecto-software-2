<?php
$page_title = "Gestión de Usuarios";
require_once 'includes/header.php';

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>
        Swal.fire({
            title: 'Acceso denegado',
            text: 'No tienes permisos para gestionar usuarios.',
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
        <h2 style="margin:0;"><i class="fas fa-users-cog"></i> Equipo de Trabajo</h2>
        <p style="color:#888;">Administra los accesos al sistema</p>
    </div>
    <a href="agregar_usuario.php" class="btn btn-success">
        <i class="fas fa-user-plus"></i> Nuevo Usuario
    </a>
</div>

<div class="table-container">
    <table class="datatable">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre Completo</th>
                <th>Usuario (Login)</th>
                <th>Rol</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt = $conexion->query("SELECT * FROM usuarios ORDER BY id_usuario ASC");
            if ($stmt->rowCount() > 0):
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                    $es_yo = ((int)$row['id_usuario'] === (int)($_SESSION['id_usuario'] ?? 0));
            ?>
            <tr>
                <td><?php echo (int)$row['id_usuario']; ?></td>
                <td>
                    <strong><?php echo htmlspecialchars($row['nombre_completo']); ?></strong>
                    <?php if ($es_yo): ?>
                        <span class="badge badge-ok">TÚ</span>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($row['usuario']); ?></td>
                <td>
                    <?php if ($row['rol'] === 'Administrador'): ?>
                        <span style="color:#ff5252; font-weight:bold;">Admin</span>
                    <?php else: ?>
                        <span style="color:#4caf50;">Vendedor</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="editar_usuario.php?id=<?php echo $row['id_usuario']; ?>" class="btn btn-small btn-edit" title="Editar">
                        <i class="fas fa-pencil-alt"></i>
                    </a>

                    <?php if (!$es_yo): ?>
                        <a href="#" onclick="confirmarBorrado(<?php echo $row['id_usuario']; ?>)" class="btn btn-small btn-delete" title="Eliminar">
                            <i class="fas fa-trash"></i>
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php
                endwhile;
            else:
            ?>
            <tr>
                <td colspan="5" style="text-align:center; padding:40px;">
                    <i class="fas fa-users" style="font-size:3rem; color:#333; margin-bottom:10px;"></i>
                    <p>No hay usuarios registrados.</p>
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function confirmarBorrado(id) {
    Swal.fire({
        title: '¿Eliminar usuario?',
        html: 'El usuario será eliminado del sistema.<br><b>Esta acción es irreversible.</b>',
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
            window.location.href = `eliminar_usuario.php?id=${id}`;
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
