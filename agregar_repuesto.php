<?php
require_once 'includes/header.php';

$mensaje = "";

// Cargar categorías
$cats = $conexion->query("SELECT * FROM categorias ORDER BY nombre_categoria ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sku = strtoupper(trim($_POST['sku'] ?? ''));
    $nombre = trim($_POST['nombre'] ?? '');
    $marca = trim($_POST['marca'] ?? '');
    $categoria = $_POST['categoria'] ?? '';
    $precio_c = isset($_POST['precio_compra']) ? (float)$_POST['precio_compra'] : 0;
    $precio_v = isset($_POST['precio_venta']) ? (float)$_POST['precio_venta'] : 0;
    $stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
    $minimo = isset($_POST['minimo']) ? (int)$_POST['minimo'] : 0;
    $descripcion = trim($_POST['descripcion'] ?? '');

    if (
        empty($sku) || empty($nombre) || empty($categoria) ||
        $precio_c < 0 || $precio_v < 0 || $stock < 0 || $minimo < 0
    ) {
        echo "<script>
            Swal.fire({
                title: 'Datos inválidos',
                text: 'Verifica los campos obligatorios del repuesto.',
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            });
        </script>";
    } else {
        try {
            // Validar SKU duplicado
            $check = $conexion->prepare("SELECT id_repuesto FROM repuestos WHERE sku = ? LIMIT 1");
            $check->execute([$sku]);

            if ($check->fetch()) {
                echo "<script>
                    Swal.fire({
                        title: 'SKU duplicado',
                        text: 'Ya existe un repuesto con ese código SKU.',
                        icon: 'warning',
                        background: '#1a1a1a',
                        color: '#fff',
                        confirmButtonColor: '#dc3545'
                    });
                </script>";
            } else {
                $imagen_nombre = "";

                if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
                    $directorio = "content/uploads/";
                    if (!is_dir($directorio)) {
                        mkdir($directorio, 0777, true);
                    }

                    $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                    $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

                    if (!in_array($ext, $permitidas)) {
                        throw new Exception("Formato de imagen no permitido.");
                    }

                    $imagen_nombre = $sku . "_" . time() . "." . $ext;

                    if (!move_uploaded_file($_FILES['foto']['tmp_name'], $directorio . $imagen_nombre)) {
                        throw new Exception("No se pudo subir la imagen.");
                    }
                }

                $sql = "INSERT INTO repuestos
                        (sku, nombre_repuesto, marca_fabricante, id_categoria, precio_compra, precio_venta, stock_actual, stock_minimo, imagen_url, descripcion)
                        VALUES
                        (:sku, :nom, :mar, :cat, :pc, :pv, :st, :min, :img, :desc)";

                $stmt = $conexion->prepare($sql);
                $stmt->execute([
                    ':sku'  => $sku,
                    ':nom'  => $nombre,
                    ':mar'  => $marca,
                    ':cat'  => $categoria,
                    ':pc'   => $precio_c,
                    ':pv'   => $precio_v,
                    ':st'   => $stock,
                    ':min'  => $minimo,
                    ':img'  => $imagen_nombre,
                    ':desc' => $descripcion
                ]);

                echo "<script>
                    Swal.fire({
                        title: 'Guardado',
                        text: 'Repuesto guardado en el inventario.',
                        icon: 'success',
                        background: '#1a1a1a',
                        color: '#fff',
                        confirmButtonColor: '#dc3545'
                    }).then(() => window.location.href='inventario.php');
                </script>";
            }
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
    <h2><i class="fas fa-plus-circle"></i> Nuevo Repuesto</h2>
    <a href="inventario.php" class="btn" style="background:#444;">Cancelar</a>
</div>

<div class="card" style="max-width: 800px; margin: 0 auto;">
    <form method="POST" enctype="multipart/form-data" autocomplete="off">
        
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            
            <div>
                <div class="input-group">
                    <label>Código SKU (Barra)</label>
                    <input type="text" name="sku" required placeholder="EJ: FREN-001" style="text-transform:uppercase;">
                </div>

                <div class="input-group">
                    <label>Nombre del Repuesto</label>
                    <input type="text" name="nombre" required placeholder="Ej: Pastillas de Freno Cerámicas">
                </div>

                <div class="input-group">
                    <label>Marca / Fabricante</label>
                    <input type="text" name="marca" placeholder="Ej: Brembo">
                </div>

                <div class="input-group">
                    <label>Categoría</label>
                    <select name="categoria" required style="width:100%; padding:10px; background:#333; color:white; border:1px solid #555;">
                        <option value="">-- Seleccione categoría --</option>
                        <?php foreach ($cats as $c): ?>
                            <option value="<?php echo $c['id_categoria']; ?>">
                                <?php echo $c['nombre_categoria']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <div class="input-group">
                    <label>Precio Compra (Costo)</label>
                    <input type="number" step="0.01" min="0" name="precio_compra" required placeholder="0.00">
                </div>

                <div class="input-group">
                    <label>Precio Venta (Público)</label>
                    <input type="number" step="0.01" min="0" name="precio_venta" required placeholder="0.00" style="border-color: var(--primary-red);">
                </div>

                <div style="display:flex; gap:10px;">
                    <div class="input-group" style="flex:1;">
                        <label>Stock Inicial</label>
                        <input type="number" name="stock" min="0" required value="0">
                    </div>

                    <div class="input-group" style="flex:1;">
                        <label>Stock Mínimo</label>
                        <input type="number" name="minimo" min="0" required value="5">
                    </div>
                </div>

                <div class="input-group">
                    <label>Imagen del Producto</label>
                    <input type="file" name="foto" accept="image/*" style="background:none; border:none; color:white;">
                </div>
            </div>

            <div class="input-group" style="grid-column: 1 / -1;">
                <label>Descripción Detallada / Aplicación</label>
                <textarea name="descripcion" rows="4" placeholder="Ej: Compatible con Honda Civic 2006-2011. Incluye hardware de instalación..." style="width:100%; background:#333; color:white; border:1px solid #555; padding:10px; resize: vertical;"></textarea>
            </div>

        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; margin-top:20px; font-size:1.1rem;">
            GUARDAR REPUESTO
        </button>

    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
