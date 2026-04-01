<?php
require_once 'includes/header.php';

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>
        Swal.fire({
            title: 'Acceso denegado',
            text: 'Solo un administrador puede editar categorías.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='categorias.php');
    </script>";
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<script>
        Swal.fire({
            title: 'Error',
            text: 'Categoría no válida.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='categorias.php');
    </script>";
    exit;
}

$id = (int) $_GET['id'];

$stmt = $conexion->prepare("SELECT * FROM categorias WHERE id_categoria = ?");
$stmt->execute([$id]);
$cat = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cat) {
    echo "<script>
        Swal.fire({
            title: 'No encontrada',
            text: 'La categoría solicitada no existe.',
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
            $check = $conexion->prepare("SELECT id_categoria FROM categorias WHERE nombre_categoria = ? AND id_categoria <> ? LIMIT 1");
            $check->execute([$nombre, $id]);

            if ($check->fetch()) {
                echo "<script>
                    Swal.fire({
                        title: 'Duplicada',
                        text: 'Ya existe otra categoría con ese nombre.',
                        icon: 'warning',
                        background: '#1a1a1a',
                        color: '#fff',
                        confirmButtonColor: '#dc3545'
                    });
                </script>";
            } else {
                $sql = "UPDATE categorias SET nombre_categoria = ? WHERE id_categoria = ?";
                $upd = $conexion->prepare($sql);
                $upd->execute([$nombre, $id]);

                echo "<script>
                    Swal.fire({
                        title: 'Actualizada',
                        text: 'Categoría actualizada correctamente.',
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
                    text: 'No se pudo actualizar la categoría.',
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
    <h2><i class="fas fa-edit"></i> Editar Categoría</h2>
    <a href="categorias.php" class="btn" style="background:#444;">Volver</a>
</div>

<div class="card" style="max-width: 500px; margin: 0 auto;">
    <form method="POST" autocomplete="off">
        <div class="input-group">
            <label>Nombre de la Categoría</label>
            <input type="text" name="nombre" value="<?php echo htmlspecialchars($cat['nombre_categoria']); ?>" required style="text-transform:uppercase;">
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; margin-top:20px;">
            GUARDAR CAMBIOS
        </button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
