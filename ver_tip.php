<?php
require_once 'includes/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = (int)$_GET['id'];

$stmt = $conexion->prepare("SELECT * FROM tips WHERE id_tip = ?");
$stmt->execute([$id]);
$tip = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tip) {
    die("Artículo no encontrado.");
}

$img = !empty($tip['imagen_url']) ? "content/uploads/" . $tip['imagen_url'] : "content/img/banner-principal.jpg";

$sql_rec = "SELECT * FROM tips WHERE id_tip != ? ORDER BY RAND() LIMIT 3";
$stmt_rec = $conexion->prepare($sql_rec);
$stmt_rec->execute([$id]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($tip['titulo']); ?> - ApexParts</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: #0f1012; color: #e0e0e0; overflow-x: hidden; }
        a { text-decoration: none; color: inherit; transition: 0.3s; }
        .navbar { padding: 15px 50px; background: #141414; border-bottom: 3px solid #dc3545; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 1.5rem; font-weight: bold; color: white; text-transform: uppercase; }
        .logo span { color: #dc3545; }
        .btn-back { color: #aaa; font-size: 0.9rem; }
        .btn-back:hover { color: white; }

        .article-container { max-width: 900px; margin: 0 auto; background: #1a1a1a; border-left: 1px solid #222; border-right: 1px solid #222; }
        .article-header {
            height: 400px;
            background: url('<?php echo $img; ?>') center/cover no-repeat;
            position: relative;
        }
        .overlay { position: absolute; bottom: 0; left: 0; width: 100%; background: linear-gradient(to top, #1a1a1a, transparent); height: 150px; }

        .content { padding: 40px 60px; }
        h1 { font-size: 2.5rem; color: #fff; margin-bottom: 10px; line-height: 1.2; text-transform: uppercase; }
        .date { color: #dc3545; font-size: 0.85rem; font-weight: bold; margin-bottom: 30px; display: block; text-transform: uppercase; letter-spacing: 1px; }
        .body-text { font-size: 1.15rem; line-height: 1.8; color: #ccc; white-space: pre-wrap; font-weight: 300; }

        .related-section { background: #111; padding: 60px 20px; border-top: 1px solid #333; margin-top: 0; }
        .related-container { max-width: 1200px; margin: 0 auto; }
        .section-title { font-size: 1.5rem; color: white; border-left: 4px solid #dc3545; padding-left: 15px; margin-bottom: 30px; text-transform: uppercase; font-weight: bold; }

        .tips-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px; }
        .tip-card { background: #1a1a1a; border-radius: 8px; overflow: hidden; border: 1px solid #333; transition: 0.3s; display: flex; flex-direction: column; }
        .tip-card:hover { transform: translateY(-5px); border-color: #dc3545; }
        .tip-img { width: 100%; height: 180px; object-fit: cover; filter: brightness(0.8); transition: 0.3s; }
        .tip-card:hover .tip-img { filter: brightness(1); }
        .tip-body { padding: 20px; flex: 1; display: flex; flex-direction: column; }
        .tip-body h3 { font-size: 1.1rem; color: #fff; margin: 0 0 10px 0; font-weight: bold; text-transform: uppercase; }
        .tip-body p {
            color: #999; font-size: 0.9rem; margin-bottom: 15px; flex: 1;
            display: -webkit-box; -webkit-line-clamp: 3; line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
        }
        .read-more { color: #dc3545; font-weight: bold; font-size: 0.85rem; text-transform: uppercase; align-self: flex-start; }
        .read-more:hover { color: #ff5c5c; text-decoration: underline; }

        @media (max-width: 768px) {
            .navbar { padding: 15px 20px; }
            .article-header { height: 250px; }
            .content { padding: 30px 20px; }
            h1 { font-size: 1.8rem; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="logo">APEX<span>PARTS</span></a>
    <a href="index.php#tips" class="btn-back"><i class="fas fa-arrow-left me-2"></i> Volver al Inicio</a>
</nav>

<div class="article-container">
    <div class="article-header">
        <div class="overlay"></div>
    </div>

    <div class="content">
        <span class="date"><i class="far fa-clock me-2"></i> Publicado el <?php echo date("d/m/Y", strtotime($tip['fecha_publicacion'])); ?></span>
        <h1><?php echo htmlspecialchars($tip['titulo']); ?></h1>

        <div class="body-text">
            <?php echo htmlspecialchars($tip['contenido']); ?>
        </div>

        <div style="margin-top: 50px; text-align: center;">
            <p class="text-muted mb-3">¿Te sirvió este consejo? Encuentra los repuestos aquí:</p>
            <a href="index.php#catalogo" style="display: inline-block; background: #dc3545; color: white; padding: 12px 30px; border-radius: 30px; font-weight: bold; text-transform: uppercase;">
                <i class="fas fa-shopping-cart me-2"></i> Ir al Catálogo
            </a>
        </div>
    </div>
</div>

<div class="related-section">
    <div class="related-container">
        <h2 class="section-title">También te puede interesar</h2>

        <div class="tips-grid">
            <?php if ($stmt_rec->rowCount() > 0): ?>
                <?php while ($rec = $stmt_rec->fetch(PDO::FETCH_ASSOC)):
                    $img_rec = !empty($rec['imagen_url']) ? "content/uploads/" . $rec['imagen_url'] : "content/img/banner-principal.jpg";
                ?>
                <div class="tip-card">
                    <img src="<?php echo $img_rec; ?>" class="tip-img" alt="<?php echo htmlspecialchars($rec['titulo']); ?>">
                    <div class="tip-body">
                        <h3><?php echo htmlspecialchars($rec['titulo']); ?></h3>
                        <p><?php echo htmlspecialchars($rec['resumen']); ?></p>
                        <a href="ver_tip.php?id=<?php echo $rec['id_tip']; ?>" class="read-more">
                            Leer Artículo <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color: #666;">No hay más artículos relacionados por ahora.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
