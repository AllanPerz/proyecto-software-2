<?php 
require_once 'includes/db.php';

// 1. SEGURIDAD: Solo Admin y Dueño
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$roles_permitidos = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_permitidos)) {
    header("Location: index.php"); exit;
}

$page_title = "Control de Gastos";
require_once 'includes/header.php'; 

// --- REGISTRAR GASTO ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $desc = trim($_POST['descripcion']);
    $monto = (float)$_POST['monto'];
    $usuario = $_SESSION['id_usuario'];

    if($monto > 0 && !empty($desc)){
        $stmt = $conexion->prepare("INSERT INTO gastos (descripcion, monto, id_usuario) VALUES (?, ?, ?)");
        $stmt->execute([$desc, $monto, $usuario]);
        echo "<script>Swal.fire('Registrado', 'Gasto guardado correctamente.', 'success').then(()=>window.location.href='gastos.php');</script>";
    }
}

// --- BORRAR GASTO ---
if (isset($_GET['borrar'])) {
    $id = $_GET['borrar'];
    $conexion->prepare("DELETE FROM gastos WHERE id_gasto = ?")->execute([$id]);
    echo "<script>window.location.href='gastos.php';</script>";
}
?>

<style>
    /* ESTILOS PREMIUM (Reutilizables) */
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
        <h2 class="text-white fw-bold m-0"><i class="fas fa-money-bill-wave me-2"></i> Control de Gastos</h2>
        <p class="text-muted m-0">Registro de salidas de efectivo (Luz, Agua, Planilla, etc.)</p>
    </div>
</div>

<div class="row g-4">

<br><br>
    
    <div class="col-md-4">
        <div class="apex-card">
            <div class="card-title-sm"><i class="fas fa-minus-circle me-2 text-danger"></i> Registrar Salida</div>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Descripción del Gasto</label>
                    <input type="text" name="descripcion" class="form-control-dark" required placeholder="Ej: Pago recibo de luz..." autocomplete="off">
                </div>
                
                <div class="mb-4">
                    <label class="form-label">Monto (Lempiras)</label>
                    <input type="number" step="0.01" name="monto" class="form-control-dark" required placeholder="0.00">
                </div>

                <button type="submit" class="btn-save">
                    <i class="fas fa-save me-2"></i> Registrar Gasto
                </button>
            </form>
        </div>
    </div>

    <div class="col-md-8">
        <div class="apex-card">
            <div class="card-title-sm"><i class="fas fa-history me-2"></i> Últimos 20 Gastos</div>
            
            <div class="table-responsive">
                <table class="table-apex">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Descripción</th>
                            <th>Registró</th>
                            <th class="text-end">Monto</th>
                            <th class="text-center">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $sql = "SELECT g.*, u.usuario 
                                FROM gastos g 
                                JOIN usuarios u ON g.id_usuario = u.id_usuario 
                                ORDER BY g.id_gasto DESC LIMIT 20";
                        $stmt = $conexion->query($sql);
                        
                        if($stmt->rowCount() > 0):
                            while($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-white"><?php echo date("d/m/Y", strtotime($row['fecha_gasto'])); ?></div>
                                <div class="small text-muted"><?php echo date("h:i A", strtotime($row['fecha_gasto'])); ?></div>
                            </td>
                            <td><?php echo $row['descripcion']; ?></td>
                            <td><span class="badge bg-dark border border-secondary"><?php echo strtoupper($row['usuario']); ?></span></td>
                            <td class="text-end text-danger fw-bold">
                                - L. <?php echo number_format($row['monto'], 2); ?>
                            </td>
                            <td class="text-center">
                                <a href="#" onclick="confirmarBorrado(<?php echo $row['id_gasto']; ?>)" class="btn-del" title="Eliminar">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                            <tr><td colspan="5" class="text-center p-4 text-muted">No hay gastos registrados.</td></tr>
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
        title: '¿Estás seguro?',
        text: "Esto borrará el registro del gasto permanentemente.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, borrar',
        background: '#1a1a1a', color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `gastos.php?borrar=${id}`;
        }
    })
}
</script>

<?php require_once 'includes/footer.php'; ?>