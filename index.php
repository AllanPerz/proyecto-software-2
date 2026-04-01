<?php
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// --- 1. LÓGICA DE BÚSQUEDA SEGURA ---
$busqueda = isset($_GET['q']) ? trim($_GET['q']) : '';
$categoria_id = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$es_busqueda = ($busqueda !== '' || $categoria_id > 0);

// Categorías para filtros
$cats_stmt = $conexion->query("SELECT * FROM categorias ORDER BY nombre_categoria ASC");
$categorias = $cats_stmt->fetchAll(PDO::FETCH_ASSOC);

// Resultados principales
if ($es_busqueda) {
    $sql = "SELECT * FROM repuestos WHERE stock_actual > 0";
    $params = [];

    if ($busqueda !== '') {
        $sql .= " AND (nombre_repuesto LIKE ? OR sku LIKE ?)";
        $like = "%{$busqueda}%";
        $params[] = $like;
        $params[] = $like;
    }

    if ($categoria_id > 0) {
        $sql .= " AND id_categoria = ?";
        $params[] = $categoria_id;
    }

    $sql .= " ORDER BY id_repuesto DESC";
    $stmt = $conexion->prepare($sql);
    $stmt->execute($params);
    $resultados = $stmt;
} else {
    $stmt = $conexion->query("SELECT * FROM repuestos WHERE stock_actual > 0 ORDER BY id_repuesto DESC LIMIT 8");
    $resultados = $stmt;
}

// --- 2. MÁS VENDIDOS ---
$sql_top = "SELECT r.*, SUM(d.cantidad) as total_vendido
            FROM detalle_ventas d
            JOIN repuestos r ON d.id_repuesto = r.id_repuesto
            GROUP BY r.id_repuesto
            ORDER BY total_vendido DESC
            LIMIT 4";
$top_ventas = $conexion->query($sql_top);

// --- 3. TIPS ---
$tips_sql = $conexion->query("SELECT * FROM tips ORDER BY fecha_publicacion DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ApexParts - Catálogo Profesional</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: #0f1012; color: #e0e0e0; overflow-x: hidden; }
        a { text-decoration: none; color: inherit; transition: 0.3s; }

        .navbar {
            display: flex; justify-content: space-between; align-items: center;
            padding: 15px 50px; background: rgba(20, 20, 20, 0.95);
            position: sticky; top: 0; z-index: 1000;
            border-bottom: 3px solid #dc3545; backdrop-filter: blur(10px);
        }
        .logo { font-size: 1.8rem; font-weight: bold; color: white; text-transform: uppercase; letter-spacing: 1px; }
        .logo span { color: #dc3545; }
        .nav-menu a { margin-left: 20px; font-weight: 500; font-size: 0.95rem; text-transform: uppercase; color: #ccc; }
        .nav-menu a:hover { color: #dc3545; }
        .btn-login { background: #dc3545; color: white !important; padding: 8px 20px; border-radius: 4px; font-weight: bold; }
        .btn-quote { position: relative; }
        .btn-quote .badge {
            position: absolute; top: -8px; right: -12px; background: #dc3545; color: #fff;
            border-radius: 50%; padding: 2px 7px; font-size: 0.75rem;
        }

        .hero {
            height: 65vh; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center;
            background: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.7)), url('content/img/banner-principal.jpg');
            background-size: cover; background-position: center;
        }
        .hero h1 { font-size: 3rem; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 15px; color: #fff; text-shadow: 0 4px 10px rgba(0,0,0,0.5); }
        .hero p { font-size: 1.1rem; color: #ddd; max-width: 600px; margin-bottom: 30px; }

        .search-container {
            background: #1a1a1a; padding: 10px; border-radius: 50px; border: 1px solid #333;
            display: flex; gap: 5px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); width: 90%; max-width: 700px;
        }
        .search-select { padding: 12px 20px; border-radius: 30px; border: none; outline: none; background: #252525; color: #ccc; cursor: pointer; border-right: 1px solid #333; }
        .search-input { padding: 12px 20px; border-radius: 30px; border: none; outline: none; flex: 1; font-size: 1rem; background: transparent; color: white; }
        .btn-search { background: #dc3545; color: white; border: none; padding: 12px 30px; border-radius: 30px; font-weight: bold; cursor: pointer; }
        .btn-search:hover { background: #c82333; }

        .brands-slider { background: #151515; padding: 20px 0; border-bottom: 1px solid #222; overflow: hidden; white-space: nowrap; }
        .brands-track { display: inline-block; animation: slide 20s linear infinite; }
        .brand-item { display: inline-block; font-size: 1.5rem; color: #555; margin: 0 40px; font-weight: bold; text-transform: uppercase; }
        .brand-item i { margin-right: 10px; color: #dc3545; }
        @keyframes slide { from { transform: translateX(0); } to { transform: translateX(-50%); } }

        .container { max-width: 1200px; margin: 0 auto; padding: 60px 20px; }
        .section-header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 30px; border-bottom: 1px solid #333; padding-bottom: 15px; }
        .section-title { font-size: 1.8rem; color: #fff; text-transform: uppercase; font-weight: 800; border-left: 5px solid #dc3545; padding-left: 15px; margin: 0; }

        .cat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 60px; }
        .cat-card {
            position: relative; height: 150px; border-radius: 8px; overflow: hidden; cursor: pointer; border: 1px solid #333;
            background: linear-gradient(45deg, #1a1a1a, #252525); display: flex; align-items: center; justify-content: center;
        }
        .cat-card:hover { border-color: #dc3545; transform: translateY(-3px); }
        .cat-card i { font-size: 3rem; color: #333; position: absolute; right: -10px; bottom: -10px; opacity: 0.3; transform: rotate(-15deg); }
        .cat-name { font-size: 1.2rem; font-weight: bold; z-index: 1; text-transform: uppercase; letter-spacing: 1px; }

        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 25px; }
        .card { background: #1a1a1a; border-radius: 8px; overflow: hidden; border: 1px solid #2a2a2a; transition: 0.3s; display: flex; flex-direction: column; }
        .card:hover { border-color: #dc3545; transform: translateY(-5px); box-shadow: 0 5px 15px rgba(220,53,69,0.15); }
        .card img { width: 100%; height: 200px; object-fit: cover; border-bottom: 1px solid #2a2a2a; }
        .card-body { padding: 15px; flex: 1; display: flex; flex-direction: column; }
        .title { font-size: 1rem; font-weight: 600; color: #fff; margin: 0 0 10px 0; line-height: 1.4; }
        .price { color: #dc3545; font-size: 1.3rem; font-weight: 800; margin-top: auto; }
        .btn-details { display: block; width: 100%; text-align: center; background: #252525; color: #fff; padding: 10px; margin-top: 15px; font-weight: bold; font-size: 0.85rem; border: 1px solid #333; text-transform: uppercase; }
        .btn-details:hover { background: #dc3545; border-color: #dc3545; }
        .cat-tag { display: inline-block; margin-bottom: 10px; font-size: 0.75rem; color: #999; text-transform: uppercase; letter-spacing: 1px; }

        .tips-section { background: #151515; padding: 50px 0; border-top: 1px solid #222; }
        .tips-container { max-width: 1000px; margin: 0 auto; padding: 0 20px; }
        .tips-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 25px; }
        .tip-card { background: #1a1a1a; border-radius: 8px; overflow: hidden; border: 1px solid #333; transition: 0.3s; display: flex; flex-direction: column; }
        .tip-card:hover { transform: translateY(-5px); border-color: #dc3545; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .tip-img { width: 100%; height: 160px; object-fit: cover; filter: brightness(0.8); transition: 0.3s; }
        .tip-card:hover .tip-img { filter: brightness(1); }
        .tip-body { padding: 20px; flex: 1; display: flex; flex-direction: column; }
        .tip-body h3 { font-size: 1.1rem; color: #fff; margin: 0 0 10px 0; font-weight: bold; text-transform: uppercase; }
        .tip-body p { color: #999; font-size: 0.9rem; line-height: 1.5; margin-bottom: 15px; flex: 1; }
        .read-more { color: #dc3545; font-weight: bold; font-size: 0.85rem; text-transform: uppercase; align-self: flex-start; }
        .read-more:hover { text-decoration: underline; color: #ff5c5c; }

        .whatsapp-float {
            position: fixed; width: 60px; height: 60px; bottom: 30px; right: 30px;
            background-color: #25d366; color: #FFF; border-radius: 50px; text-align: center; font-size: 30px;
            box-shadow: 2px 2px 10px rgba(0,0,0,0.5); z-index: 2000; display: flex; align-items: center; justify-content: center;
        }
        .whatsapp-float:hover { background-color: #20b857; transform: scale(1.1); }

        footer { background: #0a0a0a; padding: 60px 20px 20px; margin-top: 0; }
        .footer-content { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 40px; }
        .footer-col h3 { color: #fff; margin-bottom: 20px; text-transform: uppercase; font-size: 1rem; }
        .footer-col p { color: #666; font-size: 0.9rem; margin-bottom: 10px; }
        .social-icons a { color: #fff; font-size: 1.2rem; margin-right: 15px; }
        .social-icons a:hover { color: #dc3545; }
        .copyright { text-align: center; margin-top: 50px; padding-top: 20px; border-top: 1px solid #222; color: #444; font-size: 0.8rem; }

        @media (max-width: 768px) {
            .navbar { padding: 15px 20px; flex-direction: column; gap: 15px; }
            .nav-menu { display: flex; gap: 15px; flex-wrap: wrap; justify-content: center; }
            .hero h1 { font-size: 2rem; }
            .search-container { flex-direction: column; width: 100%; border-radius: 15px; }
            .search-input, .search-select, .btn-search { width: 100%; border-radius: 10px; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="logo">APEX<span>PARTS</span></a>
    <div class="nav-menu">
        <a href="index.php">Inicio</a>
        <a href="#catalogo">Catálogo</a>
        <a href="#tips">Tips</a>
        <a href="ver_cotizacion.php" class="btn-quote">
            <i class="fas fa-shopping-cart"></i> Pedido
            <?php if (isset($_SESSION['cotizacion_items']) && count($_SESSION['cotizacion_items']) > 0): ?>
                <span class="badge"><?php echo count($_SESSION['cotizacion_items']); ?></span>
            <?php endif; ?>
        </a>
        <a href="login.php" class="btn-login"><i class="fas fa-user"></i></a>
    </div>
</nav>

<div class="hero">
    <h1>Encuentra tu Repuesto</h1>
    <p>Calidad garantizada para tu vehículo. Busca por nombre o código.</p>

    <form method="GET" action="index.php#catalogo" class="search-container">
        <select name="cat" class="search-select">
            <option value="0">Categorías</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?php echo $c['id_categoria']; ?>" <?php echo ($categoria_id == $c['id_categoria']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($c['nombre_categoria']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="text" name="q" class="search-input" placeholder="Ej: Bujía, Amortiguador..." value="<?php echo htmlspecialchars($busqueda); ?>">
        <button type="submit" class="btn-search"><i class="fas fa-search me-2"></i> BUSCAR</button>
    </form>
</div>

<div class="brands-slider">
    <div class="brands-track">
        <span class="brand-item"><i class="fab fa-honda"></i> HONDA</span>
        <span class="brand-item"><i class="fas fa-car"></i> TOYOTA</span>
        <span class="brand-item"><i class="fas fa-truck-pickup"></i> NISSAN</span>
        <span class="brand-item"><i class="fas fa-car-side"></i> MITSUBISHI</span>
        <span class="brand-item"><i class="fas fa-tools"></i> MUGEN</span>
        <span class="brand-item"><i class="fas fa-tachometer-alt"></i> SPOON</span>
        <span class="brand-item"><i class="fab fa-honda"></i> HONDA</span>
        <span class="brand-item"><i class="fas fa-car"></i> TOYOTA</span>
        <span class="brand-item"><i class="fas fa-truck-pickup"></i> NISSAN</span>
        <span class="brand-item"><i class="fas fa-car-side"></i> MITSUBISHI</span>
    </div>
</div>

<div class="container" id="catalogo">

    <?php if (!$es_busqueda): ?>
        <div class="section-header">
            <h2 class="section-title">Categorías Populares</h2>
        </div>

        <div class="cat-grid">
            <?php
            $cats_destacadas = ['Motor', 'Frenos', 'Suspensión', 'Electrico', 'Eléctrico'];

            foreach ($categorias as $cat) {
                $nombre_cat = $cat['nombre_categoria'];
                $mostrar = false;

                foreach ($cats_destacadas as $dest) {
                    if (stripos($nombre_cat, $dest) !== false) {
                        $mostrar = true;
                        break;
                    }
                }

                if (!$mostrar) continue;

                $icono = 'fas fa-tag';
                if (stripos($nombre_cat, 'Motor') !== false) $icono = 'fas fa-cogs';
                if (stripos($nombre_cat, 'Frenos') !== false) $icono = 'fas fa-compact-disc';
                if (stripos($nombre_cat, 'Suspensión') !== false) $icono = 'fas fa-car-crash';
                if (stripos($nombre_cat, 'Electrico') !== false || stripos($nombre_cat, 'Eléctrico') !== false) $icono = 'fas fa-bolt';
            ?>
                <div class="cat-card" onclick="window.location.href='index.php?cat=<?php echo $cat['id_categoria']; ?>#catalogo'">
                    <i class="<?php echo $icono; ?>"></i>
                    <div class="cat-name"><?php echo strtoupper(htmlspecialchars($nombre_cat)); ?></div>
                </div>
            <?php } ?>
        </div>

        <?php if ($top_ventas->rowCount() > 0): ?>
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-fire text-danger me-2"></i> Más Vendidos</h2>
            </div>

            <div class="grid mb-5">
                <?php while ($top = $top_ventas->fetch(PDO::FETCH_ASSOC)):
                    $img = !empty($top['imagen_url']) ? "content/uploads/" . $top['imagen_url'] : "https://via.placeholder.com/300x200/222/555?text=ApexParts";
                ?>
                <div class="card">
                    <img src="<?php echo $img; ?>" alt="Top Venta">
                    <div class="card-body">
                        <div class="cat-tag">FAVORITO</div>
                        <h3 class="title"><?php echo htmlspecialchars($top['nombre_repuesto']); ?></h3>
                        <div class="price">L. <?php echo number_format($top['precio_venta'], 2); ?></div>
                        <a href="ver_producto.php?id=<?php echo $top['id_repuesto']; ?>" class="btn-details">VER DETALLES</a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="section-header">
        <h2 class="section-title">
            <?php echo $es_busqueda ? 'Resultados de Búsqueda' : 'Nuevos Ingresos'; ?>
        </h2>

        <?php if ($es_busqueda): ?>
            <a href="index.php#catalogo" style="color: #dc3545;"><i class="fas fa-times"></i> Borrar Filtros</a>
        <?php endif; ?>
    </div>

    <div class="grid">
        <?php if ($resultados && $resultados->rowCount() > 0): ?>
            <?php while ($p = $resultados->fetch(PDO::FETCH_ASSOC)):
                $img = !empty($p['imagen_url']) ? "content/uploads/" . $p['imagen_url'] : "https://via.placeholder.com/300x200/222/555?text=ApexParts";
            ?>
            <div class="card">
                <img src="<?php echo $img; ?>" alt="<?php echo htmlspecialchars($p['nombre_repuesto']); ?>">
                <div class="card-body">
                    <div class="cat-tag">SKU: <?php echo htmlspecialchars($p['sku']); ?></div>
                    <h3 class="title"><?php echo htmlspecialchars($p['nombre_repuesto']); ?></h3>
                    <div class="price">L. <?php echo number_format($p['precio_venta'], 2); ?></div>
                    <a href="ver_producto.php?id=<?php echo $p['id_repuesto']; ?>" class="btn-details">VER DETALLES</a>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 50px; border: 1px dashed #333;">
                <i class="fas fa-search fa-3x mb-3" style="color:#333;"></i>
                <h3>No encontramos resultados.</h3>
                <p class="text-muted">Intenta con otra palabra clave.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<section class="tips-section" id="tips">
    <div class="tips-container">
        <div class="section-header" style="margin-bottom:25px;">
            <h2 class="section-title">Tips Mecánicos</h2>
        </div>

        <div class="tips-grid">
            <?php if ($tips_sql->rowCount() > 0): ?>
                <?php while ($tip = $tips_sql->fetch(PDO::FETCH_ASSOC)):
                    $img_tip = !empty($tip['imagen_url']) ? "content/uploads/" . $tip['imagen_url'] : "content/img/tip-default.jpg";
                ?>
                <div class="tip-card">
                    <img src="<?php echo $img_tip; ?>" class="tip-img" alt="<?php echo htmlspecialchars($tip['titulo']); ?>">
                    <div class="tip-body">
                        <h3><?php echo htmlspecialchars($tip['titulo']); ?></h3>
                        <p><?php echo htmlspecialchars($tip['resumen']); ?></p>
                        <a href="ver_tip.php?id=<?php echo $tip['id_tip']; ?>" class="read-more">
                            Leer Artículo <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="tip-card" style="grid-column: 1/-1; text-align: center; padding: 40px;">
                    <i class="fas fa-tools fa-3x mb-3 text-secondary"></i>
                    <h3 class="text-white">Próximamente más consejos</h3>
                    <p class="text-muted">Estamos preparando nuevo contenido para ti.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<a href="https://wa.me/50499999999?text=Hola,%20me%20interesa%20un%20repuesto" class="whatsapp-float" target="_blank">
    <i class="fab fa-whatsapp"></i>
</a>

<footer>
    <div class="footer-content">
        <div class="footer-col">
            <h3>Apex Parts</h3>
            <p>Tu aliado confiable en repuestos de alto rendimiento y mantenimiento preventivo.</p>
            <div class="social-icons">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
            </div>
        </div>

        <div class="footer-col">
            <h3>Enlaces</h3>
            <p><a href="#catalogo">Catálogo</a></p>
            <p><a href="#tips">Tips Mecánicos</a></p>
            <p><a href="login.php">Acceso Administrativo</a></p>
        </div>

        <div class="footer-col">
            <h3>Contacto</h3>
            <p><i class="fas fa-map-marker-alt me-2"></i> Santa Bárbara, Honduras</p>
            <p><i class="fas fa-phone me-2"></i> +504 2233-4455</p>
        </div>
    </div>

    <div class="copyright">
        &copy; <?php echo date('Y'); ?> Apex Parts. Todos los derechos reservados.
    </div>
</footer>

</body>
</html>
