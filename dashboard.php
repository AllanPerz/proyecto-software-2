<?php 
$page_title = "Panel de Control";
require_once 'includes/header.php'; 

// 1. CONFIGURACIÓN
date_default_timezone_set('America/Tegucigalpa');

// Función auxiliar para fecha en español
function fechaEnEspanol() {
    $dias = array("Domingo","Lunes","Martes","Miércoles","Jueves","Viernes","Sábado");
    $meses = array("Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre");
    return $dias[date('w')].", ".date('d')." de ".$meses[date('n')-1];
}

// ==========================================
// LÓGICA DE DATOS
// ==========================================

// 1. VENTAS DE HOY
$sql_hoy = "SELECT SUM(total_venta) as total FROM ventas WHERE DATE(fecha_venta) = CURDATE() AND estado = 'OK'";
$total_hoy = $conexion->query($sql_hoy)->fetchColumn() ?: 0;

// 2. GASTOS DE HOY
$sql_gastos = "SELECT SUM(monto) FROM gastos WHERE DATE(fecha_gasto) = CURDATE()";
$total_gastos = $conexion->query($sql_gastos)->fetchColumn() ?: 0;

// 3. GANANCIA NETA
$ganancia_neta = $total_hoy - $total_gastos;

// 4. STOCK BAJO (Corregido: Usando 'stock_actual' que es el nombre real en tu DB)
$sql_stock = "SELECT id_repuesto, COUNT(*) as total FROM repuestos WHERE stock_actual <= 5";
$res_stock = $conexion->query($sql_stock)->fetch(PDO::FETCH_ASSOC);
$stock_bajo = $res_stock['total'] ?: 0;
$id_critico = $res_stock['id_repuesto'] ?: 0;

// 5. DATOS GRÁFICO
$sql_chart = "SELECT r.nombre_repuesto, SUM(d.cantidad) as total_vendido 
              FROM detalle_ventas d 
              JOIN repuestos r ON d.id_repuesto = r.id_repuesto 
              GROUP BY r.id_repuesto 
              ORDER BY total_vendido DESC 
              LIMIT 5";
$stmt_chart = $conexion->query($sql_chart);

$nombres_prod = [];
$cantidades_prod = [];

while($row = $stmt_chart->fetch(PDO::FETCH_ASSOC)){
    $nombres_prod[] = substr($row['nombre_repuesto'], 0, 15) . '...';
    $cantidades_prod[] = $row['total_vendido'];
}
$json_nombres = json_encode($nombres_prod);
$json_cantidades = json_encode($cantidades_prod);
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    .kpi-card {
        background-color: #1a1a1a;
        border: 1px solid #333;
        border-radius: 8px;
        padding: 20px;
        height: 100%;
        transition: all 0.3s ease;
        display: flex; flex-direction: column; justify-content: space-between;
    }
    .kpi-card:hover { transform: translateY(-5px); border-color: #555; }
    
    .border-l-success { border-left: 5px solid #28a745; }
    .border-l-danger  { border-left: 5px solid #dc3545; }
    .border-l-info    { border-left: 5px solid #0dcaf0; }
    .border-l-warning { border-left: 5px solid #ff9800; }

    .kpi-title { color: #888; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px; }
    .kpi-value { color: #fff; font-size: 1.8rem; font-weight: 700; }
    .kpi-icon  { float: right; font-size: 2rem; opacity: 0.2; margin-top: -40px; }

    .section-box { background: #1a1a1a; border: 1px solid #333; border-radius: 8px; padding: 20px; height: 100%; }
    .section-header { color: #fff; font-size: 1.1rem; margin-bottom: 20px; border-bottom: 1px solid #333; padding-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }

    .table-mini { width: 100%; font-size: 0.9rem; color: #ccc; border-collapse: collapse; }
    .table-mini td { padding: 10px 0; border-bottom: 1px solid #2a2a2a; }
    .price-tag { color: #28a745; font-weight: bold; text-align: right; }

    .alerta-link { text-decoration: none !important; color: inherit; }
</style>

<div class="container-fluid mt-4 mb-5">
    
    <div class="mb-4 p-5" style="background: rgba(255,255,255,0.03); border-radius: 25px; border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
        <div class="row align-items-center">
            <div class="col-md-12">
                <h1 class="text-white fw-bold m-0" style="letter-spacing: -2px; font-size: 3.5rem; line-height: 1.1;">
                    Bienvenido, <span style="color: #dc3545; text-transform: capitalize; text-shadow: 0 0 20px rgba(220, 53, 69, 0.3);"><?php echo $_SESSION['usuario']; ?></span>
                </h1>
                <p class="m-0 mt-3" style="color: #aaa; font-size: 1.2rem; font-weight: 200;">
                    <i class="fas fa-chart-line text-danger me-2"></i> 
                    Panel de control operativo · 
                    <span class="text-white">
                        <?php echo fechaEnEspanol(); ?>
                    </span>
                </p>
            </div>
        </div>
    </div>

    <br><br>
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="kpi-card border-l-success">
                <div><div class="kpi-title">Ventas Hoy</div><div class="kpi-value text-success">L. <?php echo number_format($total_hoy, 2); ?></div></div>
                <i class="fas fa-cash-register kpi-icon text-success"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="kpi-card border-l-danger">
                <div><div class="kpi-title">Gastos Hoy</div><div class="kpi-value text-danger">L. <?php echo number_format($total_gastos, 2); ?></div></div>
                <i class="fas fa-wallet kpi-icon text-danger"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="kpi-card border-l-info">
                <div><div class="kpi-title">Ganancia Neta</div><div class="kpi-value text-info">L. <?php echo number_format($ganancia_neta, 2); ?></div></div>
                <i class="fas fa-chart-line kpi-icon text-info"></i>
            </div>
        </div>
        <div class="col-md-3">
            <a href="inventario.php?highlight=<?php echo $id_critico; ?>" class="alerta-link">
                <div class="kpi-card border-l-warning">
                    <div>
                        <div class="kpi-title">Alertas Stock</div>
                        <div class="kpi-value" style="color: #ff9800;"><?php echo $stock_bajo; ?></div>
                        <small class="text-muted" style="font-size:0.7rem;">Haz clic para localizar</small>
                    </div>
                    <i class="fas fa-exclamation-triangle kpi-icon" style="color: #ff9800;"></i>
                </div>
            </a>
        </div>
    </div>
     <br><br>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="section-box">
                <div class="section-header"><span><i class="fas fa-trophy text-warning me-2"></i> Top 5 Productos</span></div>
                <div style="height: 300px; width: 100%;"><canvas id="ventasChart"></canvas></div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="section-box">
                <div class="section-header">
                    <span><i class="fas fa-clock me-2"></i> Últimas Ventas</span>
                    <a href="historial.php" class="small text-decoration-none text-info">Ver todo</a>
                </div>
                
                <table class="table-mini">
                    <tbody>
                        <?php 
                        $sql_last = "SELECT id_venta, fecha_venta, cliente_nombre, total_venta 
                                     FROM ventas WHERE estado='OK' ORDER BY id_venta DESC LIMIT 5";
                        $last = $conexion->query($sql_last);
                        while($v = $last->fetch(PDO::FETCH_ASSOC)):
                        ?>
                        <tr>
                            <td>
                                <div class="text-white fw-bold">#<?php echo str_pad($v['id_venta'], 5, "0", STR_PAD_LEFT); ?></div>
                                <div class="text-muted small"><?php echo $v['cliente_nombre']; ?></div>
                            </td>
                            <td class="text-end">
                                <div class="price-tag">L. <?php echo number_format($v['total_venta'], 2); ?></div>
                                <div class="text-muted small"><?php echo date("h:i A", strtotime($v['fecha_venta'])); ?></div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    const ctx = document.getElementById('ventasChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo $json_nombres; ?>,
            datasets: [{
                label: 'Unidades',
                data: <?php echo $json_cantidades; ?>,
                backgroundColor: 'rgba(220, 53, 69, 0.7)',
                borderColor: 'rgba(220, 53, 69, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#333' }, ticks: { color: '#ccc' } },
                x: { grid: { display: false }, ticks: { color: '#ccc' } }
            }
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>