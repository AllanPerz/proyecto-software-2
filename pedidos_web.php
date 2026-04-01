<?php
$page_title = "Gestión de Pedidos Web";
require_once 'includes/header.php';

// Verificación de roles (igual a tus otros archivos)
$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_admin)) {
    echo "<script>window.location.href='dashboard.php';</script>";
    exit;
}

// Consultas para las tarjetas de estadísticas
$total_pendientes = $conexion->query("SELECT COUNT(*) FROM cotizaciones_web WHERE estado = 'PENDIENTE'")->fetchColumn();
$total_hoy = $conexion->query("SELECT COUNT(*) FROM cotizaciones_web WHERE DATE(fecha_solicitud) = CURDATE()")->fetchColumn();
?>

<style>
    :root {
        --primary: #ff5252;
        --secondary: #4caf50;
        --dark-card: #1e1e1e;
        --border: #333;
    }

    /* Contenedor de Estadísticas */
    .stats-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: var(--dark-card);
        border: 1px solid var(--border);
        padding: 20px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }

    /* Buscador y Filtros */
    .search-bar {
        background: var(--dark-card);
        padding: 15px 25px;
        border-radius: 10px;
        border: 1px solid var(--border);
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .search-input {
        background: #2a2a2a;
        border: 1px solid #444;
        color: white;
        padding: 10px 15px;
        border-radius: 5px;
        width: 300px;
    }

    /* Tabla Estilizada */
    .custom-table-wrapper {
        background: var(--dark-card);
        border-radius: 10px;
        border: 1px solid var(--border);
        overflow: hidden;
    }

    .table-modern {
        width: 100%;
        border-collapse: collapse;
    }

    .table-modern th {
        background: #252525;
        padding: 15px;
        text-align: left;
        color: var(--primary);
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .table-modern td {
        padding: 15px;
        border-bottom: 1px solid #2a2a2a;
        vertical-align: middle;
    }

    .table-modern tr:hover {
        background: #252525;
    }

    /* Badges de Estado */
    .status-badge {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: bold;
        text-transform: uppercase;
    }

    .bg-pending { background: rgba(255, 152, 0, 0.2); color: #ff9800; border: 1px solid #ff9800; }
    .bg-processed { background: rgba(76, 175, 80, 0.2); color: #4caf50; border: 1px solid #4caf50; }

    .btn-action {
        padding: 8px 12px;
        border-radius: 5px;
        text-decoration: none;
        font-size: 0.9rem;
        transition: 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .btn-view { background: #333; color: white; border: 1px solid #444; }
    .btn-view:hover { background: #444; border-color: var(--primary); }
</style>

<div class="container-fluid mt-4">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 style="color:white; margin:0;"><i class="fas fa-shopping-cart me-2"></i> Pedidos desde la Web</h2>
        <span style="color: #888;">Gestión de solicitudes de clientes</span>
    </div>

    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(255, 82, 82, 0.1); color: #ff5252;">
                <i class="fas fa-clock"></i>
            </div>
            <div>
                <h4 style="margin:0; font-size: 1.5rem;"><?php echo $total_pendientes; ?></h4>
                <p style="margin:0; color: #888; font-size: 0.9rem;">Pendientes</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(76, 175, 80, 0.1); color: #4caf50;">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div>
                <h4 style="margin:0; font-size: 1.5rem;"><?php echo $total_hoy; ?></h4>
                <p style="margin:0; color: #888; font-size: 0.9rem;">Recibidos Hoy</p>
            </div>
        </div>
    </div>

    <div class="search-bar">
        <input type="text" id="filtroNombre" class="search-input" placeholder="Buscar por cliente o teléfono...">
        <div class="filters">
            <select id="filtroEstado" class="search-input" style="width: 180px;">
                <option value="">Todos los estados</option>
                <option value="PENDIENTE">Pendientes</option>
                <option value="PROCESADA">Procesadas</option>
            </select>
        </div>
    </div>

    <div class="custom-table-wrapper">
        <table class="table-modern" id="tablaPedidos">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Contacto</th>
                    <th>Estado</th>
                    <th style="text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT * FROM cotizaciones_web ORDER BY fecha_solicitud DESC";
                $res = $conexion->query($sql);
                while($row = $res->fetch(PDO::FETCH_ASSOC)):
                    $badgeClass = ($row['estado'] === 'PENDIENTE') ? 'bg-pending' : 'bg-processed';
                ?>
                <tr class="pedido-row" data-estado="<?php echo $row['estado']; ?>">
                    <td style="color:#666;">#<?php echo $row['id_cotizacion']; ?></td>
                    <td>
                        <span style="display:block;"><?php echo date("d/m/Y", strtotime($row['fecha_solicitud'])); ?></span>
                        <small style="color:#666;"><?php echo date("h:i A", strtotime($row['fecha_solicitud'])); ?></small>
                    </td>
                    <td>
                        <strong style="color:white;"><?php echo htmlspecialchars($row['nombre_cliente']); ?></strong>
                    </td>
                    <td>
                        <div style="display:flex; flex-direction:column;">
                            <span><i class="fab fa-whatsapp text-success"></i> <?php echo htmlspecialchars($row['telefono']); ?></span>
                            <small style="color:#666;"><?php echo htmlspecialchars($row['email'] ?: 'Sin email'); ?></small>
                        </div>
                    </td>
                    <td>
                        <span class="status-badge <?php echo $badgeClass; ?>">
                            <?php echo $row['estado']; ?>
                        </span>
                    </td>
                    <td style="text-align: right;">
                        <a href="ver_pedido_detalle.php?id=<?php echo $row['id_cotizacion']; ?>" class="btn-action btn-view">
                            <i class="fas fa-eye"></i> Detalles
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Filtro dinámico con JavaScript para que sea instantáneo
document.getElementById('filtroNombre').addEventListener('keyup', filtrarTabla);
document.getElementById('filtroEstado').addEventListener('change', filtrarTabla);

function filtrarTabla() {
    const busqueda = document.getElementById('filtroNombre').value.toLowerCase();
    const estado = document.getElementById('filtroEstado').value;
    const filas = document.querySelectorAll('.pedido-row');

    filas.forEach(fila => {
        const texto = fila.innerText.toLowerCase();
        const estadoFila = fila.getAttribute('data-estado');
        
        const coincideBusqueda = texto.includes(busqueda);
        const coincideEstado = estado === "" || estadoFila === estado;

        fila.style.display = (coincideBusqueda && coincideEstado) ? "" : "none";
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>