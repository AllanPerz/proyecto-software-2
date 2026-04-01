<?php
require_once 'includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$roles_permitidos = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_permitidos)) {
    echo "<script>window.location.href='dashboard.php';</script>";
    exit;
}

$page_title = "Gestión de Tips y Noticias";
require_once 'includes/header.php';

// --- Lógica de Eliminación  ---
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id_borrar = (int) $_GET['delete'];
    try {
        $stmt = $conexion->prepare("SELECT imagen_url FROM tips WHERE id_tip = ?");
        $stmt->execute([$id_borrar]);
        $img = $stmt->fetchColumn();

        $del = $conexion->prepare("DELETE FROM tips WHERE id_tip = ?");
        $del->execute([$id_borrar]);

        if (!empty($img) && file_exists("content/uploads/$img")) {
            @unlink("content/uploads/$img");
        }
        echo "<script>Swal.fire({title:'Eliminado', text:'El tip ha sido borrado.', icon:'success', background:'#1a1a1a', color:'#fff'});</script>";
    } catch (Exception $e) {
        echo "<script>Swal.fire({title:'Error', text:'No se pudo eliminar.', icon:'error', background:'#1a1a1a', color:'#fff'});</script>";
    }
}

// Estadísticas rápidas
$total_tips = $conexion->query("SELECT COUNT(*) FROM tips")->fetchColumn();
?>

<style>
    :root {
        --primary: #ff5252;
        --dark-card: #1e1e1e;
        --border: #333;
    }

    /* Header y Stats */
    .header-section {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-bottom: 30px;
    }

    .stat-mini-card {
        background: var(--dark-card);
        border: 1px solid var(--border);
        padding: 15px 25px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    /* Buscador */
    .search-container {
        background: var(--dark-card);
        padding: 20px;
        border-radius: 12px;
        border: 1px solid var(--border);
        margin-bottom: 20px;
        display: flex;
        gap: 15px;
        align-items: center;
    }

    .search-input {
        background: #252525;
        border: 1px solid #444;
        color: white;
        padding: 10px 15px;
        border-radius: 8px;
        flex-grow: 1;
    }

    /* Tabla Estilizada */
    .table-container {
        background: var(--dark-card);
        border-radius: 12px;
        border: 1px solid var(--border);
        overflow: hidden;
    }

    .modern-table {
        width: 100%;
        border-collapse: collapse;
    }

    .modern-table th {
        background: #252525;
        padding: 15px;
        color: var(--primary);
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .modern-table td {
        padding: 15px;
        border-bottom: 1px solid #2a2a2a;
        vertical-align: middle;
        color: #ddd;
    }

    .modern-table tr:hover {
        background: rgba(255, 82, 82, 0.02);
    }

    /* Imagen Thumbnail */
    .tip-thumb {
        width: 50px;
        height: 50px;
        border-radius: 8px;
        object-fit: cover;
        border: 2px solid #333;
    }

    /* Badges de Categoría */
    .cat-badge {
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: bold;
        background: #333;
        color: #aaa;
    }

    .btn-nuevo {
        background: var(--primary);
        color: white;
        padding: 12px 24px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: bold;
        transition: 0.3s;
    }

    .btn-nuevo:hover {
        background: #d32f2f;
        transform: translateY(-2px);
        color: white;
    }

    .action-btn {
        width: 35px;
        height: 35px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        transition: 0.2s;
        text-decoration: none !important;
    }

    .btn-edit { background: rgba(0, 123, 255, 0.1); color: #007bff; }
    .btn-edit:hover { background: #007bff; color: white; }
    .btn-del { background: rgba(220, 53, 69, 0.1); color: #dc3545; }
    .btn-del:hover { background: #dc3545; color: white; }
</style>

<div class="container-fluid mt-4">

    <div class="header-section">
        <div>
            <h2 class="text-white mb-1"><i class="fas fa-lightbulb text-warning me-2"></i> Gestión de Tips</h2>
            <p class="text-muted m-0">Administra los consejos mecánicos y noticias de la web.</p>
        </div>
        
        <div class="d-flex gap-3">
            <div class="stat-mini-card">
                <i class="fas fa-newspaper fa-2x text-primary"></i>
                <div>
                    <h4 class="m-0 text-white"><?php echo $total_tips; ?></h4>
                    <small class="text-muted">Publicados</small>
                </div>
            </div>
            <a href="form_tip.php" class="btn-nuevo">
                <i class="fas fa-plus me-2"></i> Nueva Publicación
            </a>
        </div>
    </div>

    <div class="search-container">
        <i class="fas fa-search text-muted"></i>
        <input type="text" id="tipSearch" class="search-input" placeholder="Filtrar por título o categoría...">
    </div>

    <div class="table-container">
        <table class="modern-table" id="tipsTable">
            <thead>
                <tr>
                    <th width="80">Imagen</th>
                    <th>Título de la Publicación</th>
                    <th>Categoría</th>
                    <th>Fecha</th>
                    <th width="120" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT * FROM tips ORDER BY fecha_publicacion DESC";
                $res = $conexion->query($sql);
                if ($res->rowCount() > 0):
                    while ($t = $res->fetch(PDO::FETCH_ASSOC)):
                        $img_path = !empty($t['imagen_url']) ? "content/uploads/".$t['imagen_url'] : "assets/img/no-image.jpg";
                ?>
                <tr class="tip-row">
                    <td>
                        <img src="<?php echo $img_path; ?>" class="tip-thumb" alt="tip">
                    </td>
                    <td>
                        <div class="fw-bold text-white"><?php echo htmlspecialchars($t['titulo']); ?></div>
                        <small class="text-muted">ID: #<?php echo $t['id_tip']; ?></small>
                    </td>
                    <td>
                        <span class="cat-badge">
                          <i class="fas fa-tag me-1"></i> <?php echo htmlspecialchars($t['categoria_tip'] ?? 'General'); ?>
                        </span>
                    </td>
                    <td>
                        <span class="text-muted"><i class="far fa-calendar-alt me-1"></i> <?php echo date("d M, Y", strtotime($t['fecha_publicacion'])); ?></span>
                    </td>
                    <td class="text-end">
                        <a href="form_tip.php?id=<?php echo $t['id_tip']; ?>" class="action-btn btn-edit me-1" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                        <a href="#" onclick="confirmarBorrado(<?php echo $t['id_tip']; ?>)" class="action-btn btn-del" title="Eliminar">
                            <i class="fas fa-trash-alt"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr>
                    <td colspan="5" class="text-center p-5">
                        <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No se encontraron publicaciones.</p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Buscador en tiempo real
document.getElementById('tipSearch').addEventListener('keyup', function() {
    const valor = this.value.toLowerCase();
    const filas = document.querySelectorAll('.tip-row');

    filas.forEach(fila => {
        const texto = fila.innerText.toLowerCase();
        fila.style.display = texto.includes(valor) ? "" : "none";
    });
});

function confirmarBorrado(id) {
    Swal.fire({
        title: '¿Eliminar tip?',
        text: "Esta acción borrará la imagen y el contenido permanentemente.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#333',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        background: '#1a1a1a',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `gestion_tips.php?delete=${id}`;
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>