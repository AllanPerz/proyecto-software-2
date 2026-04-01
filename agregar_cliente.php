<?php
require_once 'includes/header.php';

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
            $sql = "INSERT INTO clientes (nombre_cliente, rtn_cliente, telefono_cliente, direccion_cliente)
                    VALUES (?, ?, ?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$nombre, $rtn, $tel, $dir]);

            echo "<script>
                Swal.fire({
                    title: 'Registrado',
                    text: 'Cliente registrado correctamente.',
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
                    text: 'No se pudo registrar el cliente.',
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
    <h2><i class="fas fa-user-plus"></i> Registrar Cliente</h2>
    <a href="clientes.php" class="btn" style="background:#444;">Cancelar</a>
</div>

<br>
<div class="card" style="max-width: 600px; margin: 0 auto;">
    <form method="POST" autocomplete="off">
        <div class="input-group">
            <label>Nombre Completo o Razón Social</label>
            <input type="text" name="nombre" required placeholder="Ej: TRANSPORTES HERNANDEZ" style="text-transform:uppercase;">
        </div>
        
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
            <div class="input-group">
                <label>RTN (Opcional)</label>
                <input type="text" name="rtn" maxlength="20" placeholder="0801...">
            </div>
            <div class="input-group">
                <label>Teléfono</label>
                <input type="text" name="telefono" maxlength="20" placeholder="9988-7766">
            </div>
        </div>

        <div class="input-group">
            <label>Dirección</label>
            <input type="text" name="direccion" maxlength="255" placeholder="Ej: Col. El Pedregal...">
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; margin-top:20px;">
            GUARDAR CLIENTE
        </button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
