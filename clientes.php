<?php
$page_title = "Cartera de Clientes";
require_once 'includes/header.php';
?>

<div class="action-bar">
    <div>
        <h2 style="margin:0;"><i class="fas fa-users"></i> Clientes</h2>
        <p style="color:#888;">Gestiona tu cartera para facturación rápida</p>
    </div>
    <a href="agregar_cliente.php" class="btn btn-success">
        <i class="fas fa-user-plus"></i> Nuevo Cliente
    </a>
</div>

<div class="table-container">
    <table class="datatable">
        <thead>
            <tr>
                <th>Nombre / Razón Social</th>
                <th>RTN</th>
                <th>Teléfono</th>
                <th>Dirección</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt = $conexion->query("SELECT * FROM clientes ORDER BY id_cliente DESC");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                $es_cf = (strtoupper(trim($row['nombre_cliente'])) === 'CONSUMIDOR FINAL');
            ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($row['nombre_cliente']); ?></strong></td>
                <td><?php echo htmlspecialchars($row['rtn_cliente']); ?></td>
                <td><?php echo htmlspecialchars($row['telefono_cliente']); ?></td>
                <td><small><?php echo htmlspecialchars($row['direccion_cliente']); ?></small></td>
                <td>
                    <?php if (!$es_cf): ?>
                        <a href="editar_cliente.php?id=<?php echo $row['id_cliente']; ?>" class="btn btn-small btn-edit" title="Editar">
                            <i class="fas fa-pencil-alt"></i>
                        </a>

                        <a href="#" onclick="confirmarBorrado(<?php echo $row['id_cliente']; ?>)" class="btn btn-small btn-delete" title="Eliminar">
                            <i class="fas fa-trash"></i>
                        </a>
                    <?php else: ?>
                        <span class="badge badge-ok">Predeterminado</span>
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
        title: '¿Eliminar cliente?',
        html: 'Se borrará el cliente del sistema.<br><b>Esta acción no se puede deshacer.</b>',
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
            // OJO: este es el nombre real del archivo que tienes
            window.location.href = `eliminar_clientes.php?id=${id}`;
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
