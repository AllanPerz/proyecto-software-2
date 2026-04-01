<?php
require_once 'includes/header.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<script>
        Swal.fire({
            title: 'Error',
            text: 'Producto no válido.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='inventario.php');
    </script>";
    exit;
}

$id = (int) $_GET['id'];

// Obtener datos actuales
$stmt = $conexion->prepare("SELECT * FROM repuestos WHERE id_repuesto = ?");
$stmt->execute([$id]);
$producto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$producto) {
    echo "<script>
        Swal.fire({
            title: 'No encontrado',
            text: 'El producto solicitado no existe.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='inventario.php');
    </script>";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST['nombre'] ?? '');
    $codigo_barras = trim($_POST['codigo_barras'] ?? '');
    $precio_v = isset($_POST['precio_venta']) ? (float) $_POST['precio_venta'] : 0;
    $descripcion = trim($_POST['descripcion'] ?? '');
    $stock_agregar = isset($_POST['stock_agregar']) ? (int) $_POST['stock_agregar'] : 0;
    $stock_final = $producto['stock_actual'] + $stock_agregar;

    if (empty($nombre) || $precio_v < 0 || $stock_agregar < 0) {
        echo "<script>
            Swal.fire({
                title: 'Datos inválidos',
                text: 'Revisa el nombre, precio y stock a sumar.',
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            });
        </script>";
    } else {
        try {
            $imagen_final = $producto['imagen_url'];

            if (isset($_FILES['nueva_foto']) && $_FILES['nueva_foto']['error'] == 0) {
                $directorio = "content/uploads/";
                if (!is_dir($directorio)) {
                    mkdir($directorio, 0777, true);
                }

                $ext = strtolower(pathinfo($_FILES['nueva_foto']['name'], PATHINFO_EXTENSION));
                $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

                if (!in_array($ext, $permitidas)) {
                    throw new Exception("Formato de imagen no permitido.");
                }

                $nuevo_nombre_img = $producto['sku'] . "_" . time() . "_edit." . $ext;

                if (move_uploaded_file($_FILES['nueva_foto']['tmp_name'], $directorio . $nuevo_nombre_img)) {
                    if (!empty($producto['imagen_url']) && file_exists($directorio . $producto['imagen_url'])) {
                        unlink($directorio . $producto['imagen_url']);
                    }
                    $imagen_final = $nuevo_nombre_img;
                } else {
                    throw new Exception("No se pudo subir la nueva imagen.");
                }
            }

            $sql = "UPDATE repuestos
                    SET nombre_repuesto = ?, codigo_barras = ?, precio_venta = ?, stock_actual = ?, imagen_url = ?, descripcion = ?
                    WHERE id_repuesto = ?";
            $upd = $conexion->prepare($sql);
            $upd->execute([$nombre, $codigo_barras, $precio_v, $stock_final, $imagen_final, $descripcion, $id]);

            echo "<script>
                Swal.fire({
                    title: 'Actualizado',
                    text: 'Producto actualizado correctamente.',
                    icon: 'success',
                    background: '#1a1a1a',
                    color: '#fff',
                    confirmButtonColor: '#dc3545'
                }).then(() => window.location.href='inventario.php');
            </script>";
        } catch (Exception $e) {
            echo "<script>
                Swal.fire({
                    title: 'Error',
                    text: '" . addslashes($e->getMessage()) . "',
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

<div class="action-bar">
    <h2><i class="fas fa-pencil-alt"></i> Editar Repuesto</h2>
    <a href="inventario.php" class="btn" style="background:#444;">Volver</a>
</div>

<div class="card" style="max-width: 700px; margin: 0 auto;">
    <form method="POST" enctype="multipart/form-data" autocomplete="off">

        <div class="input-group">
            <label>Nombre del Producto</label>
            <input type="text" name="nombre" value="<?php echo htmlspecialchars($producto['nombre_repuesto']); ?>" required>
        </div>

        <div class="input-group">
            <label><i class="fas fa-barcode"></i> Código de Barras</label>
            <input type="text" name="codigo_barras" value="<?php echo htmlspecialchars($producto['codigo_barras'] ?? ''); ?>" placeholder="Escanear aquí..." style="background:#222; border-color:#00bcd4; color:#00bcd4; font-weight:bold;">
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:20px;">
            <div class="input-group">
                <label>Precio Venta (L.)</label>
                <input type="number" step="0.01" min="0" name="precio_venta" value="<?php echo htmlspecialchars($producto['precio_venta']); ?>" required>
            </div>

            <div class="input-group" style="background:#2a2a2a; padding:10px; border-radius:5px; border:1px solid #444;">
                <label style="color:#4caf50;">➕ Sumar al Stock</label>
                <input type="number" name="stock_agregar" value="0" min="0">
                <small style="color:#888;">Actual: <?php echo htmlspecialchars($producto['stock_actual']); ?></small>
            </div>
        </div>

        <div class="input-group">
            <label>Descripción / Detalles Técnicos</label>
            <textarea name="descripcion" rows="5" style="width:100%; background:#333; color:white; border:1px solid #555; padding:10px; resize: vertical;"><?php echo htmlspecialchars($producto['descripcion']); ?></textarea>
        </div>

        <div class="input-group" style="border-top:1px solid #333; padding-top:20px;">
            <label>Imagen del Producto</label>
            <div style="display:flex; align-items:center; gap:20px;">
                <?php $img_src = !empty($producto['imagen_url']) ? "content/uploads/" . $producto['imagen_url'] : "content/img/no-photo.png"; ?>
                <img src="<?php echo $img_src; ?>" style="width:80px; height:80px; object-fit:cover; border-radius:5px; border:2px solid #444;">

                <div style="flex:1;">
                    <p style="margin:0; font-size:0.9rem; color:#888;">Cambiar imagen (Opcional):</p>
                    <input type="file" name="nueva_foto" accept="image/*" style="background:none; border:none; color:white; padding-left:0;">
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; margin-top:20px;">
            GUARDAR CAMBIOS
        </button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
