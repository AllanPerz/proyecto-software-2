<?php
$page_title = "Inventario";
require_once 'includes/header.php';

$sql = "SELECT r.*, c.nombre_categoria
        FROM repuestos r
        LEFT JOIN categorias c ON r.id_categoria = c.id_categoria
        ORDER BY r.id_repuesto DESC";
$stmt = $conexion->query($sql);
?>

<style>
/* Animación de enfoque estilo Unity */
@keyframes focusGlow {
    0% { background: rgba(220, 53, 69, 0.1); box-shadow: inset 0 0 0px #dc3545; }
    50% { background: rgba(220, 53, 69, 0.3); box-shadow: inset 0 0 20px rgba(220, 53, 69, 0.5); }
    100% { background: transparent; box-shadow: inset 0 0 0px #dc3545; }
}

.fila-enfocada {
    animation: focusGlow 1.2s ease-in-out 3; /* Parpadea 3 veces */
    border: 2px solid #dc3545 !important;
}

/* Asegurar que la transición sea suave */
.fila-producto {
    transition: background-color 0.3s ease;
}
</style>

<div class="action-bar">
    <div>
        <h2 style="margin:0;">📦 Inventario General</h2>
        <p style="color:#888; font-size:0.9rem;">Gestión de stock y precios</p>
    </div>
    <a href="agregar_repuesto.php" class="btn btn-success">
        <i class="fas fa-plus"></i> Nuevo Repuesto
    </a>
</div>

<div class="search-bar" style="margin: 15px 0;">
    <input 
        type="text" 
        id="busquedaInventario" 
        placeholder="Buscar por SKU, nombre o marca..." 
        style="
            width: 100%;
            padding: 10px 15px;
            background: #1f1f1f;
            border: 1px solid #333;
            border-radius: 6px;
            color: #fff;
            outline: none;
        "
    >
</div>

<div class="table-container">
    <table class="datatable">
        <thead>
            <tr>
                <th>IMG</th>
                <th>SKU</th>
                <th>Producto</th>
                <th>Categoría</th>
                <th>Precio Venta</th>
                <th>Stock</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($stmt->rowCount() > 0): ?>
                <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                    <tr id="repuesto-<?php echo $row['id_repuesto']; ?>" 
                        class="fila-producto"
                        data-sku="<?php echo strtolower($row['sku']); ?>"
                        data-nombre="<?php echo strtolower($row['nombre_repuesto']); ?>"
                        data-marca="<?php echo strtolower($row['marca_fabricante']); ?>"
                    >
                        <td>
                            <?php $img = !empty($row['imagen_url']) ? "content/uploads/" . $row['imagen_url'] : "content/img/no-photo.png"; ?>
                            <img src="<?php echo $img; ?>" alt="Pieza" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px; border: 1px solid #444;">
                        </td>

                        <td><span style="color:#aaa; font-family:monospace;"><?php echo htmlspecialchars($row['sku']); ?></span></td>

                        <td>
                            <strong><?php echo htmlspecialchars($row['nombre_repuesto']); ?></strong><br>
                            <small style="color:#aaa;"><?php echo htmlspecialchars($row['marca_fabricante']); ?></small>
                        </td>

                        <td><?php echo htmlspecialchars($row['nombre_categoria'] ?? 'Sin categoría'); ?></td>

                        <td style="color: #4caf50; font-weight:bold;">L. <?php echo number_format($row['precio_venta'], 2); ?></td>

                        <td>
                            <?php
                            if ((int)$row['stock_actual'] <= (int)$row['stock_minimo']) {
                                echo '<span class="badge badge-crit">' . $row['stock_actual'] . '</span>';
                            } else {
                                echo '<span class="badge badge-ok">' . $row['stock_actual'] . '</span>';
                            }
                            ?>
                        </td>

                        <td>
                            <a href="editar_repuesto.php?id=<?php echo $row['id_repuesto']; ?>" class="btn btn-small btn-edit" title="Editar">
                                <i class="fas fa-pencil-alt"></i>
                            </a>

                            <a href="#" onclick="confirmarBorrado(<?php echo $row['id_repuesto']; ?>)" class="btn btn-small btn-delete" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align:center; padding: 40px;">
                        <i class="fas fa-box-open" style="font-size: 3rem; color: #333; margin-bottom: 10px;"></i>
                        <p>No hay repuestos registrados.</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
// LÓGICA DE ENFOQUE (DEEP LINKING)
document.addEventListener("DOMContentLoaded", function() {
    const urlParams = new URLSearchParams(window.location.search);
    const highlightId = urlParams.get('highlight');

    if (highlightId && highlightId !== "0") {
        const elemento = document.getElementById('repuesto-' + highlightId);
        if (elemento) {
            // 1. Scroll suave hasta el producto (estilo Unity)
            setTimeout(() => {
                elemento.scrollIntoView({ behavior: 'smooth', block: 'center' });
                // 2. Aplica la clase de animación
                elemento.classList.add('fila-enfocada');
            }, 500);

            // 3. Limpiar la URL para que no se repita la animación al refrescar
            setTimeout(() => {
                window.history.replaceState({}, document.title, window.location.pathname);
            }, 3000);
        }
    }
});

function confirmarBorrado(id) {
    Swal.fire({
        title: '¿Eliminar repuesto?',
        html: 'Se borrará el producto del inventario.<br><b>Esta acción no se puede deshacer.</b>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        background: '#1a1a1a',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `eliminar_repuesto.php?id=${id}`;
        }
    });
}

document.getElementById('busquedaInventario').addEventListener('keyup', function() {
    const filtro = this.value.toLowerCase();
    const filas = document.querySelectorAll('.fila-producto');
    let visibles = 0;

    filas.forEach(fila => {
        const sku = fila.dataset.sku;
        const nombre = fila.dataset.nombre;
        const marca = fila.dataset.marca;

        if (
            sku.includes(filtro) ||
            nombre.includes(filtro) ||
            marca.includes(filtro)
        ) {
            fila.style.display = '';
            visibles++;
        } else {
            fila.style.display = 'none';
        }
    });

    let sinResultados = document.getElementById('sinResultados');

    if (visibles === 0) {
        if (!sinResultados) {
            const tbody = document.querySelector('.datatable tbody');
            sinResultados = document.createElement('tr');
            sinResultados.id = 'sinResultados';
            sinResultados.innerHTML = `
                <td colspan="7" style="text-align:center; padding: 30px; color:#888;">
                    No se encontraron resultados
                </td>
            `;
            tbody.appendChild(sinResultados);
        }
    } else {
        if (sinResultados) sinResultados.remove();
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>