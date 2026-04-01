<?php
$page_title = "Historial de Ventas";
require_once 'includes/header.php';
?>

<div class="action-bar">
    <div>
        <h2 style="margin:0;"><i class="fas fa-history"></i> Historial de Transacciones</h2>
        <p style="color:#888;">Registro y anulación de facturas</p>
    </div>
    <div style="position: relative; width: 300px;">
        <i class="fas fa-search" style="position: absolute; left: 12px; top: 12px; color: #666;"></i>
        <input type="text" id="busquedaGlobal" 
               style="width: 100%; padding: 10px 10px 10px 35px; background: #1a1a1a; border: 1px solid #333; color: white; border-radius: 8px;" 
               placeholder="Buscar Ticket, Cliente o Usuario...">
    </div>
</div>

<div class="table-container">
    <table class="datatable" id="tablaVentas">
        <thead>
            <tr>
                <th># Ticket</th>
                <th>Fecha</th>
                <th>Cliente</th>
                <th>Total</th>
                <th>Estado</th>
                <th>Responsable</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql = "SELECT v.*, u.nombre_completo
                    FROM ventas v
                    LEFT JOIN usuarios u ON v.id_usuario = u.id_usuario
                    ORDER BY v.id_venta DESC";
            $stmt = $conexion->query($sql);

            if ($stmt->rowCount() > 0):
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                    $es_anulada = ($row['estado'] === 'ANULADA');
                    $estilo_fila = $es_anulada ? "opacity: 0.6; text-decoration: line-through;" : "";
                    $ticket_formateado = str_pad($row['id_venta'], 5, "0", STR_PAD_LEFT);
                    $nombre_cliente = !empty($row['cliente']) ? $row['cliente'] : 'CONSUMIDOR FINAL';
                    $vendedor = $row['nombre_completo'] ?: 'Sin usuario';
            ?>
            <tr style="<?php echo $estilo_fila; ?>" class="fila-venta" 
                data-search="<?php echo $ticket_formateado . ' ' . strtolower($nombre_cliente) . ' ' . strtolower($vendedor); ?>">
                
                <td class="fw-bold">#<?php echo $ticket_formateado; ?></td>
                <td><?php echo date("d/m/Y h:i A", strtotime($row['fecha_venta'])); ?></td>
                <td><?php echo htmlspecialchars($nombre_cliente); ?></td>
                <td style="font-weight:bold;">L. <?php echo number_format($row['total_venta'], 2); ?></td>
                <td>
                    <?php if ($es_anulada): ?>
                        <span class="badge badge-crit">ANULADA</span>
                    <?php else: ?>
                        <span class="badge badge-ok">COBRADO</span>
                    <?php endif; ?>
                </td>
                <td><small><?php echo htmlspecialchars($vendedor); ?></small></td>
                <td style="text-decoration:none !important;">
                    <a href="ticket.php?id=<?php echo $row['id_venta']; ?>" target="_blank" class="btn btn-small" style="background:#00bcd4;" title="Ver Ticket">
                        <i class="fas fa-eye"></i>
                    </a>

                    <?php if (!$es_anulada && isset($_SESSION['rol']) && in_array($_SESSION['rol'], ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'])): ?>
                        <a href="#" class="btn btn-small btn-delete" onclick="confirmarAnulacion(<?php echo $row['id_venta']; ?>)" title="Anular / Devolver">
                            <i class="fas fa-ban"></i>
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php
                endwhile;
            else:
            ?>
            <tr>
                <td colspan="7" style="text-align:center; padding:40px;">
                    <i class="fas fa-receipt" style="font-size: 3rem; color: #333; margin-bottom: 10px;"></i>
                    <p>No hay ventas registradas todavía.</p>
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
// Lógica de filtrado en tiempo real
document.getElementById('busquedaGlobal').addEventListener('keyup', function() {
    const valor = this.value.toLowerCase();
    const filas = document.querySelectorAll('.fila-venta');

    filas.forEach(fila => {
        const contenido = fila.getAttribute('data-search');
        if (contenido.includes(valor)) {
            fila.style.display = "";
        } else {
            fila.style.display = "none";
        }
    });
});

function confirmarAnulacion(id) {
    Swal.fire({
        title: '¿Anular factura?',
        html: '- El dinero se restará de la caja.<br>- Los productos volverán al stock.<br><br><b>Esta acción no se puede deshacer.</b>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, anular',
        cancelButtonText: 'Cancelar',
        background: '#1a1a1a',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `anular_venta.php?id=${id}`;
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>