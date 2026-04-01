<?php
require_once 'includes/header.php';

$roles_permitidos = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_permitidos)) {
    echo "<script>
        Swal.fire({
            title: 'Acceso denegado',
            text: 'No tienes permisos para gestionar publicaciones.',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff',
            confirmButtonColor: '#dc3545'
        }).then(() => window.location.href='dashboard.php');
    </script>";
    exit;
}

$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int) $_GET['id'] : null;
$titulo_pag = $id ? "Editar Publicación" : "Crear Nueva Publicación";
$data = ['titulo' => '', 'resumen' => '', 'contenido' => '', 'imagen_url' => ''];

// Cargar datos si es edición
if ($id) {
    $stmt = $conexion->prepare("SELECT * FROM tips WHERE id_tip = ?");
    $stmt->execute([$id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        echo "<script>
            Swal.fire({
                title: 'No encontrado',
                text: 'La publicación solicitada no existe.',
                icon: 'error',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            }).then(() => window.location.href='gestion_tips.php');
        </script>";
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $resumen = trim($_POST['resumen'] ?? '');
    $contenido = trim($_POST['contenido'] ?? '');
    $fecha = date('Y-m-d H:i:s');

    if (empty($titulo) || empty($resumen) || empty($contenido)) {
        echo "<script>
            Swal.fire({
                title: 'Campos incompletos',
                text: 'Debes completar título, resumen y contenido.',
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#dc3545'
            });
        </script>";
    } else {
        try {
            $img_final = $data['imagen_url'] ?? '';

            if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
                $dir = "content/uploads/";
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }

                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

                if (!in_array($ext, $permitidas)) {
                    throw new Exception("Formato de imagen no permitido.");
                }

                $nombre_archivo = "tip_" . time() . "." . $ext;

                if (move_uploaded_file($_FILES['foto']['tmp_name'], $dir . $nombre_archivo)) {
                    if (!empty($img_final) && file_exists($dir . $img_final)) {
                        @unlink($dir . $img_final);
                    }
                    $img_final = $nombre_archivo;
                } else {
                    throw new Exception("No se pudo subir la imagen.");
                }
            }

            if ($id) {
                $sql = "UPDATE tips SET titulo = ?, resumen = ?, contenido = ?, imagen_url = ? WHERE id_tip = ?";
                $conexion->prepare($sql)->execute([$titulo, $resumen, $contenido, $img_final, $id]);
            } else {
                $sql = "INSERT INTO tips (titulo, resumen, contenido, imagen_url, fecha_publicacion) VALUES (?, ?, ?, ?, ?)";
                $conexion->prepare($sql)->execute([$titulo, $resumen, $contenido, $img_final, $fecha]);
            }

            echo "<script>
                Swal.fire({
                    title: 'Guardado',
                    text: 'La publicación se guardó correctamente.',
                    icon: 'success',
                    background: '#1a1a1a',
                    color: '#fff',
                    confirmButtonColor: '#dc3545'
                }).then(() => window.location.href='gestion_tips.php');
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
                });
            </script>";
        }
    }
}
?>

<style>
.form-card {
    background-color: #1a1a1a;
    border: 1px solid #333;
    border-left: 5px solid #dc3545;
    border-radius: 8px;
    padding: 30px;
    max-width: 800px;
    margin: 20px auto;
    box-shadow: 0 4px 15px rgba(0,0,0,0.5);
}
.form-group { margin-bottom: 20px; }
.form-label { display: block; color: #aaa; margin-bottom: 8px; font-size: 0.9rem; }
.form-input, .form-textarea {
    width: 100%;
    background-color: #252525;
    border: 1px solid #444;
    color: white;
    padding: 12px;
    border-radius: 4px;
    font-family: inherit;
    font-size: 1rem;
}
.form-input:focus, .form-textarea:focus {
    border-color: #dc3545;
    outline: none;
    background-color: #2a2a2a;
}
input[type="file"]::file-selector-button {
    background-color: #333;
    color: #fff;
    border: 1px solid #555;
    padding: 8px 15px;
    border-radius: 4px;
    cursor: pointer;
    margin-right: 15px;
}
</style>

<div class="action-bar" style="max-width: 800px; margin: 0 auto 20px;">
    <div>
        <h2 style="margin:0;"><i class="fas fa-pen-nib me-2"></i> <?php echo $titulo_pag; ?></h2>
        <p style="color:#888; margin:0;">Crea contenido interesante para tus clientes</p>
    </div>
    <a href="gestion_tips.php" class="btn" style="background:#444;">Cancelar</a>
</div>

<div class="form-card">
    <form method="POST" enctype="multipart/form-data" autocomplete="off">
        
        <div class="form-group">
            <label class="form-label">Título del Consejo</label>
            <input type="text" name="titulo" class="form-input" placeholder="Ej: 5 Señales de que necesitas frenos nuevos" required value="<?php echo htmlspecialchars($data['titulo'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label class="form-label">Resumen Corto (Para la tarjeta en el inicio)</label>
            <input type="text" name="resumen" class="form-input" placeholder="Breve descripción que enganche al lector..." maxlength="150" required value="<?php echo htmlspecialchars($data['resumen'] ?? ''); ?>">
            <small style="color:#666; font-size:0.8rem;">Máximo 150 caracteres.</small>
        </div>

        <div class="form-group">
            <label class="form-label">Contenido Completo del Artículo</label>
            <textarea name="contenido" class="form-textarea" rows="10" placeholder="Escribe aquí todo el detalle, pasos, recomendaciones..." required><?php echo htmlspecialchars($data['contenido'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label">Imagen Principal</label>
            <input type="file" name="foto" class="form-input" accept="image/*">
            <?php if (!empty($data['imagen_url'])): ?>
                <div style="margin-top: 10px; padding: 5px; background: #222; display: inline-block; border-radius: 4px;">
                    <img src="content/uploads/<?php echo htmlspecialchars($data['imagen_url']); ?>" height="80" style="vertical-align: middle;">
                    <span style="color:#888; font-size: 0.8rem; margin-left: 10px;">Imagen actual</span>
                </div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; padding: 15px; font-size: 1.1rem; text-transform: uppercase; font-weight: bold; margin-top: 10px;">
            <i class="fas fa-save me-2"></i> Guardar Publicación
        </button>

    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
