<?php
require_once 'includes/db.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>
        Swal.fire({
            title: 'Acceso denegado',
            text: 'No tienes permisos para gestionar proveedores.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='dashboard.php');
    </script>";
    exit;
}

$page_title = "Directorio de Proveedores";
require_once 'includes/header.php';

// Guardar nuevo proveedor
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $empresa = strtoupper(trim($_POST['empresa'] ?? ''));
    $contacto = trim($_POST['contacto'] ?? '');
    $tel = trim($_POST['telefono'] ?? '');

    if (empty($empresa)) {
        echo "<script>
            Swal.fire({
                title: 'Campo requerido',
                text: 'Debes ingresar el nombre de la empresa.',
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            });
        </script>";
    } else {
        try {
            $check = $conexion->prepare("SELECT id_proveedor FROM proveedores WHERE nombre_empresa = ? LIMIT 1");
            $check->execute([$empresa]);

            if ($check->fetch()) {
                echo "<script>
                    Swal.fire({
                        title: 'Duplicado',
                        text: 'Ese proveedor ya está registrado.',
                        icon: 'warning',
                        background: '#1a1a1a',
                        color: '#fff',
                        confirmButtonColor: '#dc3545'
                    });
                </script>";
            } else {
                $stmt = $conexion->prepare("INSERT INTO proveedores (nombre_empresa, vendedor_contacto, telefono) VALUES (?, ?, ?)");
                $stmt->execute([$empresa, $contacto, $tel]);

                echo "<script>
                    Swal.fire({
                        title: 'Guardado',
                        text: 'Proveedor agregado correctamente.',
                        icon: 'success',
                        background: '#1a1a1a',
                        color: '#fff',
                        confirmButtonColor: '#dc3545'
                    }).then(() => window.location.href='proveedores.php');
                </script>";
            }
        } catch (PDOException $e) {
            echo "<script>
                Swal.fire({
                    title: 'Error',
                    text: 'No se pudo guardar el proveedor.',
                    icon: 'error',
                    background: '#1a1a1a',
                    color: '#fff',
                    confirmButtonColor: '#dc3545'
                });
            </script>";
        }
    }
}

// Borrar proveedor
if (isset($_GET['borrar']) && is_numeric($_GET['borrar'])) {
    $id_borrar = (int)$_GET['borrar'];

    try {
        if ($id_borrar === 1) {
            throw new Exception("El proveedor base no se puede eliminar.");
        }

        $del = $conexion->prepare("DELETE FROM proveedores WHERE id_proveedor = ?");
        $del->execute([$id_borrar]);

        echo "<script>
            Swal.fire({
                title: 'Eliminado',
                text: 'El proveedor ha sido quitado del sistema.',
                icon: 'success',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            }).then(() => window.location.href='proveedores.php');
        </script>";
    } catch (Exception $e) {
        echo "<script>
            Swal.fire({
                title: 'Error',
                text: '" . addslashes($e->getMessage()) . "',
                icon: 'error',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            }).then(() => window.location.href='proveedores.php');
        </script>";
    }
}
?>

<style>
.apex-card {
    background-color: #1a1a1a;
    border: 1px solid #333;
    border-left: 4px solid #dc3545;
    border-radius: 5px;
    padding: 25px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.3);
    margin-bottom: 20px;
}
.card-title-sm { color: #fff; font-size: 1.1rem; font-weight: 600; margin-bottom: 20px; border-bottom: 1px solid #333; padding-bottom: 10px; }
.form-label { color: #888; font-size: 0.85rem; margin-bottom: 5px; display: block; }
.form-control-dark {
    background-color: #252525; border: 1px solid #3a3a3a; color: #fff;
    padding: 12px; border-radius: 4px; width: 100%; font-size: 1rem;
}
.form-control-dark:focus { background-color: #2b2b2b; border-color: #dc3545; outline: none; }
.btn-save {
    background-color: #dc3545; color: white; border: none; width: 100%;
    padding: 12px; font-weight: bold; text-transform: uppercase; border-radius: 4px;
    cursor: pointer; transition: 0.3s;
}
.btn-save:hover { background-color: #c82333; }
.table-apex { width: 100%; border-collapse: collapse; }
.table-apex th { background: #1f1f1f; color: #dc3545; font-size: 0.85rem; text-transform: uppercase; padding: 12px; text-align: left; border-bottom: 2px solid #333; }
.table-apex td { padding: 12px; border-bottom: 1px solid #2c2c2c; color: #ddd; font-size: 0.9rem; vertical-align: middle; }
.btn-del { color: #666; transition: 0.3s; }
.btn-del:hover { color: #dc3545; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="text-white fw-bold m-0"><i class="fas fa-truck me-2"></i> Proveedores</h2>
        <p class="text-muted m-0">Gestión de empresas que surten repuestos</p>
    </div>
</div>

<div class="row g-4">

<br><br>
    <div class="col-md-4">
        <div class="apex-card">
            <div class="card-title-sm"><i class="fas fa-plus-circle me-2 text-danger"></i> Nuevo Proveedor</div>

            <form method="POST" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label">Nombre Empresa / Distribuidora</label>
                    <input type="text" name="empresa" class="form-control-dark" required placeholder="Ej: IMPORTADORA SULA" style="text-transform:uppercase;">
                </div>

                <div class="mb-3">
                    <label class="form-label">Vendedor / Contacto</label>
                    <input type="text" name="contacto" class="form-control-dark" placeholder="Ej: Luis Vendedor">
                </div>

                <div class="mb-4">
                    <label class="form-label">Teléfono</label>
                    <input type="text" name="telefono" class="form-control-dark" placeholder="2233-4455">
                </div>

                <button type="submit" class="btn-save">
                    <i class="fas fa-save me-2"></i> Guardar Proveedor
                </button>
            </form>
        </div>
    </div>

    <div class="col-md-8">
        <div class="apex-card">
            <div class="card-title-sm"><i class="fas fa-list me-2"></i> Directorio Registrado</div>

            <div class="table-responsive">
                <table class="table-apex">
                    <thead>
                        <tr>
                            <th>Empresa</th>
                            <th>Contacto</th>
                            <th>Teléfono</th>
                            <th class="text-center">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT * FROM proveedores ORDER BY id_proveedor DESC";
                        $stmt = $conexion->query($sql);

                        if ($stmt->rowCount() > 0):
                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                        ?>
                        <tr>
                            <td class="fw-bold text-white"><?php echo htmlspecialchars($row['nombre_empresa']); ?></td>
                            <td><?php echo htmlspecialchars($row['vendedor_contacto']); ?></td>
                            <td><?php echo htmlspecialchars($row['telefono']); ?></td>
                            <td class="text-center">
                                <?php if ((int)$row['id_proveedor'] !== 1): ?>
                                    <a href="#" onclick="confirmarBorrado(<?php echo $row['id_proveedor']; ?>)" class="btn-del">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:0.8rem;">Fijo</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php
                            endwhile;
                        else:
                        ?>
                        <tr><td colspan="4" class="text-center p-4 text-muted">No hay proveedores registrados.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function confirmarBorrado(id) {
    Swal.fire({
        title: '¿Eliminar proveedor?',
        text: "Si borras este proveedor, verifica que no tengas relaciones pendientes.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, borrar',
        cancelButtonText: 'Cancelar',
        background: '#1a1a1a',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `proveedores.php?borrar=${id}`;
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
