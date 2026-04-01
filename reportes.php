<?php
require_once 'includes/db.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>
        Swal.fire({
            title: 'Acceso denegado',
            text: 'No tienes permisos para ver reportes.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='dashboard.php');
    </script>";
    exit;
}

$page_title = "Reporte de Ventas";
require_once 'includes/header.php';

$fecha_ini = date('Y-m-01');
$fecha_fin = date('Y-m-d');

if (isset($_POST['filtrar'])) {
    $fecha_ini = $_POST['fecha_ini'] ?? $fecha_ini;
    $fecha_fin = $_POST['fecha_fin'] ?? $fecha_fin;
}

$stmt_total = $conexion->prepare("SELECT SUM(total_venta) as total, COUNT(*) as cantidad
                                  FROM ventas
                                  WHERE DATE(fecha_venta) BETWEEN ? AND ? AND estado = 'OK'");
$stmt_total->execute([$fecha_ini, $fecha_fin]);
$res_total = $stmt_total->fetch(PDO::FETCH_ASSOC);

$gran_total = $res_total['total'] ? $res_total['total'] : 0;
$cant_ventas = $res_total['cantidad'] ? $res_total['cantidad'] : 0;

$stmt_lista = $conexion->prepare("SELECT v.*, u.usuario
                                  FROM ventas v
                                  LEFT JOIN usuarios u ON v.id_usuario = u.id_usuario
                                  WHERE DATE(v.fecha_venta) BETWEEN ? AND ?
                                  ORDER BY v.fecha_venta DESC");
$stmt_lista->execute([$fecha_ini, $fecha_fin]);
?>

<div class="action-bar no-print">
    <div>
        <h2 style="margin:0;"><i class="fas fa-chart-line"></i> Reporte Financiero</h2>
        <p style="color:#888;">Resumen de ingresos por período</p>
    </div>
    <button onclick="window.print()" class="btn" style="background:#333;">
        <i class="fas fa-print"></i> Imprimir
    </button>
</div>

<div class="card no-print" style="margin-bottom: 20px;">
    <form method="POST" style="display:flex; gap:20px; align-items:end; flex-wrap:wrap;">
        <div class="input-group" style="margin:0;">
            <label>Fecha Inicio</label>
            <input type="date" name="fecha_ini" value="<?php echo htmlspecialchars($fecha_ini); ?>" required>
        </div>

        <div class="input-group" style="margin:0;">
            <label>Fecha Fin</label>
            <input type="date" name="fecha_fin" value="<?php echo htmlspecialchars($fecha_fin); ?>" required>
        </div>

        <button type="submit" name="filtrar" class="btn btn-primary">
            <i class="fas fa-search"></i> Filtrar
        </button>
    </form>
</div>

<div class="print-header" style="display:none; text-align:center; margin-bottom:20px;">
    <h3>APEX PARTS - REPORTE DE VENTAS</h3>
    <p>Del <?php echo date("d/m/Y", strtotime($fecha_ini)); ?> al <?php echo date("d/m/Y", strtotime($fecha_fin)); ?></p>
</div>

<div style="margin-top: 20px;">
    <div class="card" style="border-left: 5px solid #4caf50; display:flex; justify-content:space-between; align-items:center; padding: 30px; flex-wrap:wrap; gap:20px;">
        <div>
            <h3 style="margin:0; font-size: 1.2rem; color:#aaa;">💰 Ingresos Totales</h3>
            <span style="font-size: 2.5rem; font-weight:bold; color:#4caf50; line-height: 1.2;">
                L. <?php echo number_format($gran_total, 2); ?>
            </span>
        </div>

        <div style="text-align:right;">
            <h3 style="margin:0; font-size: 1.2rem; color:#aaa;">🧾 Facturas OK</h3>
            <span style="font-size: 2.5rem; font-weight:bold; color: white; line-height: 1.2;">
                <?php echo (int)$cant_ventas; ?>
            </span>
        </div>
    </div>
</div>

<div class="table-container" style="margin-top:20px;">
    <table class="datatable">
        <thead>
            <tr>
                <th>Fecha</th>
                <th># Ticket</th>
                <th>Cliente</th>
                <th>Vendedor</th>
                <th>Estado</th>
                <th style="text-align:right;">Monto</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($stmt_lista->rowCount() > 0): ?>
                <?php while ($row = $stmt_lista->fetch(PDO::FETCH_ASSOC)):
                    $es_anulada = ($row['estado'] === 'ANULADA');
                    $estilo = $es_anulada ? "color:#ff5252; text-decoration:line-through; opacity:0.7;" : "";
                ?>
                <tr style="<?php echo $estilo; ?>">
                    <td><?php echo date("d/m/Y h:i A", strtotime($row['fecha_venta'])); ?></td>
                    <td><?php echo str_pad($row['id_venta'], 5, "0", STR_PAD_LEFT); ?></td>
                    <td><?php echo htmlspecialchars($row['cliente_nombre']); ?></td>
                    <td><?php echo htmlspecialchars(strtoupper($row['usuario'] ?? 'SIN USUARIO')); ?></td>
                    <td>
                        <?php if ($es_anulada): ?>
                            <span class="badge badge-crit">ANULADA</span>
                        <?php else: ?>
                            <span class="badge badge-ok">OK</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:right; font-weight:bold;">
                        L. <?php echo number_format($row['total_venta'], 2); ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center; padding:40px;">
                        <i class="fas fa-chart-bar" style="font-size: 3rem; color: #333; margin-bottom: 10px;"></i>
                        <p>No hay ventas en ese rango de fechas.</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<style>
@media print {
    .no-print, .sidebar { display: none !important; }
    .main-content { margin-left: 0 !important; width: 100% !important; }
    .print-header { display: block !important; }
    body { background: white; color: black; }
    .card { border: 1px solid #ddd; box-shadow: none; }
    .table-container { background: white; }
    table { color: black; border: 1px solid #ddd; width: 100%; border-collapse: collapse; }
    th, td { border-bottom: 1px solid #ddd; padding: 10px; }
    th { background: #eee; }
}
</style>

<?php require_once 'includes/footer.php'; ?>
