<?php
ob_start();
$page_title = "Nueva Venta";
require_once 'includes/header.php';

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

if (!isset($_SESSION['flash_venta'])) {
    $_SESSION['flash_venta'] = null;
}

// Clientes
$stmt_cli = $conexion->query("SELECT * FROM clientes ORDER BY nombre_cliente ASC");
$clientes_db = $stmt_cli->fetchAll(PDO::FETCH_ASSOC);

// Productos
$productos = $conexion->query("SELECT * FROM repuestos WHERE stock_actual > 0 ORDER BY nombre_repuesto ASC");

// Flash helper
function setFlashVenta($title, $text, $icon = 'success') {
    $_SESSION['flash_venta'] = [
        'title' => $title,
        'text'  => $text,
        'icon'  => $icon
    ];
}

// --- LÓGICA DEL CARRITO ---
if (isset($_REQUEST['accion'])) {
    $accion = $_REQUEST['accion'];
    $id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;

    // ESCANEAR
    if ($accion === 'escanear') {
        $codigo = trim($_POST['codigo_barras'] ?? '');

        if ($codigo !== '') {
            $stmt = $conexion->prepare("SELECT * FROM repuestos WHERE codigo_barras = ? AND stock_actual > 0 LIMIT 1");
            $stmt->execute([$codigo]);
            $prod = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($prod) {
                $_POST['id_producto'] = $prod['id_repuesto'];
                $_POST['nombre_producto'] = $prod['nombre_repuesto'];
                $_POST['precio_venta'] = $prod['precio_venta'];
                $_POST['stock_actual'] = $prod['stock_actual'];
                $accion = 'agregar';
            } else {
                setFlashVenta('No encontrado', 'Producto no encontrado o sin stock.', 'error');
                header("Location: ventas.php");
                exit;
            }
        } else {
            header("Location: ventas.php");
            exit;
        }
    }

    // AGREGAR
    if ($accion === 'agregar') {
        $id = isset($_POST['id_producto']) ? (int)$_POST['id_producto'] : 0;
        $nombre = trim($_POST['nombre_producto'] ?? '');
        $precio = isset($_POST['precio_venta']) ? (float)$_POST['precio_venta'] : 0;
        $stock_max = isset($_POST['stock_actual']) ? (int)$_POST['stock_actual'] : 0;

        if ($id > 0 && $stock_max > 0) {
            $encontrado = false;

            foreach ($_SESSION['carrito'] as $key => $item) {
                if ((int)$item['id'] === $id) {
                    if ((int)$item['cantidad'] < (int)$stock_max) {
                        $_SESSION['carrito'][$key]['cantidad']++;
                        $_SESSION['carrito'][$key]['subtotal'] = $_SESSION['carrito'][$key]['cantidad'] * $precio;
                    } else {
                        setFlashVenta('Stock máximo', 'Ya no puedes agregar más unidades de este producto.', 'warning');
                    }
                    $encontrado = true;
                    break;
                }
            }

            if (!$encontrado) {
                $_SESSION['carrito'][] = [
                    'id'       => $id,
                    'nombre'   => $nombre,
                    'precio'   => $precio,
                    'cantidad' => 1,
                    'subtotal' => $precio,
                    'max'      => $stock_max
                ];
            }
        }

        header("Location: ventas.php");
        exit;
    }

    // SUMAR
    if ($accion === 'sumar') {
        foreach ($_SESSION['carrito'] as $key => $item) {
            if ((int)$item['id'] === $id) {
                if ((int)$item['cantidad'] < (int)$item['max']) {
                    $_SESSION['carrito'][$key]['cantidad']++;
                    $_SESSION['carrito'][$key]['subtotal'] = $_SESSION['carrito'][$key]['cantidad'] * $item['precio'];
                } else {
                    setFlashVenta('Stock máximo', 'Ya alcanzaste el límite disponible para este producto.', 'warning');
                }
                break;
            }
        }
        header("Location: ventas.php");
        exit;
    }

    // RESTAR
    if ($accion === 'restar') {
        foreach ($_SESSION['carrito'] as $key => $item) {
            if ((int)$item['id'] === $id) {
                $_SESSION['carrito'][$key]['cantidad']--;
                $_SESSION['carrito'][$key]['subtotal'] = $_SESSION['carrito'][$key]['cantidad'] * $item['precio'];

                if ($_SESSION['carrito'][$key]['cantidad'] <= 0) {
                    unset($_SESSION['carrito'][$key]);
                    $_SESSION['carrito'] = array_values($_SESSION['carrito']);
                }
                break;
            }
        }
        header("Location: ventas.php");
        exit;
    }

    // LIMPIAR
    if ($accion === 'limpiar') {
        $_SESSION['carrito'] = [];
        setFlashVenta('Vacío', 'El carrito fue vaciado.', 'success');
        header("Location: ventas.php");
        exit;
    }
}

// PROCESAR VENTA
if (isset($_POST['procesar_venta'])) {
    if (count($_SESSION['carrito']) === 0) {
        setFlashVenta('Carrito vacío', 'No hay productos para cobrar.', 'warning');
        header("Location: ventas.php");
        exit;
    }

    try {
        $conexion->beginTransaction();

        $id_usuario = $_SESSION['id_usuario'] ?? 0;
        if ($id_usuario <= 0) {
            throw new Exception("Sesión inválida.");
        }

        $cliente = trim($_POST['id_cliente_seleccionado'] ?? 'CONSUMIDOR FINAL');
        if ($cliente === '' || $cliente === 'Consumidor Final|') {
            $cliente = 'CONSUMIDOR FINAL';
        }

        $total_venta = 0;
        foreach ($_SESSION['carrito'] as $item) {
            $total_venta += $item['subtotal'];
        }

        $stmt = $conexion->prepare("INSERT INTO ventas (id_usuario, cliente_nombre, total_venta, fecha_venta, estado) VALUES (?, ?, ?, NOW(), 'OK')");
        $stmt->execute([$id_usuario, $cliente, $total_venta]);
        $id_venta = $conexion->lastInsertId();

        $stmt_det = $conexion->prepare("INSERT INTO detalle_ventas (id_venta, id_repuesto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt_upd = $conexion->prepare("UPDATE repuestos SET stock_actual = stock_actual - ? WHERE id_repuesto = ?");

        foreach ($_SESSION['carrito'] as $item) {
            $stmt_stock = $conexion->prepare("SELECT stock_actual FROM repuestos WHERE id_repuesto = ? LIMIT 1");
            $stmt_stock->execute([$item['id']]);
            $stock_actual = (int)$stmt_stock->fetchColumn();

            if ($stock_actual < (int)$item['cantidad']) {
                throw new Exception("Stock insuficiente para el producto: " . $item['nombre']);
            }

            $stmt_det->execute([$id_venta, $item['id'], $item['cantidad'], $item['precio'], $item['subtotal']]);
            $stmt_upd->execute([$item['cantidad'], $item['id']]);
        }

        $conexion->commit();
        $_SESSION['carrito'] = [];
        $_SESSION['flash_venta'] = [
            'title' => 'Venta realizada',
            'text'  => "La venta #{$id_venta} se registró correctamente.",
            'icon'  => 'success',
            'ticket'=> $id_venta
        ];
        header("Location: ventas.php");
        exit;

    } catch (Exception $e) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }

        setFlashVenta('Error', $e->getMessage(), 'error');
        header("Location: ventas.php");
        exit;
    }
}
?>

<div class="pos-container">

    <div class="pos-panel">

        <div style="background: #222; padding: 15px; border-radius: 8px; border: 1px solid #00bcd4; margin-bottom: 20px;">
            <form method="POST" autocomplete="off">
                <input type="hidden" name="accion" value="escanear">
                <div style="display:flex; align-items:center; gap:10px;">
                    <i class="fas fa-barcode" style="font-size:1.5rem; color:#00bcd4;"></i>
                    <input type="text" name="codigo_barras" id="input_scanner" placeholder="Escanea el producto aquí..." autofocus
                           style="width:100%; background:transparent; border:none; color:white; font-size:1.2rem; outline:none;">
                </div>
            </form>
        </div>

        <div style="margin-bottom: 20px;">
            <h3 style="margin:0;"><i class="fas fa-search"></i> Catálogo Manual</h3>
            <input type="text" id="buscador" placeholder="O busca por nombre..." style="width:100%; padding:10px; background:#333; border:none; color:white; margin-top:10px;" onkeyup="filtrarProductos()">
        </div>

        <div class="product-selector" id="lista-productos">
            <?php while ($p = $productos->fetch(PDO::FETCH_ASSOC)): ?>
            <form method="POST" style="margin-bottom:0;">
                <input type="hidden" name="accion" value="agregar">
                <input type="hidden" name="id_producto" value="<?php echo $p['id_repuesto']; ?>">
                <input type="hidden" name="nombre_producto" value="<?php echo htmlspecialchars($p['nombre_repuesto']); ?>">
                <input type="hidden" name="precio_venta" value="<?php echo $p['precio_venta']; ?>">
                <input type="hidden" name="stock_actual" value="<?php echo $p['stock_actual']; ?>">

                <button type="submit" class="btn-add">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <?php $img = !empty($p['imagen_url']) ? "content/uploads/" . $p['imagen_url'] : "content/img/no-photo.png"; ?>
                        <img src="<?php echo $img; ?>" style="width:40px; height:40px; object-fit:cover; border-radius:4px;">
                        <div style="text-align:left;">
                            <strong><?php echo htmlspecialchars($p['nombre_repuesto']); ?></strong><br>
                            <small style="color:#888;"><?php echo htmlspecialchars($p['sku']); ?></small>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <span style="color:#4caf50; font-weight:bold;">L. <?php echo number_format($p['precio_venta'], 2); ?></span><br>
                        <small style="color:#aaa;">Stock: <?php echo (int)$p['stock_actual']; ?></small>
                    </div>
                </button>
            </form>
            <?php endwhile; ?>
        </div>
    </div>

    <div class="pos-panel ticket-panel">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <h3><i class="fas fa-receipt"></i> Ticket</h3>
            <a href="#" onclick="confirmarVaciarCarrito()" style="color:#ff5252; text-decoration:none;">
                <i class="fas fa-trash"></i> Vaciar
            </a>
        </div>

        <div class="ticket-items">
            <?php
            $gran_total = 0;
            if (!empty($_SESSION['carrito'])):
                foreach ($_SESSION['carrito'] as $item):
                    $gran_total += $item['subtotal'];
            ?>
            <div class="ticket-row" style="align-items:center;">
                <div style="flex:2;">
                    <strong style="color:white;"><?php echo htmlspecialchars($item['nombre']); ?></strong><br>
                    <small style="color:#aaa;">L. <?php echo number_format($item['precio'], 2); ?></small>
                </div>
                <div style="flex:1; display:flex; gap:5px; justify-content:center;">
                    <a href="ventas.php?accion=restar&id=<?php echo $item['id']; ?>" class="btn-qty">-</a>
                    <span><?php echo (int)$item['cantidad']; ?></span>
                    <a href="ventas.php?accion=sumar&id=<?php echo $item['id']; ?>" class="btn-qty">+</a>
                </div>
                <div style="flex:1; text-align:right; color:#4caf50;">
                    <?php echo number_format($item['subtotal'], 2); ?>
                </div>
            </div>
            <?php
                endforeach;
            else:
            ?>
            <div style="text-align:center; color:#777; padding:20px 0;">
                No hay productos en el carrito.
            </div>
            <?php endif; ?>
        </div>

        <form method="POST">
            <div class="input-group">
                <label><i class="fas fa-user"></i> Cliente</label>
                <select name="id_cliente_seleccionado" style="width:100%; padding:10px; background:#333; border:1px solid #444; color:white;">
                    <option value="CONSUMIDOR FINAL">CONSUMIDOR FINAL</option>
                    <?php foreach ($clientes_db as $c):
                        if (strtoupper(trim($c['nombre_cliente'])) === 'CONSUMIDOR FINAL') continue; ?>
                        <option value="<?php echo htmlspecialchars($c['nombre_cliente']); ?>">
                            <?php echo htmlspecialchars($c['nombre_cliente']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div style="text-align:right; margin-top:5px;">
                    <a href="agregar_cliente.php" style="color:#4caf50; font-size:0.8rem;"><i class="fas fa-plus-circle"></i> Nuevo</a>
                </div>
            </div>

            <div class="total-display">L. <?php echo number_format($gran_total, 2); ?></div>
            <button type="submit" name="procesar_venta" class="btn btn-primary" style="width:100%; padding:15px; font-size:1.1rem; margin-top:15px;" <?php echo ($gran_total == 0) ? 'disabled' : ''; ?>>
                COBRAR
            </button>
        </form>
    </div>

</div>

<style>
.btn-qty {
    background:#444;
    color:white;
    width:25px;
    height:25px;
    text-align:center;
    border-radius:4px;
    text-decoration:none;
    display:inline-block;
}
</style>

<script>
document.getElementById('input_scanner').focus();

function filtrarProductos() {
    var input = document.getElementById("buscador");
    var filter = input.value.toUpperCase();
    var container = document.getElementById("lista-productos");
    var forms = container.getElementsByTagName("form");

    for (var i = 0; i < forms.length; i++) {
        var btn = forms[i].getElementsByTagName("button")[0];
        if (btn.innerText.toUpperCase().indexOf(filter) > -1) {
            forms[i].style.display = "";
        } else {
            forms[i].style.display = "none";
        }
    }
}

function confirmarVaciarCarrito() {
    Swal.fire({
        title: '¿Vaciar carrito?',
        text: 'Se eliminarán todos los productos del ticket actual.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, vaciar',
        cancelButtonText: 'Cancelar',
        background: '#1a1a1a',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'ventas.php?accion=limpiar';
        }
    });
}
</script>

<?php if (!empty($_SESSION['flash_venta'])): ?>
<script>
Swal.fire({
    title: <?php echo json_encode($_SESSION['flash_venta']['title']); ?>,
    text: <?php echo json_encode($_SESSION['flash_venta']['text']); ?>,
    icon: <?php echo json_encode($_SESSION['flash_venta']['icon']); ?>,
    background: '#1a1a1a',
    color: '#fff',
    confirmButtonColor: '#dc3545'
}).then(() => {
    <?php if (!empty($_SESSION['flash_venta']['ticket'])): ?>
    window.open('ticket.php?id=<?php echo (int)$_SESSION['flash_venta']['ticket']; ?>', '_blank');
    <?php endif; ?>
});
</script>
<?php unset($_SESSION['flash_venta']); ?>
<?php endif; ?>

<?php ob_end_flush(); require_once 'includes/footer.php'; ?>
