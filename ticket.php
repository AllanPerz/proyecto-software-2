<?php
require_once 'includes/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Error: Falta el ID de venta.");
}

$id_venta = (int) $_GET['id'];

// Configuración de la empresa
$stmt_conf = $conexion->query("SELECT * FROM configuracion LIMIT 1");
$conf = $stmt_conf->fetch(PDO::FETCH_ASSOC);

if (!$conf) {
    die("Error: No existe configuración de empresa.");
}

// Cabecera de venta
$stmt = $conexion->prepare("SELECT v.*, u.nombre_completo
                            FROM ventas v
                            LEFT JOIN usuarios u ON v.id_usuario = u.id_usuario
                            WHERE v.id_venta = ?");
$stmt->execute([$id_venta]);
$venta = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$venta) {
    die("Venta no encontrada.");
}

// Detalle
$stmt_det = $conexion->prepare("SELECT d.*, r.nombre_repuesto, r.sku
                                FROM detalle_ventas d
                                JOIN repuestos r ON d.id_repuesto = r.id_repuesto
                                WHERE d.id_venta = ?");
$stmt_det->execute([$id_venta]);
$detalles = $stmt_det->fetchAll(PDO::FETCH_ASSOC);

// Cliente RTN
$rtn_mostrar = "___________________";
$nombre_cli = $venta['cliente_nombre'];

$sql_c = "SELECT rtn_cliente FROM clientes WHERE nombre_cliente = ? LIMIT 1";
$stmt_c = $conexion->prepare($sql_c);
$stmt_c->execute([$nombre_cli]);
$datos_c = $stmt_c->fetch(PDO::FETCH_ASSOC);

if ($datos_c && !empty($datos_c['rtn_cliente'])) {
    $rtn_mostrar = $datos_c['rtn_cliente'];
}

// Cálculos fiscales
$total_venta = (float)$venta['total_venta'];
$subtotal_base = $total_venta / 1.15;
$isv_monto = $total_venta - $subtotal_base;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Factura #<?php echo $id_venta; ?></title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; background: #555; padding: 20px; }
        .ticket {
            max-width: 320px;
            margin: 0 auto;
            background: #fff;
            padding: 15px;
            font-size: 11px;
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .line { border-bottom: 1px dashed #000; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 5px; }
        td, th { padding: 2px 0; vertical-align: top; }
        .sar-block { border: 1px solid #000; padding: 5px; margin: 5px 0; font-size: 9px; }

        @media print {
            body { background: none; padding: 0; }
            .ticket { width: 100%; max-width: none; margin: 0; padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

<div class="ticket">

    <div class="center">
        <div style="font-size: 14px; font-weight: bold;"><?php echo htmlspecialchars($conf['nombre_empresa']); ?></div>
        <div>RTN: <?php echo htmlspecialchars($conf['rtn']); ?></div>
        <div><?php echo htmlspecialchars($conf['direccion']); ?></div>
        <div>Tel: <?php echo htmlspecialchars($conf['telefono']); ?></div>
        <?php if (!empty($conf['correo'])): ?>
            <div>Email: <?php echo htmlspecialchars($conf['correo']); ?></div>
        <?php endif; ?>
    </div>

    <div class="line"></div>

    <div>
        <span class="bold">FACTURA N°:</span>
        <?php echo htmlspecialchars($conf['rango_inicial']); ?><br>

        <span class="bold">TICKET:</span>
        <?php echo str_pad($venta['id_venta'], 5, "0", STR_PAD_LEFT); ?><br>

        <span class="bold">FECHA:</span> <?php echo date("d/m/Y", strtotime($venta['fecha_venta'])); ?>
        <span class="bold">HORA:</span> <?php echo date("h:i A", strtotime($venta['fecha_venta'])); ?><br>
        <span class="bold">CAJERO:</span> <?php echo htmlspecialchars(strtoupper($venta['nombre_completo'] ?? 'SIN USUARIO')); ?><br>
        <span class="bold">ESTADO:</span> <?php echo htmlspecialchars($venta['estado']); ?>
    </div>

    <div class="line"></div>

    <div>
        <span class="bold">CLIENTE:</span> <?php echo htmlspecialchars(strtoupper($nombre_cli)); ?><br>
        <span class="bold">RTN:</span> <?php echo htmlspecialchars($rtn_mostrar); ?>
    </div>

    <div class="line"></div>

    <table>
        <thead>
            <tr style="border-bottom: 1px solid #000;">
                <th style="text-align:left;">DESCRIPCION</th>
                <th style="text-align:right;">TOT</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($detalles as $d): ?>
            <tr>
                <td><?php echo (int)$d['cantidad']; ?> x <?php echo htmlspecialchars($d['nombre_repuesto']); ?></td>
                <td class="right">L. <?php echo number_format($d['subtotal'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="line"></div>

    <table style="font-size: 11px;">
        <tr>
            <td class="right">SUBTOTAL:</td>
            <td class="right">L. <?php echo number_format($subtotal_base, 2); ?></td>
        </tr>
        <tr>
            <td class="right">DESCUENTOS:</td>
            <td class="right">L. 0.00</td>
        </tr>
        <tr>
            <td class="right">IMPORTE EXENTO:</td>
            <td class="right">L. 0.00</td>
        </tr>
        <tr>
            <td class="right">IMPORTE GRAVADO 15%:</td>
            <td class="right">L. <?php echo number_format($subtotal_base, 2); ?></td>
        </tr>
        <tr>
            <td class="right">IMPORTE GRAVADO 18%:</td>
            <td class="right">L. 0.00</td>
        </tr>
        <tr>
            <td class="right">I.S.V. 15%:</td>
            <td class="right">L. <?php echo number_format($isv_monto, 2); ?></td>
        </tr>
        <tr style="font-size: 14px; font-weight: bold;">
            <td class="right">TOTAL A PAGAR:</td>
            <td class="right">L. <?php echo number_format($total_venta, 2); ?></td>
        </tr>
    </table>

    <br>

    <div class="sar-block center">
        <span class="bold">DATOS DEL RÉGIMEN DE FACTURACIÓN</span><br>
        CAI: <?php echo htmlspecialchars($conf['cai']); ?><br>
        RANGO AUTORIZADO:<br>
        DEL: <?php echo htmlspecialchars($conf['rango_inicial']); ?><br>
        AL: <?php echo htmlspecialchars($conf['rango_final']); ?><br>
        FECHA LÍMITE DE EMISIÓN: <?php echo date("d/m/Y", strtotime($conf['fecha_limite'])); ?>
    </div>

    <div class="center" style="margin-top: 10px;">
        "<?php echo htmlspecialchars($conf['leyenda_sar'] ?? 'GRACIAS POR SU COMPRA'); ?>"<br>
        ORIGINAL: CLIENTE / COPIA: EMISOR
    </div>

    <div class="no-print center" style="margin-top: 20px;">
        <button onclick="window.print()" style="padding:10px 20px; background:black; color:white; border:none; cursor:pointer; font-weight:bold;">
            IMPRIMIR FACTURA
        </button>
    </div>

</div>

</body>
</html>
