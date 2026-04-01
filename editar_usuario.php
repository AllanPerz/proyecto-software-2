<?php
require_once 'includes/header.php';

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];

if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>
        Swal.fire({
            title: 'Acceso denegado',
            text: 'No tienes permisos para editar usuarios.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='usuarios.php');
    </script>";
    exit;
}

$id = (int) $_GET['id'];

$stmt = $conexion->prepare("SELECT * FROM usuarios WHERE id_usuario = ?");
$stmt->execute([$id]);
$u = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$u) {
    echo "<script>
        Swal.fire({
            title: 'No encontrado',
            text: 'El usuario solicitado no existe.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='usuarios.php');
    </script>";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST['nombre'] ?? '');
    $user = trim($_POST['usuario'] ?? '');
    $rol = trim($_POST['rol'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($nombre) || empty($user) || empty($rol)) {
        echo "<script>
            Swal.fire({
                title: 'Campos incompletos',
                text: 'Completa nombre, usuario y rol.',
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            });
        </script>";
    } else {
        try {
            $check = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE usuario = ? AND id_usuario <> ? LIMIT 1");
            $check->execute([$user, $id]);

            if ($check->fetch()) {
                echo "<script>
                    Swal.fire({
                        title: 'Usuario existente',
                        text: 'Ese nombre de usuario ya está en uso.',
                        icon: 'warning',
                        background: '#1a1a1a',
                        color: '#fff',
                        confirmButtonColor: '#dc3545'
                    });
                </script>";
            } else {
                if (!empty($password)) {
                    if (strlen($password) < 4) {
                        echo "<script>
                            Swal.fire({
                                title: 'Contraseña muy corta',
                                text: 'La nueva contraseña debe tener al menos 4 caracteres.',
                                icon: 'warning',
                                background: '#1a1a1a',
                                color: '#fff',
                                confirmButtonColor: '#dc3545'
                            });
                        </script>";
                    } else {
                        $pass_hash = password_hash($password, PASSWORD_DEFAULT);
                        $sql = "UPDATE usuarios SET nombre_completo = ?, usuario = ?, password = ?, rol = ? WHERE id_usuario = ?";
                        $params = [$nombre, $user, $pass_hash, $rol, $id];

                        $upd = $conexion->prepare($sql);
                        $upd->execute($params);

                        echo "<script>
                            Swal.fire({
                                title: 'Actualizado',
                                text: 'Usuario modificado con éxito.',
                                icon: 'success',
                                background: '#1a1a1a',
                                color: '#fff',
                                confirmButtonColor: '#dc3545'
                            }).then(() => window.location.href='usuarios.php');
                        </script>";
                    }
                } else {
                    $sql = "UPDATE usuarios SET nombre_completo = ?, usuario = ?, rol = ? WHERE id_usuario = ?";
                    $params = [$nombre, $user, $rol, $id];

                    $upd = $conexion->prepare($sql);
                    $upd->execute($params);

                    echo "<script>
                        Swal.fire({
                            title: 'Actualizado',
                            text: 'Usuario modificado con éxito.',
                            icon: 'success',
                            background: '#1a1a1a',
                            color: '#fff',
                            confirmButtonColor: '#dc3545'
                        }).then(() => window.location.href='usuarios.php');
                    </script>";
                }
            }
        } catch (PDOException $e) {
            echo "<script>
                Swal.fire({
                    title: 'Error',
                    text: 'No se pudo actualizar el usuario.',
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
    <h2><i class="fas fa-user-edit"></i> Editar Usuario</h2>
    <a href="usuarios.php" class="btn" style="background:#444;">Volver</a>
</div>

<div class="card" style="max-width: 500px; margin: 0 auto;">
    <form method="POST" autocomplete="off">
        <div class="input-group">
            <label>Nombre Completo</label>
            <input type="text" name="nombre" value="<?php echo htmlspecialchars($u['nombre_completo']); ?>" required>
        </div>

        <div class="input-group">
            <label>Usuario</label>
            <input type="text" name="usuario" value="<?php echo htmlspecialchars($u['usuario']); ?>" required>
        </div>

        <div class="input-group">
            <label>Contraseña (Dejar vacío para no cambiar)</label>
            <input type="password" name="password" placeholder="Nueva contraseña...">
        </div>

        <div class="input-group">
            <label>Rol</label>
            <select name="rol" style="width:100%; padding:10px; background:#333; color:white; border:1px solid #555;">
                <option value="Vendedor" <?php if ($u['rol'] == 'Vendedor') echo 'selected'; ?>>Vendedor</option>
                <option value="Administrador" <?php if ($u['rol'] == 'Administrador') echo 'selected'; ?>>Administrador</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; margin-top:20px;">
            GUARDAR CAMBIOS
        </button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
