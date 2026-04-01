<?php
require_once 'includes/db.php';
date_default_timezone_set('America/Tegucigalpa');

if (!isset($conexion)) {
    die("Error de conexión.");
}
$pdo = $conexion;

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Error: Faltan datos del cierre.");
}

$id = (int) $_GET['id'];

$sql = "SELECT c.*, u.usuario
        FROM cierres_caja c
        LEFT JOIN usuarios u ON c.id_usuario = u.id_usuario
        WHERE c.id_cierre = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$datos = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$datos) {
    die("Reporte no encontrado.");
}

$ventas = (float)$datos['total_ventas'];
$gastos = (float)$datos['total_gastos'];
$esperado = (float)$datos['saldo_sistema'];
$fisico = (float)$datos['efectivo_fisico'];
$dif = (float)$datos['diferencia'];
$cajero = !empty($datos['usuario']) ? $datos['usuario'] : "ID: " . $datos['id_usuario'];
$status = ($dif == 0) ? "CUADRADO" : (($dif > 0) ? "SOBRANTE" : "FALTANTE");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket Z - #<?php echo $id; ?></title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            background: #e0e0e0;
            padding: 30px;
            margin: 0;
            display: flex;
            justify-content: center;
        }
        .ticket {
            width: 360px;
            background: #fff;
            padding: 22px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            border-radius: 6px;
        }
        h3 {
            text-align: center;
            margin: 0;
            font-size: 22px;
            font-weight: bold;
        }
        p { margin: 6px 0; font-size: 13px; }
        .center { text-align: center; }
        .linea { border-bottom: 1px dashed #000; margin: 12px 0; }
        .row { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 6px; gap: 10px; }
        .bold { font-weight: bold; }
        .total-box {
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            padding: 8px 0;
            margin: 12px 0;
            font-size: 16px;
        }
        .btn-print {
            display: block;
            width: 100%;
            background: #000;
            color: #fff;
            text-align: center;
            padding: 12px;
            text-decoration: none;
            margin-top: 18px;
            font-family: sans-serif;
            font-weight: bold;
            border-radius: 4px;
        }

        @media print {
            body { background: #fff; padding: 0; display: block; }
            .ticket { width: 100%; box-shadow: none; border-radius: 0; padding: 0; }
            .btn-print { display: none; }
        }
    </style>
</head>
<body>

<div class="ticket">
    <h3>APEXPARTS</h3>
    <p class="center">REPORTE DE CAJA (Z)</p>
    <div class="linea"></div>

    <div class="row">
        <span>N° Cierre:</span>
        <span><?php echo str_pad($id, 6, "0", STR_PAD_LEFT); ?></span>
    </div>
    <div class="row">
        <span>Fecha:</span>
        <span><?php echo date('d/m/Y', strtotime($datos['fecha_cierre'])); ?></span>
    </div>
    <div class="row">
        <span>Hora:</span>
        <span><?php echo date('h:i A', strtotime($datos['fecha_cierre'])); ?></span>
    </div>
    <div class="row">
        <span>Cajero:</span>
        <span style="text-transform: uppercase; font-weight: bold;"><?php echo htmlspecialchars($cajero); ?></span>
    </div>

    <div class="linea"></div>

    <p class="bold">RESUMEN DEL TURNO</p>
    <div class="row">
        <span>(+) Ventas:</span>
        <span>L. <?php echo number_format($ventas, 2); ?></span>
    </div>
    <div class="row">
        <span>(-) Gastos:</span>
        <span>L. <?php echo number_format($gastos, 2); ?></span>
    </div>

    <div class="total-box row bold">
        <span>ESPERADO:</span>
        <span>L. <?php echo number_format($esperado, 2); ?></span>
    </div>

    <div class="row">
        <span>Efectivo Contado:</span>
        <span>L. <?php echo number_format($fisico, 2); ?></span>
    </div>

    <div class="row bold">
        <span>Diferencia:</span>
        <span>L. <?php echo number_format($dif, 2); ?></span>
    </div>
    <p class="center" style="font-size: 12px;">(Estado: <?php echo $status; ?>)</p>

    <?php if (!empty($datos['observaciones'])): ?>
        <div class="linea"></div>
        <p><strong>Nota:</strong> <?php echo htmlspecialchars($datos['observaciones']); ?></p>
    <?php endif; ?>

    <br><br>
    <div class="linea"></div>
    <p class="center">Firma Responsable</p>

    <a href="#" onclick="window.print(); return false;" class="btn-print">IMPRIMIR</a>
</div>

</body>
</html>
