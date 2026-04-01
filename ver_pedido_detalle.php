<?php
$page_title = "Detalle de Solicitud";
require_once 'includes/header.php';

// Verificación de roles (Seguridad)
$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>window.location.href='pedidos_web.php';</script>";
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<script>window.location.href='pedidos_web.php';</script>";
    exit;
}

$id_cot = (int) $_GET['id'];

// Lógica para marcar como atendido
if (isset($_POST['marcar_atendido'])) {
    $stmt = $conexion->prepare("UPDATE cotizaciones_web SET estado = 'PROCESADA' WHERE id_cotizacion = ?");
    $stmt->execute([$id_cot]);
    echo "<script>
        Swal.fire({
            title: '¡Listo!',
            text: 'La solicitud ha sido procesada.',
            icon: 'success',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#4caf50'
        }).then(() => window.location.href='pedidos_web.php');
    </script>";
}

// Obtener datos del pedido
$stmt = $conexion->prepare("SELECT * FROM cotizaciones_web WHERE id_cotizacion = ?");
$stmt->execute([$id_cot]);
$pedido = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pedido) {
    echo "<script>window.location.href='pedidos_web.php';</script>";
    exit;
}

// Obtener detalles de productos
$sql_det = "SELECT d.*, r.nombre_repuesto, r.sku, r.precio_venta, r.stock_actual
            FROM detalle_cotizaciones d
            JOIN repuestos r ON d.id_repuesto = r.id_repuesto
            WHERE d.id_cotizacion = ?";
$stmt_det = $conexion->prepare($sql_det);
$stmt_det->execute([$id_cot]);
?>

<style>
    :root {
        --primary: #ff5252;
        --success: #4caf50;
        --dark-card: #1e1e1e;
        --border: #333;
    }

    /* Contenedor Principal */
    .detail-grid {
        display: grid;
        grid-template-columns: 350px 1fr;
        gap: 25px;
        margin-top: 20px;
    }

    /* Tarjetas Estilizadas */
    .card-modern {
        background: var(--dark-card);
        border: 1px solid var(--border);
        border-radius: 12px;
        overflow: hidden;
    }

    .card-header-modern {
        background: #252525;
        padding: 15px 20px;
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--primary);
        font-weight: bold;
        text-transform: uppercase;
        font-size: 0.9rem;
    }

    /* Info del Cliente */
    .client-info-item {
        padding: 15px 20px;
        border-bottom: 1px solid #2a2a2a;
    }

    .client-info-item:last-child { border: none; }
    .label-text { color: #888; font-size: 0.75rem; text-transform: uppercase; display: block; margin-bottom: 5px; }
    .value-text { color: #fff; font-size: 1rem; font-weight: 500; }

    /* Botones y Acciones */
    .action-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .btn-custom {
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: bold;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: 0.3s;
        text-decoration: none;
    }

    .btn-back { background: #333; color: #fff; }
    .btn-back:hover { background: #444; }
    .btn-process { background: var(--success); color: #fff; border: none; cursor: pointer; }
    .btn-process:hover { background: #3d8b40; transform: translateY(-2px); }

    /* Tabla de Productos */
    .table-modern { width: 100%; border-collapse: collapse; }
    .table-modern th { background: #252525; padding: 15px; color: #888; text-align: left; font-size: 0.8rem; }
    .table-modern td { padding: 15px; border-bottom: 1px solid #2a2a2a; color: #ddd; }
    
    /* Badges */
    .badge-stock { padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold; }
    .bg-ok { background: rgba(76, 175, 80, 0.1); color: #4caf50; border: 1px solid #4caf50; }
    .bg-crit { background: rgba(255, 82, 82, 0.1); color: #ff5252; border: 1px solid #ff5252; }

    .status-pill {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
    }

    @media (max-width: 992px) { .detail-grid { grid-template-columns: 1fr; } }
</style>

<div class="container-fluid mt-4">
    
    <div class="action-header">
        <div>
            <h2 style="color:white; margin:0;"><i class="fas fa-file-invoice me-2"></i> Pedido #<?php echo $id_cot; ?></h2>
            <span style="color:#888;">Recibido el <?php echo date("d/m/Y h:i A", strtotime($pedido['fecha_solicitud'])); ?></span>
        </div>
        
        <div class="d-flex gap-2">
            <a href="pedidos_web.php" class="btn-custom btn-back"><i class="fas fa-chevron-left"></i> Volver</a>
            
            <?php if ($pedido['estado'] === 'PENDIENTE'): ?>
            <form method="POST" id="formAtendido">
                <button type="button" onclick="confirmarAtendido()" class="btn-custom btn-process">
                    <i class="fas fa-check-double"></i> Procesar Pedido
                </button>
                <input type="hidden" name="marcar_atendido" value="1">
            </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="detail-grid">
        
        <div class="card-modern">
            <div class="card-header-modern">
                <i class="fas fa-user-circle"></i> Información del Cliente
            </div>
            
            <div class="client-info-item">
                <span class="label-text">Nombre del Cliente</span>
                <span class="value-text"><?php echo htmlspecialchars($pedido['nombre_cliente']); ?></span>
            </div>

            <div class="client-info-item">
                <span class="label-text">Contacto Directo</span>
                <a href="https://wa.me/504<?php echo str_replace('-', '', $pedido['telefono']); ?>" target="_blank" class="value-text" style="color:#4caf50; text-decoration:none;">
                    <i class="fab fa-whatsapp"></i> <?php echo htmlspecialchars($pedido['telefono']); ?>
                </a>
            </div>

            <div class="client-info-item">
                <span class="label-text">Correo Electrónico</span>
                <span class="value-text"><?php echo !empty($pedido['email']) ? htmlspecialchars($pedido['email']) : 'No proporcionado'; ?></span>
            </div>

            <div class="client-info-item" style="background: rgba(255,255,255,0.02);">
                <span class="label-text">Mensaje del Cliente</span>
                <p style="margin:5px 0 0 0; font-style: italic; color:#aaa;">
                    "<?php echo !empty($pedido['mensaje']) ? htmlspecialchars($pedido['mensaje']) : 'Sin observaciones adicionales.'; ?>"
                </p>
            </div>

            <div class="client-info-item">
                <span class="label-text">Estado Actual</span>
                <span class="status-pill <?php echo ($pedido['estado'] === 'PENDIENTE') ? 'bg-pending' : 'bg-processed'; ?>" style="border: 1px solid currentColor;">
                    <?php echo $pedido['estado']; ?>
                </span>
            </div>
        </div>

        <div class="card-modern">
            <div class="card-header-modern">
                <i class="fas fa-box-open"></i> Lista de Repuestos Solicitados
            </div>
            
            <div style="overflow-x: auto;">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Descripción del Producto</th>
                            <th style="text-align: center;">Cantidad</th>
                            <th>Disponibilidad</th>
                            <th style="text-align: right;">Precio Ref.</th>
                            <th style="text-align: right;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $total_ref = 0;
                        while ($item = $stmt_det->fetch(PDO::FETCH_ASSOC)):
                            $cantidad = max(1, (int)$item['cantidad']);
                            $subtotal = $item['precio_venta'] * $cantidad;
                            $total_ref += $subtotal;
                            $stock = (int)$item['stock_actual'];
                        ?>
                        <tr>
                            <td><code style="color:var(--primary);"><?php echo htmlspecialchars($item['sku']); ?></code></td>
                            <td><strong style="color:white;"><?php echo htmlspecialchars($item['nombre_repuesto']); ?></strong></td>
                            <td style="text-align: center;">
                                <span style="background:#333; padding:5px 12px; border-radius:4px; font-weight:bold;"><?php echo $cantidad; ?></span>
                            </td>
                            <td>
                                <?php if ($stock > 0): ?>
                                    <span class="badge-stock bg-ok"><?php echo $stock; ?> en inventario</span>
                                <?php else: ?>
                                    <span class="badge-stock bg-crit">Agotado</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">L. <?php echo number_format($item['precio_venta'], 2); ?></td>
                            <td style="text-align: right; color:white; font-weight:bold;">L. <?php echo number_format($subtotal, 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" style="text-align: right; padding: 20px; font-weight: bold; color:#888;">TOTAL ESTIMADO</td>
                            <td style="text-align: right; padding: 20px; font-size: 1.3rem; font-weight: bold; color:var(--success);">
                                L. <?php echo number_format($total_ref, 2); ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <div style="padding: 15px 20px; background: rgba(0,0,0,0.2); border-top: 1px solid var(--border); font-size: 0.85rem; color:#888;">
                <i class="fas fa-info-circle me-1"></i> Nota: Los precios mostrados son informativos y pueden variar al momento de la facturación final.
            </div>
        </div>

    </div>
</div>

<script>
function confirmarAtendido() {
    Swal.fire({
        title: '¿Confirmar Pedido?',
        text: 'Al marcar como procesado, confirmas que has contactado al cliente y gestionado la solicitud.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#4caf50',
        cancelButtonColor: '#333',
        confirmButtonText: 'Sí, procesar ahora',
        cancelButtonText: 'No todavía',
        background: '#1a1a1a',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('formAtendido').submit();
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>