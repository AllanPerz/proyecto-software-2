<?php
require_once 'includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>
        alert('Acceso denegado');
        window.location.href='dashboard.php';
    </script>";
    exit;
}

$page_title = "Registrar Salida / Merma";
require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_repuesto = isset($_POST['id_repuesto']) ? (int)$_POST['id_repuesto'] : 0;
    $cantidad = isset($_POST['cantidad']) ? (int)$_POST['cantidad'] : 0;
    $motivo = trim($_POST['motivo'] ?? '');
    $id_usuario = $_SESSION['id_usuario'] ?? 0;

    if ($id_repuesto <= 0 || $cantidad <= 0 || empty($motivo) || $id_usuario <= 0) {
        echo "<script>
            Swal.fire({
                title: 'Campos incompletos',
                text: 'Completa todos los datos para registrar la salida.',
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            });
        </script>";
    } else {
        try {
            $conexion->beginTransaction();

            $stmt = $conexion->prepare("SELECT stock_actual, nombre_repuesto FROM repuestos WHERE id_repuesto = ?");
            $stmt->execute([$id_repuesto]);
            $producto = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$producto) {
                throw new Exception("El producto seleccionado no existe.");
            }

            $stock_anterior = (int)$producto['stock_actual'];

            if ($stock_anterior < $cantidad) {
                throw new Exception("Stock insuficiente. Solo tienes {$stock_anterior} unidades.");
            }

            $stock_nuevo = $stock_anterior - $cantidad;

            $update = $conexion->prepare("UPDATE repuestos SET stock_actual = ? WHERE id_repuesto = ?");
            $update->execute([$stock_nuevo, $id_repuesto]);

            $kardex = $conexion->prepare("INSERT INTO movimientos
                (id_repuesto, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, id_usuario, detalle)
                VALUES (?, 'SALIDA', ?, ?, ?, ?, ?)");
            $kardex->execute([$id_repuesto, $cantidad, $stock_anterior, $stock_nuevo, $id_usuario, $motivo]);

            $conexion->commit();

            echo "<script>
                Swal.fire({
                    title: '¡Salida Registrada!',
                    text: 'El inventario ha sido actualizado.',
                    icon: 'success',
                    background: '#1a1a1a',
                    color: '#fff',
                    confirmButtonColor: '#dc3545'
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

// Obtener los productos para pasarlos a JavaScript
$q = $conexion->query("SELECT id_repuesto, nombre_repuesto, stock_actual, sku FROM repuestos ORDER BY nombre_repuesto ASC");
$productos_array = $q->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}
.page-title {
    color: #fff;
    font-size: 1.5rem;
    font-weight: bold;
}
.btn-cancelar-top {
    background-color: #343a40;
    color: #adb5bd;
    border: 1px solid #495057;
    padding: 8px 15px;
    border-radius: 4px;
    text-decoration: none;
    font-size: 0.9rem;
}
.btn-cancelar-top:hover {
    background-color: #23272b;
    color: #fff;
}
.card-entrada {
    background-color: #1a1a1a;
    border: 1px solid #333;
    border-left: 4px solid #dc3545;
    border-radius: 5px;
    padding: 30px;
    max-width: 600px;
    margin: 0 auto;
    box-shadow: 0 4px 15px rgba(0,0,0,0.5);
}
.form-label {
    color: #888;
    font-size: 0.85rem;
    margin-bottom: 8px;
    display: block;
}
.form-control-dark {
    background-color: #252525;
    border: 1px solid #3a3a3a;
    color: #e0e0e0;
    border-radius: 4px;
    padding: 10px 15px;
    width: 100%;
    margin-bottom: 20px;
    font-size: 0.95rem;
}
.form-control-dark:focus {
    background-color: #2b2b2b;
    border-color: #dc3545;
    outline: none;
    color: #fff;
}
.btn-registrar {
    background-color: #dc3545;
    color: white;
    border: none;
    width: 100%;
    padding: 12px;
    font-weight: bold;
    text-transform: uppercase;
    border-radius: 4px;
    cursor: pointer;
    font-size: 1rem;
    transition: background 0.2s;
}
.btn-registrar:hover {
    background-color: #c82333;
}

/* Estilos añadidos para la lista de búsqueda (basados en nueva_entrada.php) */
.lista-busqueda {
    background:#1f1f1f;
    border:1px solid #333;
    max-height:200px;
    overflow-y:auto;
    display:none;
    position:absolute;
    width:100%;
    z-index:10;
    top: 75px; /* Ajustado para que caiga justo debajo del input */
    border-radius: 4px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.3);
}
.lista-busqueda div {
    padding:10px 15px;
    cursor:pointer;
    color: #fff;
    border-bottom: 1px solid #2a2a2a;
}
.lista-busqueda div:last-child {
    border-bottom: none;
}
.lista-busqueda div:hover {
    background:#333;
}
.input-group-relative {
    position: relative;
}
</style>

<div class="container-fluid mt-4">

    <div class="page-header">
        <div class="page-title">
            <i class="fas fa-truck-loading me-2 fa-flip-horizontal"></i> Registrar Salida / Merma
        </div>
        <a href="movimientos.php" class="btn-cancelar-top">Cancelar</a>
    </div>

    <div class="card-entrada">
        <form action="" method="POST" autocomplete="off" id="formSalida">

            <div class="mb-1 input-group-relative">
                <label class="form-label">Seleccionar Producto a Descontar</label>
                <input type="hidden" name="id_repuesto" id="id_repuesto">
                
                <input type="text" id="buscarProducto" placeholder="Buscar por nombre o SKU..." class="form-control-dark" required>
                
                <div id="listaProductos" class="lista-busqueda"></div>
            </div>

            <div class="row">
                <div class="col-12">
                    <label class="form-label">Cantidad a Restar</label>
                    <input type="number" name="cantidad" id="cantidad" class="form-control-dark" min="1" required placeholder="Ej: 1">
                </div>
            </div>

            <div class="mb-1">
                <label class="form-label">Motivo / Detalle (Obligatorio)</label>
                <textarea name="motivo" class="form-control-dark" rows="2" required placeholder="Ej: Pieza rota, vencida, uso interno..."></textarea>
            </div>

            <button type="submit" class="btn-registrar">
                <i class="fas fa-save me-2"></i> REGISTRAR SALIDA
            </button>

        </form>
    </div>

</div>

<script>
// Obtenemos los productos desde PHP
const productos = <?php echo json_encode($productos_array); ?>;

function filtrar(input, lista, datos, callback) {
    const valor = input.value.toLowerCase();
    lista.innerHTML = '';
    
    if (!valor) {
        lista.style.display = 'none';
        return;
    }

    let resultados = 0;

    datos.forEach(d => {
        const texto = (d.nombre_repuesto || '').toLowerCase();
        const sku = (d.sku || '').toLowerCase();

        if (texto.includes(valor) || sku.includes(valor)) {
            resultados++;
            const item = document.createElement('div');
            // Formato amigable que muestra el stock disponible
            item.innerHTML = `<strong>${d.nombre_repuesto}</strong> <br> <small style="color:#aaa;">SKU: ${d.sku} | Stock: ${d.stock_actual}</small>`;
            item.onclick = () => callback(d);
            lista.appendChild(item);
        }
    });

    lista.style.display = resultados > 0 ? 'block' : 'none';
}

document.getElementById('buscarProducto').addEventListener('keyup', function(){
    filtrar(this, document.getElementById('listaProductos'), productos, (d)=>{
        // Al hacer clic en un resultado, llenamos los campos
        document.getElementById('buscarProducto').value = d.nombre_repuesto;
        document.getElementById('id_repuesto').value = d.id_repuesto;
        document.getElementById('listaProductos').style.display = 'none';
        
        // Opcional: enfocar automáticamente el campo de cantidad
        document.getElementById('cantidad').focus();
    });
});

// Ocultar la lista si el usuario hace clic fuera de ella
document.addEventListener('click', function(e) {
    if (e.target.id !== 'buscarProducto') {
        document.getElementById('listaProductos').style.display = 'none';
    }
});

// Validación extra: asegurarse de que se seleccionó un producto de la lista antes de enviar
document.getElementById('formSalida').addEventListener('submit', function(e) {
    if (!document.getElementById('id_repuesto').value) {
        e.preventDefault();
        Swal.fire({
            title: 'Falta producto',
            text: 'Por favor, selecciona un producto de la lista desplegable.',
            icon: 'warning',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>