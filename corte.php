<?php
require_once 'includes/db.php';

date_default_timezone_set('America/Tegucigalpa');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($conexion)) {
    die("Error de conexión: revise includes/db.php");
}
$pdo = $conexion;

$page_title = "Cierre de Caja y Reporte Z";
require_once 'includes/header.php';

// Flash para último cierre
if (!isset($_SESSION['flash_cierre_z'])) {
    $_SESSION['flash_cierre_z'] = null;
}

// Buscar último cierre
$sqlUltimo = "SELECT fecha_cierre FROM cierres_caja ORDER BY id_cierre DESC LIMIT 1";
$stmtUltimo = $pdo->query($sqlUltimo);
$ultimo_cierre = $stmtUltimo->fetch(PDO::FETCH_ASSOC);

$fecha_inicio_turno = ($ultimo_cierre) ? $ultimo_cierre['fecha_cierre'] : date('Y-m-d 00:00:00');

// Total ventas
$stmtV = $pdo->prepare("SELECT IFNULL(SUM(total_venta), 0) AS total_ventas
                        FROM ventas
                        WHERE fecha_venta > ? AND estado = 'OK'");
$stmtV->execute([$fecha_inicio_turno]);
$total_ventas = $stmtV->fetch(PDO::FETCH_ASSOC)['total_ventas'];

// Total gastos
$stmtG = $pdo->prepare("SELECT IFNULL(SUM(monto), 0) AS total_gastos
                        FROM gastos
                        WHERE fecha_gasto > ?");
$stmtG->execute([$fecha_inicio_turno]);
$total_gastos = $stmtG->fetch(PDO::FETCH_ASSOC)['total_gastos'];

$saldo_sistema = $total_ventas - $total_gastos;

// Guardar cierre
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $efectivo_fisico = isset($_POST['efectivo_fisico']) ? (float)$_POST['efectivo_fisico'] : 0;
    $observaciones = trim($_POST['observaciones'] ?? '');
    $diferencia = $efectivo_fisico - $saldo_sistema;
    $id_user = $_SESSION['id_usuario'] ?? 1;

    if ($efectivo_fisico < 0) {
        echo "<script>
            Swal.fire({
                title: 'Dato inválido',
                text: 'El efectivo físico no puede ser negativo.',
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            });
        </script>";
    } else {
        $sqlInsert = "INSERT INTO cierres_caja
                      (total_ventas, total_gastos, saldo_sistema, efectivo_fisico, diferencia, observaciones, id_usuario)
                      VALUES (:tv, :tg, :sys, :fis, :dif, :obs, :usr)";
        $stmt = $pdo->prepare($sqlInsert);

        $ok = $stmt->execute([
            ':tv'  => $total_ventas,
            ':tg'  => $total_gastos,
            ':sys' => $saldo_sistema,
            ':fis' => $efectivo_fisico,
            ':dif' => $diferencia,
            ':obs' => $observaciones,
            ':usr' => $id_user
        ]);

        if ($ok) {
            $ultimo_id = $pdo->lastInsertId();

            $_SESSION['flash_cierre_z'] = [
                'title' => '¡Turno Cerrado!',
                'text'  => 'Caja reiniciada correctamente.',
                'icon'  => 'success',
                'id'    => $ultimo_id
            ];

            echo "<script>window.location.href='corte.php';</script>";
            exit;
        } else {
            echo "<script>
                Swal.fire({
                    title: 'Error',
                    text: 'No se pudo guardar el cierre de caja.',
                    icon: 'error',
                    background: '#1a1a1a',
                    color: '#fff',
                    confirmButtonColor: '#dc3545'
                });
            </script>";
        }
    }
}
?>

<style>
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
.page-title { color: #fff; font-size: 1.5rem; font-weight: bold; }
.text-info-turn { color: #888; font-size: 0.9rem; }

.apex-card {
    background-color: #1a1a1a;
    border: 1px solid #333;
    border-left: 4px solid #dc3545;
    border-radius: 8px;
    padding: 25px;
    height: 100%;
    box-shadow: 0 4px 10px rgba(0,0,0,0.3);
}

.card-title-sm {
    color: #fff;
    font-size: 1.15rem;
    font-weight: 600;
    margin-bottom: 20px;
    border-bottom: 1px solid #333;
    padding-bottom: 10px;
}

.stat-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding: 14px;
    background: #252525;
    border-radius: 6px;
}
.stat-label { color: #aaa; font-size: 0.95rem; }
.stat-val { color: #fff; font-weight: bold; font-size: 1.1rem; }
.stat-val.green { color: #28a745; }
.stat-val.red { color: #dc3545; }
.stat-val.gold { color: #ffc107; font-size: 1.7rem; }

.form-label { color: #888; font-size: 0.9rem; margin-bottom: 6px; display: block; }
.form-control-dark {
    background-color: #252525;
    border: 1px solid #3a3a3a;
    color: #fff;
    padding: 13px;
    border-radius: 6px;
    width: 100%;
    font-size: 1rem;
}
.form-control-dark:focus { background-color: #2b2b2b; border-color: #dc3545; outline: none; }

.btn-finalizar {
    background-color: #dc3545;
    color: white;
    border: none;
    width: 100%;
    padding: 15px;
    font-weight: bold;
    text-transform: uppercase;
    border-radius: 6px;
    cursor: pointer;
    font-size: 1rem;
    margin-top: 10px;
    transition: 0.3s;
}
.btn-finalizar:hover { background-color: #c82333; }

.table-apex { width: 100%; border-collapse: collapse; margin-top: 10px; }
.table-apex th {
    background-color: #1f1f1f;
    color: #dc3545;
    font-size: 0.82rem;
    text-transform: uppercase;
    padding: 13px;
    text-align: left;
    border-bottom: 2px solid #333;
}
.table-apex td {
    padding: 13px;
    border-bottom: 1px solid #2c2c2c;
    color: #ddd;
    font-size: 0.92rem;
    vertical-align: middle;
}
.btn-ver-ticket {
    background: #333;
    color: #fff;
    text-decoration: none;
    padding: 6px 10px;
    border-radius: 4px;
    font-size: 0.82rem;
    border: 1px solid #444;
}
.btn-ver-ticket:hover { background: #dc3545; border-color: #dc3545; }

.badge-status { padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold; }
.bg-ok { background: rgba(40,167,69,0.2); color: #28a745; }
.bg-err { background: rgba(220,53,69,0.2); color: #dc3545; }
.bg-warn { background: rgba(255,193,7,0.2); color: #ffc107; }
</style>

<div class="container-fluid mt-4">

    <div class="page-header">
        <div>
            <div class="page-title"><i class="fas fa-cash-register me-2"></i> Arqueo de Caja</div>
            <span class="text-info-turn">
                <?php
                if ($ultimo_cierre) {
                    echo "Turno actual iniciado: " . date('d/m/Y h:i A', strtotime($fecha_inicio_turno));
                } else {
                    echo "Primer turno del sistema";
                }
                ?>
            </span>
        </div>
        <a href="dashboard.php" class="text-secondary text-decoration-none"><i class="fas fa-times"></i> Salir</a>
    </div>

    <div class="row g-4">
        <div class="col-md-5">
            <div class="apex-card">
                <div class="card-title-sm"><i class="fas fa-calculator me-2"></i> Acumulado Turno Actual</div>

                <div class="stat-row">
                    <span class="stat-label">(+) Ventas Nuevas</span>
                    <span class="stat-val green">L. <?php echo number_format($total_ventas, 2); ?></span>
                </div>

                <div class="stat-row">
                    <span class="stat-label">(-) Gastos Nuevos</span>
                    <span class="stat-val red">L. <?php echo number_format($total_gastos, 2); ?></span>
                </div>

                <div style="border-top: 1px dashed #444; margin: 20px 0;"></div>

                <div class="text-center">
                    <span class="stat-label d-block mb-1 text-uppercase">Total Esperado en Caja</span>
                    <span class="stat-val gold">L. <?php echo number_format($saldo_sistema, 2); ?></span>
                </div>
            </div>
        </div>

        <br><br>
        <div class="col-md-7">
            <div class="apex-card">
                <div class="card-title-sm"><i class="fas fa-hand-holding-usd me-2"></i> Conteo Físico</div>

                <form action="" method="POST">
                    <div class="mb-4">
                        <label class="form-label">Efectivo en Caja</label>
                        <div class="input-group">
                            <span style="background:#252525; border:1px solid #3a3a3a; border-right:none; color:#888; padding:8px; border-radius:6px 0 0 6px;">L.</span>
                            <input type="number" step="0.01" name="efectivo_fisico" class="form-control-dark" style="border-radius:0 6px 6px 0;" required placeholder="0.00">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Observaciones</label>
                        <textarea name="observaciones" class="form-control-dark" rows="3" placeholder="Ej: Faltan 50 centavos, billete roto..."></textarea>
                    </div>

                    <button type="submit" class="btn-finalizar">
                        <i class="fas fa-save me-2"></i> CERRAR TURNO 
                    </button>
                </form>
            </div>
        </div>
    </div>

    <br><br>
    <div class="mt-5">
        <h5 class="text-white mb-3" style="font-size: 1.1rem;"><i class="fas fa-history me-2 text-secondary"></i> Historial de Cierres</h5>
        <div class="apex-card" style="padding: 0; overflow: hidden;">
            <table class="table-apex">
                <thead>
                    <tr>
                        <th>Fecha Cierre</th>
                        <th>Sistema</th>
                        <th>Real</th>
                        <th>Diferencia</th>
                        <th>Responsable</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sqlHist = "SELECT c.*, u.usuario
                                FROM cierres_caja c
                                LEFT JOIN usuarios u ON c.id_usuario = u.id_usuario
                                ORDER BY c.id_cierre DESC
                                LIMIT 5";
                    $hist = $pdo->query($sqlHist);

                    while ($h = $hist->fetch(PDO::FETCH_ASSOC)):
                        $dif = (float)$h['diferencia'];
                        $badge = ($dif == 0)
                            ? '<span class="badge-status bg-ok">CUADRADO</span>'
                            : (($dif > 0)
                                ? '<span class="badge-status bg-warn">SOBRANTE</span>'
                                : '<span class="badge-status bg-err">FALTANTE</span>');
                        $nombre_cajero = !empty($h['usuario']) ? $h['usuario'] : 'Desconocido';
                    ?>
                    <tr>
                        <td>
                            <div style="color:#fff; font-weight:bold;"><?php echo date('d/m/Y', strtotime($h['fecha_cierre'])); ?></div>
                            <div style="color:#666; font-size:0.8rem;"><?php echo date('h:i A', strtotime($h['fecha_cierre'])); ?></div>
                        </td>
                        <td>L. <?php echo number_format($h['saldo_sistema'], 2); ?></td>
                        <td style="color:#fff;">L. <?php echo number_format($h['efectivo_fisico'], 2); ?></td>
                        <td>
                            <?php echo $badge; ?>
                            <span style="font-size:0.8rem; color:#888;">(<?php echo number_format($dif, 2); ?>)</span>
                        </td>
                        <td>
                            <div style="display:flex; align-items:center;">
                                <div style="background:#333; width:25px; height:25px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin-right:8px;">
                                    <i class="fas fa-user text-light" style="font-size:0.7rem;"></i>
                                </div>
                                <span style="text-transform:capitalize; font-weight:500; color:#fff;">
                                    <?php echo htmlspecialchars($nombre_cajero); ?>
                                </span>
                            </div>
                        </td>
                        <td>
                            <a href="reporte_z_print.php?id=<?php echo $h['id_cierre']; ?>" target="_blank" class="btn-ver-ticket">
                                <i class="fas fa-print"></i> Ver
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (!empty($_SESSION['flash_cierre_z'])): ?>
<script>
Swal.fire({
    title: <?php echo json_encode($_SESSION['flash_cierre_z']['title']); ?>,
    text: <?php echo json_encode($_SESSION['flash_cierre_z']['text']); ?>,
    icon: <?php echo json_encode($_SESSION['flash_cierre_z']['icon']); ?>,
    background: '#1a1a1a',
    color: '#fff',
    confirmButtonColor: '#dc3545',
    confirmButtonText: 'Ver Reporte Z',
    showCloseButton: true
}).then((result) => {
    if (result.isConfirmed) {
        window.open('reporte_z_print.php?id=<?php echo (int)$_SESSION['flash_cierre_z']['id']; ?>', '_blank');
    }
});
</script>
<?php unset($_SESSION['flash_cierre_z']); ?>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
