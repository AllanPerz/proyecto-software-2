<?php
require_once 'includes/header.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<script>
        Swal.fire({
            title: 'Error',
            text: 'Cliente no válido.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='clientes.php');
    </script>";
    exit;
}

$id = (int) $_GET['id'];

// Obtener datos
$stmt = $conexion->prepare("SELECT * FROM clientes WHERE id_cliente = ?");
$stmt->execute([$id]);
$c = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$c) {
    echo "<script>
        Swal.fire({
            title: 'No encontrado',
            text: 'El cliente solicitado no existe.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='clientes.php');
    </script>";
    exit;
}

// Proteger CONSUMIDOR FINAL
if (strtoupper(trim($c['nombre_cliente'])) === 'CONSUMIDOR FINAL') {
    echo "<script>
        Swal.fire({
            title: 'No permitido',
            text: 'El cliente CONSUMIDOR FINAL no se puede editar.',
            icon: 'warning',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='clientes.php');
    </script>";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = strtoupper(trim($_POST['nombre'] ?? ''));
    $rtn = trim($_POST['rtn'] ?? '');
    $tel = trim($_POST['telefono'] ?? '');
    $dir = trim($_POST['direccion'] ?? '');

    if (empty($nombre)) {
        echo "<script>
            Swal.fire({
                title: 'Campo requerido',
                text: 'Debes ingresar el nombre del cliente.',
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            });
        </script>";
    } else {
        try {
            $sql = "UPDATE clientes
                    SET nombre_cliente = ?, rtn_cliente = ?, telefono_cliente = ?, direccion_cliente = ?
                    WHERE id_cliente = ?";
            $upd = $conexion->prepare($sql);
            $upd->execute([$nombre, $rtn, $tel, $dir, $id]);

            echo "<script>
                Swal.fire({
                    title: 'Actualizado',
                    text: 'Cliente actualizado correctamente.',
                    icon: 'success',
                    background: '#1a1a1a',
                    color: '#fff',
                    confirmButtonColor: '#dc3545'
                }).then(() => window.location.href='clientes.php');
            </script>";
        } catch (PDOException $e) {
            echo "<script>
                Swal.fire({
                    title: 'Error',
                    text: 'No se pudo actualizar el cliente.',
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
    <h2><i class="fas fa-user-edit"></i> Editar Cliente</h2>
    <a href="clientes.php" class="btn" style="background:#444;">Volver</a>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <form method="POST" autocomplete="off">
        <div class="input-group">
            <label>Nombre</label>
            <input type="text" name="nombre" value="<?php echo htmlspecialchars($c['nombre_cliente']); ?>" required style="text-transform:uppercase;">
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
            <div class="input-group">
                <label>RTN</label>
                <input type="text" name="rtn" value="<?php echo htmlspecialchars($c['rtn_cliente']); ?>">
            </div>

            <div class="input-group">
                <label>Teléfono</label>
                <input type="text" name="telefono" value="<?php echo htmlspecialchars($c['telefono_cliente']); ?>">
            </div>
        </div>

        <div class="input-group">
            <label>Dirección</label>
            <input type="text" name="direccion" value="<?php echo htmlspecialchars($c['direccion_cliente']); ?>">
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; margin-top:20px;">
            GUARDAR CAMBIOS
        </button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
