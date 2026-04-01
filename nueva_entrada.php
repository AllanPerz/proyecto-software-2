<?php
require_once 'includes/header.php';

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>
        Swal.fire({
            title: 'Acceso denegado',
            text: 'Solo un administrador puede registrar entradas.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='movimientos.php');
    </script>";
    exit;
}

$prods = $conexion->query("SELECT * FROM repuestos ORDER BY nombre_repuesto ASC")->fetchAll(PDO::FETCH_ASSOC);
$proveedores = $conexion->query("SELECT * FROM proveedores ORDER BY nombre_empresa ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_repuesto = isset($_POST['id_repuesto']) ? (int)$_POST['id_repuesto'] : 0;
    $id_proveedor = isset($_POST['id_proveedor']) ? (int)$_POST['id_proveedor'] : 0;
    $cantidad = isset($_POST['cantidad']) ? (int)$_POST['cantidad'] : 0;
    $nuevo_costo = isset($_POST['precio_compra']) && $_POST['precio_compra'] !== '' ? (float)$_POST['precio_compra'] : null;
    $detalle_usuario = trim($_POST['detalle'] ?? '');
    $usuario = $_SESSION['id_usuario'] ?? 0;

    if ($cantidad <= 0 || $id_repuesto <= 0 || $id_proveedor <= 0 || $usuario <= 0) {
        echo "<script>
            Swal.fire({
                title: 'Datos inválidos',
                text: 'Debes seleccionar producto, proveedor y una cantidad válida.',
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#28a745'
            });
        </script>";
    } else {
        try {
            $conexion->beginTransaction();

            $stmt_actual = $conexion->prepare("SELECT stock_actual FROM repuestos WHERE id_repuesto = ?");
            $stmt_actual->execute([$id_repuesto]);
            $stock_viejo = $stmt_actual->fetchColumn();

            if ($stock_viejo === false) {
                throw new Exception("El producto seleccionado no existe.");
            }

            $stock_viejo = (int)$stock_viejo;
            $stock_nuevo = $stock_viejo + $cantidad;

            if ($nuevo_costo !== null && $nuevo_costo >= 0) {
                $upd = $conexion->prepare("UPDATE repuestos SET stock_actual = ?, precio_compra = ? WHERE id_repuesto = ?");
                $upd->execute([$stock_nuevo, $nuevo_costo, $id_repuesto]);
            } else {
                $upd = $conexion->prepare("UPDATE repuestos SET stock_actual = ? WHERE id_repuesto = ?");
                $upd->execute([$stock_nuevo, $id_repuesto]);
            }

            $stmt_prov = $conexion->prepare("SELECT nombre_empresa FROM proveedores WHERE id_proveedor = ?");
            $stmt_prov->execute([$id_proveedor]);
            $nom_prov = $stmt_prov->fetchColumn();

            $detalle_final = "Prov: " . $nom_prov;
            if (!empty($detalle_usuario)) {
                $detalle_final .= ". Nota: " . $detalle_usuario;
            }

            $log = $conexion->prepare("INSERT INTO movimientos
                (id_repuesto, id_usuario, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, detalle)
                VALUES (?, ?, 'ENTRADA', ?, ?, ?, ?)");
            $log->execute([$id_repuesto, $usuario, $cantidad, $stock_viejo, $stock_nuevo, $detalle_final]);

            $conexion->commit();

            echo "<script>
                Swal.fire({
                    title: '¡Entrada Registrada!',
                    text: 'El stock se ha actualizado correctamente.',
                    icon: 'success',
                    background: '#1a1a1a',
                    color: '#fff',
                    confirmButtonColor: '#28a745'
                }).then(() => {
                    window.location.href = 'movimientos.php';
                });
            </script>";
        } catch (Exception $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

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
    <h2>Registrar Entrada de Mercadería</h2>
    <a href="movimientos.php" class="btn" style="background:#444;">Cancelar</a>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
<form method="POST" autocomplete="off">

<input type="hidden" name="id_repuesto" id="id_repuesto">
<input type="hidden" name="id_proveedor" id="id_proveedor">

<div class="input-group">
<label>Proveedor</label>
<input type="text" id="buscarProveedor" placeholder="Buscar proveedor..." class="form-control-dark">
<div id="listaProveedores" class="lista-busqueda"></div>
</div>

<div class="input-group">
<label>Producto</label>
<input type="text" id="buscarProducto" placeholder="Buscar por nombre o SKU..." class="form-control-dark">
<div id="listaProductos" class="lista-busqueda"></div>
</div>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
<div class="input-group">
<label>Cantidad</label>
<input type="number" name="cantidad" required min="1">
</div>

<div class="input-group">
<label>Nuevo costo</label>
<input type="number" step="0.01" name="precio_compra">
</div>
</div>

<div class="input-group">
<label>Detalle</label>
<input type="text" name="detalle">
</div>

<button type="submit" class="btn btn-success" style="width:100%; margin-top:20px;">
REGISTRAR
</button>

</form>
</div>

<style>
.lista-busqueda {
    background:#1f1f1f;
    border:1px solid #333;
    max-height:200px;
    overflow-y:auto;
    display:none;
    position:absolute;
    width:100%;
    z-index:10;
}
.lista-busqueda div {
    padding:10px;
    cursor:pointer;
}
.lista-busqueda div:hover {
    background:#333;
}
</style>

<script>
const productos = <?php echo json_encode($prods); ?>;
const proveedores = <?php echo json_encode($proveedores); ?>;

function filtrar(input, lista, datos, callback) {
    const valor = input.value.toLowerCase();
    lista.innerHTML = '';
    if (!valor) return lista.style.display = 'none';

    datos.forEach(d => {
        const texto = (d.nombre_repuesto || d.nombre_empresa || '').toLowerCase();
        const sku = (d.sku || '').toLowerCase();

        if (texto.includes(valor) || sku.includes(valor)) {
            const item = document.createElement('div');
            item.textContent = d.nombre_repuesto ? d.sku + ' - ' + d.nombre_repuesto : d.nombre_empresa;
            item.onclick = () => callback(d);
            lista.appendChild(item);
        }
    });

    lista.style.display = 'block';
}

document.getElementById('buscarProducto').addEventListener('keyup', function(){
    filtrar(this, document.getElementById('listaProductos'), productos, (d)=>{
        document.getElementById('buscarProducto').value = d.nombre_repuesto;
        document.getElementById('id_repuesto').value = d.id_repuesto;
        document.getElementById('listaProductos').style.display = 'none';
    });
});

document.getElementById('buscarProveedor').addEventListener('keyup', function(){
    filtrar(this, document.getElementById('listaProveedores'), proveedores, (d)=>{
        document.getElementById('buscarProveedor').value = d.nombre_empresa;
        document.getElementById('id_proveedor').value = d.id_proveedor;
        document.getElementById('listaProveedores').style.display = 'none';
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>