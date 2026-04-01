<?php
$page_title = "Kardex de Inventario";
require_once 'includes/header.php';

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>
        Swal.fire({
            title: 'Acceso denegado',
            text: 'Solo un administrador puede ver los movimientos de stock.',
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
        <h2 style="margin:0;"><i class="fas fa-exchange-alt"></i> Movimientos de Stock</h2>
        <p style="color:#888;">Registro de entradas y salidas (Kardex)</p>
    </div>

    <div style="display: flex; gap: 10px;">
        <a href="nueva_salida.php" class="btn btn-danger">
            <i class="fas fa-minus-circle"></i> Registrar Salida / Merma
        </a>

        <a href="nueva_entrada.php" class="btn btn-success">
            <i class="fas fa-plus-circle"></i> Registrar Compra / Entrada
        </a>
    </div>
</div>

<div class="table-container">
    <table class="datatable">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Producto</th>
                <th>Tipo</th>
                <th>Cant.</th>
                <th>Antes / Después</th>
                <th>Usuario</th>
                <th>Detalle</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql = "SELECT m.*, r.nombre_repuesto, r.sku, u.usuario
                    FROM movimientos m
                    JOIN repuestos r ON m.id_repuesto = r.id_repuesto
                    LEFT JOIN usuarios u ON m.id_usuario = u.id_usuario
                    ORDER BY m.id_movimiento DESC
                    LIMIT 100";
            $stmt = $conexion->query($sql);

            if ($stmt->rowCount() > 0):
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                    $esEntrada = ($row['tipo_movimiento'] === 'ENTRADA');
                    $color = $esEntrada ? '#4caf50' : '#ff5252';
                    $icono = $esEntrada ? 'fa-arrow-up' : 'fa-arrow-down';
            ?>
            <tr>
                <td><?php echo date("d/m/Y h:i A", strtotime($row['fecha_movimiento'])); ?></td>

                <td>
                    <strong><?php echo htmlspecialchars($row['nombre_repuesto']); ?></strong><br>
                    <small style="color:#888;"><?php echo htmlspecialchars($row['sku']); ?></small>
                </td>

                <td>
                    <span style="color:<?php echo $color; ?>; font-weight:bold;">
                        <i class="fas <?php echo $icono; ?>"></i> <?php echo htmlspecialchars($row['tipo_movimiento']); ?>
                    </span>
                </td>

                <td style="font-size:1.1rem; font-weight:bold;">
                    <?php echo (int)$row['cantidad']; ?>
                </td>

                <td>
                    <small>Antes: <?php echo (int)$row['stock_anterior']; ?></small><br>
                    <strong>Ahora: <?php echo (int)$row['stock_nuevo']; ?></strong>
                </td>

                <td><?php echo htmlspecialchars(strtoupper($row['usuario'] ?? 'DESCONOCIDO')); ?></td>

                <td><small><?php echo htmlspecialchars($row['detalle']); ?></small></td>
            </tr>
            <?php
                endwhile;
            else:
            ?>
            <tr>
                <td colspan="7" style="text-align:center; padding: 40px;">
                    <i class="fas fa-random" style="font-size: 3rem; color: #333; margin-bottom: 10px;"></i>
                    <p>No hay movimientos registrados todavía.</p>
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
