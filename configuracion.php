<?php
require_once 'includes/header.php';

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>
        Swal.fire({
            title: 'Acceso denegado',
            text: 'Solo un administrador puede modificar la configuración.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='dashboard.php');
    </script>";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $empresa = trim($_POST['nombre_empresa'] ?? '');
    $rtn = trim($_POST['rtn'] ?? '');
    $dir = trim($_POST['direccion'] ?? '');
    $tel = trim($_POST['telefono'] ?? '');
    $cai = trim($_POST['cai'] ?? '');
    $r_ini = trim($_POST['rango_inicial'] ?? '');
    $r_fin = trim($_POST['rango_final'] ?? '');
    $limite = trim($_POST['fecha_limite'] ?? '');

    if (empty($empresa) || empty($rtn) || empty($dir) || empty($cai) || empty($r_ini) || empty($r_fin) || empty($limite)) {
        echo "<script>
            Swal.fire({
                title: 'Campos incompletos',
                text: 'Completa todos los datos obligatorios de la configuración.',
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            });
        </script>";
    } else {
        $sql = "UPDATE configuracion
                SET nombre_empresa=?, rtn=?, direccion=?, telefono=?, cai=?, rango_inicial=?, rango_final=?, fecha_limite=?
                WHERE id=1";
        $stmt = $conexion->prepare($sql);

        if ($stmt->execute([$empresa, $rtn, $dir, $tel, $cai, $r_ini, $r_fin, $limite])) {
            echo "<script>
                Swal.fire({
                    title: 'Actualizado',
                    text: 'Datos de la empresa guardados correctamente.',
                    icon: 'success',
                    background: '#1a1a1a',
                    color: '#fff',
                    confirmButtonColor: '#dc3545'
                }).then(() => window.location.href='configuracion.php');
            </script>";
        } else {
            echo "<script>
                Swal.fire({
                    title: 'Error',
                    text: 'No se pudieron guardar los datos.',
                    icon: 'error',
                    background: '#1a1a1a',
                    color: '#fff',
                    confirmButtonColor: '#dc3545'
                });
            </script>";
        }
    }
}

$conf = $conexion->query("SELECT * FROM configuracion WHERE id=1")->fetch(PDO::FETCH_ASSOC);
?>

<div class="action-bar">
    <div>
        <h2 style="margin:0;"><i class="fas fa-cogs"></i> Datos de la Empresa y SAR</h2>
        <p style="color:#888;">Información que aparecerá en la factura</p>
    </div>
</div>

<div class="card" style="max-width: 800px; margin: 0 auto;">
    <form method="POST" autocomplete="off">
        
        <h3 style="border-bottom: 1px solid #444; padding-bottom: 10px; margin-bottom: 20px; color: var(--primary-red);">
            🏢 Datos Generales
        </h3>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
            <div class="input-group">
                <label>Nombre de la Empresa</label>
                <input type="text" name="nombre_empresa" value="<?php echo htmlspecialchars($conf['nombre_empresa'] ?? ''); ?>" required>
            </div>
            <div class="input-group">
                <label>RTN</label>
                <input type="text" name="rtn" value="<?php echo htmlspecialchars($conf['rtn'] ?? ''); ?>" required>
            </div>
        </div>

        <div class="input-group">
            <label>Dirección</label>
            <input type="text" name="direccion" value="<?php echo htmlspecialchars($conf['direccion'] ?? ''); ?>" required>
        </div>

        <div class="input-group">
            <label>Teléfono / Contacto</label>
            <input type="text" name="telefono" value="<?php echo htmlspecialchars($conf['telefono'] ?? ''); ?>">
        </div>

        <h3 style="border-bottom: 1px solid #444; padding-bottom: 10px; margin: 30px 0 20px 0; color: #4caf50;">
            🇭🇳 Datos Fiscales (SAR)
        </h3>

        <div class="input-group">
            <label>CAI (Clave de Autorización)</label>
            <input type="text" name="cai" value="<?php echo htmlspecialchars($conf['cai'] ?? ''); ?>" required style="letter-spacing: 1px;">
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:20px;">
            <div class="input-group">
                <label>Rango Inicial</label>
                <input type="text" name="rango_inicial" value="<?php echo htmlspecialchars($conf['rango_inicial'] ?? ''); ?>" required>
            </div>
            <div class="input-group">
                <label>Rango Final</label>
                <input type="text" name="rango_final" value="<?php echo htmlspecialchars($conf['rango_final'] ?? ''); ?>" required>
            </div>
            <div class="input-group">
                <label>Fecha Límite Emisión</label>
                <input type="date" name="fecha_limite" value="<?php echo htmlspecialchars($conf['fecha_limite'] ?? ''); ?>" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; margin-top:30px; padding: 15px; font-size: 1.1rem;">
            <i class="fas fa-save"></i> GUARDAR CONFIGURACIÓN
        </button>

    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
