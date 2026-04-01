<?php
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['cotizacion_items'])) {
    $_SESSION['cotizacion_items'] = [];
}

$flash = null;

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = (int)$_GET['id'];

$stmt = $conexion->prepare("SELECT * FROM repuestos WHERE id_repuesto = ?");
$stmt->execute([$id]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$p) {
    die("Producto no encontrado.");
}

if (isset($_POST['agregar_cotizacion'])) {
    if ((int)$p['stock_actual'] > 0) {
        $encontrado = false;

        foreach ($_SESSION['cotizacion_items'] as $key => $item) {
            if ((int)$item['id'] === (int)$p['id_repuesto']) {
                $_SESSION['cotizacion_items'][$key]['cantidad'] = (int)$_SESSION['cotizacion_items'][$key]['cantidad'] + 1;
                $encontrado = true;
                break;
            }
        }

        if (!$encontrado) {
            $_SESSION['cotizacion_items'][] = [
                'id'       => $p['id_repuesto'],
                'nombre'   => $p['nombre_repuesto'],
                'precio'   => $p['precio_venta'],
                'cantidad' => 1
            ];
        }

        $flash = ['title' => 'Agregado', 'text' => 'Producto agregado a tu pedido.', 'icon' => 'success'];
    } else {
        $flash = ['title' => 'Agotado', 'text' => 'Este producto no tiene stock disponible.', 'icon' => 'warning'];
    }
}

$img = !empty($p['imagen_url']) ? "content/uploads/" . $p['imagen_url'] : "content/img/no-photo.png";
if (!file_exists($img) && empty($p['imagen_url'])) {
    $img = "https://via.placeholder.com/600x400/1a1a1a/555?text=ApexParts";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($p['nombre_repuesto']); ?> - Detalles</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: #0f1012; color: #e0e0e0; }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 15px 50px; background: #141414; border-bottom: 3px solid #dc3545; }
        .logo { font-size: 1.8rem; font-weight: bold; color: white; text-decoration: none; letter-spacing: 1px; }
        .logo span { color: #dc3545; }
        .btn-back { color: #888; text-decoration: none; font-size: 0.9rem; }
        .btn-back:hover { color: #fff; }
        .container { max-width: 1000px; margin: 40px auto; padding: 20px; }
        .product-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 50px; align-items: start; }
        .product-img { width: 100%; border-radius: 10px; border: 1px solid #333; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .product-info h1 { font-size: 2.5rem; color: #fff; margin-bottom: 10px; text-transform: uppercase; line-height: 1.1; }
        .sku { color: #666; font-size: 0.9rem; margin-bottom: 20px; letter-spacing: 1px; }
        .price { font-size: 2.5rem; color: #dc3545; font-weight: 800; margin-bottom: 30px; }
        .desc-box { background: #1a1a1a; padding: 25px; border-radius: 8px; border-left: 4px solid #dc3545; margin-bottom: 30px; }
        .desc-title { color: #fff; font-weight: bold; margin-bottom: 10px; display: block; text-transform: uppercase; font-size: 0.9rem; }
        .desc-text { color: #ccc; line-height: 1.6; font-size: 1rem; white-space: pre-line; }
        .btn-add-cart {
            background: #dc3545; color: white; border: none; padding: 15px 30px;
            font-size: 1.1rem; font-weight: bold; text-transform: uppercase;
            border-radius: 5px; cursor: pointer; width: 100%; transition: 0.3s;
        }
        .btn-add-cart:hover { background: #bb2d3b; transform: translateY(-2px); }
        .meta-data { display: flex; gap: 20px; border-top: 1px solid #333; padding-top: 20px; color: #666; font-size: 0.9rem; }
        @media (max-width: 768px) { .product-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="logo">APEX<span>PARTS</span></a>
    <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Volver al Catálogo</a>
</nav>

<div class="container">
    <div class="product-grid">

        <div>
            <img src="<?php echo $img; ?>" class="product-img" alt="Foto Producto">
        </div>

        <div class="product-info">
            <div class="sku">CÓDIGO SKU: <?php echo htmlspecialchars($p['sku']); ?></div>
            <h1><?php echo htmlspecialchars($p['nombre_repuesto']); ?></h1>
            <div class="price">L. <?php echo number_format($p['precio_venta'], 2); ?></div>

            <div class="desc-box">
                <span class="desc-title"><i class="fas fa-info-circle me-2"></i> Descripción y Uso:</span>
                <div class="desc-text">
                    <?php echo !empty($p['descripcion']) ? htmlspecialchars($p['descripcion']) : "No hay descripción detallada disponible para este producto."; ?>
                </div>
            </div>

            <?php if ((int)$p['stock_actual'] > 0): ?>
                <form method="POST">
                    <button type="submit" name="agregar_cotizacion" class="btn-add-cart">
                        <i class="fas fa-cart-plus me-2"></i> Agregar al Pedido
                    </button>
                </form>
                <div style="margin-top: 10px; color: #28a745; font-size: 0.9rem; text-align: center;">
                    <i class="fas fa-check-circle"></i> Disponible (Stock: <?php echo (int)$p['stock_actual']; ?>)
                </div>
            <?php else: ?>
                <button disabled class="btn-add-cart" style="background: #333; cursor: not-allowed;">
                    Agotado Temporalmente
                </button>
            <?php endif; ?>

            <div class="meta-data">
                <div>Marca: <strong style="color:white;"><?php echo htmlspecialchars($p['marca_fabricante']); ?></strong></div>
                <div>Garantía: <strong style="color:white;">30 Días</strong></div>
            </div>
        </div>
    </div>
</div>

<?php if ($flash): ?>
<script>
Swal.fire({
    title: <?php echo json_encode($flash['title']); ?>,
    text: <?php echo json_encode($flash['text']); ?>,
    icon: <?php echo json_encode($flash['icon']); ?>,
    background: '#1a1a1a',
    color: '#fff',
    confirmButtonColor: '#dc3545'
});
</script>
<?php endif; ?>

</body>
</html>
