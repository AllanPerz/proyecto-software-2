<?php
require_once 'includes/header.php';

// Seguridad: solo administrador
$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>
        Swal.fire({
            title: 'Acceso denegado',
            text: 'No tienes permisos para crear categorías.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='categorias.php');
    </script>";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = strtoupper(trim($_POST['nombre'] ?? ''));

    if (empty($nombre)) {
        echo "<script>
            Swal.fire({
                title: 'Campo requerido',
                text: 'Debes ingresar el nombre de la categoría.',
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            });
        </script>";
    } else {
        try {
            // Verificar duplicado
            $check = $conexion->prepare("SELECT id_categoria FROM categorias WHERE nombre_categoria = ? LIMIT 1");
            $check->execute([$nombre]);

            if ($check->fetch()) {
                echo "<script>
                    Swal.fire({
                        title: 'Duplicada',
                        text: 'Ya existe una categoría con ese nombre.',
                        icon: 'warning',
                        background: '#1a1a1a',
                        color: '#fff',
                        confirmButtonColor: '#dc3545'
                    });
                </script>";
            } else {
                $sql = "INSERT INTO categorias (nombre_categoria) VALUES (?)";
                $stmt = $conexion->prepare($sql);
                $stmt->execute([$nombre]);

                echo "<script>
                    Swal.fire({
                        title: 'Creada',
                        text: 'Categoría creada correctamente.',
                        icon: 'success',
                        background: '#1a1a1a',
                        color: '#fff',
                        confirmButtonColor: '#dc3545'
                    }).then(() => window.location.href='categorias.php');
                </script>";
            }
        } catch (PDOException $e) {
            echo "<script>
                Swal.fire({
                    title: 'Error',
                    text: 'No se pudo guardar la categoría.',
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
    <h2><i class="fas fa-folder-plus"></i> Nueva Categoría</h2>
    <a href="categorias.php" class="btn" style="background:#444;">Cancelar</a>
</div>
<br>
<div class="card" style="max-width: 500px; margin: 0 auto;">
    <form method="POST" autocomplete="off">
        <div class="input-group">
            <label>Nombre de la Categoría</label>
            <input type="text" name="nombre" required maxlength="100" placeholder="Ej: LUBRICANTES" style="text-transform:uppercase;">
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; margin-top:20px;">
            GUARDAR
        </button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
