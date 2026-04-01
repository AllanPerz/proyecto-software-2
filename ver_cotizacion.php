<?php
require_once 'includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['cotizacion_items'])) {
    $_SESSION['cotizacion_items'] = [];
}

$flash = null;

// ELIMINAR ÍTEM
if (isset($_GET['borrar']) && is_numeric($_GET['borrar'])) {
    $indice = (int)$_GET['borrar'];

    if (isset($_SESSION['cotizacion_items'][$indice])) {
        unset($_SESSION['cotizacion_items'][$indice]);
        $_SESSION['cotizacion_items'] = array_values($_SESSION['cotizacion_items']);
        $flash = ['title' => 'Eliminado', 'text' => 'Producto quitado del pedido.', 'icon' => 'success'];
    } else {
        $flash = ['title' => 'Error', 'text' => 'El producto ya no existe en el pedido.', 'icon' => 'error'];
    }
}

// PROCESAR PEDIDO
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['enviar_pedido'])) {
    if (!empty($_SESSION['cotizacion_items'])) {
        try {
            $nombre = trim($_POST['nombre'] ?? '');
            $telefono = trim($_POST['telefono'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $mensaje = trim($_POST['mensaje'] ?? '');

            if ($nombre === '' || $telefono === '') {
                throw new Exception("Debes completar nombre y teléfono.");
            }

            $conexion->beginTransaction();

            $sql = "INSERT INTO cotizaciones_web (nombre_cliente, telefono, email, mensaje, fecha_solicitud, estado)
                    VALUES (?, ?, ?, ?, NOW(), 'PENDIENTE')";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$nombre, $telefono, $email, $mensaje]);
            $id_cotizacion = $conexion->lastInsertId();

            $sql_det = "INSERT INTO detalle_cotizaciones (id_cotizacion, id_repuesto, cantidad) VALUES (?, ?, ?)";
            $stmt_det = $conexion->prepare($sql_det);

            foreach ($_SESSION['cotizacion_items'] as $item) {
                $cantidad = isset($item['cantidad']) ? (int)$item['cantidad'] : 1;
                if ($cantidad < 1) $cantidad = 1;
                $stmt_det->execute([$id_cotizacion, $item['id'], $cantidad]);
            }

            $conexion->commit();
            $_SESSION['cotizacion_items'] = [];
            $flash = ['title' => 'Solicitud enviada', 'text' => 'Tu pedido fue enviado correctamente. Pronto te contactaremos.', 'icon' => 'success'];
        } catch (Exception $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            $flash = ['title' => 'Error', 'text' => $e->getMessage(), 'icon' => 'error'];
        }
    } else {
        $flash = ['title' => 'Carrito vacío', 'text' => 'Tu carrito de solicitud está vacío.', 'icon' => 'warning'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Pedido - ApexParts</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: #121212; color: #e0e0e0; }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 15px 50px; background: rgba(0,0,0,0.95); border-bottom: 2px solid #ff5252; }
        .logo { font-size: 1.8rem; font-weight: bold; color: white; text-transform: uppercase; text-decoration: none; letter-spacing: 2px; }
        .logo span { color: #ff5252; }
        .btn-back { color: #ccc; text-decoration: none; font-weight: 500; }
        .btn-back:hover { color: white; }
        .container { max-width: 900px; margin: 50px auto; padding: 20px; }
        h1 { color: #ff5252; text-transform: uppercase; text-align: center; margin-bottom: 40px; }
        .cart-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; background: #1e1e1e; border-radius: 8px; overflow: hidden; }
        .cart-table th, .cart-table td { padding: 15px; text-align: left; border-bottom: 1px solid #333; }
        .cart-table th { background: #252525; color: #ff5252; text-transform: uppercase; font-size: 0.9rem; }
        .cart-table td { color: #ddd; }
        .btn-del { color: #ff5252; text-decoration: none; font-size: 1.2rem; transition: 0.3s; }
        .btn-del:hover { color: white; transform: scale(1.2); }
        .total-row { font-size: 1.2rem; font-weight: bold; background: #252525; color: white; text-align: right; }
        .form-box { background: #1e1e1e; padding: 30px; border-radius: 8px; border: 1px solid #333; }
        .form-box h3 { margin-top: 0; color: #4caf50; border-bottom: 1px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #ccc; }
        .form-group input, .form-group textarea {
            width: 100%; padding: 12px; background: #2a2a2a; border: 1px solid #444; color: white; border-radius: 4px; box-sizing: border-box; font-family: inherit;
        }
        .form-group input:focus, .form-group textarea:focus { border-color: #ff5252; outline: none; }
        .btn-submit {
            width: 100%; padding: 15px; background: #ff5252; color: white; border: none; border-radius: 5px;
            font-size: 1.1rem; font-weight: bold; cursor: pointer; text-transform: uppercase; transition: 0.3s;
        }
        .btn-submit:hover { background: #ff1f1f; }
        .empty-cart { text-align: center; padding: 50px; color: #666; }
        .empty-cart i { font-size: 4rem; margin-bottom: 20px; display: block; }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="logo">APEX<span>PARTS</span></a>
    <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Seguir viendo productos</a>
</nav>

<div class="container">
    <h1>Tu Solicitud de Pedido</h1>

    <?php if (!empty($_SESSION['cotizacion_items'])): ?>

        <table class="cart-table">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Precio Unit.</th>
                    <th>Cant.</th>
                    <th>Subtotal</th>
                    <th style="text-align:right;">Quitar</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $total_aprox = 0;
                foreach ($_SESSION['cotizacion_items'] as $index => $item):
                    $cantidad = isset($item['cantidad']) ? (int)$item['cantidad'] : 1;
                    if ($cantidad < 1) $cantidad = 1;
                    $subtotal = $item['precio'] * $cantidad;
                    $total_aprox += $subtotal;
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($item['nombre']); ?></strong></td>
                    <td>L. <?php echo number_format($item['precio'], 2); ?></td>
                    <td><?php echo $cantidad; ?></td>
                    <td>L. <?php echo number_format($subtotal, 2); ?></td>
                    <td style="text-align:right;">
                        <a href="#" onclick="confirmarQuitar(<?php echo $index; ?>)" class="btn-del" title="Eliminar">
                            <i class="fas fa-trash-alt"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr>
                    <td colspan="5" class="total-row">
                        Total Estimado: <span style="color:#4caf50;">L. <?php echo number_format($total_aprox, 2); ?></span>
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="form-box">
            <h3><i class="fas fa-user-check"></i> Datos de Contacto</h3>
            <p style="color:#888; margin-bottom: 20px;">Déjanos tus datos. Un asesor de Apex Parts te contactará para confirmar existencias y coordinar el envío.</p>

            <form method="POST" autocomplete="off">
                <div class="form-group">
                    <label>Nombre Completo *</label>
                    <input type="text" name="nombre" required placeholder="Ej: Juan Pérez">
                </div>

                <div class="form-group">
                    <label>Teléfono / WhatsApp *</label>
                    <input type="text" name="telefono" required placeholder="Ej: 9988-7766">
                </div>

                <div class="form-group">
                    <label>Correo Electrónico (Opcional)</label>
                    <input type="email" name="email" placeholder="juan@ejemplo.com">
                </div>

                <div class="form-group">
                    <label>Mensaje o Consulta Adicional</label>
                    <textarea name="mensaje" rows="3" placeholder="Ej: ¿Tienen servicio de instalación?"></textarea>
                </div>

                <button type="submit" name="enviar_pedido" class="btn-submit">
                    <i class="fas fa-paper-plane"></i> ENVIAR SOLICITUD DE PEDIDO
                </button>
            </form>
        </div>

    <?php else: ?>

        <div class="empty-cart">
            <i class="fas fa-shopping-basket"></i>
            <h2>Tu carrito de solicitud está vacío</h2>
            <p>Vuelve al catálogo para agregar los repuestos que necesitas.</p>
            <a href="index.php" style="color:#ff5252; font-weight:bold;">Ir al Catálogo</a>
        </div>

    <?php endif; ?>
</div>

<script>
function confirmarQuitar(index) {
    Swal.fire({
        title: '¿Quitar producto?',
        text: 'Se eliminará este producto de tu solicitud.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, quitar',
        cancelButtonText: 'Cancelar',
        background: '#1a1a1a',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `ver_cotizacion.php?borrar=${index}`;
        }
    });
}
</script>

<?php if ($flash): ?>
<script>
Swal.fire({
    title: <?php echo json_encode($flash['title']); ?>,
    text: <?php echo json_encode($flash['text']); ?>,
    icon: <?php echo json_encode($flash['icon']); ?>,
    background: '#1a1a1a',
    color: '#fff',
    confirmButtonColor: '#ff5252'
}).then(() => {
    <?php if ($flash['icon'] === 'success' && empty($_SESSION['cotizacion_items'])): ?>
    window.location.href = 'index.php';
    <?php endif; ?>
});
</script>
<?php endif; ?>

</body>
</html>
