<?php
require_once 'includes/header.php';

// Seguridad: solo administrador
$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>
        Swal.fire({
            title: 'Acceso denegado',
            text: 'Solo un administrador puede crear usuarios.',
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
    $user   = trim($_POST['usuario'] ?? '');
    $pass   = $_POST['password'] ?? '';
    $rol    = trim($_POST['rol'] ?? '');

    if (empty($nombre) || empty($user) || empty($pass) || empty($rol)) {
        echo "<script>
            Swal.fire({
                title: 'Campos incompletos',
                text: 'Debes completar todos los datos del usuario.',
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            });
        </script>";
    } elseif (strlen($pass) < 4) {
        echo "<script>
            Swal.fire({
                title: 'Contraseña muy corta',
                text: 'La contraseña debe tener al menos 4 caracteres.',
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            });
        </script>";
    } else {
        try {
            $check = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE usuario = ? LIMIT 1");
            $check->execute([$user]);

            if ($check->fetch()) {
                echo "<script>
                    Swal.fire({
                        title: 'Usuario existente',
                        text: 'Ese nombre de usuario ya está registrado.',
                        icon: 'warning',
                        background: '#1a1a1a',
                        color: '#fff',
                        confirmButtonColor: '#dc3545'
                    });
                </script>";
            } else {
                $pass_hash = password_hash($pass, PASSWORD_DEFAULT);

                $sql = "INSERT INTO usuarios (nombre_completo, usuario, password, rol)
                        VALUES (?, ?, ?, ?)";
                $stmt = $conexion->prepare($sql);
                $stmt->execute([$nombre, $user, $pass_hash, $rol]);

                echo "<script>
                    Swal.fire({
                        title: 'Creado',
                        text: 'Usuario creado con éxito.',
                        icon: 'success',
                        background: '#1a1a1a',
                        color: '#fff',
                        confirmButtonColor: '#dc3545'
                    }).then(() => window.location.href='usuarios.php');
                </script>";
            }
        } catch (PDOException $e) {
            echo "<script>
                Swal.fire({
                    title: 'Error',
                    text: 'No se pudo crear el usuario.',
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
    <h2><i class="fas fa-user-plus"></i> Nuevo Usuario</h2>
    <a href="usuarios.php" class="btn" style="background:#444;">Cancelar</a>
</div>

<div class="card" style="max-width: 500px; margin: 0 auto;">
    <form method="POST" autocomplete="off">
        <div class="input-group">
            <label>Nombre Completo</label>
            <input type="text" name="nombre" required placeholder="Ej: Juan Pérez">
        </div>
        
        <div class="input-group">
            <label>Nombre de Usuario (Login)</label>
            <input type="text" name="usuario" required placeholder="Ej: juanp" autocomplete="new-password">
        </div>

        <div class="input-group">
            <label>Contraseña</label>
            <input type="password" name="password" required placeholder="******" autocomplete="new-password">
        </div>

        <div class="input-group">
            <label>Rol / Permisos</label>
            <select name="rol" required style="width:100%; padding:10px; background:#333; color:white; border:1px solid #555;">
                <option value="Vendedor">Vendedor (Caja y Ventas)</option>
                <option value="Administrador">Administrador (Acceso Total)</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; margin-top:20px;">
            CREAR USUARIO
        </button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
